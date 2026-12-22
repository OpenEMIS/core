<?php

namespace CustomExcel\Model\Table;

use ArrayObject;
use Cake\ORM\TableRegistry;
use Cake\Event\EventInterface;
use Cake\Datasource\ResultSetInterface;
use Cake\Utility\Inflector;
use Cake\Log\Log;
use Cake\Utility\Security;
use App\Model\Table\AppTable;
use Cake\I18n\FrozenTime;//POCOR-7319
use Cake\Http\Session;
use Cake\Datasource\ConnectionManager;
use Cake\ORM\Table; // POCOR-9162
use Institution\Model\Table\ReportCardGpaTable; // POCOR-9162
use Institution\Model\Table\ReportCardCumulativeGpaTable;
use Cake\ORM\Entity; // POCOR-9143

// POCOR-9162

class ReportCardsTable extends AppTable
{
    private $fileType = 'xlsx';

    //private $fileType = 'pdf';

    public function initialize(array $config): void
    {
        $this->setTable('institution_class_students');
        parent::initialize($config);

        $this->belongsTo('Users', ['className' => 'User.Users', 'foreignKey' => 'student_id']);
        $this->belongsTo('InstitutionClasses', ['className' => 'Institution.InstitutionClasses']);
        $this->belongsTo('EducationGrades', ['className' => 'Education.EducationGrades']);
        $this->belongsTo('StudentStatuses', ['className' => 'Student.StudentStatuses']);
        $this->belongsTo('Institutions', ['className' => 'Institution.Institutions']);
        $this->belongsTo('AcademicPeriods', ['className' => 'AcademicPeriod.AcademicPeriods']);
        $this->belongsTo('NextInstitutionClasses', ['className' => 'Institution.InstitutionClasses', 'foreignKey' => 'next_institution_class_id']);

        $this->addBehavior('CustomExcel.ExcelReport', [
            'templateTable' => 'ReportCard.ReportCards',
            'templateTableKey' => 'report_card_id',
            'format' => $this->fileType,
            'download' => false,
            'wrapText' => true,
            'lockSheets' => true,
            'preCalculateFormulas' => false, // POCOR-9965: see ExcelReportBehavior::saveFile()
            'indexedMatchLookup' => true, // POCOR-9965: see ExcelReportBehavior::extractCandidates()
            'cacheFormulaValues' => true, // POCOR-9966: see FormulaValueCache
            'variables' => [
                'ReportCards',
                'InstitutionStudentsReportCards',
                'FirstGuardian',
                'Extracurriculars',
                'Awards',
                'Admissions',
                'InstitutionStudentsReportCardsComments',
                'Institutions',
                'Principal',
                'DeputyPrincipal',
                'InstitutionClasses',
                'StudentBehaviours',
                'InstitutionStudentAbsences',
                'ReportCardSchoolDays', //POCOR-9885
                'StudentAbsencesByPeriod', //POCOR-9885
                'StudentAbsencesBySubject', //POCOR-9885
                'CompetencyTemplates',
                'CompetencyPeriods',
                'CompetencyItems',
                'CompetencyCriterias',
                'StudentCompetencyPeriodComments',
                'StudentCompetencyItemComments',
                'CompetencyCriteriasWithResults',
                'StudentCompetencyResults',
                'Assessments',
                'AssessmentPeriods',
                'AssessmentItems',
                'AssessmentItemsStudentSubjects',
                'AssessmentItemsWithResults',
                'AssessmentItemResults',
                'OutcomeTemplates',
                'OutcomePeriods',
                'OutcomeSubjects',
                'StudentOutcomeSubjectComments',
                'InstitutionSubjectStudentsWithName', // POCOR-9252
                'InstitutionSubjectStudents', // POCOR-9252
                'OutcomeCriterias',
                'StudentOutcomeResults',
                'GroupAssessmentPeriods',
                'GroupAssessmentItemResults',
                'AssessmentTermResults',
                'NextClassSubjects',
                'StudentNextYearClass',
                'StudentIdentities',
                'SubjectTeacher',
                'AttendanceAge',
                'CompetencyPeriodsByTemplate',
                'InstitutionStudentsReportCardGpa',//POCOR-8222
                'InstitutionStudentGradeGpa',//POCOR-8222
                'ClassAndLevelRanking',//POCOR-9232
                'InstitutionExtracurriculars', //POCOR-9934
                'ClassAverageBySubject'//POCOR-9902
            ]
        ]);
    }

    public function implementedEvents(): array
    {
        $events = parent::implementedEvents();
        $events['ExcelTemplates.Model.onExcelTemplateBeforeGenerate'] = 'onExcelTemplateBeforeGenerate';
        $events['ExcelTemplates.Model.onExcelTemplateAfterGenerate'] = 'onExcelTemplateAfterGenerate';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseReportCards'] = 'onExcelTemplateInitialiseReportCards';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseInstitutionStudentsReportCards'] = 'onExcelTemplateInitialiseInstitutionStudentsReportCards';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseFirstGuardian'] = 'onExcelTemplateInitialiseFirstGuardian';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseExtracurriculars'] = 'onExcelTemplateInitialiseExtracurriculars';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseAwards'] = 'onExcelTemplateInitialiseAwards';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseAdmissions'] = 'onExcelTemplateInitialiseAdmissions';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseInstitutionStudentsReportCardsComments'] = 'onExcelTemplateInitialiseInstitutionStudentsReportCardsComments';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseInstitutions'] = 'onExcelTemplateInitialiseInstitutions';
        $events['ExcelTemplates.Model.onExcelTemplateInitialisePrincipal'] = 'onExcelTemplateInitialisePrincipal';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseDeputyPrincipal'] = 'onExcelTemplateInitialiseDeputyPrincipal';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseInstitutionClasses'] = 'onExcelTemplateInitialiseInstitutionClasses';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseStudentBehaviours'] = 'onExcelTemplateInitialiseStudentBehaviours';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseInstitutionStudentAbsences'] = 'onExcelTemplateInitialiseInstitutionStudentAbsences';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseReportCardSchoolDays'] = 'onExcelTemplateInitialiseReportCardSchoolDays'; //POCOR-9885
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseStudentAbsencesByPeriod'] = 'onExcelTemplateInitialiseStudentAbsencesByPeriod'; //POCOR-9885
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseStudentAbsencesBySubject'] = 'onExcelTemplateInitialiseStudentAbsencesBySubject'; //POCOR-9885
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseCompetencyTemplates'] = 'onExcelTemplateInitialiseCompetencyTemplates';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseCompetencyPeriods'] = 'onExcelTemplateInitialiseCompetencyPeriods';

        $events['ExcelTemplates.Model.onExcelTemplateInitialiseAttendanceAge'] = 'onExcelTemplateInitialiseAttendanceAge';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseCompetencyPeriodsByTemplate'] = 'onExcelTemplateInitialiseCompetencyPeriodsByTemplate';

        $events['ExcelTemplates.Model.onExcelTemplateInitialiseCompetencyItems'] = 'onExcelTemplateInitialiseCompetencyItems';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseCompetencyCriterias'] = 'onExcelTemplateInitialiseCompetencyCriterias';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseStudentCompetencyPeriodComments'] = 'onExcelTemplateInitialiseStudentCompetencyPeriodComments';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseStudentCompetencyItemComments'] = 'onExcelTemplateInitialiseStudentCompetencyItemComments';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseCompetencyCriteriasWithResults'] = 'onExcelTemplateInitialiseCompetencyCriteriasWithResults';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseStudentCompetencyResults'] = 'onExcelTemplateInitialiseStudentCompetencyResults';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseAssessments'] = 'onExcelTemplateInitialiseAssessments';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseAssessmentPeriods'] = 'onExcelTemplateInitialiseAssessmentPeriods';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseAssessmentItems'] = 'onExcelTemplateInitialiseAssessmentItems';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseAssessmentItemsStudentSubjects'] = 'onExcelTemplateInitialiseAssessmentItemsStudentSubjects';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseAssessmentItemsWithResults'] = 'onExcelTemplateInitialiseAssessmentItemsWithResults';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseAssessmentItemResults'] = 'onExcelTemplateInitialiseAssessmentItemResults';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseGroupAssessmentItemResults'] = 'onExcelTemplateInitialiseGroupAssessmentItemResults';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseGroupAssessmentPeriods'] = 'onExcelTemplateInitialiseGroupAssessmentPeriods';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseInstitutionSubjectStudents'] = 'onExcelTemplateInitialiseInstitutionSubjectStudents'; // POCOR_9252
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseInstitutionSubjectStudentsWithName'] = 'onExcelTemplateInitialiseInstitutionSubjectStudentsWithName'; // POCOR_9252
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseOutcomeTemplates'] = 'onExcelTemplateInitialiseOutcomeTemplates';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseOutcomePeriods'] = 'onExcelTemplateInitialiseOutcomePeriods';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseOutcomeSubjects'] = 'onExcelTemplateInitialiseOutcomeSubjects';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseStudentOutcomeSubjectComments'] = 'onExcelTemplateInitialiseStudentOutcomeSubjectComments';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseOutcomeCriterias'] = 'onExcelTemplateInitialiseOutcomeCriterias';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseStudentOutcomeResults'] = 'onExcelTemplateInitialiseStudentOutcomeResults';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseAssessmentTermResults'] = 'onExcelTemplateInitialiseAssessmentTermResults';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseNextClassSubjects'] = 'onExcelTemplateInitialiseNextClassSubjects';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseStudentNextYearClass'] = 'onExcelTemplateInitialiseStudentNextYearClass';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseStudentIdentities'] = 'onExcelTemplateInitialiseStudentIdentities';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseSubjectTeacher'] = 'onExcelTemplateInitialiseSubjectTeacher';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseInstitutionStudentsReportCardGpa'] = 'onExcelTemplateInitialiseInstitutionStudentsReportCardGpa'; //POCOR-8222
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseInstitutionStudentGradeGpa'] = 'onExcelTemplateInitialiseInstitutionStudentGradeGpa'; //POCOR-8222
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseClassAndLevelRanking'] = 'onExcelTemplateInitialiseClassAndLevelRanking';//POCOR-9232
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseClassAverageBySubject'] = 'onExcelTemplateInitialiseClassAverageBySubject';//POCOR-9902
        $events['ExcelTemplates.Model.afterRenderExcelTemplate'] = 'afterRenderExcelTemplate';
        $events['ExcelTemplates.Model.onExcelTemplateInitialiseInstitutionExtracurriculars'] = 'onExcelTemplateInitialiseInstitutionExtracurriculars'; //POCOR-9934
        return $events;
    }

    public function onExcelTemplateBeforeGenerate(EventInterface $event, array $params, ArrayObject $extra)
    {
////        Log::debug('@ReportCardsTable::onExcelTemplateBeforeGenerate START'); //[TEMP-LOG]
////        Log::debug('@ReportCardsTable::onExcelTemplateBeforeGenerate params: ' . json_encode($params)); //[TEMP-LOG]

        $StudentsReportCards = self::getDynamicTableInstance('Institution.InstitutionStudentsReportCards'); // POCOR-9162
////        Log::debug('@ReportCardsTable::onExcelTemplateBeforeGenerate fetched InstitutionStudentsReportCards class=' . get_class($StudentsReportCards)); //[TEMP-LOG]

        $exists = $StudentsReportCards->exists($params);
////        Log::debug('@ReportCardsTable::onExcelTemplateBeforeGenerate exists=' . ($exists ? 'true' : 'false')); //[TEMP-LOG]

        if (!$exists) {
            // insert student report card record if it does not exist
            $params['status'] = $StudentsReportCards::IN_PROGRESS;
            $params['started_on'] = date('Y-m-d H:i:s');
////            Log::debug('@ReportCardsTable::onExcelTemplateBeforeGenerate inserting new record with status=IN_PROGRESS started_on=' . $params['started_on']); //[TEMP-LOG]
            $newEntity = $StudentsReportCards->newEntity($params);
            $saved = $StudentsReportCards->save($newEntity);
            if ($saved) {
////                Log::debug('@ReportCardsTable::onExcelTemplateBeforeGenerate INSERT SUCCESS id=' . $saved->id); //[TEMP-LOG]
            } else {
////                Log::error('@ReportCardsTable::onExcelTemplateBeforeGenerate INSERT FAILED errors=' . json_encode($newEntity->getErrors())); //[TEMP-LOG]
            }
        } else {
            // update status to in progress if record exists
////            Log::debug('@ReportCardsTable::onExcelTemplateBeforeGenerate updating existing record to IN_PROGRESS'); //[TEMP-LOG]
            $updateResult = $StudentsReportCards->updateAll([
                'status' => $StudentsReportCards::IN_PROGRESS,
                'started_on' => date('Y-m-d H:i:s')
            ], $params);
////            Log::debug('@ReportCardsTable::onExcelTemplateBeforeGenerate update affected rows=' . $updateResult); //[TEMP-LOG]
        }

////        Log::debug('@ReportCardsTable::onExcelTemplateBeforeGenerate END'); //[TEMP-LOG]
    }

    public function onExcelTemplateAfterGenerate(EventInterface $event, array $params, ArrayObject $extra)
    {
////        Log::debug('@ReportCardsTable::onExcelTemplateAfterGenerate START'); //[TEMP-LOG]
////        Log::debug('@ReportCardsTable::onExcelTemplateAfterGenerate params: ' . json_encode($params)); //[TEMP-LOG]
////        Log::debug('@ReportCardsTable::onExcelTemplateAfterGenerate file_path=' . ($extra['file_path'] ?? 'N/A')); //[TEMP-LOG]

        $StudentsReportCards = self::getDynamicTableInstance('Institution.InstitutionStudentsReportCards'); // POCOR-9162
//        Log::debug('@ReportCardsTable::onExcelTemplateAfterGenerate fetched InstitutionStudentsReportCards'); //[TEMP-LOG]

//        Log::debug('@ReportCardsTable::onExcelTemplateAfterGenerate fetching student report card data with contains'); //[TEMP-LOG]
        $studentReportCardData = $StudentsReportCards
            ->find()
            ->select([
                $StudentsReportCards->aliasField('id'),
                $StudentsReportCards->aliasField('academic_period_id'),
                $StudentsReportCards->aliasField('institution_id'),
                $StudentsReportCards->aliasField('institution_class_id'),
                $StudentsReportCards->aliasField('student_id'),
                $StudentsReportCards->aliasField('report_card_id')
            ])
            ->contain([
                'Institutions' => [
                    'fields' => [
                        'code',
                        'name'
                    ]
                ],
                'ReportCards' => [
                    'fields' => [
                        'code',
                        'name'
                    ]
                ],
                'Students' => [
                    'fields' => [
                        'openemis_no',
                        'first_name',
                        'middle_name',
                        'third_name',
                        'last_name',
                        'preferred_name'
                    ]
                ]
            ])
            ->where([
                $StudentsReportCards->aliasField('academic_period_id') => $params['academic_period_id'],
                $StudentsReportCards->aliasField('institution_id') => $params['institution_id'],
                $StudentsReportCards->aliasField('institution_class_id') => $params['institution_class_id'],
                $StudentsReportCards->aliasField('student_id') => $params['student_id'],
                $StudentsReportCards->aliasField('report_card_id') => $params['report_card_id']
            ])
            ->first();

        if (!$studentReportCardData) {
//            Log::error('@ReportCardsTable::onExcelTemplateAfterGenerate FAILED: No student report card data found for params: ' . json_encode($params)); //[TEMP-LOG]
            return;
        }
//        Log::debug('@ReportCardsTable::onExcelTemplateAfterGenerate found student report card id=' . $studentReportCardData->id); //[TEMP-LOG]

        // set filename
        $fileName = $studentReportCardData->institution->code . '_' . $studentReportCardData->report_card->code . '_' . $studentReportCardData->student->openemis_no . '_' . $studentReportCardData->student->name . '.' . $this->fileType;
//        Log::debug('@ReportCardsTable::onExcelTemplateAfterGenerate generated filename: ' . $fileName); //[TEMP-LOG]
        $filepath = $extra['file_path'];
        $fileContent = file_get_contents($filepath);
//        Log::debug('@ReportCardsTable::onExcelTemplateAfterGenerate read file size=' . strlen($fileContent) . ' bytes'); //[TEMP-LOG]
        //POCOR-6716[START]
        $ConfigItems = self::getDynamicTableInstance('Configuration.ConfigItems'); // POCOR-9162
        $timeZone = $ConfigItems->value("time_zone");
        date_default_timezone_set($timeZone);
        $currentTimeZone = date("Y-m-d H:i:s");
//        Log::debug('@ReportCardsTable::onExcelTemplateAfterGenerate using timezone=' . $timeZone . ' current=' . $currentTimeZone); //[TEMP-LOG]
        //POCOR-6716[END]

        //POCOR-7319 starts
        //saving generated report card entries in reprt_card_processes_table
        $ReportCardProcesses = self::getDynamicTableInstance('ReportCard.ReportCardProcesses'); // POCOR-9162
        $processKeys = [
            'report_card_id' => $params['report_card_id'],
            'institution_class_id' => $params['institution_class_id'],
            'student_id' => $params['student_id'],
        ];
        // POCOR-9966: Generate clicked while this student was being generated marks the row "run again" by setting
        // 'created' to exactly the worker's claim stamp ('modified') + 1 second (see
        // ReportCardStatusesTable::addReportCardsToProcesses); an exact match, not a clock comparison, so time zones
        // cannot trigger or hide it. The data may have changed after this run loaded it, so the row goes back to the
        // queue instead of being completed. One statement, so a click between reading and writing cannot be lost.
        $_now = FrozenTime::parse('now')->i18nFormat('yyyy-MM-dd HH:mm:ss');
        $ReportCardProcesses->updateAll([
            'status' => $ReportCardProcesses->query()->newExpr(sprintf(
                'CASE WHEN modified IS NOT NULL AND created = modified + INTERVAL 1 SECOND THEN %d ELSE %d END',
                \ReportCard\Model\Table\ReportCardProcessesTable::NEW_PROCESS,
                \ReportCard\Model\Table\ReportCardProcessesTable::COMPLETED
            )),
            'modified' => $_now, // after status: MySQL applies SET left to right, so status sees the claim stamp
        ], $processKeys);
        $runAgain = $ReportCardProcesses->exists($processKeys + [
            'status' => \ReportCard\Model\Table\ReportCardProcessesTable::NEW_PROCESS,
        ]);
        if ($runAgain) {
            Log::write('debug', 'POCOR-9966: report card ' . $params['report_card_id'] . ' student ' . $params['student_id']
                . ' was requested again while being generated; queued again');
        }
        //POCOR-7319 ends

//        Log::debug('@ReportCardsTable::onExcelTemplateAfterGenerate updating InstitutionStudentsReportCards with file'); //[TEMP-LOG]
        // save file (POCOR-9966: still In progress when it is queued again, so it is not taken as final)
        $updateResult = $StudentsReportCards->updateAll([
            'status' => $runAgain ? $StudentsReportCards::IN_PROGRESS : $StudentsReportCards::GENERATED,
            'completed_on' => $currentTimeZone, //POCOR-6716
            'file_name' => $fileName,
            'file_content' => $fileContent
        ], $params);
//        Log::debug('@ReportCardsTable::onExcelTemplateAfterGenerate update affected rows=' . $updateResult); //[TEMP-LOG]


        // $ReportCardProcesses = self::getDynamicTableInstance('ReportCard.ReportCardProcesses');
        // $ReportCardProcesses->deleteAll([
        //     'report_card_id' => $params['report_card_id'],
        //     'institution_class_id' => $params['institution_class_id'],
        //     'student_id' => $params['student_id']
        // ]);
    }

    public function afterRenderExcelTemplate(EventInterface $event, ArrayObject $extra, $controller)
    {
//        Log::debug('@ReportCardsTable::afterRenderExcelTemplate START'); //[TEMP-LOG]
        $params = $extra['params'];
//        Log::debug('@ReportCardsTable::afterRenderExcelTemplate params: ' . json_encode($params)); //[TEMP-LOG]

        $url = [
            'plugin' => 'Institution',
            'controller' => 'Institutions',
            'action' => 'ReportCardStatuses',
            'index',
            'class_id' => $params['institution_class_id'],
            'report_card_id' => $params['report_card_id'],
            'academic_period_id' => $params['academic_period_id']
        ];
//        Log::debug('@ReportCardsTable::afterRenderExcelTemplate redirecting to: ' . json_encode($url)); //[TEMP-LOG]

        $event->stopPropagation();
//        Log::debug('@ReportCardsTable::afterRenderExcelTemplate stopping propagation and redirecting'); //[TEMP-LOG]
        return $controller->redirect($url);
    }

    public function onExcelTemplateInitialiseReportCards(EventInterface $event, array $params, ArrayObject $extra)
    {
//        Log::debug('@ReportCardsTable::onExcelTemplateInitialiseReportCards START'); //[TEMP-LOG]
        if (isset($params['report_card_id'])) {
//            Log::debug('@ReportCardsTable::onExcelTemplateInitialiseReportCards fetching report_card_id=' . $params['report_card_id']); //[TEMP-LOG]
            $ReportCards = self::getDynamicTableInstance('ReportCard.ReportCards'); // POCOR-9162
//            Log::debug('@ReportCardsTable::onExcelTemplateInitialiseReportCards fetched ReportCards class=' . get_class($ReportCards)); //[TEMP-LOG]
            try {
                $entity = $ReportCards->get($params['report_card_id'], ['contain' => ['AcademicPeriods', 'EducationGrades.EducationProgrammes.EducationCycles.EducationLevels']]);
//                Log::debug('@ReportCardsTable::onExcelTemplateInitialiseReportCards loaded report card: code=' . $entity->code . ' name=' . $entity->name); //[TEMP-LOG]
            } catch (\Exception $e) {
//                Log::error('@ReportCardsTable::onExcelTemplateInitialiseReportCards FAILED to fetch report_card_id=' . $params['report_card_id'] . ': ' . $e->getMessage()); //[TEMP-LOG]
                throw $e;
            }

            $extra['report_card_start_date'] = $entity->start_date;
            $extra['report_card_end_date'] = $entity->end_date;
            $extra['report_card_education_grade_id'] = $entity->education_grade_id;
//            Log::debug('@ReportCardsTable::onExcelTemplateInitialiseReportCards set extra vars: start_date=' . $entity->start_date . ' end_date=' . $entity->end_date . ' education_grade_id=' . $entity->education_grade_id); //[TEMP-LOG]

            $result = $entity->toArray();
//            Log::debug('@ReportCardsTable::onExcelTemplateInitialiseReportCards returning array with keys=' . implode(',', array_keys($result))); //[TEMP-LOG]
            return $result;
        } else {
//            Log::warning('@ReportCardsTable::onExcelTemplateInitialiseReportCards report_card_id NOT set in params'); //[TEMP-LOG]
            return null;
        }
    }

    public function onExcelTemplateInitialiseInstitutionStudentsReportCards(EventInterface $event, array $params, ArrayObject $extra)
    {
        $StudentsGpa = self::getDynamicTableInstance('Institution.InstitutionStudentsGpa'); // POCOR-9162
        if (isset($params['report_card_id'], $params['student_id'], $params['institution_id'], $params['academic_period_id'], $extra['report_card_education_grade_id'])) {
            // POCOR-9162 start
            $student_id = $params['student_id'];
            $institution_id = $params['institution_id'];
            $education_grade_id = $params['education_grade_id'];
            $academic_period_id = $params['academic_period_id'];
            $report_card_id = $params['report_card_id'] ?? null; //POCOR-9196

            $ReportCards = self::getDynamicTableInstance('ReportCard.ReportCards');
            $reportCard = $ReportCards->get($report_card_id);

            $reportStartDate = $reportCard->start_date;
            $reportEndDate   = $reportCard->end_date;

             //POCOR-9629
            $this->handleGpaGeneration(
                    $report_card_id,
                    $student_id,
                    $institution_id,
                    $academic_period_id,
                    $education_grade_id,
                    $reportStartDate,
                    $reportEndDate
                );
            /*if (!empty($student_id) && !empty($institution_id) &&
                !empty($education_grade_id) && !empty($academic_period_id)) {
//                ReportCardGpaTable::addGpaReportCards(
//                    $student_id,
//                    $academic_period_id,
//                    $institution_id,
//                    $education_grade_id);
                ReportCardCumulativeGpaTable::addGpaReportCards(
                    $student_id,
                    $academic_period_id,
                    $institution_id,
                    $education_grade_id,
                    $reportStartDate,
                    $reportEndDate);
            }*/

            $StudentsReportCards = self::getDynamicTableInstance('Institution.InstitutionStudentsReportCards');
            $ConfigItems = self::getDynamicTableInstance('Configuration.ConfigItems');
            // POCOR-9162 end
            $dateFormat = $ConfigItems->value('date_format');

            //POCOR-8967 -- START
            // $entityGPA = $StudentsGpa->find()
            //     ->select(['gpa' =>$StudentsGpa->aliasField('gpa')])
            //     ->where([
            //         $StudentsGpa->aliasField('student_id') => $params['student_id'],
            //         $StudentsGpa->aliasField('education_grade_id') => $params['education_grade_id'],
            //         $StudentsGpa->aliasField('academic_period_id') => $params['academic_period_id'],
            //         $StudentsGpa->aliasField('institution_id') => $params['institution_id'],
            //         $StudentsGpa->aliasField('education_grades_gpa_id') . ' IS NOT' => null //POCOR-9057
            //     ])
            //     ->first();
            //POCOR-8967 -- END

            //POCOR-9196 -- START
            $StudentsGpa = self::getDynamicTableInstance('Institution.InstitutionStudentsGpa');
            $EducationGradesGpa = self::getDynamicTableInstance('Gpa.EducationGradesGpa');
            $ReportCards = self::getDynamicTableInstance('ReportCard.ReportCards');

            $reportCard = $ReportCards->find()
                ->select(['start_date', 'end_date'])
                ->where([
                    'id' => $report_card_id
                ])
                ->first();

            if ($reportCard) {
                $startDate = $reportCard->start_date->format('Y-m-d');
                $endDate = $reportCard->end_date->format('Y-m-d');

                $entityGPA = $StudentsGpa->find()
                    ->select([
                        'gpa' => $StudentsGpa->aliasField('gpa')
                    ])
                    ->join([
                        'table' => 'education_grades_gpa',
                        'alias' => 'EducationGradesGpa',
                        'type' => 'INNER',
                        'conditions' => [
                            $StudentsGpa->aliasField('education_grades_gpa_id') . ' = EducationGradesGpa.id',
                            'EducationGradesGpa.start_date >=' => $startDate,
                            'EducationGradesGpa.end_date <=' => $endDate,
                            'EducationGradesGpa.academic_period_id' => $academic_period_id,
                            'EducationGradesGpa.education_grade_id' => $education_grade_id,
                        ]
                    ])
                    ->where([
                        $StudentsGpa->aliasField('student_id') => $student_id,
                        $StudentsGpa->aliasField('education_grade_id') => $education_grade_id,
                        $StudentsGpa->aliasField('academic_period_id') => $academic_period_id,
                        $StudentsGpa->aliasField('institution_id') => $institution_id,
                    ])
                    ->first();
            }
            //POCOR-9196 -- END

            $entity = $StudentsReportCards
                ->find()
                ->select([
                    $StudentsReportCards->aliasField('id'),
                    $StudentsReportCards->aliasField('status'),
                    $StudentsReportCards->aliasField('principal_comments'),
                    $StudentsReportCards->aliasField('homeroom_teacher_comments'),
                    $StudentsReportCards->aliasField('report_card_id'),
                    $StudentsReportCards->aliasField('student_id'),
                    $StudentsReportCards->aliasField('institution_id'),
                    $StudentsReportCards->aliasField('academic_period_id'),
                    $StudentsReportCards->aliasField('education_grade_id'),
                    $StudentsReportCards->aliasField('institution_class_id'),
                ])
                ->contain([
                    'Students' => [
                        'fields' => [
                            'openemis_no',
                            'first_name',
                            'middle_name',
                            'third_name',
                            'last_name',
                            'preferred_name',
                            'email',
                            'address',
                            'postal_code',
                            'address_area_id',
                            'birthplace_area_id',
                            'gender_id',
                            'date_of_birth',
                            'date_of_death',
                            'nationality_id',
                            'identity_type_id',
                            'identity_number'
                        ]
                    ],
                    'Students.MainNationalities' => [
                        'fields' => [
                            'name'
                        ]
                    ],
                    'Students.Genders' => [
                        'fields' => [
                            'name'
                        ]
                    ],
                    'Students.AddressAreas' => [
                        'fields' => [
                            'code',
                            'name'
                        ]
                    ],
                    'Students.BirthplaceAreas' => [
                        'fields' => [
                            'code',
                            'name'
                        ]
                    ],
                    'EducationGrades' => [
                        'fields' => [
                            'code',
                            'name',
                            'admission_age',
                            'education_stage_id',
                            'education_programme_id'
                        ]
                    ]
                ])
                ->where([
                    $StudentsReportCards->aliasField('report_card_id') => $params['report_card_id'],
                    $StudentsReportCards->aliasField('student_id') => $params['student_id'],
                    $StudentsReportCards->aliasField('institution_id') => $params['institution_id'],
                    $StudentsReportCards->aliasField('academic_period_id') => $params['academic_period_id'],
                    $StudentsReportCards->aliasField('education_grade_id') => $extra['report_card_education_grade_id']
                ])
                ->first();

            if (!empty($entity) && $entity->has('student')) {
                $entity->age = date_diff(date_create($entity->student->date_of_birth), date_create('today'))->y . ' Year';
                //POCOR-9098
                $birthdate = $entity->student->date_of_birth;
                $entity->student->date_of_birth = $birthdate->format($dateFormat);

                // POCOR-4156 body masses data
                $reportCardStartDate = $extra['report_card_start_date'];
                $reportCardEndDate = $extra['report_card_end_date'];
                $studentId = $entity->student_id;

                $UserBodyMasses = self::getDynamicTableInstance('User.UserBodyMasses'); // POCOR-9162
                $userBodyMassData = $UserBodyMasses->find()
                    ->where([
                        $UserBodyMasses->aliasField('security_user_id') => $studentId,
                        $UserBodyMasses->aliasField('date >= ') => $reportCardStartDate,
                        $UserBodyMasses->aliasField('date <= ') => $reportCardEndDate,
                    ])
                    ->order([
                        $UserBodyMasses->aliasField('date') => 'DESC',
                        $UserBodyMasses->aliasField('created') => 'DESC'
                    ])
                    ->first();

                if (!empty($userBodyMassData)) {
                    $entity->student->height = $userBodyMassData->height;
                    $entity->student->weight = $userBodyMassData->weight;
                    $entity->student->body_mass_index = $userBodyMassData->body_mass_index;
                }
                // end POCOR-4156 body masses data
                $entity->generated_date = date('m-d-Y');
            }
            //POCOR-8967 -- START
            if (!empty($entityGPA) && !empty($entity)) {
                // Add GPA value to the student entity
                $entity->gpa = $entityGPA->gpa;
            } else {
                $entity->gpa = null;
            }
            //POCOR-8967 -- END
            return $entity;
        }
    }

    /**
     * Handles GPA and Cumulative GPA generation for a student based on report card configuration.
     *
     * This method determines whether to generate GPA, Cumulative GPA, both, or neither,
     * depending on the flags set in the report card:
     *
     * - If both "regenerate_gpa" and "regenerate_cumulative_gpa" are enabled,
     *   it generates both GPA and Cumulative GPA.
     * - If only "regenerate_gpa" is enabled, it generates only GPA.
     * - If only "regenerate_cumulative_gpa" is enabled, it generates only Cumulative GPA
     * - If both flags are disabled, no action is performed.
     * - POCOR-9629
     * @return void
     */
    private function handleGpaGeneration(
    $report_card_id,
    $student_id,
    $institution_id,
    $academic_period_id,
    $education_grade_id,
    $reportStartDate,
    $reportEndDate
    ) 
    {
        $ReportCards = self::getDynamicTableInstance('ReportCard.ReportCards');
        $reportCard = $ReportCards->get($report_card_id);

        if (empty($student_id) || empty($institution_id) ||
            empty($education_grade_id) || empty($academic_period_id)) {
            return;
        }

        $regenGpa  = (int)$reportCard->regenerate_gpa;
        $regenCgpa = (int)$reportCard->regenerate_cumulative_gpa;

        $StudentsGpa = self::getDynamicTableInstance('Institution.InstitutionStudentsGpa');
        $records = $StudentsGpa->find()
            ->where([
                'student_id' => $student_id,
                'institution_id' => $institution_id,
                'academic_period_id' => $academic_period_id,
                'education_grade_id' => $education_grade_id
            ])
            ->toArray();
        $isNew = empty($records);
        $hasMissingValues = false;
        foreach ($records as $row) {
            if ($row->gpa === null || $row->cumulative_gpa === null) {
                $hasMissingValues = true;
                break;
            }
        }
        
        //if GPA or CGPA is NULL
        if ($isNew || $hasMissingValues) {
            ReportCardCumulativeGpaTable::addGpaReportCards(
                $student_id,
                $academic_period_id,
                $institution_id,
                $education_grade_id,
                $reportStartDate,
                $reportEndDate
            );
            return; 
        }

        //Case 1: BOTH YES
        if ($regenGpa === 1 && $regenCgpa === 1) {
            // Always regenerate GPA and CGPA
            ReportCardCumulativeGpaTable::addGpaReportCards(
                $student_id,
                $academic_period_id,
                $institution_id,
                $education_grade_id,
                $reportStartDate,
                $reportEndDate
            );

        //Case 2: ONLY GPA
        } elseif ($regenGpa === 1 && $regenCgpa === 0) {
            // Always regenerate GPA
            ReportCardGpaTable::addGpaReportCards(
                $student_id,
                $academic_period_id,
                $institution_id,
                $education_grade_id
            );

        //Case 3: ONLY CGPA
        } elseif ($regenGpa === 0 && $regenCgpa === 1) {
            // DO NOT update existing → only insert if missing
            ReportCardCumulativeGpaTable::addGpaReportCardRegenrate(
                $student_id,
                $academic_period_id,
                $institution_id,
                $education_grade_id,
                $reportStartDate,
                $reportEndDate,
                false // regenerate = NO
            );

        //Case 4: BOTH NO. do nothing
        } else {
           
        }
    }
    public function onExcelTemplateInitialiseFirstGuardian(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['student_id'])) {
            $StudentGuardians = self::getDynamicTableInstance('Student.Guardians'); // POCOR-9162
            $entity = $StudentGuardians
                ->find()
                ->select([
                    $StudentGuardians->aliasField('id'),
                    $StudentGuardians->aliasField('student_id'),
                    $StudentGuardians->aliasField('guardian_id'),
                    $StudentGuardians->aliasField('guardian_relation_id')
                ])
                ->contain([
                    'Users' => [
                        'fields' => [
                            'openemis_no',
                            'first_name',
                            'middle_name',
                            'third_name',
                            'last_name',
                            'preferred_name',
                            'email',
                            'address',
                            'postal_code'
                        ]
                    ],
                    'GuardianRelations' => [
                        'fields' => [
                            'name'
                        ]
                    ]
                ])
                ->where([
                    $StudentGuardians->aliasField('student_id') => $params['student_id']
                ])
                ->formatResults(function (ResultSetInterface $results) {
                    return $results->map(function ($row) {
                        $guardianId = $row['guardian_id'];

                        $row['contact'] = [];

                        $UserContacts = self::getDynamicTableInstance('User.Contacts'); // POCOR-9162
                        $userContactResults = $UserContacts
                            ->find()
                            ->contain(['ContactTypes.ContactOptions'])
                            ->where([
                                $UserContacts->aliasField('security_user_id') => $guardianId
                            ])
                            ->all();
                        if (!$userContactResults->isEmpty()) {
                            $firstContact = $userContactResults->first();
                            $row['contact'] = $firstContact;
                        }

                        return $row;
                    });
                })
                ->first();
            return $entity;
        }
    }

    public function onExcelTemplateInitialiseExtracurriculars(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['student_id']) && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {

            //$Extracurriculars = self::getDynamicTableInstance('Student.Extracurriculars');
            $Extracurriculars = self::getDynamicTableInstance('student_extracurriculars'); // POCOR-9162
            $entity = $Extracurriculars->find()
                //->contain('ExtracurricularTypes')
                ->where([
                    $Extracurriculars->aliasField('security_user_id') => $params['student_id'],
                    'OR' => [
                        [
                            $Extracurriculars->aliasField('end_date') . ' IS NOT NULL',
                            $Extracurriculars->aliasField('start_date') . ' <=' => $extra['report_card_start_date'],
                            $Extracurriculars->aliasField('end_date') . ' >=' => $extra['report_card_start_date']
                        ],
                        [
                            $Extracurriculars->aliasField('end_date') . ' IS NOT NULL',
                            $Extracurriculars->aliasField('start_date') . ' <=' => $extra['report_card_end_date'],
                            $Extracurriculars->aliasField('end_date') . ' >=' => $extra['report_card_end_date']
                        ],
                        [
                            $Extracurriculars->aliasField('end_date') . ' IS NOT NULL',
                            $Extracurriculars->aliasField('start_date') . ' >=' => $extra['report_card_start_date'],
                            $Extracurriculars->aliasField('end_date') . ' <=' => $extra['report_card_end_date']
                        ]
                    ],
                ])
                ->toArray();

            return $entity;
        }
    }

    
    /**
     * POCOR-9934 starts
     * One row per Institution Curricular of category Extracurricular (institution_curriculars.category = 0,
     * Co-Curricular = 1) the student is enrolled in at the report card's institution.
     * Placeholders: ${InstitutionExtracurriculars.academic_period}, .name, .type, .position, .start_date, .end_date, .hours,
     * .points, .location, .comments, .staff (teachers in charge, comma separated); rows are keyed by .id
     */
    public function onExcelTemplateInitialiseInstitutionExtracurriculars(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['student_id']) && isset($params['institution_id'])
            && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {
            $CurricularStudents = self::getDynamicTableInstance('Institution.InstitutionCurricularStudents');
            $InstitutionCurriculars = self::getDynamicTableInstance('Institution.InstitutionCurriculars');
            $CurricularTypes = self::getDynamicTableInstance('FieldOption.CurricularTypes');
            $CurricularPositions = self::getDynamicTableInstance('FieldOption.CurricularPositions');
            $CurricularStaff = self::getDynamicTableInstance('Institution.InstitutionCurricularStaff');
            $Users = self::getDynamicTableInstance('User.Users');

            $students = $CurricularStudents->find()
                ->select([
                    'id' => $CurricularStudents->aliasField('id'),
                    'institution_curricular_id' => $CurricularStudents->aliasField('institution_curricular_id'),
                    'name' => $InstitutionCurriculars->aliasField('name'),
                    'type' => $CurricularTypes->aliasField('name'),
                    'position' => $CurricularPositions->aliasField('name'),
                    'start_date' => $CurricularStudents->aliasField('start_date'),
                    'end_date' => $CurricularStudents->aliasField('end_date'),
                    'hours' => $CurricularStudents->aliasField('hours'),
                    'points' => $CurricularStudents->aliasField('points'),
                    'location' => $CurricularStudents->aliasField('location'),
                    'comments' => $CurricularStudents->aliasField('comments')
                ])
                ->innerJoin([$InstitutionCurriculars->getAlias() => $InstitutionCurriculars->getTable()], [
                    $InstitutionCurriculars->aliasField('id = ') . $CurricularStudents->aliasField('institution_curricular_id')
                ])
                ->leftJoin([$CurricularTypes->getAlias() => $CurricularTypes->getTable()], [
                    $CurricularTypes->aliasField('id = ') . $InstitutionCurriculars->aliasField('curricular_type_id')
                ])
                ->leftJoin([$CurricularPositions->getAlias() => $CurricularPositions->getTable()], [
                    $CurricularPositions->aliasField('id = ') . $CurricularStudents->aliasField('curricular_position_id')
                ])
                ->where([
                    $CurricularStudents->aliasField('student_id') => $params['student_id'],
                    $InstitutionCurriculars->aliasField('institution_id') => $params['institution_id'],
                    $InstitutionCurriculars->aliasField('category') => 0, // Extracurricular
                    $CurricularStudents->aliasField('start_date <=') => $extra['report_card_end_date']->format('Y-m-d'),
                    $CurricularStudents->aliasField('end_date >=') => $extra['report_card_start_date']->format('Y-m-d')
                ])
                ->order([
                    $CurricularStudents->aliasField('start_date'),
                    $InstitutionCurriculars->aliasField('name'),
                    $CurricularStudents->aliasField('id')
                ])
                ->disableHydration()
                ->toArray();

            if (empty($students)) {
                return [];
            }

            // teachers in charge of each curricular, comma separated
            $staffNames = [];
            $staffRows = $CurricularStaff->find()
                ->select([
                    'institution_curricular_id' => $CurricularStaff->aliasField('institution_curricular_id'),
                    'first_name' => $Users->aliasField('first_name'),
                    'last_name' => $Users->aliasField('last_name')
                ])
                ->innerJoin([$Users->getAlias() => $Users->getTable()], [
                    $Users->aliasField('id = ') . $CurricularStaff->aliasField('staff_id')
                ])
                ->where([
                    $CurricularStaff->aliasField('institution_curricular_id IN') => array_unique(array_column($students, 'institution_curricular_id'))
                ])
                ->order([$Users->aliasField('first_name'), $Users->aliasField('last_name')])
                ->disableHydration()
                ->toArray();
            foreach ($staffRows as $staff) {
                $staffNames[$staff['institution_curricular_id']][] = trim($staff['first_name'] . ' ' . $staff['last_name']);
            }

            // institution_curriculars has no academic period; rows are limited to the report card date range,
            // so they belong to the report card's academic period
            $academicPeriodName = '';
            if (!empty($params['academic_period_id'])) {
                $AcademicPeriods = self::getDynamicTableInstance('AcademicPeriod.AcademicPeriods');
                $academicPeriodName = (string)$AcademicPeriods->find()
                    ->select([$AcademicPeriods->aliasField('name')])
                    ->where([$AcademicPeriods->aliasField('id') => $params['academic_period_id']])
                    ->first()?->name; // SOGYMOE-590: no extract() on a query (deprecated in CakePHP 5)
            }

            $ConfigItems = self::getDynamicTableInstance('Configuration.ConfigItems');
            $dateFormat = $ConfigItems->value('date_format');
            $entity = [];
            foreach ($students as $row) {
                $row['academic_period'] = $academicPeriodName;
                $row['start_date'] = !empty($row['start_date']) ? $row['start_date']->format($dateFormat) : '';
                $row['end_date'] = !empty($row['end_date']) ? $row['end_date']->format($dateFormat) : '';
                $row['staff'] = implode(', ', $staffNames[$row['institution_curricular_id']] ?? []);
                unset($row['institution_curricular_id']);
                $entity[] = $row;
            }
            return $entity;
        }
    }
    //POCOR-9934 ends

    public function onExcelTemplateInitialiseAwards(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['student_id']) && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {

            $Awards = self::getDynamicTableInstance('User.Awards'); // POCOR-9162

            $query = $Awards->find();
            $dateFormat = $query->func()->date_format([
                'issue_date' => 'literal',
                "'%m/%d/%y'" => 'literal'
            ]);

            $entity = $Awards->find()
                ->select([
                    'award_date' => $dateFormat
                ])
                ->where([
                    $Awards->aliasField('security_user_id') => $params['student_id'],
                    $Awards->aliasField('issue_date >= ') => $extra['report_card_start_date'],
                    $Awards->aliasField('issue_date <= ') => $extra['report_card_end_date']
                ])
                ->enableAutoFields(true)
                ->toArray();
            return $entity;
        }
    }

    public function onExcelTemplateInitialiseAdmissions(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['student_id']) && isset($params['academic_period_id']) && isset($params['institution_id']) && isset($extra['report_card_education_grade_id'])) {

            $InstitutionStudents = self::getDynamicTableInstance('Institution.Students'); // POCOR-9162

            $query = $InstitutionStudents->find();
            $dateFormat = $query->func()->date_format([
                'start_date' => 'literal',
                "'%m/%d/%y'" => 'literal'
            ]);

            $entity = $InstitutionStudents->find()
                ->select([
                    'admission_date' => $dateFormat
                ])
                ->where([
                    $InstitutionStudents->aliasField('student_id') => $params['student_id'],
                    $InstitutionStudents->aliasField('academic_period_id') => $params['academic_period_id'],
                    $InstitutionStudents->aliasField('institution_id') => $params['institution_id'],
                    $InstitutionStudents->aliasField('education_grade_id') => $extra['report_card_education_grade_id'],
                ])
                ->enableAutoFields(true)
                ->first();
            return $entity;
        }
    }

    public function onExcelTemplateInitialiseInstitutionStudentsReportCardsComments(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['report_card_id']) && isset($params['student_id']) && isset($params['institution_id']) && isset($params['academic_period_id']) && isset($extra['report_card_education_grade_id'])) {
            $StudentsReportCardsComments = self::getDynamicTableInstance('Institution.InstitutionStudentsReportCardsComments'); // POCOR-9162
            $ReportCardSubjects = self::getDynamicTableInstance('ReportCard.ReportCardSubjects'); // POCOR-9162
            /**POCOR-6810 starts- modified query to get only assigned subjects of student*/
            $SubjectStudents = self::getDynamicTableInstance('Institution.InstitutionSubjectStudents'); // POCOR-9162
            $SecurityUsers = self::getDynamicTableInstance('security_users');//POCOR-5227 // POCOR-9162
            $AssessmentItemData = $SubjectStudents->find()
                ->where([
                    $SubjectStudents->aliasField('student_id') => $params['student_id'],
                    $SubjectStudents->aliasField('institution_class_id') => $params['institution_class_id'],
                    $SubjectStudents->aliasField('institution_id') => $params['institution_id'],
                    $SubjectStudents->aliasField('academic_period_id') => $params['academic_period_id'],
                    $SubjectStudents->aliasField('education_grade_id') => $extra['report_card_education_grade_id']
                ])
                ->contain([
                    'EducationSubjects', 'InstitutionSubjects'
                ])
                ->enableHydration(false)
                ->toArray();
            if (empty($AssessmentItemData)) {
                $entity = [];
                return $entity;
            }

            $ModifiedSecurityUsers = self::getDynamicTableInstance('security_users');//POCOR-5054 // POCOR-9162
            foreach ($AssessmentItemData as $value) {
                $reprotCardComment = $StudentsReportCardsComments->find()
                    ->select([
                        'comment_code_name' => 'CommentCodes.name',
                        'comment' => $StudentsReportCardsComments->aliasField('comments'),
                        //POCOR-5054 Starts
                        'created_security_user_openemis_no' => $SecurityUsers->aliasField('openemis_no'),
                        'created_security_user_name' => $SecurityUsers->find()->func()->concat([
                            $SecurityUsers->aliasField('first_name') => 'literal',
                            " ",
                            /*'middle_name' => 'literal',
                            " ",
                             'third_name' => 'literal',
                            " ",*/
                            $SecurityUsers->aliasField('last_name') => 'literal'
                        ]),
                        'modified_security_user_openemis_no' => 'ModifiedSecurityUsers.openemis_no',
                        'modified_security_user_name' => $ModifiedSecurityUsers->find()->func()->concat([
                            'ModifiedSecurityUsers.first_name' => 'literal',
                            " ",
                            /*'middle_name' => 'literal',
                            " ",
                             'third_name' => 'literal',
                            " ",*/
                            'ModifiedSecurityUsers.last_name' => 'literal'
                        ])//POCOR-5054 Ends
                    ])
                    ->leftJoinWith('CommentCodes')
                    ->leftJoin([$SecurityUsers->getAlias() => $SecurityUsers->getTable()], [
                        $SecurityUsers->aliasField('id') . ' = ' . $StudentsReportCardsComments->aliasField('created_user_id')
                    ])//POCOR-5227
                    //POCOR-5054 Starts
                    ->leftJoin(['ModifiedSecurityUsers' => $ModifiedSecurityUsers->getTable()], [
                        'ModifiedSecurityUsers.id' . ' = ' . $StudentsReportCardsComments->aliasField('modified_user_id')
                    ])//POCOR-5054 Ends
                    ->innerJoin([$ReportCardSubjects->getAlias() => $ReportCardSubjects->getTable()], [
                        $ReportCardSubjects->aliasField('report_card_id = ') . $StudentsReportCardsComments->aliasField('report_card_id'),
                        $ReportCardSubjects->aliasField('education_grade_id = ') . $StudentsReportCardsComments->aliasField('education_grade_id'),
                        $ReportCardSubjects->aliasField('education_subject_id = ') . $StudentsReportCardsComments->aliasField('education_subject_id'),
                    ])
                    ->where([
                        $StudentsReportCardsComments->aliasField('report_card_id') => $params['report_card_id'],
                        $StudentsReportCardsComments->aliasField('student_id') => $params['student_id'],
                        $StudentsReportCardsComments->aliasField('institution_id') => $params['institution_id'],
                        $StudentsReportCardsComments->aliasField('academic_period_id') => $params['academic_period_id'],
                        $StudentsReportCardsComments->aliasField('education_grade_id') => $extra['report_card_education_grade_id'],
                        $StudentsReportCardsComments->aliasField('education_subject_id') => $value['education_subject_id']
                    ])
                    ->enableAutoFields(true)
                    ->enableHydration(false)
                    ->first();
                //POCOR-5054 Starts
                if (!empty($reprotCardComment['modified_security_user_openemis_no'])) {
                    $entity[] = [
                        'education_subject_id' => $value['education_subject_id'],
                        'comment_code_name' => $reprotCardComment['comment_code_name'],
                        'comments' => $reprotCardComment['comment'],
                        'security_user_openemis_no' => $reprotCardComment['modified_security_user_openemis_no'],//POCOR-5227
                        'security_user_name' => $reprotCardComment['modified_security_user_name']//POCOR-5227
                    ];
                } else {//POCOR-5054 Ends
                    $entity[] = [
                        'education_subject_id' => $value['education_subject_id'],
                        'comment_code_name' => $reprotCardComment['comment_code_name'],
                        'comments' => $reprotCardComment['comment'],
                        'security_user_openemis_no' => $reprotCardComment['security_user_openemis_no'],//POCOR-5227
                        'security_user_name' => $reprotCardComment['security_user_name']//POCOR-5227
                    ];
                }
                /**POCOR-6810 ends*/
            }
            return $entity;
        }
    }

    public function onExcelTemplateInitialiseInstitutions(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['institution_id'])) {

            $Institutions = self::getDynamicTableInstance('Institution.Institutions'); // POCOR-9162

            $entity = $Institutions->get(
                $params['institution_id'],
                [
                    'contain' => [
                        'Providers',
                        'Areas',
                        'AreaAdministratives'
                    ]
                ]
            );

            // Set fax to empty (as you already do)
            $entity->fax = '';

            // Safe read: use AreaAdministratives.name if present
            if (!empty($entity->area_administrative) && !empty($entity->area_administrative->name)) {
                $entity->address_area = $entity->area_administrative->name;
            } else {
                $entity->address_area = '';
            }

            return $entity;
        }
    }

    public function onExcelTemplateInitialisePrincipal(EventInterface $event, array $params, ArrayObject $extra)
    {
        //POCOR-8013 rewritten
        if (isset($params['institution_id'])) {
            $SecurityRoles = self::getDynamicTableInstance('Security.SecurityRoles'); // POCOR-9162
            $staffRoleId = $SecurityRoles->getPrincipalRoleId();
            $institutionId = $params['institution_id'];
            //POCOR-8093 to fetch staff position
            $StaffPositionTitles = self::getDynamicTableInstance('Institution.StaffPositionTitles'); // POCOR-9162
            $staffPosnIds = $StaffPositionTitles->getPrincipalRoleId($staffRoleId); //POCOR-9413
            $staff = self::getInstitutionSecurityStaff($institutionId, $staffPosnIds); //POCOR-9442 - now returns array

            //POCOR-9498[START]
            // if (!empty($staff)) {
            //     $staff->principal = $staff->user->name;
            //     $staff->principal_gender = $staff->gender;
            //     //POCOR-9413 -- if preferred name is empty then return '-'
            //     if (empty($staff->user->preferred_name)) {
            //         $staff->user->preferred_name = '-';
            //     }
            // }
            if (!empty($staff)) {
                if (!empty($staff->user)) {

                    $staff->principal = $staff->user->name ?? '-';
                    $staff->principal_gender = $staff->gender ?? '-';
                    if (empty($staff->user->preferred_name)) {
                        $staff->user->preferred_name = '-';
                    }
                } else {
                    $staff->principal = '-';
                    $staff->principal_gender = '-';
                }
            }
            //POCOR-9498[END]
            return $staff;
        }
    }

    public function onExcelTemplateInitialiseDeputyPrincipal(EventInterface $event, array $params, ArrayObject $extra)
    {
        //POCOR-8013 rewritten
        if (isset($params['institution_id'])) {
            $SecurityRoles = self::getDynamicTableInstance('Security.SecurityRoles'); // POCOR-9162
            $staffRoleId = $SecurityRoles->getDeputyPrincipalRoleId();
            $institutionId = $params['institution_id'];
            //POCOR-8093 to fetch staff position
            $StaffPositionTitles = self::getDynamicTableInstance('Institution.StaffPositionTitles'); // POCOR-9162
            $staffPosnId = $StaffPositionTitles->getDeputyPrincipalRoleId();
            $staff = self::getInstitutionSecurityStaff($institutionId, $staffPosnId);
            if (!empty($staff)) {
                $staff->depprincipal = $staff->user->name;
                $staff->depprincipal_gender = $staff->gender;
            }
            return $staff;
        }
    }

    public function onExcelTemplateInitialiseInstitutionClasses(EventInterface $event, array $params, ArrayObject $extra)
    {

        if (isset($params['institution_class_id'])) {
            $InstitutionClasses = self::getDynamicTableInstance('Institution.InstitutionClasses'); // POCOR-9162
            $entity = $InstitutionClasses->get($params['institution_class_id'], [
                'contain' => [
                    'Staff' => [
                        'fields' => [
                            'openemis_no',
                            'first_name',
                            'middle_name',
                            'third_name',
                            'last_name',
                            'preferred_name',
                            'email',
                            'address',
                            'postal_code',
                            'gender_id' // POCOR-7033
                        ]
                    ],
                    'ClassesSecondaryStaff.SecondaryStaff' => [
                        'fields' => [
                            'openemis_no',
                            'first_name',
                            'middle_name',
                            'third_name',
                            'last_name',
                            'preferred_name',
                            'email',
                            'address',
                            'postal_code'
                        ]
                    ]
                ]
            ]);
            //POCOR-7033[START]
            if (!empty($entity)) {
                if (!empty($entity->staff)) {
                    if ($entity->staff->gender_id == '1') {
                        $entity->staff->gender_id = "Male";
                    } else {
                        $entity->staff->gender_id = "Female";
                    }
                    $entity->homeroom = $entity->staff->name;
                }

                // POCOR-9915: print all secondary teachers (not just the first), ordered by security_roles.order
                if (!empty($entity->classes_secondary_staff)) {
                    $entity->secondary = $this->getSecondaryTeacherNames($entity);
                }
            }

            //POCOR-7033[END]
            return $entity;
        }
    }

    /**
     * POCOR-9915: comma-separated names of all secondary teachers of a class,
     * sorted by the staff's security role order in the institution (highest role first),
     * then by name. Staff without a role are listed last.
     */
    private function getSecondaryTeacherNames($classEntity)
    {
        $staffNames = [];
        foreach ($classEntity->classes_secondary_staff as $row) {
            if (!empty($row->secondary_staff)) {
                $staffNames[$row->secondary_staff_id] = $row->secondary_staff->name;
            }
        }
        if (empty($staffNames)) {
            return null;
        }

        $roleOrders = [];
        $InstitutionStaff = self::getDynamicTableInstance('Institution.Staff');
        $rows = $InstitutionStaff->find()
            ->select([
                'staff_id' => $InstitutionStaff->aliasField('staff_id'),
                'role_order' => 'MIN(SecurityRoles.order)'
            ])
            ->innerJoin(['SecurityGroupUsers' => 'security_group_users'], [
                'SecurityGroupUsers.id = ' . $InstitutionStaff->aliasField('security_group_user_id')
            ])
            ->innerJoin(['SecurityRoles' => 'security_roles'], [
                'SecurityRoles.id = SecurityGroupUsers.security_role_id'
            ])
            ->where([
                $InstitutionStaff->aliasField('institution_id') => $classEntity->institution_id,
                $InstitutionStaff->aliasField('staff_id IN') => array_keys($staffNames)
            ])
            ->group([$InstitutionStaff->aliasField('staff_id')])
            ->enableHydration(false)
            ->toArray();
        foreach ($rows as $r) {
            $roleOrders[$r['staff_id']] = (int)$r['role_order'];
        }

        $staffIds = array_keys($staffNames);
        usort($staffIds, function ($a, $b) use ($roleOrders, $staffNames) {
            $orderA = isset($roleOrders[$a]) ? $roleOrders[$a] : PHP_INT_MAX;
            $orderB = isset($roleOrders[$b]) ? $roleOrders[$b] : PHP_INT_MAX;
            if ($orderA !== $orderB) {
                return $orderA <=> $orderB;
            }
            return strcasecmp($staffNames[$a], $staffNames[$b]);
        });

        $names = [];
        foreach ($staffIds as $id) {
            $names[] = $staffNames[$id];
        }
        return implode(', ', $names);
    }

    public function onExcelTemplateInitialiseInstitutionSubjectStudents(EventInterface $event, array $params, ArrayObject $extra)
    {
        // POCOR_9252
        if (isset($params['student_id'])
            && isset($params['institution_class_id'])
            && isset($params['institution_id'])
            && isset($params['academic_period_id'])
            && isset($extra['report_card_education_grade_id'])
            && isset($extra['total_results'])
        ) {
            $SubjectStudents = self::getDynamicTableInstance('Institution.InstitutionSubjectStudents'); // POCOR-9162
            $entities = $SubjectStudents->find()
                ->where([
                    $SubjectStudents->aliasField('student_id') => $params['student_id'],
                    $SubjectStudents->aliasField('institution_class_id') => $params['institution_class_id'],
                    $SubjectStudents->aliasField('institution_id') => $params['institution_id'],
                    $SubjectStudents->aliasField('academic_period_id') => $params['academic_period_id'],
                    $SubjectStudents->aliasField('education_grade_id') => $extra['report_card_education_grade_id']
                ])
                ->disableHydration()
                ->toArray();
            $totalResults = $extra['total_results'] ?? [];
            foreach ($entities as &$entity) {
                $sid = $entity['student_id'];
                $sub = $entity['education_subject_id'];
                $entity['total_mark'] = $totalResults[$sid][$sub] ?? null;
            }
            unset($entity); // break the reference
//            Log::debug(print_r(['$entities' => $entities],true));
//            Log::debug(print_r(['$totalResults' => $totalResults],true));
            return $entities;
        }
    }

    public function onExcelTemplateInitialiseInstitutionSubjectStudentsWithName(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['student_id']) && isset($params['institution_class_id']) && isset($params['institution_id']) && isset($params['academic_period_id']) && isset($extra['report_card_education_grade_id'])) {
            $SubjectStudents = self::getDynamicTableInstance('Institution.InstitutionSubjectStudents'); // POCOR-9162
            $subjectObj = $SubjectStudents->find()
                ->where([
                    $SubjectStudents->aliasField('student_id') => $params['student_id'],
                    $SubjectStudents->aliasField('institution_class_id') => $params['institution_class_id'],
                    $SubjectStudents->aliasField('institution_id') => $params['institution_id'],
                    $SubjectStudents->aliasField('academic_period_id') => $params['academic_period_id'],
                    $SubjectStudents->aliasField('education_grade_id') => $extra['report_card_education_grade_id']
                ])
                ->contain([
                    'EducationSubjects', 'InstitutionSubjects'
                ])//POCOR-5814 requirement subject name from institution_subjects table.
                ->enableHydration(false)
                ->toArray();
            //POCOR-6810 Starts
            $entity = [];
            if (!empty($subjectObj)) {
                $i = 1;
                foreach ($subjectObj as $subject) {
                    $id = $subject['id'] . $i;
                    $entity[] = [
                        'education_subject_id' => $subject['education_subject_id'],
                        'id' => $id,
                        'name' => $subject['institution_subject']['name'],
                        'subjectName' => $subject['education_subject']['name'] //POCOR-6983

                    ];
                    $i++;
                }
            }//POCOR-6810 Ends
            return $entity;
        }
    }

    public function onExcelTemplateInitialiseStudentBehaviours(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['student_id']) && isset($params['institution_id']) && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {
            $StudentBehaviours = self::getDynamicTableInstance('Institution.StudentBehaviours'); // POCOR-9162

            $entity = $StudentBehaviours->find()
                ->contain('StudentBehaviourCategories')
                ->where([
                    $StudentBehaviours->aliasField('student_id') => $params['student_id'],
                    $StudentBehaviours->aliasField('institution_id') => $params['institution_id'],
                    $StudentBehaviours->aliasField('date_of_behaviour >= ') => $extra['report_card_start_date'],
                    $StudentBehaviours->aliasField('date_of_behaviour <= ') => $extra['report_card_end_date']
                ])
                ->toArray();
            return $entity;
        }
    }

    public function onExcelTemplateInitialiseInstitutionStudentAbsencesOldOne(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['institution_class_id']) && isset($params['institution_id']) && isset($params['student_id']) && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {

            //POCOR-7040
            $startDate = $extra['report_card_start_date']->format('Y-m-d');
            $endDate = $extra['report_card_end_date']->format('Y-m-d');
            /**POCOR-6685 starts - modified main table as suggested by client*/
            $InstitutionStudentAbsences = self::getDynamicTableInstance('Institution.InstitutionStudentAbsences'); // POCOR-9162
            //POCOR-7050 start
            $configVal = self::getDynamicTableInstance('config_items'); // POCOR-9162
            $configData = $configVal->find()->select(['val' => $configVal->aliasField('value')])->where([$configVal->aliasField('code') => 'calculate_daily_attendance'])->first();
            $configOption = $configData['val'];
            $InstitutionStudentAbsenceDetails = self::getDynamicTableInstance('institution_student_absence_details'); // POCOR-9162
            $studentAbsenceResults = $InstitutionStudentAbsences
                ->find()
                ->innerJoin(
                    [$this->getAlias() => $this->getTable()],
                    [
                        $this->aliasField('institution_class_id') => $params['institution_class_id'],
                        $this->aliasField('institution_id = ') . $InstitutionStudentAbsences->aliasField('institution_id'),
                        $this->aliasField('student_id = ') . $InstitutionStudentAbsences->aliasField('student_id'),
                    ]
                )
                ->where([
                    $InstitutionStudentAbsences->aliasField('institution_id') => $params['institution_id'],
                    $InstitutionStudentAbsences->aliasField('student_id') => $params['student_id'],
                    $InstitutionStudentAbsences->aliasField('academic_period_id') => $params['academic_period_id'] //POCOR-7128
                ])
                ->enableHydration(false)
                ->all();
            //POCOR-7050 end

            /**POCOR-6685 ends*/
            /**POCOR-7040 ends*/
            $AbsenceTypes = self::getDynamicTableInstance('Institution.AbsenceTypes'); // POCOR-9162
            $absenceTypes = $AbsenceTypes->getCodeList();
            $studentAttendanceMarkedRecords = self::getDynamicTableInstance('student_attendance_marked_records'); // POCOR-9162

            $results = [];
            foreach ($absenceTypes as $key => $code) {
                // initialize all types as 0
                $results[$code]['number_of_days'] = 0;
            }
            $results['TOTAL_ABSENCE']['number_of_days'] = 0;
            $period = array(1, 2);
            $InstitutionStudentAbsenceDetails = self::getDynamicTableInstance('institution_student_absence_details'); // POCOR-9162
            $checkstudent = $InstitutionStudentAbsenceDetails->find()->select(['period' => $InstitutionStudentAbsenceDetails->aliasField('period')])->where([$InstitutionStudentAbsenceDetails->aliasField('student_id') => $params['student_id'], $InstitutionStudentAbsenceDetails->aliasField('education_grade_id') => $params['education_grade_id'], $InstitutionStudentAbsenceDetails->aliasField('institution_class_id') => $params['institution_class_id'], $InstitutionStudentAbsenceDetails->aliasField('academic_period_id') => $params['academic_period_id']])->toArray();
            $countPeriod = array();
            foreach ($checkstudent as $val) {
                $countPeriod[] = $val['period'];
            }
            $resultCount = array_intersect($period, $countPeriod);
            $periodCount = count($resultCount);
            $checkdata = $studentAttendanceMarkedRecords->find()->select(['periodId' => $studentAttendanceMarkedRecords->aliasField('period')])
                ->where([$studentAttendanceMarkedRecords->aliasField('period') => 1, $studentAttendanceMarkedRecords->aliasField('period') => 2,
                    $studentAttendanceMarkedRecords->aliasField('institution_class_id') => $params['institution_class_id'],
                    $studentAttendanceMarkedRecords->aliasField('education_grade_id') => $params['education_grade_id'],
                    $studentAttendanceMarkedRecords->aliasField('academic_period_id') => $params['academic_period_id']])->toArray();

            // sum all number_of_days a student absence in an academic period
            foreach ($studentAbsenceResults as $key => $obj) {
                $absenceType = $absenceTypes[$obj['absence_type_id']];
                if (in_array($absenceType, ['EXCUSED', 'UNEXCUSED'])) {
                    // add if else condition for count total absent based on configuration POCOR-7050
                    if ($periodCount == 2 && $configOption == 2 && !empty($checkdata)) {
                        $results['TOTAL_ABSENCE']['number_of_days'] += 1;
                    } elseif ($periodCount == 1 && $configOption == 2 && !empty($checkdata)) {
                        $results['TOTAL_ABSENCE']['number_of_days'] += 0;
                    } elseif ($periodCount == 1 && $configOption == 2 && empty($checkdata)) {
                        $results['TOTAL_ABSENCE']['number_of_days'] += 1;
                    } else {
                        $results['TOTAL_ABSENCE']['number_of_days'] += 1;
                    }
                }

                $results[$absenceType]['number_of_days'] += 1;
            }

            return $results;
        }
    }

    public function onExcelTemplateInitialiseInstitutionStudentAbsences(EventInterface $event, array $params, ArrayObject $extra)
    {
//        Log::debug(print_r($params, true));
        if (isset($params['institution_class_id'])
            && isset($params['institution_id'])
            && isset($params['student_id'])
            && isset($extra['report_card_start_date'])
            && isset($extra['report_card_end_date'])) {

            //POCOR-7040
            $startDate = $extra['report_card_start_date']->format('Y-m-d');
            $endDate = $extra['report_card_end_date']->format('Y-m-d');
            /**POCOR-6685 starts - modified main table as suggested by client*/
            $InstitutionStudentAbsences = self::getDynamicTableInstance('Institution.InstitutionStudentAbsences'); // POCOR-9162
            //POCOR-7050 start
            $configVal = self::getDynamicTableInstance('config_items'); // POCOR-9162
            $configData = $configVal->find()->select(['val' => $configVal->aliasField('value')])->where([$configVal->aliasField('code') => 'calculate_daily_attendance'])->first();
            $configOption = $configData['val'];

            $InstitutionStudentAbsenceDetails = self::getDynamicTableInstance('institution_student_absence_details'); // POCOR-9162
            $studentAbsenceResults = $InstitutionStudentAbsenceDetails
                ->find()
                ->innerJoin(
                    [$this->getAlias() => $this->getTable()],
                    [
                        $this->aliasField('institution_class_id') => $params['institution_class_id'],
                        $this->aliasField('institution_id = ') . $InstitutionStudentAbsenceDetails->aliasField('institution_id'),
                        $this->aliasField('student_id = ') . $InstitutionStudentAbsenceDetails->aliasField('student_id'),
                    ]
                )
                ->where([
                    $InstitutionStudentAbsenceDetails->aliasField('institution_id') => $params['institution_id'],
                    $InstitutionStudentAbsenceDetails->aliasField('student_id') => $params['student_id'],
                    $InstitutionStudentAbsenceDetails->aliasField('academic_period_id') => $params['academic_period_id'], //POCOR-7128
                    $InstitutionStudentAbsenceDetails->aliasField('education_grade_id') => $params['education_grade_id'], //POCOR-7128
                    $InstitutionStudentAbsenceDetails->aliasField('institution_class_id') => $params['institution_class_id'], //POCOR-7128
                    $InstitutionStudentAbsenceDetails->aliasField('date >=') => $startDate,//POCOR-9298
                    $InstitutionStudentAbsenceDetails->aliasField('date <=') => $endDate//POCOR-9298
                ])
                ->group([$InstitutionStudentAbsenceDetails->aliasField('date')])
                ->enableHydration(false)
                ->all();
            //POCOR-7050 end
            /**POCOR-6685 ends*/
            /**POCOR-7040 ends*/
            $AbsenceTypes = self::getDynamicTableInstance('Institution.AbsenceTypes'); // POCOR-9162
            $absenceTypes = $AbsenceTypes->getCodeList();
            $studentAttendanceMarkedRecords = self::getDynamicTableInstance('student_attendance_marked_records'); // POCOR-9162

            $results = [];
            foreach ($absenceTypes as $key => $code) {
                // initialize all types as 0
                $results[$code]['number_of_days'] = 0;
            }

            $results['TOTAL_ABSENCE']['number_of_days'] = 0;
            $period = array(1, 2);
            $total_count_arr = [];
            if (!empty($studentAbsenceResults)) {
                $totalCount = 0;
                foreach ($studentAbsenceResults as $s_key => $s_value) {
                    $s_value['date'] = $s_value['date']->format('Y-m-d');
                    $totalCount = [];
                    foreach ($period as $p_key => $p_val) {
                        $studentPresentResults = $InstitutionStudentAbsenceDetails
                            ->find()
                            ->where([
                                $InstitutionStudentAbsenceDetails->aliasField('institution_id') => $s_value['institution_id'],
                                $InstitutionStudentAbsenceDetails->aliasField('student_id') => $s_value['student_id'],
                                $InstitutionStudentAbsenceDetails->aliasField('academic_period_id') => $s_value['academic_period_id'],
                                $InstitutionStudentAbsenceDetails->aliasField('date') => $s_value['date'],
                                $InstitutionStudentAbsenceDetails->aliasField('absence_type_id !=') => 3,
                                $InstitutionStudentAbsenceDetails->aliasField('period') => $p_val
                            ])
                            ->enableHydration(false)
                            ->toArray();
                        if (!empty($studentPresentResults)) {
                            $totalCount[] = $studentPresentResults;
                        }
                    }

                    if ($configOption == 2) {
                        //mark present
                        if (count($totalCount) >= 2) {
                            $total_count_arr[] = "'" . $s_value['date'] . "'";
                        }
                    } else if ($configOption == 1) {
                        //mark absent
                        if (count($totalCount) >= 1) {
                            $total_count_arr[] = "'" . $s_value['date'] . "'";
                        }
                    }
                }
            }
            //POCOR-8017::start
            /******** Query for get EXCUSED ***/

            $report_card_id = $params['report_card_id'];
            $institution_class_id = $params['institution_class_id'];
            $student_id = $params['student_id'];
            $institution_id = $params['institution_id'];
            $education_grade_id = $params['education_grade_id'];
            $academic_period_id = $params['academic_period_id'];
            $conn = ConnectionManager::get('default');
            //POCOR-8902 start
        //     $sqlQuery = $conn->execute("SELECT attend_info.academic_period_id
        //     ,attend_info.institution_id
        //     ,attend_info.education_grade_id
        //     ,attend_info.institution_class_id
        //     ,attend_info.student_id
        //     ,report_card_info.report_card_id
        //     ,COUNT(DISTINCT(CASE WHEN attend_info.absence_type_id = 1 THEN attend_info.absence_date END)) excused_absence_counter
        //     ,COUNT(DISTINCT(CASE WHEN attend_info.absence_type_id = 2 THEN attend_info.absence_date END)) unexcused_absence_counter
        //     ,COUNT(DISTINCT(CASE WHEN attend_info.absence_type_id = 3 THEN attend_info.absence_date END)) late_absence_counter
        // FROM
        // (
        //     SELECT institution_student_absence_details.academic_period_id
        //         ,institution_student_absence_details.institution_id
        //         ,institution_student_absence_details.education_grade_id
        //         ,institution_student_absence_details.institution_class_id
        //         ,institution_student_absence_details.student_id
        //         ,institution_student_absence_details.date absence_date
        //         ,institution_student_absence_details.subject_id
        //         ,institution_student_absence_details.absence_type_id
        //         ,period_counter.attendance_per_day period_attendance_per_day
        //         ,subject_counter.subjects_taken
        //         ,attendance_type.value
        //     FROM institution_student_absence_details
        //     INNER JOIN
        //     (
        //         SELECT student_mark_type_status_grades.education_grade_id
        //             ,student_mark_type_statuses.academic_period_id
        //             ,student_attendance_mark_types.attendance_per_day
        //         FROM student_mark_type_status_grades
        //         INNER JOIN student_mark_type_statuses
        //         ON student_mark_type_statuses.id = student_mark_type_status_grades.student_mark_type_status_id
        //         INNER JOIN student_attendance_mark_types
        //         ON student_attendance_mark_types.id = student_mark_type_statuses.student_attendance_mark_type_id
        //         GROUP BY student_mark_type_status_grades.education_grade_id
        //             ,student_mark_type_statuses.academic_period_id
        //     ) period_counter
        //     ON period_counter.education_grade_id = institution_student_absence_details.education_grade_id
        //     AND period_counter.academic_period_id = institution_student_absence_details.academic_period_id
        //     LEFT JOIN
        //     (
        //         SELECT institution_subject_students.academic_period_id
        //             ,institution_subject_students.institution_id
        //             ,institution_subject_students.education_grade_id
        //             ,institution_subject_students.institution_class_id
        //             ,institution_subject_students.student_id
        //             ,COUNT(DISTINCT(institution_subject_students.education_subject_id)) subjects_taken
        //         FROM institution_subject_students
        //         INNER JOIN academic_periods
        //         ON academic_periods.id = institution_subject_students.academic_period_id
        //         WHERE institution_subject_students.academic_period_id = $academic_period_id
        //         AND IF((CURRENT_DATE >= academic_periods.start_date AND CURRENT_DATE <= academic_periods.end_date), institution_subject_students.student_status_id = 1, institution_subject_students.student_status_id IN (1, 7, 6, 8))
        //         GROUP BY institution_subject_students.academic_period_id
        //             ,institution_subject_students.institution_id
        //             ,institution_subject_students.education_grade_id
        //             ,institution_subject_students.institution_class_id
        //             ,institution_subject_students.student_id
        //     ) subject_counter
        //     ON subject_counter.academic_period_id = institution_student_absence_details.academic_period_id
        //     AND subject_counter.institution_id = institution_student_absence_details.institution_id
        //     AND subject_counter.education_grade_id = institution_student_absence_details.education_grade_id
        //     AND subject_counter.institution_class_id = institution_student_absence_details.institution_class_id
        //     AND subject_counter.student_id = institution_student_absence_details.student_id
        //     CROSS JOIN
        //     (
        //         SELECT config_items.value
        //         FROM config_items
        //         WHERE config_items.code LIKE 'calculate_daily_attendance'
        //     ) attendance_type
        //     WHERE institution_student_absence_details.academic_period_id = $academic_period_id
        //     AND institution_student_absence_details.student_id = $student_id
        //     AND institution_student_absence_details.institution_id = $institution_id
        //     AND institution_student_absence_details.institution_class_id = $institution_class_id
        //     AND institution_student_absence_details.education_grade_id = $education_grade_id
        //     GROUP BY institution_student_absence_details.academic_period_id
        //         ,institution_student_absence_details.institution_id
        //         ,institution_student_absence_details.education_grade_id
        //         ,institution_student_absence_details.institution_class_id
        //         ,institution_student_absence_details.student_id
        //         ,institution_student_absence_details.date
        //     HAVING
        //         CASE
        //             WHEN attendance_type.value = 1
        //             THEN COUNT(*) >= 1
        //             ELSE
        //                 CASE WHEN institution_student_absence_details.subject_id = 0
        //                 THEN COUNT(*) >= period_counter.attendance_per_day
        //                 ELSE COUNT(*) >= IFNULL(subject_counter.subjects_taken, 0)
        //                 END
        //         END
        // ) attend_info
        // INNER JOIN
        // (
        //     SELECT report_cards.id report_card_id
        //     FROM report_cards
        //     WHERE report_cards.id = $report_card_id
        // ) report_card_info
        // GROUP BY attend_info.academic_period_id
        //     ,attend_info.institution_id
        //     ,attend_info.education_grade_id
        //     ,attend_info.institution_class_id
        //     ,attend_info.student_id");

        $sqlQuery = $conn->execute("SELECT attend_info.academic_period_id
            ,attend_info.institution_id
            ,attend_info.education_grade_id
            ,attend_info.institution_class_id
            ,attend_info.student_id
            ,report_card_info.report_card_id
            ,COUNT(DISTINCT(CASE WHEN attend_info.absence_type_id = 1 THEN attend_info.absence_date END)) excused_absence_counter
            ,COUNT(DISTINCT(CASE WHEN attend_info.absence_type_id = 2 THEN attend_info.absence_date END)) unexcused_absence_counter
            ,COUNT(DISTINCT(CASE WHEN attend_info.absence_type_id = 3 THEN attend_info.absence_date END)) late_absence_counter
        FROM
        (
            SELECT institution_student_absence_details.academic_period_id
                ,institution_student_absence_details.institution_id
                ,institution_student_absence_details.education_grade_id
                ,institution_student_absence_details.institution_class_id
                ,institution_student_absence_details.student_id
                ,institution_student_absence_details.date absence_date
                ,institution_student_absence_details.subject_id
                ,institution_student_absence_details.absence_type_id
                ,period_counter.attendance_per_day period_attendance_per_day
                ,subject_counter.subjects_taken
                ,attendance_type.value
            FROM institution_student_absence_details
            LEFT JOIN
            (
                SELECT student_mark_type_status_grades.education_grade_id
                    ,student_mark_type_statuses.academic_period_id
                    ,student_attendance_mark_types.attendance_per_day
                FROM student_mark_type_status_grades
                INNER JOIN student_mark_type_statuses
                ON student_mark_type_statuses.id = student_mark_type_status_grades.student_mark_type_status_id
                INNER JOIN student_attendance_mark_types
                ON student_attendance_mark_types.id = student_mark_type_statuses.student_attendance_mark_type_id
                GROUP BY student_mark_type_status_grades.education_grade_id
                    ,student_mark_type_statuses.academic_period_id
            ) period_counter
            ON period_counter.education_grade_id = institution_student_absence_details.education_grade_id
            AND period_counter.academic_period_id = institution_student_absence_details.academic_period_id
            LEFT JOIN
            (
                SELECT institution_subject_students.academic_period_id
                    ,institution_subject_students.institution_id
                    ,institution_subject_students.education_grade_id
                    ,institution_subject_students.institution_class_id
                    ,institution_subject_students.student_id
                    ,COUNT(DISTINCT(institution_subject_students.education_subject_id)) subjects_taken
                FROM institution_subject_students
                INNER JOIN academic_periods
                ON academic_periods.id = institution_subject_students.academic_period_id
                WHERE institution_subject_students.academic_period_id = $academic_period_id
                AND institution_subject_students.student_id = $student_id
                AND institution_subject_students.institution_class_id = $institution_class_id
                AND IF((CURRENT_DATE >= academic_periods.start_date AND CURRENT_DATE <= academic_periods.end_date), institution_subject_students.student_status_id = 1, institution_subject_students.student_status_id IN (1, 7, 6, 8))
                GROUP BY institution_subject_students.academic_period_id
                    ,institution_subject_students.institution_id
                    ,institution_subject_students.education_grade_id
                    ,institution_subject_students.institution_class_id
                    ,institution_subject_students.student_id
            ) subject_counter
            ON subject_counter.academic_period_id = institution_student_absence_details.academic_period_id
            AND subject_counter.institution_id = institution_student_absence_details.institution_id
            AND subject_counter.education_grade_id = institution_student_absence_details.education_grade_id
            AND subject_counter.institution_class_id = institution_student_absence_details.institution_class_id
            AND subject_counter.student_id = institution_student_absence_details.student_id
            LEFT JOIN
            (
                SELECT config_items.value
                FROM config_items
                WHERE config_items.code LIKE 'calculate_daily_attendance'
            ) attendance_type ON 1=1
            WHERE institution_student_absence_details.academic_period_id = $academic_period_id
            AND institution_student_absence_details.student_id = $student_id
            AND institution_student_absence_details.institution_id = $institution_id
            AND institution_student_absence_details.institution_class_id = $institution_class_id
            AND institution_student_absence_details.education_grade_id = $education_grade_id
            AND institution_student_absence_details.date BETWEEN '$startDate' AND '$endDate'
            GROUP BY institution_student_absence_details.academic_period_id
                ,institution_student_absence_details.institution_id
                ,institution_student_absence_details.education_grade_id
                ,institution_student_absence_details.institution_class_id
                ,institution_student_absence_details.student_id
                ,institution_student_absence_details.date
            HAVING
                CASE
                    WHEN attendance_type.value = 1
                    THEN COUNT(*) >= 1
                    ELSE
                        CASE WHEN institution_student_absence_details.subject_id = 0
                        THEN COUNT(*) >= period_counter.attendance_per_day
                        ELSE COUNT(*) >= IFNULL(subject_counter.subjects_taken, 0)
                        END
                END
        ) attend_info
        INNER JOIN
        (
            SELECT report_cards.id report_card_id
            FROM report_cards
            WHERE report_cards.id = $report_card_id
        ) report_card_info
        GROUP BY attend_info.academic_period_id
            ,attend_info.institution_id
            ,attend_info.education_grade_id
            ,attend_info.institution_class_id
            ,attend_info.student_id");
            //POCOR-8902 end
            $getData = $sqlQuery->fetchAll('assoc');
            $results['EXCUSED']['number_of_days'] = $getData[0]['excused_absence_counter'] ?? 0;
            $results['UNEXCUSED']['number_of_days'] = $getData[0]['unexcused_absence_counter'] ?? 0;
            $results['LATE']['number_of_days'] = $getData[0]['late_absence_counter'] ?? 0;
            //POCOR-8017::end
            $results['TOTAL_ABSENCE']['number_of_days'] = count($total_count_arr);
            return $results;
        }
    }

    //POCOR-9885 starts
    /**
     * Total School Days is keyed in on the Academic Period (academic_periods.school_days).
     * National Holidays and Institution Closed Days are counted within the report card date range.
     * Only working weekdays (config first_day_of_week / days_per_week) are counted. A date is closed when it
     * has calendar events whose type does not require attendance and no event that does (same rule as
     * CalendarEventDatesTable::isSchoolClosed). A date closed nationally is not counted again for the institution.
     * Placeholders: ${ReportCardSchoolDays.total_school_days}, .national_holidays, .institution_closed_days
     */
    public function onExcelTemplateInitialiseReportCardSchoolDays(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['institution_id']) && isset($params['academic_period_id'])
            && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {
            $startDate = $extra['report_card_start_date']->format('Y-m-d');
            $endDate = $extra['report_card_end_date']->format('Y-m-d');

            $AcademicPeriods = self::getDynamicTableInstance('AcademicPeriod.AcademicPeriods');
            $workingDays = $AcademicPeriods->getWorkingDaysOfWeek();
            $schoolDays = $AcademicPeriods->find()
                ->select([$AcademicPeriods->aliasField('school_days')])
                ->where([$AcademicPeriods->aliasField('id') => $params['academic_period_id']])
                ->first()?->school_days; // SOGYMOE-590: no extract() on a query (deprecated in CakePHP 5)

            $conn = ConnectionManager::get('default');
            $events = $conn->execute(
                "SELECT calendar_event_dates.date, calendar_events.institution_id, calendar_types.is_attendance_required
                FROM calendar_event_dates
                INNER JOIN calendar_events ON calendar_events.id = calendar_event_dates.calendar_event_id
                INNER JOIN calendar_types ON calendar_types.id = calendar_events.calendar_type_id
                WHERE calendar_event_dates.date BETWEEN :start_date AND :end_date
                AND calendar_events.institution_id IN (-1, :institution_id)
                AND " . \App\Model\Table\CalendarsTable::institutionEventsCondition('calendar_events', $params['institution_id']),
                ['start_date' => $startDate, 'end_date' => $endDate, 'institution_id' => $params['institution_id']]
            )->fetchAll('assoc');

            $openDates = $nationalClosedDates = $institutionClosedDates = [];
            foreach ($events as $row) {
                $date = date('Y-m-d', strtotime($row['date']));
                if ($row['is_attendance_required'] == 1) {
                    $openDates[$date] = true;
                } elseif ($row['institution_id'] == -1) {
                    $nationalClosedDates[$date] = true;
                } else {
                    $institutionClosedDates[$date] = true;
                }
            }

            $results = ['total_school_days' => (int)$schoolDays, 'national_holidays' => 0, 'institution_closed_days' => 0];
            $current = new \DateTime($startDate);
            $last = new \DateTime($endDate);
            while ($current <= $last) {
                $date = $current->format('Y-m-d');
                if (in_array($current->format('l'), $workingDays) && !isset($openDates[$date])) {
                    if (isset($nationalClosedDates[$date])) {
                        $results['national_holidays']++;
                    } elseif (isset($institutionClosedDates[$date])) {
                        $results['institution_closed_days']++;
                    }
                }
                $current->modify('+1 day');
            }
            return $results;
        }
    }

    /**
     * One row per attendance period of the report card's grade (student_attendance_per_day_periods, in configured
     * order) with the number of days the student was Excused / Unexcused / Late in that period.
     * A grade can use different attendance setups during the academic period (date_enabled - date_disabled), so the
     * periods of every setup active within the report card date range are listed, each period number once.
     */
    public function onExcelTemplateInitialiseStudentAbsencesByPeriod(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['institution_class_id']) && isset($params['institution_id']) && isset($params['student_id'])
            && isset($params['academic_period_id']) && isset($extra['report_card_education_grade_id'])
            && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {
            $conn = ConnectionManager::get('default');
            // listed for every grade, since absences can be marked by both period and subject
            $setupPeriods = $conn->execute(
                "SELECT student_attendance_per_day_periods.period AS id, student_attendance_per_day_periods.name
                FROM student_mark_type_statuses
                INNER JOIN student_mark_type_status_grades ON student_mark_type_status_grades.student_mark_type_status_id = student_mark_type_statuses.id
                INNER JOIN student_attendance_per_day_periods ON student_attendance_per_day_periods.student_attendance_mark_type_id = student_mark_type_statuses.student_attendance_mark_type_id
                WHERE student_mark_type_status_grades.education_grade_id = :education_grade_id
                AND student_mark_type_statuses.academic_period_id = :academic_period_id
                AND (student_mark_type_statuses.date_enabled IS NULL OR student_mark_type_statuses.date_enabled <= :end_date)
                AND (student_mark_type_statuses.date_disabled IS NULL OR student_mark_type_statuses.date_disabled >= :start_date)
                ORDER BY student_mark_type_statuses.date_enabled, student_attendance_per_day_periods.`order`, student_attendance_per_day_periods.period",
                [
                    'education_grade_id' => $extra['report_card_education_grade_id'],
                    'academic_period_id' => $params['academic_period_id'],
                    'start_date' => $extra['report_card_start_date']->format('Y-m-d'),
                    'end_date' => $extra['report_card_end_date']->format('Y-m-d')
                ]
            )->fetchAll('assoc');

            // absences are stored by period number, so a period shared by several setups is listed once (first name wins)
            $periods = [];
            foreach ($setupPeriods as $period) {
                if (!isset($periods[$period['id']])) {
                    $periods[$period['id']] = $period;
                }
            }
            // no attendance configuration = Period 1 (same as StudentAttendanceMarkTypesTable::getAttendancePerDayByClass)
            if (empty($periods)) {
                $periods[1] = ['id' => 1, 'name' => __('Period') . ' 1'];
            }

            $counts = $this->getStudentAbsenceDayCounts($params, $extra, 'period', false);
            // absences recorded under a period no longer in the setup are still listed, so totals match the General sheet
            foreach (array_diff(array_keys($counts), array_keys($periods)) as $periodId) {
                $periods[$periodId] = ['id' => $periodId, 'name' => __('Period') . ' ' . $periodId];
            }
            $entity = [];
            foreach ($periods as $period) {
                $entity[] = array_merge(['id' => $period['id'], 'name' => $period['name']], $counts[$period['id']] ?? $this->emptyAbsenceDayCounts());
            }
            return $entity;
        }
    }

    /**
     * One row per subject the student is enrolled in for the report card's class and grade, with the number of
     * days the student was Excused / Unexcused / Late in that subject (subject attendance).
     */
    public function onExcelTemplateInitialiseStudentAbsencesBySubject(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['institution_class_id']) && isset($params['institution_id']) && isset($params['student_id'])
            && isset($params['academic_period_id']) && isset($extra['report_card_education_grade_id'])
            && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {
            $conn = ConnectionManager::get('default');
            $subjects = $conn->execute(
                "SELECT institution_subjects.id, institution_subjects.name
                FROM institution_subject_students
                INNER JOIN institution_subjects ON institution_subjects.id = institution_subject_students.institution_subject_id
                INNER JOIN academic_periods ON academic_periods.id = institution_subject_students.academic_period_id
                WHERE institution_subject_students.student_id = :student_id
                AND IF((CURRENT_DATE >= academic_periods.start_date AND CURRENT_DATE <= academic_periods.end_date), institution_subject_students.student_status_id = 1, institution_subject_students.student_status_id IN (1, 7, 6, 8))
                AND institution_subject_students.institution_class_id = :institution_class_id
                AND institution_subject_students.institution_id = :institution_id
                AND institution_subject_students.academic_period_id = :academic_period_id
                AND institution_subject_students.education_grade_id = :education_grade_id
                GROUP BY institution_subjects.id, institution_subjects.name
                ORDER BY institution_subjects.name",
                [
                    'student_id' => $params['student_id'],
                    'institution_class_id' => $params['institution_class_id'],
                    'institution_id' => $params['institution_id'],
                    'academic_period_id' => $params['academic_period_id'],
                    'education_grade_id' => $extra['report_card_education_grade_id']
                ]
            )->fetchAll('assoc');

            // institution_student_absence_details.subject_id holds institution_subjects.id (0 = period attendance)
            $counts = $this->getStudentAbsenceDayCounts($params, $extra, 'subject_id', true);
            $entity = [];
            foreach ($subjects as $subject) {
                $entity[] = array_merge(['id' => $subject['id'], 'name' => $subject['name']], $counts[$subject['id']] ?? $this->emptyAbsenceDayCounts());
            }
            return $entity;
        }
    }

    /**
     * Distinct absence dates per absence type in the report card range, grouped by $groupField ('period' or 'subject_id').
     * Same class/grade/period filter as InstitutionStudentAbsences, so the numbers agree with the General sheet totals.
     * Returns [group value => ['excused' => n, 'unexcused' => n, 'late' => n]].
     */
    private function getStudentAbsenceDayCounts(array $params, ArrayObject $extra, string $groupField, bool $isSubject): array
    {
        $AbsenceTypes = self::getDynamicTableInstance('Institution.AbsenceTypes');
        $absenceTypes = $AbsenceTypes->getCodeList();

        $conn = ConnectionManager::get('default');
        $rows = $conn->execute(
            "SELECT $groupField AS group_id, absence_type_id, COUNT(DISTINCT date) AS number_of_days
            FROM institution_student_absence_details
            WHERE student_id = :student_id
            AND institution_id = :institution_id
            AND academic_period_id = :academic_period_id
            AND institution_class_id = :institution_class_id
            AND education_grade_id = :education_grade_id
            AND subject_id " . ($isSubject ? '<> 0' : '= 0') . "
            AND date BETWEEN :start_date AND :end_date
            GROUP BY $groupField, absence_type_id",
            [
                'student_id' => $params['student_id'],
                'institution_id' => $params['institution_id'],
                'academic_period_id' => $params['academic_period_id'],
                'institution_class_id' => $params['institution_class_id'],
                'education_grade_id' => $extra['report_card_education_grade_id'],
                'start_date' => $extra['report_card_start_date']->format('Y-m-d'),
                'end_date' => $extra['report_card_end_date']->format('Y-m-d')
            ]
        )->fetchAll('assoc');

        $counts = [];
        foreach ($rows as $row) {
            $code = strtolower($absenceTypes[$row['absence_type_id']] ?? '');
            if (!in_array($code, ['excused', 'unexcused', 'late'])) {
                continue;
            }
            if (!isset($counts[$row['group_id']])) {
                $counts[$row['group_id']] = $this->emptyAbsenceDayCounts();
            }
            $counts[$row['group_id']][$code] = (int)$row['number_of_days'];
        }
        return $counts;
    }

    /**
     * Zero counts are '0.0', not 0: ExcelReportBehavior::isEmptyMatchData() treats an all-0 match column as empty and
     * renders one blank cell. '0.0' is not empty() and Excel stores it as the number 0, so the cells show 0.
     */
    private function emptyAbsenceDayCounts(): array
    {
        return ['excused' => '0.0', 'unexcused' => '0.0', 'late' => '0.0'];
    }
    //POCOR-9885 ends

    public function onExcelTemplateInitialiseCompetencyTemplates(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['academic_period_id']) && isset($extra['report_card_education_grade_id']) && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {
            $CompetencyTemplates = self::getDynamicTableInstance('Competency.CompetencyTemplates'); // POCOR-9162

            $query = $CompetencyTemplates->find()
                ->innerJoinWith('Periods')
                ->where([
                    'CompetencyTemplates.academic_period_id' => $params['academic_period_id'],
                    'CompetencyTemplates.education_grade_id' => $extra['report_card_education_grade_id'],
                    'Periods.start_date >=' => $extra['report_card_start_date'],
                    'Periods.end_date <=' => $extra['report_card_end_date']
                ])
                ->group(['CompetencyTemplates.id']);

            $results = $query->toArray();

            if (!empty($results)) {
                $extra['competency_templates_ids'] = array_column($results, 'id');
            }

            return $results;
        }
    }


    //POCOR-7315::Start
    public function onExcelTemplateInitialiseAttendanceAge(EventInterface $event, array $params, ArrayObject $extra)
    {
        $EducationGradesTable = self::getDynamicTableInstance('Education.EducationGrades'); // POCOR-9162
        $ConfigItemsTable = self::getDynamicTableInstance('Configuration.ConfigItems'); // POCOR-9162
        $results = [];
        $EducationGrades = $EducationGradesTable->get($params['education_grade_id']);
        $AgePlus = $ConfigItemsTable->find()->where(['code' => 'admission_age_plus'])->first();
        $AgeMinus = $ConfigItemsTable->find()->where(['code' => 'admission_age_minus'])->first();

        $finalAgePlus = $EducationGrades->admission_age + $AgePlus->value;
        $finalAgeMinus = $EducationGrades->admission_age - $AgeMinus->value;
        if ($finalAgeMinus < 0) {
            $finalAgeMinus = 0;
        }
        $results['age_plus'] = $finalAgePlus;
        $results['age_minus'] = $finalAgeMinus;
        return $results;

    }
    //POCOR-7315::END
    //POCOR-7315::Start
    public function onExcelTemplateInitialiseCompetencyPeriodsByTemplate(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['academic_period_id']) && isset($extra['competency_templates_ids']) && !empty($extra['competency_templates_ids']) && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {
            $CompetencyPeriods = self::getDynamicTableInstance('Competency.CompetencyPeriods'); // POCOR-9162
            $AbsenceTypesTable = self::getDynamicTableInstance('absence_types'); // POCOR-9162
            $InstitutionStudentAbsenceDays = self::getDynamicTableInstance('institution_student_absence_days'); // POCOR-9162
            $conn = ConnectionManager::get('default');
            $entity = $CompetencyPeriods->find()
                ->select([
                    'id' => $CompetencyPeriods->aliasField('id'),
                    'name' => $CompetencyPeriods->aliasField('name'),
                    'start_date' => $CompetencyPeriods->aliasField('start_date'),
                    'end_date' => $CompetencyPeriods->aliasField('end_date'),
                ])
                ->where([
                    $CompetencyPeriods->aliasField('academic_period_id') => $params['academic_period_id'],
                    $CompetencyPeriods->aliasField('competency_template_id IN ') => $extra['competency_templates_ids'],
                    $CompetencyPeriods->aliasField('start_date >= ') => $extra['report_card_start_date'],
                    $CompetencyPeriods->aliasField('end_date <= ') => $extra['report_card_end_date']
                ]);

            if ($entity->count() > 0) {
                $extra['competency_periods_ids'] = $entity->all()->extract('id')->toArray();
            }
            $AbsenceTypeExcused = $AbsenceTypesTable->find()->where(['code' => 'EXCUSED'])->first();
            $AbsenceTypeUnexcused = $AbsenceTypesTable->find()->where(['code' => 'UNEXCUSED'])->first();
            $AbsenceTypeLate = $AbsenceTypesTable->find()->where(['code' => 'LATE'])->first();

            $entity = $entity->toArray();
            foreach ($entity as $k => $row) {
                $start_date = date("Y-m-d", strtotime($row['start_date']));
                $end_date = date("Y-m-d", strtotime($row['end_date']));
                $competenID = $row['id'];
                $stuID = $params['student_id'];

                $noOFExcusedDays = $InstitutionStudentAbsenceDays->find('all', [
                    'conditions' => [
                        'student_id' => $params['student_id'],
                        'institution_id' => $params['institution_id'],
                        'absence_type_id' => $AbsenceTypeExcused->id,
                        'start_date >=' => $start_date,
                        'end_date <=' => $end_date,
                    ]
                ])->count();

                $noOFUnexcusedDays = $InstitutionStudentAbsenceDays->find('all', [
                    'conditions' => [
                        'student_id' => $params['student_id'],
                        'institution_id' => $params['institution_id'],
                        'absence_type_id' => $AbsenceTypeUnexcused->id,
                        'start_date >=' => $start_date,
                        'end_date <=' => $end_date
                    ]
                ])->count();

                $noOFLateDays = $InstitutionStudentAbsenceDays->find('all', [
                    'conditions' => [
                        'student_id' => $params['student_id'],
                        'institution_id' => $params['institution_id'],
                        'absence_type_id' => $AbsenceTypeLate->id,
                        'start_date >=' => $start_date,
                        'end_date <=' => $end_date
                    ]
                ])->count();

                //TOTAL Full DAYS  ABSENCE

                $result11 = $conn->execute("SELECT
                subq.academic_period_id
                ,student_id
                ,institution_class_id
                ,institution_id
                ,SUM(full_day_absent) absent_days
                ,competency_periods.id competency_period_id
                FROM
                    (
                     SELECT
                    institution_class_students.academic_period_id
                    ,institution_class_students.student_id
                    ,student_attendance_marked_records.date
                    ,student_attendance_marked_records.institution_class_id
                    ,student_attendance_marked_records.institution_id
                    , IF(config_items.value = 1 AND count(institution_student_absence_details.date) >=1,'1',
                            IF(config_items.value = 1 AND count(institution_student_absence_details.date) =0,'0',
                                IF(config_items.value = 2 AND (count(student_attendance_marked_records.date) - count(institution_student_absence_details.date)) >=1, '0',
                                    IF(config_items.value = 2 AND count(institution_student_absence_details.date) >=1,'1','0'))))AS full_day_absent
                    FROM institution_class_students
                    INNER JOIN student_attendance_marked_records ON institution_class_students.institution_class_id = student_attendance_marked_records.institution_class_id
                    INNER JOIN config_items ON config_items.code = 'calculate_daily_attendance'
                    LEFT JOIN institution_student_absence_details
                    ON institution_student_absence_details.student_id = institution_class_students.student_id
                    AND institution_student_absence_details.date = student_attendance_marked_records.date
                    AND institution_student_absence_details.institution_class_id = institution_class_students.institution_class_id
                    AND institution_student_absence_details.period = student_attendance_marked_records.period
                    AND institution_student_absence_details.absence_type_id != 3
                    WHERE institution_class_students.student_status_id = 1
                    GROUP BY institution_class_students.student_id,student_attendance_marked_records.date
                    ) AS subq
                    INNER JOIN competency_periods ON subq.date BETWEEN competency_periods.start_date AND competency_periods.end_date
                    WHERE subq.student_id = $stuID
                GROUP BY subq.academic_period_id,student_id,institution_class_id,institution_id,competency_periods.id
                ORDER BY subq.academic_period_id DESC");

                $rowsss = $result11->fetchAll('assoc');
                $totalDAys = '';
                foreach ($rowsss as $rowss) {
                    if ($rowss['competency_period_id'] == $competenID) {
                        $totalDAys = $rowss['absent_days'];
                    }
                }
                $entity[$k]['start_date'] = $start_date;
                $entity[$k]['end_date'] = $end_date;
                $entity[$k]['excused'] = $noOFExcusedDays;
                $entity[$k]['unexcused'] = $noOFUnexcusedDays;
                $entity[$k]['late'] = $noOFLateDays;
                $entity[$k]['total'] = $totalDAys; //POCOR-7471

            }

            return $entity;
        }
    }

    //POCOR-7315::END

    public function onExcelTemplateInitialiseCompetencyPeriods(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['academic_period_id']) && isset($extra['competency_templates_ids']) && !empty($extra['competency_templates_ids']) && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {
            $CompetencyPeriods = self::getDynamicTableInstance('Competency.CompetencyPeriods'); // POCOR-9162

            $entity = $CompetencyPeriods->find()
                ->where([
                    $CompetencyPeriods->aliasField('academic_period_id') => $params['academic_period_id'],
                    $CompetencyPeriods->aliasField('competency_template_id IN ') => $extra['competency_templates_ids'],
                    $CompetencyPeriods->aliasField('start_date >= ') => $extra['report_card_start_date'],
                    $CompetencyPeriods->aliasField('end_date <= ') => $extra['report_card_end_date']
                ]);

            if ($entity->count() > 0) {
                $extra['competency_periods_ids'] = $entity->all()->extract('id')->toArray();
            }
            return $entity->toArray();
        }
    }

    public function onExcelTemplateInitialiseCompetencyItems(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['academic_period_id']) && isset($extra['competency_templates_ids']) && !empty($extra['competency_templates_ids']) && isset($extra['competency_periods_ids']) && !empty($extra['competency_periods_ids'])) {
            $CompetencyItems = self::getDynamicTableInstance('Competency.CompetencyItems'); // POCOR-9162

            // only get items in periods within the report card date
            $entity = $CompetencyItems->find()
                ->select(['competency_period_id' => 'Periods.id'])
                ->innerJoinWith('Periods')
                ->where([
                    $CompetencyItems->aliasField('academic_period_id') => $params['academic_period_id'],
                    $CompetencyItems->aliasField('competency_template_id IN ') => $extra['competency_templates_ids'],
                    'Periods.id IN' => $extra['competency_periods_ids']
                ])
                ->enableAutoFields(true)
                ->toArray();
            return $entity;
        }
    }

    public function onExcelTemplateInitialiseCompetencyCriterias(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['academic_period_id']) && isset($extra['competency_templates_ids']) && !empty($extra['competency_templates_ids']) && isset($extra['competency_periods_ids']) && !empty($extra['competency_periods_ids'])) {
            $CompetencyCriterias = self::getDynamicTableInstance('Competency.CompetencyCriterias'); // POCOR-9162

            // only get criterias linked to items in periods within the report card date
            $entity = $CompetencyCriterias->find()
                ->select(['competency_period_id' => 'Periods.id'])
                ->innerJoinWith('Items.Periods')
                ->where([
                    $CompetencyCriterias->aliasField('academic_period_id') => $params['academic_period_id'],
                    $CompetencyCriterias->aliasField('competency_template_id IN ') => $extra['competency_templates_ids'],
                    'Periods.id IN' => $extra['competency_periods_ids']
                ])
                ->enableAutoFields(true)
                ->toArray();
            return $entity;
        }
    }

    public function onExcelTemplateInitialiseStudentCompetencyPeriodComments(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($extra['competency_templates_ids']) && !empty($extra['competency_templates_ids']) && isset($extra['competency_periods_ids']) && !empty($extra['competency_periods_ids']) && isset($params['student_id']) && isset($params['institution_id']) && isset($params['academic_period_id'])) {
            $CompetencyPeriodComments = self::getDynamicTableInstance('Institution.InstitutionCompetencyPeriodComments'); // POCOR-9162

            $entity = $CompetencyPeriodComments->find()
                ->where([
                    $CompetencyPeriodComments->aliasField('competency_template_id IN ') => $extra['competency_templates_ids'],
                    $CompetencyPeriodComments->aliasField('competency_period_id IN ') => $extra['competency_periods_ids'],
                    $CompetencyPeriodComments->aliasField('student_id') => $params['student_id'],
                    $CompetencyPeriodComments->aliasField('institution_id') => $params['institution_id'],
                    $CompetencyPeriodComments->aliasField('academic_period_id') => $params['academic_period_id'],
                ])
                ->toArray();

            return $entity;
        }
    }

    public function onExcelTemplateInitialiseStudentCompetencyItemComments(
        EventInterface $event,
        array $params,
        ArrayObject $extra
    ) {
        if (
            !empty($extra['competency_templates_ids']) &&
            !empty($extra['competency_periods_ids']) &&
            !empty($params['student_id']) &&
            !empty($params['institution_id']) &&
            !empty($params['academic_period_id'])
        ) {
            $Table = self::getDynamicTableInstance('Institution.InstitutionCompetencyItemComments');

            $rows = $Table->find()
                ->where([
                    $Table->aliasField('competency_template_id IN') => $extra['competency_templates_ids'],
                    $Table->aliasField('competency_period_id IN')   => $extra['competency_periods_ids'],
                    $Table->aliasField('student_id')                => $params['student_id'],
                    $Table->aliasField('institution_id')            => $params['institution_id'],
                    $Table->aliasField('academic_period_id')        => $params['academic_period_id'],
                ])
                ->toArray();

            // ----------------------------------------
            // SAFETY MODE: create structured empty rows
            // ----------------------------------------
            if (empty($rows)) {
                $rows = $this->buildEmptyCommentsRows($extra, $Table, $params);
            }

            return $rows;
        }

        return [];
    }



    public function onExcelTemplateInitialiseCompetencyCriteriasWithResults(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['student_id']) && isset($params['institution_id']) && isset($params['academic_period_id']) && isset($extra['competency_templates_ids']) && !empty($extra['competency_templates_ids']) && isset($extra['competency_periods_ids']) && !empty($extra['competency_periods_ids']) && isset($params['academic_period_id'])) {
            $CompetencyCriterias = self::getDynamicTableInstance('Competency.CompetencyCriterias'); // POCOR-9162

            // only get criterias linked to items in periods within the report card date
            $entity = $CompetencyCriterias->find()
                ->select(['competency_period_id' => 'CompetencyPeriods.id'])
                ->innerJoin(
                    ['InstitutionCompetencyResults' => 'institution_competency_results'],
                    [
                        $CompetencyCriterias->aliasField('id = ') . 'InstitutionCompetencyResults.competency_criteria_id',
                        $CompetencyCriterias->aliasField('academic_period_id = ') . 'InstitutionCompetencyResults.academic_period_id',
                        $CompetencyCriterias->aliasField('competency_item_id = ') . 'InstitutionCompetencyResults.competency_item_id',
                        $CompetencyCriterias->aliasField('competency_template_id = ') . 'InstitutionCompetencyResults.competency_template_id',
                    ]
                )
                ->innerJoin(
                    ['CompetencyItems' => 'competency_items'],
                    [
                        $CompetencyCriterias->aliasField('competency_item_id = ') . 'CompetencyItems.id',
                        $CompetencyCriterias->aliasField('competency_template_id = ') . 'CompetencyItems.competency_template_id',
                        $CompetencyCriterias->aliasField('academic_period_id = ') . 'CompetencyItems.academic_period_id'
                    ]
                )
                ->innerJoin(
                    ['CompetencyItemsPeriods' => 'competency_items_periods'],
                    [
                        'CompetencyItemsPeriods.competency_item_id = CompetencyItems.id',
                        'CompetencyItemsPeriods.competency_template_id = CompetencyItems.competency_template_id',
                        'CompetencyItemsPeriods.academic_period_id = CompetencyItems.academic_period_id'
                    ]
                )
                ->innerJoin(
                    ['CompetencyPeriods' => 'competency_periods'],
                    [
                        'CompetencyPeriods.id = CompetencyItemsPeriods.competency_period_id',
                        'CompetencyPeriods.id = InstitutionCompetencyResults.competency_period_id',
                        'CompetencyPeriods.academic_period_id = CompetencyItemsPeriods.academic_period_id'
                    ]
                )
                ->where([
                    'InstitutionCompetencyResults.competency_grading_option_id > 0',
                    'InstitutionCompetencyResults.student_id = ' . $params['student_id'],
                    $CompetencyCriterias->aliasField('competency_template_id IN ') => $extra['competency_templates_ids'],
                    'CompetencyPeriods.id IN' => $extra['competency_periods_ids'],
                    'InstitutionCompetencyResults.institution_id = ' . $params['institution_id'],
                    $CompetencyCriterias->aliasField('academic_period_id') => $params['academic_period_id']
                ])
                ->enableAutoFields(true)
                ->toArray();
            return $entity;
        }
    }

    private function buildEmptyCommentsRows(ArrayObject $extra, $Table, array $params)
    {
        $result = [];

        $templateIds = (array)$extra['competency_templates_ids'];
        $periodIds   = (array)$extra['competency_periods_ids'];

        // Optional: competency items & criteria (if available in vars)
        $items = $extra['vars']['CompetencyItems']['id'] ?? [];
        $criterias = $extra['vars']['CompetencyCriterias']['id'] ?? [];

        foreach ($templateIds as $templateId) {
            foreach ($periodIds as $periodId) {

                foreach ($items as $itemId) {

                    // If there are no criteria — still return one entity
                    if (empty($criterias)) {
                        $result[] = $Table->newEntity([
                            'competency_template_id' => $templateId,
                            'competency_period_id'   => $periodId,
                            'competency_item_id'     => $itemId,
                            'competency_criteria_id' => null,
                            'student_id'             => $params['student_id'],
                            'institution_id'         => $params['institution_id'],
                            'academic_period_id'     => $params['academic_period_id'],
                            'comments'               => ""
                        ]);
                    } else {
                        foreach ($criterias as $criteriaId) {
                            $result[] = $Table->newEntity([
                                'competency_template_id' => $templateId,
                                'competency_period_id'   => $periodId,
                                'competency_item_id'     => $itemId,
                                'competency_criteria_id' => $criteriaId,
                                'student_id'             => $params['student_id'],
                                'institution_id'         => $params['institution_id'],
                                'academic_period_id'     => $params['academic_period_id'],
                                'comments'               => ""
                            ]);
                        }
                    }

                }

            }
        }

        return $result;
    }


    public function onExcelTemplateInitialiseStudentCompetencyResults(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($extra['competency_templates_ids']) && !empty($extra['competency_templates_ids']) && isset($extra['competency_periods_ids']) && !empty($extra['competency_periods_ids']) && isset($params['student_id']) && isset($params['institution_id']) && isset($params['academic_period_id'])) {
            $StudentCompetencyResults = self::getDynamicTableInstance('Institution.InstitutionCompetencyResults'); // POCOR-9162

            $entity = $StudentCompetencyResults->find()
                ->contain('CompetencyGradingOptions')
                ->where([
                    $StudentCompetencyResults->aliasField('competency_template_id IN ') => $extra['competency_templates_ids'],
                    $StudentCompetencyResults->aliasField('competency_period_id IN ') => $extra['competency_periods_ids'],
                    $StudentCompetencyResults->aliasField('student_id') => $params['student_id'],
                    $StudentCompetencyResults->aliasField('institution_id') => $params['institution_id'],
                    $StudentCompetencyResults->aliasField('academic_period_id') => $params['academic_period_id'],
                ])
                ->toArray();

            return $entity;
        }
    }

    public function onExcelTemplateInitialiseAssessments(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['academic_period_id']) && isset($extra['report_card_education_grade_id'])) {
            $Assessments = self::getDynamicTableInstance('Assessment.Assessments'); // POCOR-9162

            $entity = $Assessments->find()
                ->where([
                    $Assessments->aliasField('academic_period_id') => $params['academic_period_id'],
                    $Assessments->aliasField('education_grade_id') => $extra['report_card_education_grade_id']
                ])
                ->first();

            if (!empty($entity)) {
                $extra['assessment_id'] = $entity->id;
            }
            return $entity;
        }
    }

    public function onExcelTemplateInitialiseAssessmentPeriods(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($extra['assessment_id']) && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {
            $AssessmentPeriods = self::getDynamicTableInstance('Assessment.AssessmentPeriods'); // POCOR-9162

            // Fetch the query result using all() to get the actual result set
            $query = $AssessmentPeriods->find()
                ->where([
                    'assessment_id' => $extra['assessment_id'],
                    'start_date >=' => $extra['report_card_start_date'],
                    'end_date <=' => $extra['report_card_end_date']
                ])
                ->order(['start_date'])
                ->disableHydration(); // POCOR_9252
            $results = $query->toArray();
            $only_results = $results;
// grab the last entity // POCOR_9252 start
            $last = end($results);

// clone it so you don’t modify the original
            $total = $last;

// override the bits you want
            $total['id']   = 0;
            $total['name'] = __('Total Period Mark');
            $total['weight'] = 0;

// append it
            $results[] = $total;
            if (!empty($results)) {
                $extra['full_assessment_period_ids'] = array_column($results, 'weight', 'id');
                $extra['assessment_period_ids'] = array_column($only_results, 'weight', 'id');
            }
            // POCOR_9252 end

            return $only_results;
        }
    }




    public function onExcelTemplateInitialiseAssessmentItems(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($extra['assessment_id']) && isset($params['institution_class_id'])) {
            $AssessmentItems = self::getDynamicTableInstance('Assessment.AssessmentItems'); // POCOR-9162
            $StudentSubjects = self::getDynamicTableInstance('Institution.InstitutionSubjectStudents'); // POCOR-9162
            $entity = $AssessmentItems
                ->find('assessmentItemsInClass', [
                    'assessment_id' => $extra['assessment_id'],
                    'class_id' => $params['institution_class_id']
                ])
                //POCOR-5056 starts
                ->innerJoin([$StudentSubjects->getAlias() => $StudentSubjects->getTable()], [
                    $StudentSubjects->aliasField('education_subject_id = ') . $AssessmentItems->aliasField('education_subject_id')
                ])
                ->where([
                    $StudentSubjects->aliasField('student_id') => $params['student_id'],
                    // POCOR-6462
                    $StudentSubjects->aliasField('education_grade_id') => $params['education_grade_id']
                    // POCOR-6462
                ])
                //POCOR-5056 end

                ->toArray();
            return $entity;
        }
    }

    public function onExcelTemplateInitialiseSubjectTeacher(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($extra['assessment_id']) && isset($params['institution_class_id'])) {
            //Start: POCOR-6769
            /*$AssessmentItems = self::getDynamicTableInstance('Assessment.AssessmentItems');
            $StudentSubjects = self::getDynamicTableInstance('Institution.InstitutionSubjectStudents');
            $AssessmentItemData = $AssessmentItems
                ->find('assessmentItemsInClass', [
                    'assessment_id' => $extra['assessment_id'],
                    'class_id' => $params['institution_class_id']
                ])
                ->select([
                    'education_subject_id' => $StudentSubjects->aliasField('education_subject_id'),
                    'institution_subject_id' => $StudentSubjects->aliasField('institution_subject_id'),
                ])
                ->innerJoin([$StudentSubjects->getAlias() => $StudentSubjects->getTable()], [
                    $StudentSubjects->aliasField('education_subject_id = ') . $AssessmentItems->aliasField('education_subject_id')
                ])
                ->where([
                    $StudentSubjects->aliasField('student_id') => $params['student_id'],
                    $StudentSubjects->aliasField('institution_class_id') => $params['institution_class_id']
                ])
                ->group('education_subject_id')

                ->toArray();*/
            $SubjectStudents = self::getDynamicTableInstance('Institution.InstitutionSubjectStudents'); // POCOR-9162
            $AssessmentItemData = $SubjectStudents->find()
                ->where([
                    $SubjectStudents->aliasField('student_id') => $params['student_id'],
                    $SubjectStudents->aliasField('institution_class_id') => $params['institution_class_id'],
                    $SubjectStudents->aliasField('institution_id') => $params['institution_id'],
                    $SubjectStudents->aliasField('academic_period_id') => $params['academic_period_id'],
                    $SubjectStudents->aliasField('education_grade_id') => $extra['report_card_education_grade_id']
                ])
                ->contain([
                    'EducationSubjects', 'InstitutionSubjects'
                ])
                ->enableHydration(false)
                ->toArray();
            //End: POCOR-6769
            //POCOR-6327 starts
            if (empty($AssessmentItemData)) {
                $entity = [];
                return $entity;
            }//POCOR-6327 ends

            $Staff = self::getDynamicTableInstance('institution_staff'); //POCOR-7157
            $endAssignment = self::getDynamicTableInstance('staff_statuses')->findByCode('END_OF_ASSIGNMENT')->first()->id; //POCOR-7157 pass this in where clause
            $StudentSubjectStaff = self::getDynamicTableInstance('institution_subject_staff');

            // First pass: current (non-ended) teacher per subject. Subjects with none are
            // collected for a single batched fallback lookup below, instead of one fallback
            // query per empty subject.
            $currentTeacherDataBySubject = [];
            $subjectIdsNeedingFallback = [];
            foreach ($AssessmentItemData as $value) {
                $subjectId = $value['institution_subject_id'];
                $StudentSubjectStaffData = $StudentSubjectStaff->find()
                    ->select([
                        'staff_id' => $StudentSubjectStaff->aliasField('staff_id'),
                        'institution_subject_id' => $StudentSubjectStaff->aliasField('institution_subject_id'),
                        'first_name' => 'SecurityUsers.first_name',
                        'last_name' => 'SecurityUsers.last_name',
                        'preferred_name' => 'SecurityUsers.preferred_name',
                        'gender_id' => 'SecurityUsers.gender_id', // POCOR[7033]
                    ])
                    ->innerJoin([$Staff->getAlias() => $Staff->getTable()],
                        [$Staff->aliasField('staff_id = ') . $StudentSubjectStaff->aliasField('staff_id')])
                    ->innerJoin(['SecurityUsers' => 'security_users'], [
                        'SecurityUsers.id = ' . $StudentSubjectStaff->aliasField('staff_id')
                    ])
                    ->where([
                        $StudentSubjectStaff->aliasField('institution_subject_id') => $subjectId,
                        // Client requirement (POCOR-9922): if there is a current teacher, show
                        // the current teacher; if not, show the past teacher - never both. A
                        // teacher only counts as "current" here if NEITHER signal says
                        // otherwise: their own subject assignment hasn't been explicitly ended
                        // (its own end_date), AND their institution employment hasn't ended.
                        // Checking staff_status_id alone let an explicitly-reassigned teacher
                        // (subject end_date set to a past date) still show up as "current"
                        // whenever that same person also happens to have a second, unrelated
                        // institution_staff row that's still active - confirmed live: a staff
                        // member with two overlapping employment stints at one institution
                        // (one ended today, one from years earlier never closed) passed this
                        // check via the still-open stint even though their subject assignment
                        // had just been explicitly ended.
                        'OR' => [
                            $StudentSubjectStaff->aliasField('end_date') . ' IS NULL',
                            $StudentSubjectStaff->aliasField('end_date >=') => date('Y-m-d')
                        ],
                        $Staff->aliasField('staff_status_id IS NOT') => $endAssignment,
                        $Staff->aliasField('institution_id') => $params['institution_id']

                    ])
                    ->group(['staff_id'])//POCOR-7478
                    ->toArray();

                if (empty($StudentSubjectStaffData)) {
                    $subjectIdsNeedingFallback[] = $subjectId;
                } else {
                    $currentTeacherDataBySubject[$subjectId] = $StudentSubjectStaffData;
                }
            }

            // Code review fix (POCOR-9922): no current (non-ended) teacher assigned to a
            // subject - fall back to the most recent PAST teacher instead of leaving it
            // blank. The original fallback required institution_subject_staff.end_date to
            // be set, same as InstitutionSubjectsTable::getPastTeachers() - but the common
            // real case is a teacher leaving the institution (staff_status_id goes to
            // END_OF_ASSIGNMENT, which is why the loop above found nothing) while nobody
            // closes out the subject-level assignment's own end_date, leaving it NULL.
            // Confirmed via the demo DB: of 3 assignments whose staff employment had ended,
            // 2 had a NULL end_date and were invisible to the old fallback. No need to
            // re-check staff_status_id here - the loop above already proved no currently-
            // employed teacher exists for any of these subjects, so any matching row is
            // already a "past" candidate by elimination. COALESCE(end_date, start_date)
            // picks the best available "most recent" signal instead of requiring end_date.
            // Batched into one query for every empty subject instead of one query each.
            $fallbackBySubject = [];
            if (!empty($subjectIdsNeedingFallback)) {
                $fallbackRows = $StudentSubjectStaff->find()
                    ->select([
                        'staff_id' => $StudentSubjectStaff->aliasField('staff_id'),
                        'institution_subject_id' => $StudentSubjectStaff->aliasField('institution_subject_id'),
                        'first_name' => 'SecurityUsers.first_name',
                        'last_name' => 'SecurityUsers.last_name',
                        'preferred_name' => 'SecurityUsers.preferred_name',
                        'gender_id' => 'SecurityUsers.gender_id',
                        // Code review fix (POCOR-9922): selecting the raw end_date/start_date
                        // columns here violates ONLY_FULL_GROUP_BY - institution_subject_staff's
                        // only key is its own id, so neither column is functionally dependent on
                        // the (staff_id, institution_subject_id) group. A single aggregate also
                        // avoids mixing end_date from one row with start_date from another if a
                        // teacher ever has two stints on the same subject.
                        'sort_key' => 'MAX(COALESCE(' . $StudentSubjectStaff->aliasField('end_date') . ', ' . $StudentSubjectStaff->aliasField('start_date') . '))',
                    ])
                    ->innerJoin([$Staff->getAlias() => $Staff->getTable()],
                        [$Staff->aliasField('staff_id = ') . $StudentSubjectStaff->aliasField('staff_id')])
                    ->innerJoin(['SecurityUsers' => 'security_users'], [
                        'SecurityUsers.id = ' . $StudentSubjectStaff->aliasField('staff_id')
                    ])
                    ->where([
                        $StudentSubjectStaff->aliasField('institution_subject_id IN') => $subjectIdsNeedingFallback,
                        $Staff->aliasField('institution_id') => $params['institution_id'],
                    ])
                    // group by both, not just staff_id: the institution_staff join above can
                    // duplicate rows (same institution_staff dedup need as the primary query's
                    // own ->group(['staff_id'])), but grouping on staff_id alone here would
                    // wrongly collapse a staff member's rows across *different* subjects since
                    // this query spans every subject needing a fallback, not just one.
                    ->group([$StudentSubjectStaff->aliasField('staff_id'), $StudentSubjectStaff->aliasField('institution_subject_id')])
                    ->toArray();

                foreach ($fallbackRows as $row) {
                    $subjectId = $row->institution_subject_id;
                    $sortKey = $row->sort_key;
                    if (!isset($fallbackBySubject[$subjectId]) || $sortKey > $fallbackBySubject[$subjectId]['sortKey']) {
                        $fallbackBySubject[$subjectId] = ['row' => $row, 'sortKey' => $sortKey];
                    }
                }
            }

            // Second pass: build the entity in the original order - current teacher where
            // found, else the batched fallback pick, else blank (genuinely never assigned).
            foreach ($AssessmentItemData as $value) {
                $subjectId = $value['institution_subject_id'];
                if (isset($currentTeacherDataBySubject[$subjectId])) {
                    $StudentSubjectStaffData = $currentTeacherDataBySubject[$subjectId];
                } elseif (isset($fallbackBySubject[$subjectId])) {
                    $StudentSubjectStaffData = [$fallbackBySubject[$subjectId]['row']];
                } else {
                    $StudentSubjectStaffData = [];
                }

                $name = [];
                $preferredName = [];
                $gender = [];
                foreach ($StudentSubjectStaffData as $data) {
                    $name[] = trim($data->first_name . ' ' . $data->last_name);
                    $preferredName[] = $data->preferred_name;
                    // POCOR[7033]: gender is exposed as its own placeholder, not appended to the name
                    $gender[] = $data->gender_id == '1' ? 'Male' : ($data->gender_id == '2' ? 'Female' : '');
                }
                $entity[] = [
                    'education_subject_id' => $value['education_subject_id'],
                    'name' => implode(', ', $name),
                    'preferred_name' => implode(', ', array_filter($preferredName)),
                    'gender' => implode(', ', array_filter($gender))
                ];
            }
            return $entity;
        }
    }

    public function onExcelTemplateInitialiseAssessmentItemsStudentSubjects(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['institution_class_id']) && isset($params['student_id']) && isset($params['institution_id']) && isset($params['education_grade_id']) && isset($params['academic_period_id'])) {

            // To get the Assessment Item that template selected subject
            $AssessmentItemResults = self::getDynamicTableInstance('Assessment.AssessmentItemResults');
            $AssessmentItems = self::getDynamicTableInstance('Assessment.AssessmentItems');
            $query = $AssessmentItemResults->find();

            $selectedColumns = [
                $AssessmentItemResults->aliasField('education_subject_id'),
                'academic_term_value' => '(
                    CASE
                    WHEN AssessmentPeriods.academic_term <> \'\' THEN AssessmentPeriods.academic_term
                        ELSE AssessmentPeriods.name
                        END
                    )',
            ];

            if (!empty($extra['assessment_id'])) {
                $extra['assessment_id'] = $extra['assessment_id'];
            } else {
                $extra['assessment_id'] = NULL;
            }

            //POCOR-8798
            if ($extra['assessment_id'] === null) {
                $subjectList = $AssessmentItems
                    ->find('list', [
                        'keyField' => 'education_subject_id',
                        'valueField' => 'education_subject_id'
                    ])
                    ->toArray();
            } else {
                $subjectList = $AssessmentItems
                ->find('list', [
                    'keyField' => 'education_subject_id',
                    'valueField' => 'education_subject_id'
                ])
                ->find('assessmentItemsInClass', [
                    'assessment_id' => $extra['assessment_id'],
                    'class_id' => $params['institution_class_id']
                ])
                ->toArray();
            }


            // to only process the query if the class has subjects
            $conditions = [];

            if (!empty($subjectList)) {
                $conditions = [ // POCOR_9252
                    $AssessmentItemResults->aliasField('institution_id') => $params['institution_id'],
                    $AssessmentItemResults->aliasField('student_id') => $params['student_id'],
                    $AssessmentItemResults->aliasField('education_grade_id') => $extra['report_card_education_grade_id'],
                    $AssessmentItemResults->aliasField('academic_period_id') => $params['academic_period_id'],
                    $AssessmentItemResults->aliasField('education_subject_id IN') => $subjectList
                ];

                //POCOR-8798
                if ($extra['assessment_id'] === null) {
                    $conditions[$AssessmentItemResults->aliasField('assessment_id IS')] = null;  // Handle null explicitly
                } else {
                    $conditions[$AssessmentItemResults->aliasField('assessment_id')] = $extra['assessment_id']; // Regular condition
                }

                if(isset($extra['assessment_period_ids']) && !empty($extra['assessment_period_ids'])) {
                    $periodIds = [0];
                    if (!empty($extra['assessment_period_ids'])) {
                        // extract only the IDs (the keys of the id=>weight array)
                        $periodIds = array_keys($extra['assessment_period_ids']);
                    }
                    $conditions[$AssessmentItemResults->aliasField('assessment_period_id IN')] = $periodIds;
                }
                // POCOR_9252 end

            } else {
                $conditions = ['1 = 0'];
            }

            $entity = $query
                ->select($selectedColumns)
                ->contain(['AssessmentPeriods', 'EducationSubjects'])
                ->where($conditions)
                ->group([
                    $AssessmentItemResults->aliasField('education_subject_id')
                ])
                ->enableHydration(false)
                ->toArray();

            // To get the student subject based on the template selected subject
            $StudentSubjects = self::getDynamicTableInstance('Student.StudentSubjects');
            $studentRegisteredSubjectAndInsideTemplate = [];
            foreach ($entity as $value) {
                $studentSubjectsQuery = $StudentSubjects->find();
                $studentSubjectsEntity = $studentSubjectsQuery
                    ->where([
                        $StudentSubjects->aliasField('institution_class_id') => $params['institution_class_id'],
                        $StudentSubjects->aliasField('student_id') => $params['student_id'],
                        $StudentSubjects->aliasField('institution_id') => $params['institution_id'],
                        $StudentSubjects->aliasField('education_grade_id') => $params['education_grade_id'],
                        $StudentSubjects->aliasField('education_subject_id') => $value['education_subject_id'],
                        $StudentSubjects->aliasField('academic_period_id') => $params['academic_period_id']
                    ])
                    ->contain([
                        'InstitutionSubjects'
                    ])
                    ->enableHydration(false)
                    ->all();

                if (!$studentSubjectsEntity->isEmpty()) {
                    array_push($studentRegisteredSubjectAndInsideTemplate, $studentSubjectsEntity->first());
                }
            }
            return $studentRegisteredSubjectAndInsideTemplate;
        }
    }

    public function onExcelTemplateInitialiseAssessmentItemsWithResults(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['institution_class_id']) && isset($extra['assessment_id']) &&
            isset($extra['assessment_period_ids'])
            && !empty($extra['assessment_period_ids'])
            && isset($params['institution_id']) && isset($params['student_id']) && isset($extra['report_card_education_grade_id']) && isset($params['academic_period_id'])) {

            $AssessmentItems = self::getDynamicTableInstance('Assessment.AssessmentItems');
            $periodIds = [0]; // POCOR_9252 start
            if (!empty($extra['assessment_period_ids'])) {
                // extract only the IDs (the keys of the id=>weight array)
                $periodIds = array_keys($extra['assessment_period_ids']);
            } // POCOR_9252 end
            $entity = $AssessmentItems->find()
                ->find('assessmentItemsInClass', [
                    'assessment_id' => $extra['assessment_id'],
                    'class_id' => $params['institution_class_id']
                ])
                ->innerJoin(
                    ['AssessmentItemResults' => 'assessment_item_results'],
                    [
                        $AssessmentItems->aliasField('assessment_id = ') . 'AssessmentItemResults.assessment_id',
                        $AssessmentItems->aliasField('education_subject_id = ') . 'AssessmentItemResults.education_subject_id'
                    ]
                )
                ->where([
                    'AssessmentItemResults.marks IS NOT NULL',
                    'AssessmentItemResults.student_id = ' . $params['student_id'],
                    'AssessmentItemResults.education_grade_id = ' . $extra['report_card_education_grade_id'],
                    'AssessmentItemResults.academic_period_id = ' . $params['academic_period_id'],
                    'AssessmentItemResults.assessment_period_id IN ' => $periodIds, // POCOR_9252
                    'AssessmentItemResults.institution_id = ' . $params['institution_id']
                ])
                ->distinct()
                ->toArray();

            return $entity;
        }
    }

    /**
     * Excel export logic for initializing AssessmentItemResults per student, subject, and assessment period.
     *
     * This function was refactored to use shared helper functions such as `getLastMark()` and `evaluateGradingForMarks()`
     * from the Assessment module to ensure consistent mark retrieval and formatting. Prior versions used manual
     * calculations and formatting, which led to duplication and inconsistencies.
     *
     * POCOR-9143: Centralized mark calculation and formatting logic to reduce redundancy and ensure consistency
     * across the application (UI and export tools).
     *
     * @param \Cake\Event\EventInterface $event The event object
     * @param \ArrayAccess $params Parameters passed to the event listener (student_id, institution_class_id, etc.)
     * @param \ArrayAccess $extra Extra context data (assessment_id, assessment_period_ids, etc.)
     * @return array The search results.
     *
     *
     */
    public function onExcelTemplateInitialiseAssessmentItemResults(EventInterface $event, array $params, ArrayObject $extra): array
    {
        $student_id = $params['student_id'];
        $institution_id = $params['institution_id'];
        $marksBySubject = [];
        if (isset($params['institution_class_id'])
            && isset($extra['assessment_id'])
            && isset($extra['assessment_period_ids'])
            && !empty($extra['assessment_period_ids'])
            && isset($institution_id)
            && isset($student_id)
            && isset($extra['report_card_education_grade_id'])
            && isset($params['academic_period_id'])) {
            $AssessmentItemResults = self::getDynamicTableInstance('Assessment.AssessmentItemResults');

            $AssessmentItems = self::getDynamicTableInstance('Assessment.AssessmentItems');
            $periodIds = [0]; // POCOR_9252 start
            if (!empty($extra['assessment_period_ids'])) {
                // extract only the IDs (the keys of the id=>weight array)
                $periodIds = array_keys($extra['assessment_period_ids']);
            } // POCOR_9252 end

            // to only process the query if the class has subjects

            $subjectList = $AssessmentItems
                ->find('list', [
                    'keyField' => 'education_subject_id',
                    'valueField' => 'education_subject_id'
                ])
                ->find('assessmentItemsInClass', [
                    'assessment_id' => $extra['assessment_id'],
                    'class_id' => $params['institution_class_id']
                ])
                ->toArray();
            // POCOR_9252  start
            $assessmentPeriods = $extra['assessment_period_ids'];
//            Log::debug(print_r(['$assessmentPeriods' => $assessmentPeriods],true));
            // Loop through subjects and collect latest marks
            foreach ($subjectList as $subjectId) {
                foreach ($periodIds as $periodId) {
                    if(!$periodId){
                        continue;
                    }
                    // POCOR_9252 end
                    $options = [
                        'student_id' => $student_id,
                        'institution_id' => $institution_id,
                        'academic_period_id' => $params['academic_period_id'],
                        'education_grade_id' => $extra['report_card_education_grade_id'],
                        'education_subject_id' => $subjectId,
                        'assessment_period_id' => $periodId,
                        'assessment_id' => $extra['assessment_id']
                    ];

                    $marks = $AssessmentItemResults::getLastMark($options);
                    $exemptions = $AssessmentItemResults::getLastExemptions($options);
                    $exemption = array_shift($exemptions);

                    if (!empty($exemption) && isset($exemption['type']) && $exemption['type'] > 0) {
                        $marksBySubject[$student_id][$subjectId][$periodId]['mark'] = $exemption['type'] == 1 ? 'Exempted' : 'Unassigned'; // POCOR_9252
                        $marksBySubject[$student_id][$subjectId][$periodId]['weight'] = -1; // POCOR_9252
                    } elseif (!empty($marks)) {
                        $rawMark = round($marks[0]['marks'], 2);
                        $entity = new \Cake\ORM\Entity($marks[0]);
                        $entity->set('marks', $rawMark);
                        $entity = $AssessmentItemResults::evaluateGradingForMarks($entity);

                        //POCOR-9228[START]
                        //$resultType = $entity->get('assessment_grading_type')->get('result_type') ?? 'MARKS';
                        $gradingType = $entity->get('assessment_grading_type');
                        $resultType = $gradingType ? $gradingType->get('result_type') : 'MARKS';
                        //POCOR-9228[END]

                        switch ($resultType) {
                            case 'MARKS':
                                $marksBySubject[$student_id][$subjectId][$periodId]['weight'] = $assessmentPeriods[$periodId]; // POCOR_9252
                                $marksBySubject[$student_id][$subjectId][$periodId]['weighted_mark'] = $rawMark * floatval($assessmentPeriods[$periodId]); // POCOR_9252
                                $formatted = number_format($rawMark, 2);
                                break;
                            case 'GRADES':
                                $grading = $entity->get('assessment_grading_option');
                                $formatted = $grading->code . ' - ' . $grading->name;
                                break;
                            case 'DURATION':
                                $duration = number_format($rawMark, 2);
                                [$minutes, $seconds] = explode(".", $duration);
                                $formatted = $minutes . ' : ' . $seconds;
                                break;
                            default:
                                $formatted = '';
                                break;
                        }

                        $marksBySubject[$student_id][$subjectId][$periodId]['mark'] = $formatted; // POCOR_9252
                    } else {
                        $marksBySubject[$student_id][$subjectId][$periodId]['mark'] = null; // POCOR_9252
                    }
                }
            }
        }
        $entityResults = [];
        $totalResults = [];
        foreach ($marksBySubject as $studentId => $subjectData) {
            $totalResults[$studentId] = [];
            foreach ($subjectData as $subjectId => $periodData) {
                $totalResults[$studentId][$subjectId] = null;
                $sumweight = 0.0; // POCOR_9252 start
                $summark = 0.0;
                $totalmark = "";
                foreach ($periodData as $periodId => $mark) {
                    if($mark['weight'] > 0){
                        $sumweight = $sumweight + $mark['weight'];
                        $summark = $summark + $mark['weighted_mark'];
                    }
                    $entityResults[] = new Entity([
                        'student_id' => $studentId,
                        'education_subject_id' => $subjectId,
                        'assessment_period_id' => $periodId,
                        'marks_formatted' => $mark['mark'],
                        'assessment_id' => $extra['assessment_id'],
                        'academic_period_id' => $params['academic_period_id'],
                        'education_grade_id' => $extra['report_card_education_grade_id'],
                        'institution_id' => $params['institution_id'],
                        'institution_classes_id' => $params['institution_class_id'] ?? null, // in case it's optional
                    ], ['source' => 'Assessment.AssessmentItemResults']);
                }
                if($sumweight > 0){
                    $totalmark = $summark / $sumweight;
                    $totalmark = number_format($totalmark, 2);
                }
                $totalResults[$studentId][$subjectId] = $totalmark;
            }
        }
       // POCOR_9252 end

        $extra['total_results'] = $totalResults;
//        Log::debug(print_r([__FUNCTION__ => $totalResults], true));

        return $entityResults;

    }

    public function onExcelTemplateInitialiseOutcomeTemplates(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['academic_period_id']) && isset($extra['report_card_education_grade_id']) && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {
            $OutcomeTemplates = self::getDynamicTableInstance('Outcome.OutcomeTemplates');

            $entity = $OutcomeTemplates
                ->find()
                ->innerJoinWith('Periods')
                ->where([
                    $OutcomeTemplates->aliasField('academic_period_id') => $params['academic_period_id'],
                    $OutcomeTemplates->aliasField('education_grade_id') => $extra['report_card_education_grade_id'],
                    'Periods.start_date >= ' => $extra['report_card_start_date'],
                    'Periods.end_date <= ' => $extra['report_card_end_date']
                ])
                ->group($OutcomeTemplates->aliasField('id'));

            if ($entity->count() > 0) {
                $extra['outcome_templates_ids'] = $entity->all()->extract('id')->toArray();
            }
            return $entity->toArray();
        }
    }

    public function onExcelTemplateInitialiseOutcomePeriods(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['academic_period_id']) && isset($extra['outcome_templates_ids']) && !empty($extra['outcome_templates_ids']) && isset($extra['report_card_start_date']) && isset($extra['report_card_end_date'])) {
            $OutcomePeriods = self::getDynamicTableInstance('Outcome.OutcomePeriods');

            $entity = $OutcomePeriods->find()
                ->where([
                    $OutcomePeriods->aliasField('academic_period_id') => $params['academic_period_id'],
                    $OutcomePeriods->aliasField('outcome_template_id IN ') => $extra['outcome_templates_ids'],
                    $OutcomePeriods->aliasField('start_date >= ') => $extra['report_card_start_date'],
                    $OutcomePeriods->aliasField('end_date <= ') => $extra['report_card_end_date']
                ]);

            if ($entity->count() > 0) {
                $extra['outcome_periods_ids'] = $entity->all()->extract('id')->toArray();
            }
            return $entity->toArray();
        }
    }

    public function onExcelTemplateInitialiseOutcomeSubjects(EventInterface $event, array $params, ArrayObject $extra)
    {

        if (isset($params['institution_id']) && isset($params['academic_period_id']) && isset($params['education_grade_id']) && isset($params['institution_class_id']) && isset($extra['outcome_periods_ids']) && !empty($extra['outcome_periods_ids'])) {

            $classId = $params['institution_class_id'];
            $studentId = $params['student_id'];
            $EducationSubjects = self::getDynamicTableInstance('Education.EducationSubjects');
            $OutcomePeriods = self::getDynamicTableInstance('Outcome.OutcomePeriods');
            $mergeEntity = [];

            $entity = $EducationSubjects
                ->find()
                ->find('visible')
                ->find('order')
                ->select([
                    'outcome_template_id' => $OutcomePeriods->aliasField('outcome_template_id'),
                    'outcome_period_id' => $OutcomePeriods->aliasField('id')
                ])
                ->innerJoinWith('InstitutionSubjects.ClassSubjects', function ($q) use ($classId) {
                    return $q->where(['ClassSubjects.institution_class_id' => $classId]);
                })
                //POCOR-5056 starts
                ->innerJoinWith('InstitutionSubjects.SubjectStudents', function ($q) use ($studentId) {
                    return $q->where(['SubjectStudents.student_id' => $studentId]);
                })
                //POCOR-5056 ends
                ->leftJoin([$OutcomePeriods->getAlias() => $OutcomePeriods->getTable()], [
                    $OutcomePeriods->aliasField('id IN ') => $extra['outcome_periods_ids']
                ])
                ->where([
                    'InstitutionSubjects.education_grade_id' => $params['education_grade_id'],
                    'InstitutionSubjects.institution_id' => $params['institution_id'],
                    'InstitutionSubjects.academic_period_id' => $params['academic_period_id'],
                ])
                ->formatResults(function (ResultSetInterface $results) {
                    return $results->map(function ($row) {
                        $row->education_subject_id = $row->id;
                        $hashString = [];
                        $hashString[] = $row->outcome_template_id;
                        $hashString[] = $row->education_subject_id;
                        $row->id = Security::hash(implode(',', $hashString), 'sha256');
                        return $row;
                    });
                })
                ->enableAutoFields(true);

            return $entity->toArray();
        }
    }

    public function onExcelTemplateInitialiseOutcomeCriterias(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['academic_period_id']) && isset($extra['outcome_templates_ids']) && !empty($extra['outcome_templates_ids'])) {
            $OutcomeCriterias = self::getDynamicTableInstance('Outcome.OutcomeCriterias');

            $entity = $OutcomeCriterias->find()
                ->where([
                    $OutcomeCriterias->aliasField('academic_period_id') => $params['academic_period_id'],
                    $OutcomeCriterias->aliasField('outcome_template_id IN ') => $extra['outcome_templates_ids']
                ])
                ->formatResults(function (ResultSetInterface $results) {
                    return $results->map(function ($row) {
                        $hashString = [];
                        $hashString[] = $row->outcome_template_id;
                        $hashString[] = $row->education_subject_id;
                        $row->outcome_subject_id = Security::hash(implode(',', $hashString), 'sha256');
                        return $row;
                    });
                })
                ->enableAutoFields(true);

            return $entity->toArray();

        }
    }


    public function onExcelTemplateInitialiseStudentOutcomeSubjectComments(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($extra['outcome_templates_ids']) && !empty($extra['outcome_templates_ids']) && isset($extra['outcome_periods_ids']) && !empty($extra['outcome_periods_ids']) && isset($params['student_id']) && isset($params['institution_id']) && isset($params['academic_period_id'])) {

            $OutcomeSubjectComments = self::getDynamicTableInstance('Institution.InstitutionOutcomeSubjectComments');
            $entity = $OutcomeSubjectComments->find()
                ->where([
                    $OutcomeSubjectComments->aliasField('outcome_template_id IN ') => $extra['outcome_templates_ids'],
                    $OutcomeSubjectComments->aliasField('outcome_period_id IN ') => $extra['outcome_periods_ids'],
                    $OutcomeSubjectComments->aliasField('student_id') => $params['student_id'],
                    $OutcomeSubjectComments->aliasField('institution_id') => $params['institution_id'],
                    $OutcomeSubjectComments->aliasField('academic_period_id') => $params['academic_period_id'],
                ]);

            return $entity->toArray();
        }
    }

    public function onExcelTemplateInitialiseStudentOutcomeResults(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($extra['outcome_templates_ids']) && !empty($extra['outcome_templates_ids']) && isset($extra['outcome_periods_ids']) && !empty($extra['outcome_periods_ids']) && isset($params['student_id']) && isset($params['institution_id']) && isset($params['academic_period_id'])) {
            $StudentOutcomeResults = self::getDynamicTableInstance('Institution.InstitutionOutcomeResults');

            $entity = $StudentOutcomeResults->find()
                ->contain('OutcomeGradingOptions')
                ->where([
                    $StudentOutcomeResults->aliasField('outcome_template_id IN ') => $extra['outcome_templates_ids'],
                    $StudentOutcomeResults->aliasField('outcome_period_id IN ') => $extra['outcome_periods_ids'],
                    $StudentOutcomeResults->aliasField('student_id') => $params['student_id'],
                    $StudentOutcomeResults->aliasField('institution_id') => $params['institution_id'],
                    $StudentOutcomeResults->aliasField('academic_period_id') => $params['academic_period_id'],
                ]);

            return $entity->toArray();
        }
    }

    public function onExcelTemplateInitialiseGroupAssessmentItemResults(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['institution_class_id']) && isset($extra['assessment_id'])
            && isset($extra['assessment_period_ids'])
            && !empty($extra['assessment_period_ids']) && isset($params['institution_id']) && isset($params['student_id']) && isset($extra['report_card_education_grade_id']) && isset($params['academic_period_id'])) {
            $AssessmentItemResults = self::getDynamicTableInstance('Assessment.AssessmentItemResults');
            $AssessmentItems = self::getDynamicTableInstance('Assessment.AssessmentItems');
            $query = $AssessmentItemResults->find();
            $periodIds = [0]; // POCOR_9252 start
            if (!empty($extra['assessment_period_ids'])) {
                // extract only the IDs (the keys of the id=>weight array)
                $periodIds = array_keys($extra['assessment_period_ids']);
            } // POCOR_9252 end
            $selectedColumns = [
                $AssessmentItemResults->aliasField('education_subject_id'),
                'marks' => $query->newExpr('SUM(AssessmentItemResults.marks * AssessmentPeriods.weight)'),
                'academic_term_value' => '(
                    CASE
                    WHEN AssessmentPeriods.academic_term <> \'\' THEN AssessmentPeriods.academic_term
                        ELSE AssessmentPeriods.name
                        END
                    )',
            ];

            $subjectList = $AssessmentItems
                ->find('list', [
                    'keyField' => 'education_subject_id',
                    'valueField' => 'education_subject_id'
                ])
                ->find('assessmentItemsInClass', [
                    'assessment_id' => $extra['assessment_id'],
                    'class_id' => $params['institution_class_id']
                ])
                ->toArray();

            // to only process the query if the class has subjects
            $conditions = [];
            if (!empty($subjectList)) {
                $conditions = [
                    $AssessmentItemResults->aliasField('assessment_id') => $extra['assessment_id'],
                    $AssessmentItemResults->aliasField('assessment_period_id IN ') => $periodIds, // POCOR_9252
                    $AssessmentItemResults->aliasField('institution_id') => $params['institution_id'],
                    $AssessmentItemResults->aliasField('student_id') => $params['student_id'],
                    $AssessmentItemResults->aliasField('education_grade_id') => $extra['report_card_education_grade_id'],
                    $AssessmentItemResults->aliasField('academic_period_id') => $params['academic_period_id'],
                    $AssessmentItemResults->aliasField('education_subject_id IN') => $subjectList
                ];
            } else {
                $conditions = ['1 = 0'];
            }

            $entity = $query
                ->select($selectedColumns)
                ->contain(['AssessmentPeriods', 'EducationSubjects'])
                ->where($conditions)
                ->group([
                    $AssessmentItemResults->aliasField('education_subject_id'),
                    'academic_term_value'
                ])
                ->formatResults(function (ResultSetInterface $results) {
                    return $results->map(function ($row) {
                        $row['marks_formatted'] = number_format($row['marks'], 2);
                        return $row;
                    });
                })
                ->enableHydration(false)
                ->toArray();

            $averageResult = [];
            foreach ($entity as $array) {
                $educationSubjectId = $array['education_subject_id'];
                if (array_key_exists($educationSubjectId, $averageResult)) {
                    ++$averageResult[$educationSubjectId]['count'];
                    $averageResult[$educationSubjectId]['total_marks'] += $array['marks'];
                } else {
                    $averageResult[$educationSubjectId] = [
                        'count' => 1,
                        'total_marks' => $array['marks']
                    ];
                }
            }

            foreach ($averageResult as $key => $value) {
                $entity[] = [
                    'education_subject_id' => $key,
                    'academic_term_value' => __('Average'),
                    'marks_formatted' => number_format($value['total_marks'] / $value['count'], 2)
                ];
            }

            return $entity;
        }
    }

    public function onExcelTemplateInitialiseGroupAssessmentPeriods(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($extra['assessment_id'])) {
            $AssessmentPeriods = self::getDynamicTableInstance('Assessment.AssessmentPeriods');

            $selectedColumns = [
                'academic_term_value' => '(
                    CASE
                    WHEN ' . $AssessmentPeriods->aliasField('academic_term <> \'\'') . ' THEN ' . $AssessmentPeriods->aliasField('academic_term') . '
                        ELSE ' . $AssessmentPeriods->aliasField('name') . '
                        END
                    )'
            ];

            $entity = $AssessmentPeriods
                ->find()
                ->select($selectedColumns)
                ->where([$AssessmentPeriods->aliasField('assessment_id') => $extra['assessment_id']])
                ->group([('academic_term_value')])
                ->order([$AssessmentPeriods->aliasField('start_date')])
                ->enableHydration(false)
                ->toArray();

            $entity[] = [
                'academic_term_value' => __('Average')
            ];

            return $entity;
        }
    }

    public function onExcelTemplateInitialiseAssessmentTermResults(EventInterface $event, array $params, ArrayObject $extra)
    {
        // POCOR_9252 start
        if (isset($params['institution_class_id']) && isset($extra['assessment_id'])
            && isset($extra['assessment_period_ids'])
            && !empty($extra['assessment_period_ids']) && isset($params['institution_id']) && isset($params['student_id']) && isset($extra['report_card_education_grade_id']) && isset($params['academic_period_id'])) {
            $periodIds = [0];
            if (!empty($extra['assessment_period_ids'])) {
                // extract only the IDs (the keys of the id=>weight array)
                $periodIds = array_keys($extra['assessment_period_ids']);
            }
            // POCOR_9252 end
            $AssessmentItemResults = self::getDynamicTableInstance('Assessment.AssessmentItemResults');
            $AssessmentItems = self::getDynamicTableInstance('Assessment.AssessmentItems');
            $query = $AssessmentItemResults->find();

            $selectedColumns = [
                $AssessmentItemResults->aliasField('education_subject_id'),
                'marks' => $query->newExpr('SUM(AssessmentItemResults.marks * AssessmentPeriods.weight)'),
                'academic_term_value' => '(
                    CASE
                    WHEN AssessmentPeriods.academic_term <> \'\' THEN AssessmentPeriods.academic_term
                        ELSE AssessmentPeriods.code
                        END
                    )',
                'academic_term_name' => '(
                    CASE
                    WHEN AssessmentPeriods.academic_term <> \'\' THEN AssessmentPeriods.academic_term
                        ELSE AssessmentPeriods.name
                        END
                    )'
            ];

            $subjectList = $AssessmentItems
                ->find('list', [
                    'keyField' => 'education_subject_id',
                    'valueField' => 'education_subject_id'
                ])
                ->find('assessmentItemsInClass', [
                    'assessment_id' => $extra['assessment_id'],
                    'class_id' => $params['institution_class_id']
                ])
                ->toArray();

            // to only process the query if the class has subjects
            $conditions = [];
            if (!empty($subjectList)) {
                $conditions = [
                    $AssessmentItemResults->aliasField('assessment_id') => $extra['assessment_id'],
                    $AssessmentItemResults->aliasField('assessment_period_id IN ') => $periodIds, // POCOR_9252
                    $AssessmentItemResults->aliasField('institution_id') => $params['institution_id'],
                    $AssessmentItemResults->aliasField('student_id') => $params['student_id'],
                    $AssessmentItemResults->aliasField('education_grade_id') => $extra['report_card_education_grade_id'],
                    $AssessmentItemResults->aliasField('academic_period_id') => $params['academic_period_id'],
                    $AssessmentItemResults->aliasField('education_subject_id IN') => $subjectList
                ];
            } else {
                $conditions = ['1 = 0'];
            }

            $entity = $query
                ->select($selectedColumns)
                ->contain(['AssessmentPeriods', 'EducationSubjects'])
                ->where($conditions)
                ->group([
                    'academic_term_value',
                    $AssessmentItemResults->aliasField('education_subject_id')
                ])
                ->formatResults(function (ResultSetInterface $results) {
                    return $results->map(function ($row) {
                        $row['marks_formatted'] = number_format($row['marks'], 2);
                        return $row;
                    });
                })
                ->enableHydration(false)
                ->toArray();

            $tempResult = [];
            foreach ($entity as $array) {
                $termCode = $array['academic_term_value'];
                if (array_key_exists($termCode, $tempResult)) {
                    ++$tempResult[$termCode]['count'];
                    $tempResult[$termCode]['total_marks'] += $array['marks'];
                } else {
                    $tempResult[$termCode] = [
                        'count' => 1,
                        'total_marks' => $array['marks'],
                        'academic_term_value' => $array['academic_term_value'],
                        'academic_term_name' => $array['academic_term_name']
                    ];
                }
            }

            $result = [];
            foreach ($tempResult as $key => $value) {
                $result[$key] = [
                    'academic_term_value' => $value['academic_term_value'],
                    'academic_term_name' => $value['academic_term_name'],
                    'total_marks' => number_format($value['total_marks'], 2),
                    'average_marks' => number_format($value['total_marks'] / $value['count'], 2)
                ];
            }

            return $result;
        }
    }

    public function onExcelTemplateInitialiseNextClassSubjects(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['student_id']) && isset($params['institution_class_id']) && isset($params['institution_id']) && isset($params['academic_period_id']) && isset($extra['report_card_education_grade_id'])) {

            $AcademicPeriods = self::getDynamicTableInstance('AcademicPeriod.AcademicPeriods');
            $nextAcademicPeriodId = $AcademicPeriods->getNextAcademicPeriodId($params['academic_period_id']);
            $studentId = $params['student_id'];
            $institutionId = $params['institution_id'];

            if(isset($nextAcademicPeriodId)){
                $InstitutionSubjectStudents = self::getDynamicTableInstance('Institution.InstitutionSubjectStudents');

                $institutionSubjectStudentsEntities = $InstitutionSubjectStudents->find()
                    ->select([
                        $InstitutionSubjectStudents->InstitutionSubjects->aliasField('name')
                    ])
                    ->where([
                        $InstitutionSubjectStudents->aliasField('student_id') => $studentId,
                        $InstitutionSubjectStudents->aliasField('academic_period_id') => $nextAcademicPeriodId,
                        $InstitutionSubjectStudents->aliasField('institution_id') => $institutionId,
                    ])
                    ->contain('InstitutionSubjects')
                    ->enableHydration(false)
                    ->all();

                if (!$institutionSubjectStudentsEntities->isEmpty()) {
                    foreach ($institutionSubjectStudentsEntities->toArray() as $key => $value) {
                        $result[$key] = [
                            'name' => $value['InstitutionSubjects']['name']
                        ];
                    }

                    return $result;
                }
            }
            return null;
        }
    }

    //  POCOR-4988
    public function onExcelTemplateInitialiseStudentNextYearClass(EventInterface $event, array $params, ArrayObject $extra)
    {

        $condition = isset($params['student_id'])
            && isset($params['institution_class_id'])
            && isset($params['institution_id'])
            && isset($params['academic_period_id'])
            && isset($extra['report_card_education_grade_id']);

        if ($condition) {
            $studentId = $params['student_id'];
            $institutionId = $params['institution_id'];
            $InstitutionClassStudents = self::getDynamicTableInstance('Institution.InstitutionClassStudents');
            $institutionClassStudentsEntities = $InstitutionClassStudents->find()
                ->select(['InstitutionClasses.name'])
                ->where([
                    $InstitutionClassStudents->aliasField('student_id') => $studentId,
                    $InstitutionClassStudents->aliasField('academic_period_id') => $params['academic_period_id'],
                    $InstitutionClassStudents->aliasField('institution_id') => $institutionId,
                ])
                ->innerJoin(['InstitutionClasses' => 'institution_classes'], [
                    'InstitutionClasses.id = ' . $InstitutionClassStudents->aliasField('next_institution_class_id')
                ])
                ->enableHydration(false)
                ->first();
            $result['name'] = $institutionClassStudentsEntities['InstitutionClasses']['name'];
            return $result;
        }
    }

    public function onExcelTemplateInitialiseStudentIdentities(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (isset($params['student_id'])) {
            $UserIdentities = self::getDynamicTableInstance('user_identities');

            $entity = $UserIdentities
                ->find()
                ->select([
                    'id' => $UserIdentities->aliasField('id'),
                    'number' => $UserIdentities->aliasField('number'),
                    'name' => 'IdentityTypes.name',
                ])
                ->innerJoin(
                    [' IdentityTypes' => ' identity_types'],
                    [
                        'IdentityTypes.id =' . $UserIdentities->aliasField('identity_type_id')
                    ]
                )
                ->where([
                    $UserIdentities->aliasField('security_user_id') => $params['student_id'],
                ])
                ->toArray();
            return $entity;
        }
    }

    //POCOR-8013 start
    /**
     * @param $institutionId
     * @param $staffRoleId
     * @return mixed
     */

    public static function getInstitutionSecurityStaff($institutionId, $staffPosnId)
     {

         $Staff = self::getDynamicTableInstance('Institution.Staff');
         $institutionSecurityGroupsIds = self::getInstitutionSecurityGroupsIds($institutionId);
 //        Log::debug('$institutionSecurityGroupsIds');
 //        Log::debug($institutionSecurityGroupsIds);
         $institutionsPositions = self::getDynamicTableInstance('Institution.InstitutionPosition');//POCOR-8093
         $StaffStatuses = self::getDynamicTableInstance('Staff.StaffStatuses');
         $assignedStatus = $StaffStatuses->getIdByCode('ASSIGNED');
         //POCOR-8798
        if (!empty($staffPosnId)) {
            if (is_array($staffPosnId)) {
                $condition = ['InstitutionPositions.staff_position_title_id IN' => $staffPosnId]; //POCOR-9442
            } else {
                $condition = ['InstitutionPositions.staff_position_title_id' => $staffPosnId];
            }
        } else {
            $condition = [];
        }
         $where = [
             $Staff->aliasField('institution_id') => $institutionId,
             $condition,//POCOR-8798
             //'InstitutionPositions.staff_position_title_id' => $staffPosnId, //POCOR-8193
             'SecurityGroupUsers.security_group_id IN (' . implode(',', $institutionSecurityGroupsIds) . ')',
             $Staff->aliasField('staff_status_id') => $assignedStatus
         ];
 //        Log::debug($where);

         $staffQuery = $Staff
             ->find()
             ->select([
                 $Staff->aliasField('id'),
                 $Staff->aliasField('FTE'),
                 $Staff->aliasField('start_date'),
                 $Staff->aliasField('start_year'),
                 $Staff->aliasField('end_date'),
                 $Staff->aliasField('end_year'),
                 $Staff->aliasField('staff_id'),
                 $Staff->aliasField('security_group_user_id'),
                 $Staff->aliasField('institution_position_id')//POCOR-8093
             ])
             ->innerJoin(
                 ['InstitutionPositions' => 'institution_positions'],
                     ['InstitutionPositions.id = Staff.institution_position_id']
             )
             ->innerJoinWith('SecurityGroupUsers')
             ->contain([
                 'Users' => [
                     'fields' => [
                         'openemis_no',
                         'first_name',
                         'middle_name',
                         'third_name',
                         'last_name',
                         'preferred_name',
                         'email',
                         'address',
                         'postal_code',
                         'gender_id' // POCOR-7033
                     ]
                 ]
             ])
             ->where($where);
         Log::debug($staffQuery->sql());
         $entity = $staffQuery
             ->first();

        //POCOR-9498[START]
        // POCOR-7033[START]
        //  if (!empty($entity)) {
        //      if ($entity->user->gender_id == '1') {
        //          $entity->user->gender_id = "Male";
        //          $entity->gender = "Male";
        //      } else {
        //          $entity->user->gender_id = "Female";
        //          $entity->gender = "Male";
        //      }
        //      $username = $entity->user->name;
        //      if(empty($username) || $username = ""){
        //          $entity->user->name = $entity->user->first_name . ' ' . $entity->user->last_name;
        //      }
        //  }

        if (!empty($entity)) {
            if (!empty($entity->user)) {

                if ($entity->user->gender_id == '1') {
                    $entity->user->gender_id = "Male";
                    $entity->gender = "Male";
                } else {
                    $entity->user->gender_id = "Female";
                    $entity->gender = "Female";
                }
                $username = $entity->user->name;

                if (empty($username) || $username == "") {
                    $entity->user->name = trim($entity->user->first_name . ' ' . $entity->user->last_name);
                }

            } else {
                // Optional: log
            }
        }
         // POCOR-7033[END]
         //POCOR-9498[END]
         return $entity;
    }

    /**
     * @param $institution_id
     * @return array
     */
    private static function getInstitutionSecurityGroupsIds($institution_id)
    {
        $securityGroupInstitutions = self::getDynamicTableInstance('security_group_institutions');
        $distinctResults = $securityGroupInstitutions
            ->find('all')
            ->select(['security_group_id'])
            ->distinct(['security_group_id'])
            ->where(['institution_id' => $institution_id])
            ->toArray();
        $distinctResultsValues = array_column($distinctResults, 'security_group_id');
        if (sizeof($distinctResultsValues) > 0) {
            $uniqu_array = array_unique($distinctResultsValues);
        } else {
            $uniqu_array = [0];
        };
        return $uniqu_array;
    }

    /**
     * POCOR-8222
     * Event handler for initializing the Excel template for Institution Students' Report Card and GPA.
     * This method is triggered when the report card template is being prepared with student GPA data for the institution.
     *
     * @param EventInterface $event The event that triggered the method.
     * @param array $params Parameters passed to the event.
     * @param ArrayObject $extra Additional data passed to the event.
     */
    public function onExcelTemplateInitialiseInstitutionStudentsReportCardGpaOld(EventInterface $event, array $params, ArrayObject $extra)
    {
        $student_id = $params['student_id'];
        $institution_id = $params['institution_id'];
        $education_grade_id = $params['education_grade_id'];
        $academic_period_id = $params['academic_period_id'];
        $entity = null;

        if (!empty($student_id) && !empty($institution_id) &&
            !empty($education_grade_id) && !empty($academic_period_id)) {

//            Log::debug(print_r([__FUNCTION__ => $newGPAs],true));
            $StudentsGpa = self::getDynamicTableInstance('Institution.InstitutionStudentsGpa');
            $entity = $StudentsGpa->find()
                ->select(['gpa' =>$StudentsGpa->aliasField('gpa')])
                ->where([
                    $StudentsGpa->aliasField('student_id') => $student_id,
                    $StudentsGpa->aliasField('education_grade_id') => $education_grade_id,
                    $StudentsGpa->aliasField('academic_period_id') => $academic_period_id,
                    $StudentsGpa->aliasField('institution_id') => $institution_id,
                    $StudentsGpa->aliasField('education_grades_gpa_id') . ' IS NOT' => null //POCOR-9057
                ])
                ->first();
        }
        return $entity;
    }

    public function onExcelTemplateInitialiseInstitutionStudentsReportCardGpa(EventInterface $event, array $params, ArrayObject $extra)
    {
        $student_id = $params['student_id'];
        $institution_id = $params['institution_id'];
        $education_grade_id = $params['education_grade_id'];
        $academic_period_id = $params['academic_period_id'];
        $report_card_id = $params['report_card_id'] ?? null; //POCOR-9196
        $entity = null;

        //POCOR-9196 -- changes made for GPA display in report card
        if (!empty($student_id) && !empty($institution_id) &&
            !empty($education_grade_id) && !empty($academic_period_id)) {

            $StudentsGpa = self::getDynamicTableInstance('Institution.InstitutionStudentsGpa');
            $EducationGradesGpa = self::getDynamicTableInstance('Gpa.EducationGradesGpa');
            $ReportCards = self::getDynamicTableInstance('ReportCard.ReportCards');

            $reportCard = $ReportCards->find()
                ->select(['start_date', 'end_date'])
                ->where([
                    'id' => $report_card_id
                ])
                ->first();

            if ($reportCard) {
                $startDate = $reportCard->start_date->format('Y-m-d');
                $endDate = $reportCard->end_date->format('Y-m-d');

                $entity = $StudentsGpa->find()
                    ->select([
                        'gpa' => $StudentsGpa->aliasField('gpa')
                    ])
                    ->join([
                        'table' => 'education_grades_gpa',
                        'alias' => 'EducationGradesGpa',
                        'type' => 'INNER',
                        'conditions' => [
                            $StudentsGpa->aliasField('education_grades_gpa_id') . ' = EducationGradesGpa.id',
                            'EducationGradesGpa.start_date >=' => $startDate,
                            'EducationGradesGpa.end_date <=' => $endDate,
                            'EducationGradesGpa.academic_period_id' => $academic_period_id,
                            'EducationGradesGpa.education_grade_id' => $education_grade_id,
                        ]
                    ])
                    ->where([
                        $StudentsGpa->aliasField('student_id') => $student_id,
                        $StudentsGpa->aliasField('education_grade_id') => $education_grade_id,
                        $StudentsGpa->aliasField('academic_period_id') => $academic_period_id,
                        $StudentsGpa->aliasField('institution_id') => $institution_id,
                    ])
                    ->first();
            }
        }

        return $entity;
    }

    /**
     * POCOR-8222
     * Event handler for initializing the Excel template for Institution Student Grade and GPA.
     * This method is triggered when the Excel template is being prepared with student grades and GPA data.
     *
     * @param EventInterface $event The event that triggered the method.
     * @param array $params Parameters passed to the event.
     * @param ArrayObject $extra Additional data passed to the event.
     */
    public function onExcelTemplateInitialiseInstitutionStudentGradeGpaOld(EventInterface $event, array $params, ArrayObject $extra)
    {
        $entity = null;
        if (!empty($params['student_id']) && !empty($params['institution_id']) && !empty($params['academic_period_id'])) {
            $educationSubjects = self::getDynamicTableInstance('Education.EducationSubjects');
            $academicPeriod = self::getDynamicTableInstance('AcademicPeriod.AcademicPeriods');
            $educationGrades = self::getDynamicTableInstance('Education.EducationGrades');
            $StudentsGpa = self::getDynamicTableInstance('Institution.InstitutionStudentsGpa');
            $GradesGpa = self::getDynamicTableInstance('Gpa.EducationGradesGpa');
            $result = $StudentsGpa->find()
                    ->select(['gpa' => $StudentsGpa->aliasField('gpa'),
                            'cumulative_gpa' => $StudentsGpa->aliasField('cumulative_gpa'),
                            'academic_period' => $academicPeriod->aliasField('name'),
                            'education_grade' => $educationGrades->aliasField('name'),
                            'start_date' => $GradesGpa->aliasField('start_date'),
                            'end_date' => $GradesGpa->aliasField('end_date'),
                            'student_id' => $StudentsGpa->aliasField('student_id'),
                    ])
                    ->LeftJoin(
                            [$academicPeriod->getAlias() => $academicPeriod->getTable()], [
                                $academicPeriod->aliasField('id = ') . $StudentsGpa->aliasField('academic_period_id')
                            ])
                    ->LeftJoin(
                            [$educationGrades->getAlias() => $educationGrades->getTable()], [
                                $educationGrades->aliasField('id = ') . $StudentsGpa->aliasField('education_grade_id')
                            ])
                    ->LeftJoin(
                            [$GradesGpa->getAlias() => $GradesGpa->getTable()], [
                                $GradesGpa->aliasField('education_grade_id = ') . $StudentsGpa->aliasField('education_grade_id')
                            ])
                    ->where([
                        $StudentsGpa->aliasField('student_id') => $params['student_id'],
                        $StudentsGpa->aliasField('institution_id') => $params['institution_id'],
                        $GradesGpa->aliasField('gpa_grading_type_id IS NOT') => NULL,
                        $StudentsGpa->aliasField('cumulative_gpa IS NOT') => NULL //POCOR-9144
                    ])->group([$StudentsGpa->aliasField('education_grade_id')])
                    ->toArray();
                $entity = [];
                $i = 1;
                foreach ($result as $row) {
                    //echo "<pre>"; print_r($row); die;
                    $entity[] = [
                        'id' => $i,
                        'academic_period' => $row['academic_period'],
                        'education_grade' => $row['education_grade'],
                        'gpa' => $row['gpa'],
                        'cumulative' => $row['cumulative_gpa'],
                        'start_date' => $row['start_date'],  // Null if not a valid date
                        'end_date' => $row['end_date'],      // Null if not a valid date
                    ];
                    $i++;
                }

        }
            return $entity;
    }

    //POCOR-9144 -- function updated for CGPA placeholder issue and GPA values for all terms.
    public function onExcelTemplateInitialiseInstitutionStudentGradeGpa(EventInterface $event, array $params, ArrayObject $extra)
    {
        $entity = null;
        if (!empty($params['student_id']) && !empty($params['institution_id']) && !empty($params['academic_period_id'])) {
            // POCOR-9162 start
            $educationSubjects = self::getDynamicTableInstance('Education.EducationSubjects');
            $academicPeriod = self::getDynamicTableInstance('AcademicPeriod.AcademicPeriods');
            $educationGrades = self::getDynamicTableInstance('Education.EducationGrades');
            $StudentsGpa = self::getDynamicTableInstance('Institution.InstitutionStudentsGpa');
            $GradesGpa = self::getDynamicTableInstance('Gpa.EducationGradesGpa');
            // POCOR-9162 end
            $subquery = $GradesGpa->find()
                ->select(['education_grade_id', 'max_start_date' => $GradesGpa->find()->func()->max('start_date')])
                ->where(['gpa_grading_type_id IS NOT' => null])
                ->group(['education_grade_id']);

            $result = $StudentsGpa->find()
            ->select([
                'gpa' => $StudentsGpa->aliasField('gpa'),
                'cumulative_gpa' => $StudentsGpa->aliasField('cumulative_gpa'),
                'academic_period' => $academicPeriod->aliasField('name'),
                'education_grade' => $educationGrades->aliasField('name'),
                'start_date' => $GradesGpa->aliasField('start_date'),
                'end_date' => $GradesGpa->aliasField('end_date'),
                'student_id' => $StudentsGpa->aliasField('student_id'),
                'grading_scale_name' => 'GradesGpaById.name',
            ])
            ->leftJoin(
                [$academicPeriod->getAlias() => $academicPeriod->getTable()],
                $academicPeriod->aliasField('id') . ' = ' . $StudentsGpa->aliasField('academic_period_id')
            )
            ->leftJoin(
                [$educationGrades->getAlias() => $educationGrades->getTable()],
                $educationGrades->aliasField('id') . ' = ' . $StudentsGpa->aliasField('education_grade_id')
            )
            ->leftJoin(
                [$GradesGpa->getAlias() => $GradesGpa->getTable()],
                $GradesGpa->aliasField('id') . ' = ' . $StudentsGpa->aliasField('education_grades_gpa_id')  //POCOR-9159
            )
            ->leftJoin(
                ['GradesGpaById' => $GradesGpa->getTable()],
                'GradesGpaById.id = ' . $StudentsGpa->aliasField('education_grades_gpa_id')
            )
            ->where([
                $StudentsGpa->aliasField('student_id') => $params['student_id'],
                $StudentsGpa->aliasField('institution_id') => $params['institution_id'],
            ])
            ->order([
                $GradesGpa->aliasField('start_date') => 'ASC', //POCOR-9159
                'GradesGpaById.name' => 'ASC'
            ])
            ->enableAutoFields(false)
            ->toArray();
            $entity = [];
            $i = 1;
            foreach ($result as $row) {
                //echo "<pre>"; print_r($row); die;
                $entity[] = [
                    'id' => $i,
                    'academic_period' => $row['academic_period'],
                    'education_grade' => $row['education_grade'].' - ' . $row['grading_scale_name'],
                    'gpa' => $row['gpa'],
                    'cumulative' => $row['cumulative_gpa'],
                    'start_date' => $row['start_date'],  // Null if not a valid date
                    'end_date' => $row['end_date'],      // Null if not a valid date
                ];
                $i++;
            }

        }
            return $entity;
    }
    /**
     * POCOR-9162 added
     * Get a dynamic table instance with all associations.
     *
     * @param string $tableName
     * @return \Cake\ORM\Table
     */
    private static function getDynamicTableInstance(string $tableName): Table
    {
        // Parse plugin and table names if dot notation is used
        $locator = TableRegistry::getTableLocator();
        try {
            return $locator->get($tableName);
        } catch (\Exception $exception) {

        }
        $parts = explode('.', $tableName);
        $plugin = count($parts) > 1 ? $parts[0] : null;
        $table = count($parts) > 1 ? $parts[1] : $parts[0];

        // Convert the table name to camel case as expected by CakePHP conventions
        $tableFullAlias = Inflector::camelize($tableName);
        $tableAlias = Inflector::camelize($table);

        // Create the fully qualified class name if a plugin is specified
        if ($plugin) {
            $className = $plugin . '\\Model\\Table\\' . $tableAlias . 'Table';
        } else {
            $className = 'App\\Model\\Table\\' . $tableAlias . 'Table';
        }
        // Check if the table instance already exists
        if (!$locator->exists($tableFullAlias)) {
            // Check if the specific table class exists
            if (!class_exists($className)) {
                $className = Table::class; // Fallback to generic Table class
            }

            // Configure a new table instance
            $locator->setConfig($tableAlias, [
                'className' => $className,
                'table' => $table,
                'alias' => $tableAlias,
            ]);
        }

        // Return the table instance
        return $locator->get($tableFullAlias);
    }

    //POCOR-9232 starts
    public function onExcelTemplateInitialiseClassAndLevelRanking(EventInterface $event, array $params, ArrayObject $extra)
    {

        if (empty($params['academic_period_id']) && empty($params['report_card_id']) && !empty($params['institution_id'])) {
            return [];
        }
        $report_card_id = $params['report_card_id'];
        $ReportCards = self::getDynamicTableInstance('ReportCard.ReportCards');
        $reportCard = $ReportCards->find()->where([ 'id' => $report_card_id ])->first();
         $education_grade_id = 0;
        if(!empty($reportCard)){
            $education_grade_id = $reportCard->education_grade_id;
        }
        $studentId = $params['student_id'];
        $academicPeriodId = $params['academic_period_id'];
        $institutionId = $params['institution_id'];
        $connection = ConnectionManager::get('default');
        $studentsData = $connection->execute("SELECT  academic_periods.name AS 'academic_period',
            institutions.name AS 'institution_name',
            institutions.code AS 'institution_code',
            education_grades.name AS 'education_grade',
            institution_classes.name AS 'class_name',
            security_users.openemis_no AS 'student_openemis_no',
            security_users.first_name AS 'student_first_name',
            security_users.last_name AS 'student_last_name',
            institution_subjects.name AS 'institution_subject',
            CASE
                WHEN institution_subject_students.total_mark IS NOT NULL THEN institution_subject_students.total_mark
            ELSE ''
                END AS 'total_mark',
            RANK() OVER( PARTITION BY institution_classes.name, institution_subjects.name ORDER BY institution_subject_students.total_mark DESC ) AS 'class_ranking',
            RANK() OVER( PARTITION BY institutions.name, education_grades.name, institution_subjects.name ORDER BY institution_subject_students.total_mark DESC ) AS 'level_ranking'
        FROM institution_subject_students
        INNER JOIN institution_classes ON institution_classes.id = institution_subject_students.institution_class_id
        INNER JOIN security_users ON security_users.id = institution_subject_students.student_id
        INNER JOIN institution_subjects ON institution_subjects.id = institution_subject_students.institution_subject_id
        INNER JOIN institutions ON institutions.id = institution_subject_students.institution_id
        INNER JOIN education_grades ON education_grades.id = institution_subject_students.education_grade_id
        INNER JOIN academic_periods ON academic_periods.id = institution_subject_students.academic_period_id
        WHERE academic_periods.id = " . $academicPeriodId . " AND institutions.id = " . $institutionId . " AND education_grades.id = " . $education_grade_id . "
        ORDER BY
            institution_subjects.name,
            'level_ranking',
            'class_ranking',
            institution_subject_students.institution_subject_id,
            institution_subject_students.student_id;")->fetchAll(\PDO::FETCH_ASSOC); // POCOR-9966: last two keep the row order the same on every run (FormulaValueCache)

        $entity = $result = [];
        if (!empty($studentsData)) {
            foreach ($studentsData as $key => $data) {
                $result = [
                    'id' => $key,
                    'institution_name' => !empty($data['institution_name']) ? $data['institution_name'] : '',
                    'academic_period' => !empty($data['academic_period']) ? $data['academic_period'] : '',
                    'institution_code' => !empty($data['institution_code']) ? $data['institution_code'] : '',
                    'education_grade' => !empty($data['education_grade']) ? $data['education_grade'] : '',
                    'class_name' => !empty($data['class_name']) ? $data['class_name'] : '',
                    'student_openemis_no' => !empty($data['student_openemis_no']) ? $data['student_openemis_no'] : '',
                    'student_first_name' => !empty($data['student_first_name']) ? $data['student_first_name'] : '',
                    'student_last_name' => !empty($data['student_last_name']) ? $data['student_last_name'] : '',
                    'institution_subject' => !empty($data['institution_subject']) ? $data['institution_subject'] : '',
                    'total_mark' => !empty($data['total_mark']) ? $data['total_mark'] : '',
                    'class_ranking' => !empty($data['class_ranking']) ? $data['class_ranking'] : '',
                    'level_ranking' => !empty($data['level_ranking']) ? $data['level_ranking'] : ''
                ];
                $entity[] = $result;
            }
        }
        return $entity;
    }
    //POCOR-9232 ends

    //POCOR-9902 starts
    /**
     * Class average per subject: SUM(marks * weight) / SUM(weight) per student (same formula
     * as the student's own Average column above), averaged across the class. Joins
     * assessment_periods.weight live rather than assessment_item_results.applied_weight, to
     * match that neighbouring column exactly and avoid NULL applied_weight rows.
     */
    public function onExcelTemplateInitialiseClassAverageBySubject(EventInterface $event, array $params, ArrayObject $extra)
    {
        if (!isset($params['institution_class_id'])
            || !isset($params['institution_id'])
            || !isset($params['academic_period_id'])
            || !isset($extra['report_card_education_grade_id'])
            || !isset($extra['report_card_start_date'])
            || !isset($extra['report_card_end_date'])
            || !isset($extra['assessment_id'])
            || empty($extra['assessment_period_ids'])
        ) {
            return [];
        }

        $reportCardStartDate = $extra['report_card_start_date']->format('Y-m-d');
        $reportCardEndDate = $extra['report_card_end_date']->format('Y-m-d');
        // array_keys: $extra['assessment_period_ids'] is id => weight - only the ids are
        // needed here, the weight itself is re-joined live below (assessment_periods.weight)
        // to match onExcelTemplateInitialiseAssessmentItemResults exactly.
        $periodIds = implode(',', array_map('intval', array_keys($extra['assessment_period_ids'])));

        $connection = ConnectionManager::get('default');
        $results = $connection->execute(
            "SELECT
                per_student.education_subject_id,
                es.name AS subject_name,
                AVG(per_student.student_avg) AS average_mark
            FROM (
                SELECT
                    latest.student_id,
                    latest.education_subject_id,
                    SUM(latest.marks * latest.weight) / SUM(latest.weight) AS student_avg
                FROM (
                    SELECT
                        air.student_id, air.education_subject_id, air.marks, ap.weight,
                        ROW_NUMBER() OVER (
                            PARTITION BY air.student_id, air.education_subject_id, air.assessment_period_id
                            ORDER BY air.created DESC
                        ) AS rn
                    FROM assessment_item_results air
                    INNER JOIN assessment_periods ap ON ap.id = air.assessment_period_id
                    INNER JOIN institution_subject_students iss
                        ON iss.student_id = air.student_id
                       AND iss.education_subject_id = air.education_subject_id
                       AND iss.institution_id = air.institution_id
                       AND iss.academic_period_id = air.academic_period_id
                       AND iss.education_grade_id = air.education_grade_id
                       AND iss.institution_class_id = :institutionClassId
                    INNER JOIN institution_students ins
                        ON ins.student_id = air.student_id
                       AND ins.institution_id = air.institution_id
                       AND ins.academic_period_id = air.academic_period_id
                    WHERE air.assessment_id = :assessmentId
                      AND air.institution_id = :institutionId
                      AND air.academic_period_id = :academicPeriodId
                      AND air.education_grade_id = :educationGradeId
                      AND air.assessment_period_id IN (" . $periodIds . ")
                      AND ins.start_date <= :reportCardEndDate
                      AND (ins.end_date IS NULL OR ins.end_date >= :reportCardStartDate)
                ) latest
                WHERE latest.rn = 1
                GROUP BY latest.student_id, latest.education_subject_id
            ) per_student
            INNER JOIN education_subjects es ON es.id = per_student.education_subject_id
            GROUP BY per_student.education_subject_id, es.name",
            [
                'institutionClassId' => $params['institution_class_id'],
                'assessmentId' => $extra['assessment_id'],
                'institutionId' => $params['institution_id'],
                'academicPeriodId' => $params['academic_period_id'],
                'educationGradeId' => $extra['report_card_education_grade_id'],
                'reportCardEndDate' => $reportCardEndDate,
                'reportCardStartDate' => $reportCardStartDate,
            ]
        )->fetchAll('assoc');

        $entity = [];
        foreach ($results as $key => $row) {
            $entity[] = [
                'id' => $key,
                'education_subject_id' => $row['education_subject_id'],
                'subject_name' => $row['subject_name'],
                'average_mark' => $row['average_mark'] !== null ? number_format((float)$row['average_mark'], 2) : ''
            ];
        }

        return $entity;
    }
    //POCOR-9902 ends
}
