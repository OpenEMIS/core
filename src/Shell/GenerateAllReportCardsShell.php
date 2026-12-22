<?php

namespace App\Shell;

use ArrayObject;
use Exception;
use Cake\ORM\TableRegistry;
use Cake\ORM\Entity;
use Cake\I18n\Time;
use Cake\I18n\Date;
use DateTime;
use Cake\Console\Shell;
use Cake\I18n\FrozenTime;
use Cake\Datasource\ConnectionManager;

class GenerateAllReportCardsShell extends Shell
{
    private $sleepTime = 5;

    // POCOR-9966: safety cap on claim attempts. Each lost attempt means another worker took a row, so the queue gets
    // shorter every time and retrying ends; the cap only stops an endless loop should something unexpected happen.
    private const CLAIM_ATTEMPTS = 100;

    // POCOR-9966: the 'modified' stamp this worker wrote when it took its row (see claimNextRecord / settleUnfinished)
    private ?string $claimedAt = null;

    public function initialize(): void
    {
        parent::initialize();
        $this->ReportCards = $this->fetchTable('CustomExcel.ReportCards');
        $this->ReportCardProcesses = $this->fetchTable('ReportCard.ReportCardProcesses');
        $this->SystemProcesses = $this->fetchTable('SystemProcesses');
    }

    public function main()
    {
        //POCOR-7067 Starts
        $ConfigItems = TableRegistry::getTableLocator()->get('Configuration.ConfigItems');
        $timeZone = $ConfigItems->value("time_zone");
        date_default_timezone_set($timeZone);//POCOR-7067 Ends
        // POCOR-9965: a new worker that would exceed the per-server limit stops here, before taking a student.
        if (!empty($this->args[0]) && !empty($this->args[1]) && !$this->workerLimitReached()) {
            $systemProcessId = $this->SystemProcesses->addProcess('GenerateAllReportCards', getmypid(), $this->args[0], '', $this->args[1]);
            $this->SystemProcesses->updateProcess($systemProcessId, null, $this->SystemProcesses::RUNNING, 0);
            $this->markStaleRunningAsError();

            $recordToProcess = $this->claimNextRecord();

            if (!empty($recordToProcess)) {
                $this->out('Generating report card for Student ' . $recordToProcess['student_id'] . ' (' . FrozenTime::now() . ')');

                $excelParams = new ArrayObject([]);
                $excelParams['className'] = 'CustomExcel.ReportCards';
                $excelParams['requestQuery'] = $recordToProcess;

                try {
                    $this->ReportCards->renderExcelTemplate($excelParams);
                } catch (\Throwable $e) { // POCOR-9965: also catch PHP Errors (e.g. TypeError) so the chain continues
                    $this->out('Error generating Report Card for Student One ' . $recordToProcess['student_id']);
                    $this->out(get_class($e) . ': ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
                    // Release it: its stack trace can hold DB objects, which would stop the disconnect before spawning from closing the socket.
                    unset($e);
                }
                $this->settleUnfinished($recordToProcess);
                // POCOR-9965: a failed render does not delete its temp logo; remove it here.
                if (isset($excelParams['temp_logo']) && is_file($excelParams['temp_logo'])) {
                    @unlink($excelParams['temp_logo']);
                }

                $this->out('End generating report card for Student Two ' . $recordToProcess['student_id'] . ' (' . FrozenTime::now() . ')');
                $this->SystemProcesses->updateProcess($systemProcessId, FrozenTime::now(), $this->SystemProcesses::COMPLETED);
                $this->recursiveCallToMyself($this->args);
            } else {
                $this->SystemProcesses->updateProcess($systemProcessId, FrozenTime::now(), $this->SystemProcesses::COMPLETED);
            }
        }
        try {
            $pid = getmypid();
            if (function_exists('posix_kill')) {
                posix_kill($pid, 9);
            } else {
                exec("kill -15 $pid"); // Works on Unix-like systems
            }
        } catch (\Exception $exception) {
            $this->out($exception->getMessage());
        }
    }

    /**
     * POCOR-9966: take the oldest waiting student and mark it RUNNING for this worker.
     * Reading the row and marking it are two statements, so two workers starting together could both read the same
     * NEW row and both generate that student. The UPDATE therefore changes the row only while it is still NEW (InnoDB
     * locks the row and checks the status again), and 0 rows changed means another worker took it first: the next
     * waiting row is tried, until one is claimed or none is left. A database error while marking ends this worker without generating, as it cannot know
     * whether the row is its own; the Automate job or the next Generate click starts a new worker.
     *
     * @return array|null The claimed queue row, or null when nothing is left to claim.
     */
    private function claimNextRecord(): ?array
    {
        for ($attempt = 1; $attempt <= self::CLAIM_ATTEMPTS; $attempt++) {
            $record = $this->ReportCardProcesses->find()
                ->select([
                    $this->ReportCardProcesses->aliasField('report_card_id'),
                    $this->ReportCardProcesses->aliasField('institution_class_id'),
                    $this->ReportCardProcesses->aliasField('student_id'),
                    $this->ReportCardProcesses->aliasField('institution_id'),
                    $this->ReportCardProcesses->aliasField('education_grade_id'),
                    $this->ReportCardProcesses->aliasField('academic_period_id')
                ])
                ->where([
                    $this->ReportCardProcesses->aliasField('status') => $this->ReportCardProcesses::NEW_PROCESS
                ])
                ->order([
                    $this->ReportCardProcesses->aliasField('created'),
                    $this->ReportCardProcesses->aliasField('student_id')
                ])
                ->enableHydration(false)
                ->first();
            if (empty($record)) {
                return null;
            }
            try {
                $_now = FrozenTime::parse('now')->i18nFormat('yyyy-MM-dd HH:mm:ss');
                // POCOR-9979: the status = NEW condition makes the claim atomic. Workers run in parallel, so another
                // worker can select the same row first; only one UPDATE succeeds, and the loser never generates this
                // student (two workers generating the same student created duplicate GPA rows).
                $claimed =$this->ReportCardProcesses->updateAll(['status' => $this->ReportCardProcesses::RUNNING, 'modified' => $_now], [
                    'report_card_id' => $record['report_card_id'],
                    'institution_class_id' => $record['institution_class_id'],
                    'student_id' => $record['student_id'],
                    'status' => $this->ReportCardProcesses::NEW_PROCESS,
                ]);
            } catch (\Exception $e) {
                $this->out('Error in update report ' . $record['student_id']);
                $this->out($e->getMessage());
                unset($e); // POCOR-9965: release it so it can't keep the DB connection open past the disconnect
                return null;
            }
            if ($claimed > 0) {
                $this->claimedAt = $_now;
                return $record;
            }
            $this->out('Student ' . $record['student_id'] . ' was taken by another worker; trying the next one');
        }
        return null;
    }

    /**
     * POCOR-9966: if the render did not finish this student's report card (an error, or a render that returned
     * without saving), mark it Error now, or queue it again if Generate was clicked while it ran, instead of leaving
     * it "In progress" for 40 minutes. A finished row is not touched (ReportCardProcessesTable::settleUnfinished).
     */
    private function settleUnfinished(array $record): void
    {
        if ($this->claimedAt === null) {
            return;
        }
        try {
            $result = $this->ReportCardProcesses->settleUnfinished($record, $this->claimedAt);
            if ($result === \ReportCard\Model\StaleRunningReportCards::RESULT_ERROR) {
                $this->out('Report card for Student ' . $record['student_id'] . ' was not generated: marked as error');
            } elseif ($result === \ReportCard\Model\StaleRunningReportCards::RESULT_QUEUED_AGAIN) {
                $this->out('Report card for Student ' . $record['student_id'] . ' was not generated: queued again (requested again while it ran)');
            }
        } catch (\Throwable $e) {
            $this->out('Could not settle report card for Student ' . $record['student_id'] . ': ' . $e->getMessage());
            unset($e); // release it so it can't keep the DB connection open past the disconnect
        }
    }

    /**
     * POCOR-9965/POCOR-9966: report cards whose worker is gone (RUNNING, last updated more than
     * ReportCardProcessesTable::STALE_RUNNING_MINUTES ago) are marked as errors, so Generate can queue them again.
     * Same rule as the Report Cards status and Processes pages.
     */
    private function markStaleRunningAsError(): void
    {
        try {
            $marked = $this->ReportCardProcesses->markStaleRunningAsError();
            if ($marked > 0) {
                $this->out('Marked ' . $marked . ' report cards stuck in progress for over '
                    . $this->ReportCardProcesses::STALE_RUNNING_MINUTES . ' minutes as errors');
            }
        } catch (\Throwable $e) {
            $this->out('Could not mark stuck report cards as errors: ' . $e->getMessage());
            unset($e); // release it so it can't keep the DB connection open past the disconnect
        }
    }

    /**
     * POCOR-9965: limit the report card workers of this site on this server.
     * A Generate click starts a new worker chain whenever it counts 3 or fewer running worker records, and a chain is
     * not counted for a moment at each hand-over, so frequent clicks keep adding chains. A new worker therefore counts
     * the workers of this site on this server that started before it; if that already reaches the limit it stops
     * (its chain ends). The oldest workers always continue, so the count settles at the limit and never drops to 0.
     * Limit: ReportCardProcessesTable::maxWorkers() ('ReportCards.maxWorkersPerServer', default 3), the same limit
     * Generate and the Automate shell use. Needs Linux /proc; elsewhere nothing changes.
     */
    private function workerLimitReached(): bool
    {
        $limit = \ReportCard\Model\Table\ReportCardProcessesTable::maxWorkers();
        if (!is_readable('/proc/self/stat')) {
            return false;
        }
        $older = $this->countOlderWorkers();
        if ($older >= $limit) {
            sleep(2); // at a hand-over the previous worker of this chain may still be exiting: count again
            $older = $this->countOlderWorkers();
        }
        if ($older >= $limit) {
            $this->out('Not starting: ' . $older . ' older report card workers already running on this server (limit ' . $limit . ')');
            return true;
        }
        return false;
    }

    private function countOlderWorkers(): int
    {
        $script = realpath(ROOT . DS . 'bin' . DS . 'cake.php'); // bin/cake starts workers with this resolved path
        $myPid = getmypid();
        $myStart = $this->processStartTicks($myPid);
        if ($script === false || $myStart === null) {
            return 0;
        }
        $older = 0;
        foreach (glob('/proc/[0-9]*', GLOB_ONLYDIR) ?: [] as $dir) {
            $pid = (int)basename($dir);
            if ($pid === $myPid) {
                continue;
            }
            $argv = explode("\0", (string)@file_get_contents($dir . '/cmdline'));
            if (($argv[1] ?? '') !== $script || ($argv[2] ?? '') !== 'GenerateAllReportCards') {
                continue;
            }
            $start = $this->processStartTicks($pid);
            if ($start !== null && ($start < $myStart || ($start === $myStart && $pid < $myPid))) {
                $older++;
            }
        }
        return $older;
    }

    private function processStartTicks(int $pid): ?int
    {
        $stat = @file_get_contents('/proc/' . $pid . '/stat');
        $end = $stat === false ? false : strrpos($stat, ')');
        if ($end === false) {
            return null;
        }
        $fields = explode(' ', substr($stat, $end + 2)); // fields from no. 3 (state) on; no. 22 is the start time
        return isset($fields[19]) ? (int)$fields[19] : null;
    }

    private function recursiveCallToMyself($args)
    {
        // POCOR-9965: close this worker's database connection before starting the next worker.
        // The child inherits the open socket and this process ends with kill -9 (no clean close),
        // so without this every student processed left one idle connection open on MySQL.
        try {
            ConnectionManager::get('default')->getDriver()->disconnect();
        } catch (\Exception $ex) {
            $this->out('error : ' . __METHOD__ . ' could not disconnect before spawning : ' . $ex->getMessage());
        }
        $cmd = ROOT . DS . 'bin' . DS . 'cake GenerateAllReportCards ' . escapeshellarg($args[0]) . ' ' . escapeshellarg($args[1]);
        $logs = ROOT . DS . 'logs' . DS . 'GenerateAllReportCards.log & echo $!';
        // POCOR-9965: start the next worker without this worker's open files and sockets.
        // Without this every worker inherits (and keeps open) the DB connections of all workers before it,
        // so idle MySQL connections grow by one per student. Only stdin/stdout/stderr are kept.
        $closeInheritedFds = 'for f in /proc/$$/fd/*; do n=${f##*/}; case $n in *[!0-9]*|0|1|2) ;; *) eval "exec $n>&-" 2>/dev/null ;; esac; done; ';
        if (is_executable('/bin/bash')) {
            $shellCmd = '/bin/bash -c ' . escapeshellarg($closeInheritedFds . 'exec ' . $cmd) . ' >> ' . $logs;
        } else {
            $this->out('warning: /bin/bash not found, starting next worker without closing inherited file descriptors');
            $shellCmd = $cmd . ' >> ' . $logs; // no bash: start it as before
        }
        try {
            $pid = exec($shellCmd);
        } catch (\Exception $ex) {
            $this->out('error : ' . __METHOD__ . ' exception when recursiveCallToMyself : ' . $ex);
        }
    }
}
