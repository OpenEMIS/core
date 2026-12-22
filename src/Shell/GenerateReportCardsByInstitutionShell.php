<?php
namespace App\Shell;

use ArrayObject;
use Exception;
use Cake\ORM\TableRegistry;
use Cake\ORM\Entity;
use Cake\I18n\Time;
use Cake\Console\Shell;

class GenerateReportCardsByInstitutionShell extends Shell
{
    CONST SLEEP_TIME = 10;
    CONST ACADEMIC_PERIOD_ID = 18;

    public function initialize(): void
    {
        parent::initialize();
        $this->ReportCards = $this->fetchTable('CustomExcel.ReportCards');
        $this->ReportCardProcesses = $this->fetchTable('ReportCard.ReportCardProcesses');
        $this->ReportCardStatuses = $this->fetchTable('Institution.ReportCardStatuses');
        $this->SystemProcesses = $this->fetchTable('SystemProcesses');
    }

    public function main()
    {

        $recordToProcesses = $this->ReportCardProcesses->find()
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
                    ->disableHydration() // POCOR-8533
                    ->limit(2);  // for 2 institutions

            if (!empty($recordToProcesses)) {
                foreach ($recordToProcesses as $key => $recordToProcess) {

                        $this->out('Generating report card for Student ' . $recordToProcess['student_id'] . ' (' . Time::now() . ')');
                        $institutionId = $recordToProcess['institution_id'];
                        if (!empty($institutionId)) {
                            $this->generateCardById($institutionId);
                             $this->out('Generated all report card for institutions ' . $institutionId . ' (' . Time::now() . ')');
                             sleep(self::SLEEP_TIME);
                        } else {
                            $this->out('Cannot generating report card for institutions ' . $institutionId . ' (' . Time::now() . ')');
                        }

            }
            }
    }

    private function generateCardById($institutionId = NULL)
    {
        if ($institutionId != NULL) {
            $pid = getmypid();
            $institutionId = !empty($institutionId) ? $institutionId : 0;

            $this->out('Initialize Generate All Report Cards ('.Time::now().')');

            $exit = false;
            while (!$exit) {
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
                        $this->ReportCardProcesses->aliasField('status') => $this->ReportCardProcesses::NEW_PROCESS,
                        $this->ReportCardProcesses->aliasField('institution_id') => $institutionId
                    ])
                    ->order([
                        $this->ReportCardProcesses->aliasField('created'),
                        $this->ReportCardProcesses->aliasField('student_id')
                    ])
                    ->disableHydration() // POCOR-8533
                    ->first();

                if (!empty($recordToProcess)) {
                    $this->out('Generating report card for Student '.$recordToProcess['student_id'].' ('. Time::now() .')');
                    // POCOR-9966: stamp 'modified' when claiming, like GenerateAllReportCards, so the stale-RUNNING check
                    // (ReportCardProcessesTable::markStaleRunningAsError) measures how long this worker has had the row
                    // POCOR-9966: claim the row only while it is still NEW; 0 rows changed means another worker took it
                    // first (see GenerateAllReportCardsShell::claimNextRecord), so look for the next one
                    $claimedAt = Time::now()->i18nFormat('yyyy-MM-dd HH:mm:ss');
                    $claimed = $this->ReportCardProcesses->updateAll(['status' => $this->ReportCardProcesses::RUNNING, 'modified' => $claimedAt], [
                        'report_card_id' => $recordToProcess['report_card_id'],
                        'institution_class_id' => $recordToProcess['institution_class_id'],
                        'student_id' => $recordToProcess['student_id'],
                        'status' => $this->ReportCardProcesses::NEW_PROCESS,
                    ]);
                    if ($claimed === 0) {
                        $this->out('Student ' . $recordToProcess['student_id'] . ' was taken by another worker; trying the next one');
                        continue;
                    }

                    $excelParams = new ArrayObject([]);
                    $excelParams['className'] = 'CustomExcel.ReportCards';
                    $excelParams['requestQuery'] = $recordToProcess;

                    try {
                        $this->ReportCards->renderExcelTemplate($excelParams);
                    } catch (\Exception $e) {
                        $this->out('Error generating Report Card for Student ' . $recordToProcess['student_id']);
                        $this->out($e->getMessage());
                    }
                    // POCOR-9966: not generated (error, or returned without saving): Error now, or queued again if
                    // Generate was clicked while it ran, instead of "In progress" for 40 minutes
                    try {
                        $this->ReportCardProcesses->settleUnfinished($recordToProcess, $claimedAt);
                    } catch (\Throwable $e) {
                        $this->out('Could not settle report card for Student ' . $recordToProcess['student_id'] . ': ' . $e->getMessage());
                    }

                    $this->out('End generating report card for Student '.$recordToProcess['student_id'].' ('. Time::now() .')');
                } else {
                    $exit = true;
                }
            }

            $this->out('End Generate All Report Cards ('.Time::now().')');
        }
    }
}
