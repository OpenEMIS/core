<?php

namespace App\Console\Commands;

use App\Services\WebhookSender;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * ProcessWebhookQueue
 *
 * POCOR-9257: Process pending webhooks from webhook_queue table
 *
 * Usage:
 *   php artisan webhooks:process
 *   php artisan webhooks:process --limit=50
 *   php artisan webhooks:process --once
 *
 * Cron schedule (every minute):
 *   * * * * * php artisan webhooks:process --once
 *
 * POCOR-9930: only one processor runs per database at a time (MySQL GET_LOCK), whatever
 * started it (cron line, schedule:run, openemis-core:run, the Process Queue button, any
 * number of servers). Each job is also claimed atomically and committed before it is sent,
 * so even without the lock a delivery attempt can be sent by one process only.
 */
class ProcessWebhookQueue extends Command
{
    protected $signature = 'webhooks:process
                            {--limit=100 : Maximum webhooks to process per batch}
                            {--once : Process one batch and exit}
                            {--max-retries=3 : Maximum retry attempts}
                            {--report-skip : Exit with code 3 (not 0) when another processor is already running}';

    protected $description = 'POCOR-9257: Process pending webhooks from queue';

    private WebhookSender $sender;

    // Status constants (match CakePHP WebhookQueueTable)
    const STATUS_PENDING = 0;
    const STATUS_PROCESSING = 1;
    const STATUS_SENT = 2;
    const STATUS_FAILED = -1;

    //POCOR-9930: printed when another processor holds the lock (for people reading the output only)
    const ALREADY_RUNNING_MESSAGE = 'Another webhook queue processor is already running; skipped.';

    //POCOR-9930: exit code for "skipped, another processor holds the lock", returned only with
    // --report-skip. The CakePHP Process Queue button (Alert\Controller\WebhookController::processQueue)
    // passes that option and checks this code, so it never depends on the message text. The scheduler
    // does not pass it and still gets 0, so a skipped run is not logged as a failure.
    const EXIT_ALREADY_RUNNING = 3;

    //POCOR-9930: a PROCESSING claim older than this belongs to a process that died mid-send.
    // Must be well above the longest possible send (connect 10s + timeout 30s).
    const STALE_CLAIM_MINUTES = 15;

    public function __construct()
    {
        parent::__construct();
        $this->sender = app(WebhookSender::class); //POCOR-9930: resolved from the container so tests can fake it
    }

    public function handle(): int
    {
        // $this->info("🚀 Starting webhook queue processor...");

        $limit = (int) $this->option('limit');
        $once = $this->option('once');
        $maxRetries = (int) $this->option('max-retries');

        $processed = 0;

        //POCOR-9930: one processor per database at a time, across processes and servers
        $lockName = $this->lockName();
        try {
            $acquired = $this->acquireLock($lockName);
        } catch (\Throwable $e) {
            //POCOR-9930: a database error is a failure, not "another processor is running"
            Log::error('[ProcessWebhookQueue] Could not acquire processor lock: ' . $e->getMessage());
            $this->error('Could not acquire the webhook processor lock: ' . $e->getMessage());
            return self::FAILURE;
        }
        if (!$acquired) {
            $this->line(self::ALREADY_RUNNING_MESSAGE);
            return $this->option('report-skip') ? self::EXIT_ALREADY_RUNNING : self::SUCCESS;
        }

        try {
            do {
                $batchProcessed = $this->processBatch($limit, $maxRetries);
                $processed += $batchProcessed;

                if ($batchProcessed > 0) {
                    // $this->info("✓ Processed {$batchProcessed} webhooks (total: {$processed})");
                }

                if (!$once && $batchProcessed > 0) {
                    // Brief pause between batches
                    sleep(1);
                }

            } while (!$once && $batchProcessed > 0);
        } finally {
            $this->releaseLock($lockName);
        }

        if ($processed === 0) {
            // $this->info("✓ No pending webhooks");
        } else {
            // $this->info("✅ Completed! Total processed: {$processed}");
        }

        return self::SUCCESS;
    }

    /**
     * POCOR-9930: lock name scoped to the current database, so installations sharing one
     * MySQL server (e.g. several dev databases) do not block each other. Max 64 chars.
     */
    private function lockName(): string
    {
        return 'webhooks_process_' . md5((string) DB::connection()->getDatabaseName());
    }

    /**
     * POCOR-9930: non-blocking MySQL named lock. It belongs to this DB connection and is
     * released automatically if the process dies, so it can never get stuck.
     *
     * @return bool false only when another connection holds the lock
     * @throws \Throwable on a database error (handled by the caller as a failure)
     */
    private function acquireLock(string $lockName): bool
    {
        $row = DB::selectOne('SELECT GET_LOCK(?, 0) AS acquired', [$lockName]);
        return $row !== null && (int) $row->acquired === 1;
    }

    private function releaseLock(string $lockName): void
    {
        try {
            DB::selectOne('SELECT RELEASE_LOCK(?) AS released', [$lockName]);
        } catch (\Throwable $e) {
            Log::warning('[ProcessWebhookQueue] Could not release processor lock: ' . $e->getMessage());
        }
    }

    /**
     * Process a batch of pending webhooks
     *
     * @param int $limit
     * @param int $maxRetries
     * @return int Number of webhooks processed
     */
    private function processBatch(int $limit, int $maxRetries): int
    {
        // Log::debug("[ProcessWebhookQueue] START processBatch - Limit: {$limit}, MaxRetries: {$maxRetries}");

        // Fetch pending webhooks (with retry logic)
        // Log::debug("[ProcessWebhookQueue] Querying webhook_queue for pending webhooks...");
        //POCOR-9929: the next_retry_at OR condition must be grouped. Previously the
        // ungrouped orWhere() produced "... AND next_retry_at IS NULL OR next_retry_at <= NOW()",
        // so any row with a past next_retry_at (including SENT and FAILED rows) was selected
        // regardless of status/retry_count, and the same oldest batch was re-sent every run.
        $now = now();

        //POCOR-9930: a claim left in PROCESSING by a process that died mid-send is counted as a
        // failed attempt and returned to the retry flow (the exhausted check below then applies).
        $this->recoverStaleClaims($now);

        //POCOR-9929: pending rows that already reached their retry limit are finalised as FAILED
        // (and their retry schedule cleared) so they are excluded for good and visible in Webhook Failures.
        DB::table('webhook_queue')
            ->where('status', self::STATUS_PENDING)
            ->whereRaw('retry_count >= LEAST(max_retries, ?)', [$maxRetries])
            ->update([
                'status' => self::STATUS_FAILED,
                'next_retry_at' => null,
                'modified' => $now,
            ]);

        $webhooks = $this->eligibleQuery($maxRetries, $now)
            ->orderBy('created', 'asc')
            ->orderBy('id', 'asc')
            ->limit($limit)
            ->get();

        $count = $webhooks->count();
        // Log::debug("[ProcessWebhookQueue] Found {$count} pending webhook(s) to process");

        if ($webhooks->isEmpty()) {
            // Log::debug("[ProcessWebhookQueue] No pending webhooks found");
            return 0;
        }

        $processed = 0;

        foreach ($webhooks as $webhook) {
            // Log::debug("[ProcessWebhookQueue] Processing webhook #{$webhook->id}, event_key: {$webhook->event_key}, URL: {$webhook->target_url}");

            try {
                //POCOR-9929: count only rows actually claimed and sent
                if ($this->processSingleWebhook($webhook, $maxRetries)) {
                    $processed++;
                }
                // Log::info("[ProcessWebhookQueue] ✓ Successfully processed webhook #{$webhook->id}");
            } catch (\Throwable $e) {
                Log::error("[ProcessWebhookQueue] ✗ Failed to process webhook #{$webhook->id}: " . $e->getMessage());
                Log::error("[ProcessWebhookQueue] Stack trace: " . $e->getTraceAsString());
            }
        }

        // Log::info("[ProcessWebhookQueue] Batch complete - Processed: {$processed}/{$count}");
        return $processed;
    }

    /**
     * POCOR-9930: return claims left in PROCESSING by a process that died mid-send to the retry
     * flow, counting the interrupted attempt and recording it in webhook_logs like any other
     * failed attempt. Runs while holding the processor lock.
     *
     * @param \Illuminate\Support\Carbon $now
     */
    private function recoverStaleClaims($now): void
    {
        $error = 'Processing was interrupted before a result was recorded';

        $stale = DB::table('webhook_queue')
            ->where('status', self::STATUS_PROCESSING)
            ->where(function ($query) use ($now) {
                $query->whereNull('modified')
                    ->orWhere('modified', '<', $now->copy()->subMinutes(self::STALE_CLAIM_MINUTES));
            })
            ->get();

        foreach ($stale as $webhook) {
            $recovered = DB::table('webhook_queue')
                ->where('id', $webhook->id)
                ->where('status', self::STATUS_PROCESSING)
                ->where('retry_count', $webhook->retry_count)
                ->update([
                    'status' => self::STATUS_PENDING,
                    'retry_count' => $webhook->retry_count + 1,
                    'next_retry_at' => $now,
                    'last_error' => $error,
                    'modified' => $now,
                ]);

            if ($recovered > 0) {
                Log::warning("[ProcessWebhookQueue] Webhook #{$webhook->id} recovered from an interrupted run");
                $this->logWebhook(
                    $webhook,
                    ['status_code' => null, 'body' => null, 'duration_ms' => null, 'error' => $error],
                    false,
                    $webhook->retry_count + 1
                );
            }
        }
    }

    /**
     * POCOR-9929: single definition of "eligible to send now", shared by the batch
     * select and the per-row claim so the two can never diverge.
     *
     * @param int $maxRetries
     * @param \DateTimeInterface $now
     * @return \Illuminate\Database\Query\Builder
     */
    private function eligibleQuery(int $maxRetries, $now)
    {
        return DB::table('webhook_queue')
            ->where('status', self::STATUS_PENDING)
            ->whereRaw('retry_count < LEAST(max_retries, ?)', [$maxRetries])
            ->where('available_at', '<=', $now)
            ->where(function ($query) use ($now) {
                $query->whereNull('next_retry_at')
                    ->orWhere('next_retry_at', '<=', $now);
            });
    }

    /**
     * Process a single webhook.
     *
     * POCOR-9930: claim -> send -> record result. The claim is committed on its own before the
     * HTTP call, so no other process can claim the same delivery attempt, and no database
     * lock is held while waiting on the remote endpoint.
     *
     * @param object $webhook
     * @param int $maxRetries
     * @return bool false when the row could not be claimed (already handled elsewhere) and was skipped
     */
    private function processSingleWebhook(object $webhook, int $maxRetries): bool
    {
        //POCOR-9929: effective retry limit is the lower of the command option and the row's own limit
        $retryLimit = min($maxRetries, (int) $webhook->max_retries);

        //POCOR-9929/9930: atomic claim. Succeeds only if the row is still eligible and still on the
        // attempt we read (same retry_count). It runs outside a transaction (autocommit), so the
        // PROCESSING status is committed and visible to every other process before anything is sent.
        $claimed = $this->eligibleQuery($maxRetries, now())
            ->where('id', $webhook->id)
            ->where('retry_count', $webhook->retry_count)
            ->update([
                'status' => self::STATUS_PROCESSING,
                'modified' => now(), //POCOR-9930: claim time, used to recover stale claims
            ]) > 0;

        if (!$claimed) {
            return false;
        }

        //POCOR-9930: send outside any transaction (WebhookSender never throws; it returns success=false)
        $result = $this->sender->send((array) $webhook);

        //POCOR-9930: record the outcome. Every update is guarded by "still PROCESSING on the attempt
        // we claimed" so a claim that was meanwhile recovered as stale (retry_count raised) and
        // possibly claimed again is never overwritten.
        DB::transaction(function () use ($webhook, $result, $retryLimit) {
            $owned = DB::table('webhook_queue')
                ->where('id', $webhook->id)
                ->where('status', self::STATUS_PROCESSING)
                ->where('retry_count', $webhook->retry_count);

            if ($result['success']) {
                $owned->update([
                    'status' => self::STATUS_SENT,
                    'next_retry_at' => null, //POCOR-9929: clear schedule once delivered
                    'response_status' => $result['status_code'],
                    'response_body' => $result['body'],
                    'duration_ms' => $result['duration_ms'],
                    'sent_at' => now(),
                    'modified' => now(),
                ]);

                $this->logWebhook($webhook, $result, true, $webhook->retry_count);
                return;
            }

            $retryCount = $webhook->retry_count + 1;
            Log::warning("[ProcessWebhookQueue] Webhook #{$webhook->id} failed - Error: {$result['error']}");

            if ($retryCount < $retryLimit) {
                // Schedule retry with exponential backoff; the retry goes through the same claim
                $nextRetryAt = $this->calculateNextRetry($retryCount);

                $owned->update([
                    'status' => self::STATUS_PENDING,
                    'retry_count' => $retryCount,
                    'next_retry_at' => $nextRetryAt,
                    'last_error' => $result['error'],
                    'response_status' => $result['status_code'],
                    'response_body' => $result['body'],
                    'duration_ms' => $result['duration_ms'],
                    'modified' => now(),
                ]);

                $this->warn("Webhook #{$webhook->id} failed, retry #{$retryCount} scheduled for {$nextRetryAt}");
            } else {
                $owned->update([
                    'status' => self::STATUS_FAILED,
                    'retry_count' => $retryCount,
                    'next_retry_at' => null, //POCOR-9929: clear schedule once retries are exhausted
                    'last_error' => $result['error'],
                    'response_status' => $result['status_code'],
                    'response_body' => $result['body'],
                    'duration_ms' => $result['duration_ms'],
                    'modified' => now(),
                ]);

                Log::error("[ProcessWebhookQueue] Webhook #{$webhook->id} failed permanently after {$retryCount} attempts: " . $result['error']);
            }

            $this->logWebhook($webhook, $result, false, $retryCount);
        });

        return true;
    }

    /**
     * Calculate next retry time using exponential backoff
     *
     * @param int $retryCount
     * @return string
     */
    private function calculateNextRetry(int $retryCount): string
    {
        // Exponential backoff: 2^retry_count minutes
        // retry 1: 2 minutes, retry 2: 4 minutes, retry 3: 8 minutes
        $delayMinutes = pow(2, $retryCount);

        return now()->addMinutes($delayMinutes)->toDateTimeString();
    }

    /**
     * Log webhook attempt to webhook_logs table
     *
     * @param object $webhook
     * @param array $result
     * @param bool $success
     * @param int $retryAttempt
     */
    private function logWebhook(object $webhook, array $result, bool $success, int $retryAttempt): void
    {
        try {
            // Generate checksum for deduplication
            $checksum = $this->generateChecksum($webhook);

            DB::table('webhook_logs')->insert([
                'webhook_id' => $webhook->webhook_id,
                'webhook_queue_id' => $webhook->id,
                'event_key' => $webhook->event_key,
                'target_url' => $webhook->target_url,
                'http_method' => $webhook->http_method,
                'payload' => $webhook->payload,
                'headers' => $webhook->headers,
                'response_status' => $result['status_code'],
                'response_body' => $result['body'],
                'response_headers' => null, // TODO: Capture response headers if needed
                'duration_ms' => $result['duration_ms'],
                'success' => $success,
                'error_message' => $result['error'],
                'retry_attempt' => $retryAttempt,
                'checksum' => $checksum,
                'created' => now(),
                'created_user_id' => $webhook->created_user_id ?? null,
            ]);

        } catch (\Throwable $e) {
            Log::error("[ProcessWebhookQueue] Failed to log webhook attempt: " . $e->getMessage());
        }
    }

    /**
     * Generate SHA256 checksum for deduplication
     *
     * @param object $webhook
     * @return string
     */
    private function generateChecksum(object $webhook): string
    {
        $data = [
            'event_key' => $webhook->event_key,
            'target_url' => $webhook->target_url,
            'payload' => $webhook->payload,
        ];

        return hash('sha256', json_encode($data));
    }
}
