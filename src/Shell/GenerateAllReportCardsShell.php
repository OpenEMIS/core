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

            $recordToProcess = $this->ReportCardProcesses->find()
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

            // echo '<pre>';
            // print_r($recordToProcess ); die;

            if (!empty($recordToProcess)) {
                $this->out('Generating report card for Student ' . $recordToProcess['student_id'] . ' (' . FrozenTime::now() . ')');
                try {
                    $todayDate = FrozenTime::now();
                    $todayDate = FrozenTime::parse('now');
                    $_now = $todayDate->i18nFormat('yyyy-MM-dd HH:mm:ss');
                    $this->ReportCardProcesses->updateAll(['status' => $this->ReportCardProcesses::RUNNING, 'modified' => $_now], [
                        'report_card_id' => $recordToProcess['report_card_id'],
                        'institution_class_id' => $recordToProcess['institution_class_id'],
                        'student_id' => $recordToProcess['student_id']
                    ]);
                } catch (\Exception $e) {
                    $this->out('Error in update report ' . $recordToProcess['student_id']);
                    $this->out($e->getMessage());
                    unset($e); // POCOR-9965: release it so it can't keep the DB connection open past the disconnect
                }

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
