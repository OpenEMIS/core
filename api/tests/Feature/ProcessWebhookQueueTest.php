<?php

namespace Tests\Feature;

use App\Console\Commands\ProcessWebhookQueue;
use App\Services\WebhookSender;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * POCOR-9930: webhook queue processor must send each delivery attempt once, even when several
 * processors run at the same time.
 *
 * No real HTTP call is made: WebhookSender is replaced by a fake that records each send.
 * Every test runs inside a transaction that is rolled back.
 *
 * Requires MySQL (GET_LOCK, LEAST); skipped on any other driver. Run it against a dedicated
 * local test database, never a shared dev/RDS database: test_skipped_run_exit_code takes the
 * same processor lock the live scheduler uses for that database. For example:
 *   DB_DATABASE=openemis_test php vendor/bin/phpunit --group mysql
 * (if bootstrap/cache/config.php exists, run "php artisan config:clear" first, or the
 * cached DB settings are used instead of DB_DATABASE)
 *
 * @group mysql
 */
class ProcessWebhookQueueTest extends TestCase
{
    use DatabaseTransactions;

    /** @var object fake sender, see fakeSender() */
    private $sender;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('POCOR-9930: needs MySQL (GET_LOCK, LEAST).');
        }
        $this->sender = $this->fakeSender();
        $this->app->instance(WebhookSender::class, $this->sender);
    }

    /**
     * Two processors read the same pending row; both try to claim and send it.
     * The second claim is made while the first send is still in flight (row is PROCESSING),
     * which is the real race: it must be refused, so the endpoint receives the job once.
     */
    public function test_second_claim_on_the_same_row_is_skipped(): void
    {
        $id = $this->queueJob();
        $rowSeenByBoth = DB::table('webhook_queue')->where('id', $id)->first();

        $command = $this->app->make(ProcessWebhookQueue::class);

        $secondClaim = null;
        $statusDuringSecondClaim = null;
        $this->sender->duringSend = function () use ($command, $rowSeenByBoth, $id, &$secondClaim, &$statusDuringSecondClaim) {
            $this->sender->duringSend = null; // run once
            $statusDuringSecondClaim = (int) $this->row($id)->status;
            // The other processor claims a few seconds later. Without this both claims write the
            // same values in the same second, and MySQL reports 0 changed rows whether or not the
            // claim is guarded, so the test could not catch a missing guard.
            Carbon::setTestNow(now()->addSeconds(5));
            $secondClaim = $this->callPrivate($command, 'processSingleWebhook', [$rowSeenByBoth, 3]);
        };

        try {
            $this->assertTrue($this->callPrivate($command, 'processSingleWebhook', [$rowSeenByBoth, 3]));
        } finally {
            Carbon::setTestNow();
        }

        $this->assertSame(ProcessWebhookQueue::STATUS_PROCESSING, $statusDuringSecondClaim, 'Second claim must race against an in-flight claim');
        $this->assertFalse($secondClaim, 'A PROCESSING claim must block a second claim');
        $this->assertSame([$id], $this->sender->sentIds, 'The job must be sent exactly once');
        $this->assertSame(ProcessWebhookQueue::STATUS_SENT, (int) $this->row($id)->status);
        $this->assertSame(1, DB::table('webhook_logs')->where('webhook_queue_id', $id)->count());
    }

    /**
     * A claim left in PROCESSING by a process that died mid-send is returned to the retry
     * flow after STALE_CLAIM_MINUTES, counted as a failed attempt and logged.
     * A recent claim (a send still in progress) is left alone.
     */
    public function test_stale_claim_is_recovered_and_logged(): void
    {
        $now = now();
        $stale = $this->queueJob([
            'status' => ProcessWebhookQueue::STATUS_PROCESSING,
            'modified' => $now->copy()->subMinutes(ProcessWebhookQueue::STALE_CLAIM_MINUTES + 5),
        ]);
        $inProgress = $this->queueJob([
            'status' => ProcessWebhookQueue::STATUS_PROCESSING,
            'modified' => $now->copy()->subMinutes(2),
        ]);

        $command = $this->app->make(ProcessWebhookQueue::class);
        $this->callPrivate($command, 'recoverStaleClaims', [$now]);

        $row = $this->row($stale);
        $this->assertSame(ProcessWebhookQueue::STATUS_PENDING, (int) $row->status);
        $this->assertSame(1, (int) $row->retry_count);
        $this->assertNotNull($row->next_retry_at);
        $this->assertSame('Processing was interrupted before a result was recorded', $row->last_error);

        $log = DB::table('webhook_logs')->where('webhook_queue_id', $stale)->get();
        $this->assertCount(1, $log);
        $this->assertSame(0, (int) $log[0]->success);
        $this->assertSame(1, (int) $log[0]->retry_attempt);

        $this->assertSame(ProcessWebhookQueue::STATUS_PROCESSING, (int) $this->row($inProgress)->status);
        $this->assertSame(0, (int) $this->row($inProgress)->retry_count);
        $this->assertSame(0, DB::table('webhook_logs')->where('webhook_queue_id', $inProgress)->count());
        $this->assertSame([], $this->sender->sentIds, 'Recovery itself never sends');
    }

    /**
     * If a claim is recovered as stale while its original send is still running, the late
     * result of that send must not overwrite the recovered row.
     */
    public function test_late_result_does_not_overwrite_a_recovered_claim(): void
    {
        $id = $this->queueJob();
        $row = DB::table('webhook_queue')->where('id', $id)->first();

        // While the send is "in flight", another run recovers the claim
        $this->sender->duringSend = function () use ($id) {
            DB::table('webhook_queue')->where('id', $id)->update([
                'status' => ProcessWebhookQueue::STATUS_PENDING,
                'retry_count' => 1,
            ]);
        };

        $command = $this->app->make(ProcessWebhookQueue::class);
        $this->callPrivate($command, 'processSingleWebhook', [$row, 3]);

        $after = $this->row($id);
        $this->assertSame(ProcessWebhookQueue::STATUS_PENDING, (int) $after->status);
        $this->assertSame(1, (int) $after->retry_count);
        $this->assertNull($after->sent_at);
    }

    /**
     * When another processor holds the lock the run is skipped. With --report-skip (used by the
     * CakePHP Process Queue button) it exits with EXIT_ALREADY_RUNNING; without it (scheduler) 0.
     */
    public function test_skipped_run_exit_code(): void
    {
        // The CakePHP button (Alert\Controller\WebhookController) hard-codes this value
        $this->assertSame(3, ProcessWebhookQueue::EXIT_ALREADY_RUNNING);

        $id = $this->queueJob();
        $lockName = 'webhooks_process_' . md5((string) DB::connection()->getDatabaseName());

        config(['database.connections.pocor9930_other' => config('database.connections.' . DB::getDefaultConnection())]);
        $other = DB::connection('pocor9930_other');
        $this->assertSame(1, (int) $other->selectOne('SELECT GET_LOCK(?, 0) AS l', [$lockName])->l);

        try {
            $this->artisan('webhooks:process', ['--once' => true, '--report-skip' => true])
                ->expectsOutput(ProcessWebhookQueue::ALREADY_RUNNING_MESSAGE)
                ->assertExitCode(ProcessWebhookQueue::EXIT_ALREADY_RUNNING);

            $this->artisan('webhooks:process', ['--once' => true])
                ->expectsOutput(ProcessWebhookQueue::ALREADY_RUNNING_MESSAGE)
                ->assertExitCode(0);
        } finally {
            $other->selectOne('SELECT RELEASE_LOCK(?) AS r', [$lockName]);
            DB::purge('pocor9930_other');
        }

        $this->assertSame([], $this->sender->sentIds, 'A skipped run must not send anything');
        $this->assertSame(ProcessWebhookQueue::STATUS_PENDING, (int) $this->row($id)->status);
    }

    // ─────────────────────────────────────────────────

    private function queueJob(array $overrides = []): int
    {
        return (int) DB::table('webhook_queue')->insertGetId(array_merge([
            'webhook_id' => null,
            'event_key' => 'pocor9930_test',
            'target_url' => 'https://example.invalid/pocor9930',
            'http_method' => 'POST',
            'payload' => '{"test":"POCOR-9930"}',
            'status' => ProcessWebhookQueue::STATUS_PENDING,
            'retry_count' => 0,
            'max_retries' => 3,
            'available_at' => now()->subMinute(),
            'next_retry_at' => null,
            'created' => now()->subMinute(),
        ], $overrides));
    }

    private function row(int $id): object
    {
        return DB::table('webhook_queue')->where('id', $id)->first();
    }

    private function callPrivate(object $object, string $method, array $args)
    {
        $ref = new \ReflectionMethod($object, $method);
        $ref->setAccessible(true);
        return $ref->invokeArgs($object, $args);
    }

    private function fakeSender(): object
    {
        return new class extends WebhookSender {
            public array $sentIds = [];
            /** @var callable|null */
            public $duringSend = null;

            public function __construct()
            {
            }

            public function send(array $webhookData): array
            {
                $this->sentIds[] = (int) $webhookData['id'];
                if ($this->duringSend) {
                    ($this->duringSend)();
                }
                return ['success' => true, 'status_code' => 200, 'body' => 'ok', 'duration_ms' => 1, 'error' => null];
            }
        };
    }
}
