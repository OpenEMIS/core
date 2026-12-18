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
        if (!empty($this->args[0]) && !empty($this->args[1])) {
            $systemProcessId = $this->SystemProcesses->addProcess('GenerateAllReportCards', getmypid(), $this->args[0], '', $this->args[1]);
            $this->SystemProcesses->updateProcess($systemProcessId, null, $this->SystemProcesses::RUNNING, 0);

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
                // POCOR-9979: claim this row atomically. AutomateReportCardGeneration runs
                // several of these workers in parallel, so another worker can select the same
                // "oldest waiting" row before this worker's UPDATE commits. Adding the status
                // condition here means the UPDATE only succeeds for whichever worker gets there
                // first; the other gets 0 affected rows and must NOT generate for this student --
                // without this check, both workers used to proceed and each insert their own GPA
                // row for the same student/term, producing the duplicate-GPA bug.
                $claimed = 0;
                $claimFailed = false;
                try {
                    $todayDate = FrozenTime::now();
                    $todayDate = FrozenTime::parse('now');
                    $_now = $todayDate->i18nFormat('yyyy-MM-dd HH:mm:ss');
                    $claimed = $this->ReportCardProcesses->updateAll(['status' => $this->ReportCardProcesses::RUNNING, 'modified' => $_now], [
                        'report_card_id' => $recordToProcess['report_card_id'],
                        'institution_class_id' => $recordToProcess['institution_class_id'],
                        'student_id' => $recordToProcess['student_id'],
                        'status' => $this->ReportCardProcesses::NEW_PROCESS
                    ]);
                } catch (\Exception $e) {
                    // POCOR-9979: distinct from the "lost the race" skip below -- $claimed stays 0
                    // here too, but the real cause is this exception, not another worker winning
                    // the claim. Without this flag the skip message below would misreport why.
                    $claimFailed = true;
                    $this->out('Error in update report ' . $recordToProcess['student_id']);
                    $this->out($e->getMessage());
                    unset($e); // POCOR-9965: release it so it can't keep the DB connection open past the disconnect
                }

                if ($claimed > 0) {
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
                    // POCOR-9965: a failed render does not delete its temp logo; remove it here.
                    if (isset($excelParams['temp_logo']) && is_file($excelParams['temp_logo'])) {
                        @unlink($excelParams['temp_logo']);
                    }

                    $this->out('End generating report card for Student Two ' . $recordToProcess['student_id'] . ' (' . FrozenTime::now() . ')');
                } elseif ($claimFailed) {
                    $this->out('Skipped Student ' . $recordToProcess['student_id'] . ' - claim failed due to an error, see above (' . FrozenTime::now() . ')');
                } else {
                    // POCOR-9979: another worker already claimed this student between our SELECT
                    // and our UPDATE -- skip it without generating again.
                    $this->out('Skipped Student ' . $recordToProcess['student_id'] . ' - already claimed by another worker (' . FrozenTime::now() . ')');
                }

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
