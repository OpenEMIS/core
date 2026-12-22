<?php

namespace Institution\Model\Table;

use ArrayObject;
use ZipArchive;
use DateTime;
use DateTimeZone;
use Cake\ORM\Query;
use Cake\ORM\Entity;
use Cake\ORM\TableRegistry;
use Cake\ORM\ResultSet;
use Cake\Event\EventInterface;
use Cake\I18n\Time;
use Cake\I18n\Date;

//POCOR-6841
use Cake\Log\Log;
use Cake\I18n\FrozenTime;
use Cake\Datasource\ConnectionManager;

//POCOR-6785
use App\Model\Table\ControllerActionTable;

class ReportCardStatusesTable extends ControllerActionTable
{
    private $statusOptions = [];
    private $reportProcessList = [];

    // for status
    const NEW_REPORT = 1;
    const IN_PROGRESS = 2;
    const GENERATED = 3;
    const PUBLISHED = 4;
    const ERROR = -1; //POCOR-6788

    const MAX_PROCESSES = 2;
    // POCOR-7321 start
    public $fileTypes = [
        'jpeg' => 'image/jpeg',
        'jpg' => 'image/jpeg',
        'gif' => 'image/gif',
        'png' => 'image/png',
        // 'jpeg'=>'image/pjpeg',
        // 'jpeg'=>'image/x-png'
        'rtf' => 'text/rtf',
        'txt' => 'text/plain',
        'csv' => 'text/csv',
        'pdf' => 'application/pdf',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'zip' => 'application/zip'
    ];

    // POCOR-7321 end
    public function initialize(array $config): void
    {
        $this->setTable('institution_class_students');
        parent::initialize($config);
        $this->belongsTo('Users', ['className' => 'User.Users', 'foreignKey' => 'student_id']);
        $this->belongsTo('InstitutionClasses', ['className' => 'Institution.InstitutionClasses', 'foreignKey' => 'institution_class_id']);
        $this->belongsTo('EducationGrades', ['className' => 'Education.EducationGrades']);
        $this->belongsTo('StudentStatuses', ['className' => 'Student.StudentStatuses']);
        $this->belongsTo('Institutions', ['className' => 'Institution.Institutions']);
        $this->belongsTo('AcademicPeriods', ['className' => 'AcademicPeriod.AcademicPeriods']);
        $this->belongsTo('NextInstitutionClasses', ['className' => 'Institution.InstitutionClasses', 'foreignKey' => 'next_institution_class_id']);
        $this->hasMany('InstitutionClassGrades', ['className' => 'Institution.InstitutionClassGrades']);

        $this->addBehavior('User.AdvancedNameSearch');

        $this->toggle('add', false);
        $this->toggle('edit', false);
        $this->toggle('remove', false);

        $this->ReportCards = TableRegistry::getTableLocator()->get('ReportCard.ReportCards');
        $this->StudentsReportCards = TableRegistry::getTableLocator()->get('Institution.InstitutionStudentsReportCards');
        $this->ReportCardEmailProcesses = TableRegistry::getTableLocator()->get('ReportCard.ReportCardEmailProcesses');
        $this->ReportCardProcesses = TableRegistry::getTableLocator()->get('ReportCard.ReportCardProcesses');

        $this->statusOptions = [
            self::NEW_REPORT => __('New'),
            self::IN_PROGRESS => __('In Progress'),
            self::GENERATED => __('Generated'),
            self::PUBLISHED => __('Published'),
            self::ERROR => __('Error') //POCOR-6788
        ];
        $this->addBehavior('Institution.InstitutionTab', [
            'appliedAction' => ['ReportCardStatuses' => ['student_id', 'institution_class_id', 'class_id', 'education_grade_id', 'academic_period_id']
            ]
        ]);
    }

    public function implementedEvents(): array
    {
        $events = parent::implementedEvents();
        $events['ControllerAction.Model.generate'] = 'generate';
        $events['ControllerAction.Model.generateAll'] = 'generateAll';
        $events['ControllerAction.Model.downloadAll'] = 'downloadAll';
        $events['ControllerAction.Model.downloadAllPdf'] = 'downloadAllPdf';
        $events['ControllerAction.Model.mergeAnddownloadAllPdf'] = 'mergeAnddownloadAllPdf';   // POCOR-7320
        $events['ControllerAction.Model.viewPDF'] = 'viewPDF';//POCOR-7321
        $events['ControllerAction.Model.publish'] = 'publish';
        $events['ControllerAction.Model.publishAll'] = 'publishAll';
        $events['ControllerAction.Model.unpublish'] = 'unpublish';
        $events['ControllerAction.Model.unpublishAll'] = 'unpublishAll';
        $events['ControllerAction.Model.getSearchableFields'] = 'getSearchableFields';
        /**POCOR-6836 starts - modified existing functions and added new functions*/
        $events['ControllerAction.Model.emailPdf'] = 'emailPdf';
        $events['ControllerAction.Model.emailAllPdf'] = 'emailAllPdf';
        $events['ControllerAction.Model.emailExcel'] = 'emailExcel';
        $events['ControllerAction.Model.emailAllExcel'] = 'emailAllExcel';
        /**POCOR-6836 ends*/
        return $events;
    }

    public function onUpdateActionButtons(EventInterface $event, Entity $entity, array $buttons)
    {
        $buttons = parent::onUpdateActionButtons($event, $entity, $buttons);

        // check if report card request is valid
        $reportCardId = $this->request->getQuery('report_card_id');
        // POCOR-7998 refactored
        if (is_null($reportCardId)) {
            return $buttons;
        }
        $reportExists = $this->ReportCards->exists([$this->ReportCards->getPrimaryKey() => $reportCardId]);
        if (!$reportExists) {
            return $buttons;
        }
        $indexAttr = ['role' => 'menuitem', 'tabindex' => '-1', 'escape' => false];
        $params = [
            'report_card_id' => $reportCardId,
            'student_id' => $entity->student_id,
            // 'institution_id' => $entity->institution_id, V4
            'institution_id' => $entity['institution']['id'],
            'academic_period_id' => $entity->academic_period_id,
            'education_grade_id' => $entity->education_grade_id,
        ];

        // Download button, status must be generated or published
        $canDownload = $this->AccessControl->check(['Institutions', 'InstitutionStudentsReportCards', 'download']);
        $reportHasStatus = $entity->has('report_card_status');
        if ($canDownload
            && $reportHasStatus
            && in_array($entity->report_card_status, [self::GENERATED, self::PUBLISHED])) {

            $buttons = $this->addDownloadExcelButton($buttons, $params);

            $buttons = $this->addDownloadPdfButton($buttons, $params);

            $buttons = $this->addViewPdfButton($buttons, $params);
        }

        //POCOR:6838 END
        $params['institution_class_id'] = $entity->institution_class_id;

        // Generate button, all statuses
        $buttons = $this->addGenerateButton($buttons, $params);

        // Publish button, status must be generated
        if ($this->AccessControl->check(['Institutions', 'ReportCardStatuses', 'publish'])
            && $reportHasStatus
            && ($entity->report_card_status == self::GENERATED
                || $entity->report_card_status == '12'
            )
        ) {
            $publishUrl = $this->setQueryString($this->url('publish'), $params);
            $buttons['publish'] = [
                'label' => '<i class="fa kd-publish"></i>' . __('Publish'),
                'attr' => $indexAttr,
                'url' => $publishUrl
            ];
        }

        // Unpublish button, status must be published
        if ($this->AccessControl->check(['Institutions', 'ReportCardStatuses', 'unpublish'])
            && $reportHasStatus
            && ($entity->report_card_status == self::PUBLISHED
                || $entity->report_card_status == '16'
            )
        ) {
            $unpublishUrl = $this->setQueryString($this->url('unpublish'), $params);
            $buttons['unpublish'] = [
                'label' => '<i class="fa kd-unpublish"></i>' . __('Unpublish'),
                'attr' => $indexAttr,
                'url' => $unpublishUrl
            ];
        }

        // Single email button, status must be published
        if ($this->AccessControl->check(['Institutions', 'ReportCardStatuses', 'emailPdf'])
            && $reportHasStatus
            && ($entity->report_card_status == self::PUBLISHED
                || $entity->report_card_status == '16'
            )
        ) {
            if (empty($entity->email_status_id) || ($entity->has('email_status_id') && $entity->email_status_id != $this->ReportCardEmailProcesses::SENDING)) {
                $emailUrl = $this->setQueryString($this->url('emailPdf'), $params);
                $buttons['emailPdf'] = [
                    'label' => '<i class="fa fa-envelope"></i>' . __('Email Pdf'),
                    'attr' => $indexAttr,
                    'url' => $emailUrl
                ];
            }
        }

        /** POCOR-6836 starts - Single email excel button, status must be published */
        if ($this->AccessControl->check(['Institutions', 'ReportCardStatuses', 'emailExcel'])
            && $reportHasStatus
            && ($entity->report_card_status == self::PUBLISHED
                || $entity->report_card_status == '16'
            )
        ) {
            if (empty($entity->email_status_id)
                || ($entity->has('email_status_id')
                    && $entity->email_status_id != $this->ReportCardEmailProcesses::SENDING)) {
                $emailUrl = $this->setQueryString($this->url('emailExcel'), $params);
                $buttons['emailExcel'] = [
                    'label' => '<i class="fa fa-envelope"></i>' . __('Email Excel'),
                    'attr' => $indexAttr,
                    'url' => $emailUrl
                ];
            }
        }
        /** POCOR-6836 ends*/
        return $buttons;
    }

    public function dddbeforeAction(EventInterface $event, ArrayObject $extra)
    {
        $this->field('openemis_no', ['sort' => ['field' => 'Users.openemis_no']]);
        $this->field('student_id', ['type' => 'integer']);
        //$this->field('student_id', ['type' => 'hidden', 'sort' => ['field' => 'Users.first_name']]);
        //$this->field('student_id', ['type' => 'hidden']);
        $this->field('report_card');
        $this->field('status', ['sort' => ['field' => 'report_card_status']]);
        $this->field('started_on');
        $this->field('completed_on');
        $this->field('email_status');
        $this->fields['next_institution_class_id']['visible'] = false;
        $this->fields['academic_period_id']['visible'] = false;
        $this->fields['student_status_id']['visible'] = false;
    }


    public function indexBeforeAction(EventInterface $event, ArrayObject $extra)
    {
        $this->controller->getReportCardTabElements('ReportCardStatuses'); // POCOR-9956
        $this->field('openemis_no', ['sort' => ['field' => 'Users.openemis_no']]);
        $this->field('student_name', ['type' => 'integer', 'sort' => ['field' => 'Users.first_name']]);
        //$this->field('student_id', ['type' => 'hidden', 'sort' => ['field' => 'Users.first_name']]);
        $this->field('student_id', ['type' => 'hidden']);
        $this->field('report_card');
        $this->field('status', ['sort' => ['field' => 'report_card_status']]);
        $this->field('started_on');
        $this->field('completed_on');
        //$this->field('email_status');
        $this->field('pdf_file_size'); //POCOR-9521
        $this->fields['next_institution_class_id']['visible'] = false;
        $this->fields['academic_period_id']['visible'] = false;
        $this->fields['student_status_id']['visible'] = false;
        //POCOR-7067 Starts
        $ConfigItems = TableRegistry::getTableLocator()->get('Configuration.ConfigItems');
        //POCOR-7581 start
        $ConfigItem = $ConfigItems
            ->find()
            ->select(['zonevalue' => 'ConfigItems.value'])
            ->where([
                $ConfigItems->aliasField('name') => 'Time Zone'
            ])
            ->first();
        $timeZone = $ConfigItem->zonevalue;
        // POCOR-9336 start
        if (empty($timeZone)) {
            $this->Alert->warning('ReportCardStatuses.timezone');
            $timeZone = 'GMT';
        }
        try {
            $dateTimeZone = new \DateTimeZone($timeZone);
        } catch (\Exception $e) {
            $timeZone = 'GMT';
        } // POCOR-9336 start
        //POCOR-7581 end
        date_default_timezone_set($timeZone);//POCOR-7067 Ends
        //Start:POCOR-6785 need to convert this custom query to cake query
        $conn = ConnectionManager::get('default');
        $institutionId = $this->getInstitutionID();
        // POCOR-9966: this school's report cards whose worker is gone are marked as errors. The row-by-row check
        // that was here loaded every row of the school on each page view and also marked live workers (over 30
        // minutes either side of now) as errors; see ReportCardProcessesTable::markStaleRunningAsError().
        $ReportCardProcessesTable = TableRegistry::getTableLocator()->get('ReportCard.ReportCardProcesses');
        if ((int)$institutionId > 0) {
            $ReportCardProcessesTable->markStaleRunningAsError((int)$institutionId);
        }

        //POCOR-7496[START]
        // $stmtNew = $conn->query("UPDATE institution_students_report_cards INNER JOIN report_card_processes ON institution_students_report_cards.report_card_id = report_card_processes.report_card_id AND institution_students_report_cards.student_id = report_card_processes.student_id AND institution_students_report_cards.institution_id = report_card_processes.institution_id AND institution_students_report_cards.academic_period_id = report_card_processes.academic_period_id AND institution_students_report_cards.education_grade_id = report_card_processes.education_grade_id AND institution_students_report_cards.institution_class_id = report_card_processes.institution_class_id SET institution_students_report_cards.status = report_card_processes.status  where institution_students_report_cards.status In (1,2,3)");//POCOR-7383 added where condition for publish reports
        // $successQQ =$stmtNew->execute();
        //POCOR-7496[END]

        //END:POCOR-6785
        $this->field('report_queue');
        $this->setFieldOrder(['openemis_no', 'student_name', 'report_card', 'status', 'started_on', 'completed_on', 'report_queue', 'email_status']);

        // SQL Query to get the current processing list for report_queue table
        $this->reportProcessList = $this->ReportCardProcesses
            ->find()
            ->select([
                $this->ReportCardProcesses->aliasField('report_card_id'),
                $this->ReportCardProcesses->aliasField('institution_class_id'),
                $this->ReportCardProcesses->aliasField('student_id'),
                $this->ReportCardProcesses->aliasField('institution_id'),
                $this->ReportCardProcesses->aliasField('education_grade_id'),
                $this->ReportCardProcesses->aliasField('academic_period_id')
            ])
            ->where([
                $this->ReportCardProcesses->aliasField('status') => $this->ReportCardProcesses::NEW_REPORT //POCOR-7989
            ])
            ->order([
                $this->ReportCardProcesses->aliasField('created'),
                $this->ReportCardProcesses->aliasField('student_id')
            ])
            ->enableHydration(false)
            ->toArray();
        //POCOR-8898: start
        $this->addExtraButtons($extra);
    }

    private function addExtraButtons(ArrayObject $extra) //POCOR-8898
    {
        $toolbarButtons = $extra['toolbarButtons']; //POCOR-8898
        $this->addArchiveButton($toolbarButtons); //POCOR-8898
    }

    private function addArchiveButton($toolbarButtons) //POCOR-8898
    {
        $queryString = $this->getQueryString(); //POCOR-8898
        $encodedQueryString = $this->paramsEncode($queryString); //POCOR-8898
        $customButtonUrl = [ //POCOR-8898
            'plugin' => 'Institution',
            'controller' => 'Institutions',
            'action' => 'ReportCardArchives',
            '0' => 'index',
            $encodedQueryString,
        ];
        $this->generateButton($toolbarButtons, 'archive', __('Archive'), '<i class="fa fa-folder"></i>', $customButtonUrl); //POCOR-8898
    }

    private function generateButton(ArrayObject $toolbarButtons, $name, $title, $label, $url, $btnAttr = null) //POCOR-8898
    {
        if (!$btnAttr) { //POCOR-8898
            $btnAttr = $this->getButtonAttr(); //POCOR-8898
        }
        $customButton = []; //POCOR-8898
        foreach (['_ext', 'pass', 'paging', 'filter'] as $key) { //POCOR-8898
            unset($url[$key]); //POCOR-8898
        }
        $customButton['type'] = 'button'; //POCOR-8898
        $customButton['attr'] = $btnAttr; //POCOR-8898
        $customButton['attr']['title'] = $title; //POCOR-8898
        $customButton['label'] = $label; //POCOR-8898
        $customButton['url'] = $url; //POCOR-8898
        $customButton['name'] = $name; //POCOR-8898
        $toolbarButtons[$name] = $customButton; //POCOR-8898

    }

    //POCOR-8898: end

    public function indexBeforeQuery(EventInterface $event, Query $query, ArrayObject $extra)
    {
        $institutionId = $this->getInstitutionID();
        $Classes = $this->InstitutionClasses;
        $InstitutionGrades = TableRegistry::getTableLocator()->get('Institution.InstitutionGrades');

        // Academic Periods filter — POCOR-8898: only show periods with active (non-archived) records
        $activePeriodIds = $this->StudentsReportCards->find()
            ->select(['academic_period_id'])
            ->where([$this->StudentsReportCards->aliasField('institution_id') => $institutionId])
            ->distinct(['academic_period_id'])
            ->disableHydration()
            ->disableAutoFields()
            ->extract('academic_period_id')
            ->toArray();

        // POCOR-8898: Always include current academic period if editable, even with no records
        $currentPeriodId = $this->AcademicPeriods->getCurrent(); //POCOR-8898
        if ($currentPeriodId && !in_array($currentPeriodId, $activePeriodIds)) { //POCOR-8898
            $currentPeriodIsEditable = $this->AcademicPeriods->find() //POCOR-8898
                ->where([$this->AcademicPeriods->aliasField('id') => $currentPeriodId, $this->AcademicPeriods->aliasField('editable') => 1]) //POCOR-8898
                ->count() > 0; //POCOR-8898
            if ($currentPeriodIsEditable) { //POCOR-8898
                $activePeriodIds[] = $currentPeriodId; //POCOR-8898
            } //POCOR-8898
        } //POCOR-8898

        if (!empty($activePeriodIds)) {
            $academicPeriodOptions = $this->AcademicPeriods->find('list')
                ->where([$this->AcademicPeriods->aliasField('id IN') => $activePeriodIds])
                ->order([$this->AcademicPeriods->aliasField('order')])
                ->toArray();

            $selectedAcademicPeriod = !is_null($this->request->getQuery('academic_period_id')) ? $this->request->getQuery('academic_period_id') : $currentPeriodId; //POCOR-8898
        } else {
            $academicPeriodOptions = [];
            // POCOR-8898: no dropdown options to show, but still constrain the list to the
            // current period (or -1/none if there isn't one) instead of leaving the filter off
            // entirely -- an unfiltered query would mix records from every academic period.
            $selectedAcademicPeriod = $currentPeriodId ?: -1;
        }
        $this->controller->set(compact('academicPeriodOptions', 'selectedAcademicPeriod'));
        $where[$this->aliasField('academic_period_id')] = $selectedAcademicPeriod;
        //End

        $availableGrades = $InstitutionGrades->find()
            ->where([$InstitutionGrades->aliasField('institution_id') => $institutionId])
            ->extract('education_grade_id')
            ->toArray();
        // Report Cards filter
        $reportCardOptions = [];
        if (!empty($availableGrades)) {
            $reportCardOptions = $this->ReportCards->find('list')
                ->where([
                    $this->ReportCards->aliasField('academic_period_id') => $selectedAcademicPeriod,
                    $this->ReportCards->aliasField('education_grade_id IN ') => $availableGrades
                ])
                ->toArray();
        } else {
            $this->Alert->warning('ReportCardStatuses.noProgrammes');
        }
        $reportCardOptions = ['-1' => '-- ' . __('Select Report Card') . ' --'] + $reportCardOptions;
        $selectedReportCard = !is_null($this->request->getQuery('report_card_id')) ? $this->request->getQuery('report_card_id') : -1;
        $this->controller->set(compact('reportCardOptions', 'selectedReportCard'));
        //End

        // Class filter
        $classOptions = [];
        $selectedClass = !is_null($this->request->getQuery('class_id')) ? $this->request->getQuery('class_id') : -1;
        $educationGradeByReportCardId = '';//POCOR-7212
        if ($selectedReportCard != -1) {
            $reportCardEntity = $this->ReportCards->find()->where(['id' => $selectedReportCard])->first();
            if (!empty($reportCardEntity)) {
                $classQuery = $Classes->find('list')
                    ->matching('ClassGrades')
                    ->where([
                        $Classes->aliasField('academic_period_id') => $selectedAcademicPeriod,
                        $Classes->aliasField('institution_id') => $institutionId,
                        'ClassGrades.education_grade_id' => $reportCardEntity->education_grade_id
                    ])
                    ->order([$Classes->aliasField('name')]);
                // POCOR-7538 points 3.4/3.6: "Access All Classes" (role-level flag) shows
                // every class; otherwise the classes the user is homeroom/secondary teacher of.
                if (!$this->AccessControl->isAdmin()) {
                    $userId = $this->Auth->user('id');
                    $roles = TableRegistry::getTableLocator()->get('Institution.Institutions')->getInstitutionRoles($userId, $institutionId);
                    if (!TableRegistry::getTableLocator()->get('Security.SecurityRoles')->hasAccessAllClasses($roles)) {
                        $classQuery->where(TableRegistry::getTableLocator()->get('Institution.InstitutionClasses')
                            ->getTeacherClassConditions($userId, $Classes->aliasField('id'), false));
                    }
                }
                $classOptions = $classQuery->toArray();
                $educationGradeByReportCardId = $reportCardEntity->education_grade_id;//POCOR-7212
            } else {
                // if selected report card is not valid, do not show any students
                $selectedClass = -1;
            }
        }

        if (!empty($classOptions)) {
            $classOptions['all'] = "All Classes";
        }

        $classOptions = ['-1' => '-- ' . __('Select Class') . ' --'] + $classOptions;
        $this->controller->set(compact('classOptions', 'selectedClass'));
        //POCOR-9592[START]
        // When "All Classes" is selected, filter by IN (class ids); do not use institution_class_id = 'all' (invalid for integer column, can cause redirect/error)
        if ($selectedClass === 'all') {
            $allClassIds = array_keys(array_diff_key($classOptions, ['-1' => 1, 'all' => 1]));
            $allClassIds = array_filter($allClassIds, 'is_numeric');
            if (!empty($allClassIds)) {
                $where[$this->aliasField('institution_class_id') . ' IN'] = $allClassIds;
            } else {
                $where[$this->aliasField('institution_class_id')] = -1; // no classes, show nothing
            }
        } else {
            $where[$this->aliasField('institution_class_id')] = $selectedClass;
        }
        //POCOR-9592[END]
        $where[$this->aliasField('institution_id')] = $institutionId; //POCOR-6817
        //POCOR-7212 starts
        if (!empty($educationGradeByReportCardId)) {
            $where[$this->aliasField('education_grade_id')] = $educationGradeByReportCardId;
        }//POCOR-7212 ends
        //End
        $UsersTable = TableRegistry::getTableLocator()->get('Security.Users');

        $StudentStatuses = $this->StudentStatuses;
        $where[$StudentStatuses->aliasField('code NOT IN ')] = ['WITHDRAWN']; // POCOR-9596: Start -- Removed TRANSFERRED
        $query->contain('StudentStatuses')->where($where);

        //POCOR-9596 -- start
        $reportStart = null;
        $reportEnd = null;

        if (!empty($reportCardEntity)) {
            $reportStart = $reportCardEntity->start_date->format('Y-m-d');
            $reportEnd   = $reportCardEntity->end_date->format('Y-m-d');
        }

        if (!empty($reportStart) && !empty($reportEnd)) {
            $query->innerJoin(
                ['InstitutionStudents' => 'institution_students'],
                [
                    'InstitutionStudents.student_id = ' . $this->aliasField('student_id'),
                    'InstitutionStudents.institution_id = ' . $this->aliasField('institution_id'),
                    'InstitutionStudents.start_date <=' => $reportEnd,
                    "(InstitutionStudents.end_date IS NULL OR InstitutionStudents.end_date >= '{$reportEnd}')"
                ]
            );
            
        }
        //POCOR-9596 -- end
        $query
            ->select([
                'institution_class_id' => $this->aliasField('institution_class_id'),
                'education_grade_id' => $this->aliasField('education_grade_id'),
                'academic_period_id' => $this->aliasField('academic_period_id'),
                'report_card_id' => $this->StudentsReportCards->aliasField('report_card_id'),
                'student_id' => $UsersTable->aliasField('id'),
                'student_name' => $UsersTable->find()->func()->concat([
                    $UsersTable->aliasfield('first_name') => 'literal',
                    "  ",
                    $UsersTable->aliasfield('last_name') => 'literal']),
                'openemis_no' => $UsersTable->aliasField('openemis_no'),
                'report_card_status' => $this->StudentsReportCards->aliasField('status'), //POCOR-9411
                'report_card_started_on' => $this->StudentsReportCards->aliasField('started_on'),
                'report_card_completed_on' => $this->StudentsReportCards->aliasField('completed_on'),
                'email_status_id' => $this->ReportCardEmailProcesses->aliasField('status'),
                'email_error_message' => $this->ReportCardEmailProcesses->aliasField('error_message')
            ])
            //POCOR-7153[START]
            /*->matching('StudentStatuses', function ($q) {
                return $q->where(['StudentStatuses.code NOT IN ' => ['WITHDRAWN']]);
            })*/

            ->contain(['StudentStatuses' => function ($q) {
                return $q->where(['StudentStatuses.code NOT IN ' => ['WITHDRAWN']]);
            }])
            ->innerJoin([$UsersTable->getAlias() => $UsersTable->getTable()], [
                $UsersTable->aliasField('id = ') . $this->aliasField('student_id')])
            //POCOR-7153[END]
            ->leftJoin([$this->StudentsReportCards->getAlias() => $this->StudentsReportCards->getTable()],
                [
                    $this->StudentsReportCards->aliasField('student_id = ') . $this->aliasField('student_id'),
                    $this->StudentsReportCards->aliasField('institution_id = ') . $this->aliasField('institution_id'),
                    $this->StudentsReportCards->aliasField('academic_period_id = ') . $this->aliasField('academic_period_id'),
                    $this->StudentsReportCards->aliasField('education_grade_id = ') . $this->aliasField('education_grade_id'),
                    //$this->StudentsReportCards->aliasField('institution_class_id = ') . $this->aliasField('institution_class_id'),//POCOR-8508
                    $this->StudentsReportCards->aliasField('report_card_id = ') . $selectedReportCard
                ]
            )
            ->leftJoin([$this->ReportCardEmailProcesses->getAlias() => $this->ReportCardEmailProcesses->getTable()],
                [
                    $this->ReportCardEmailProcesses->aliasField('student_id = ') . $this->aliasField('student_id'),
                    $this->ReportCardEmailProcesses->aliasField('institution_id = ') . $this->aliasField('institution_id'),
                    $this->ReportCardEmailProcesses->aliasField('academic_period_id = ') . $this->aliasField('academic_period_id'),
                    $this->ReportCardEmailProcesses->aliasField('education_grade_id = ') . $this->aliasField('education_grade_id'),
                    //$this->ReportCardEmailProcesses->aliasField('institution_class_id = ') . $this->aliasField('institution_class_id'),//POCOR-8508
                    $this->ReportCardEmailProcesses->aliasField('report_card_id = ') . $selectedReportCard
                ]
            )//POCOR-9228[START]
            ->leftJoin([$this->ReportCardProcesses->getAlias() => $this->ReportCardProcesses->getTable()],
                [
                    $this->ReportCardProcesses->aliasField('student_id = ') . $this->aliasField('student_id'),
                    $this->ReportCardProcesses->aliasField('institution_id = ') . $this->aliasField('institution_id'),
                    $this->ReportCardProcesses->aliasField('academic_period_id = ') . $this->aliasField('academic_period_id'),
                    $this->ReportCardProcesses->aliasField('education_grade_id = ') . $this->aliasField('education_grade_id'),
                    //$this->ReportCardProcesses->aliasField('institution_class_id = ') . $this->aliasField('institution_class_id'),//POCOR-8508
                    $this->ReportCardProcesses->aliasField('report_card_id = ') . $selectedReportCard
                ]
            )//POCOR-9228[END]
            ->where($where)
            ->all();

        if (is_null($this->request->getQuery('sort'))) {
            $query
                ->contain('Users')
                ->order(['Users.first_name', 'Users.last_name']);
        }
        $queryString = $this->getQueryString();
        $encodedQueryString = $this->paramsEncode($queryString);

        $extra['elements']['controls'] = ['name' => 'Institution.ReportCards/controls', 'data' => ['encodedQueryString' => $encodedQueryString], 'options' => [], 'order' => 1];

        // sort
        $sortList = ['report_card_status', 'Users.first_name', 'Users.openemis_no'];
        if (array_key_exists('sortWhitelist', $extra['options'])) {
            $sortList = array_merge($extra['options']['sortWhitelist'], $sortList);
        }
        $extra['options']['sortWhitelist'] = $sortList;

        // search
        $search = $this->getSearchKey();
        if (!empty($search)) {
            $nameConditions = $this->getNameSearchConditions(['alias' => 'Users', 'searchTerm' => $search]);
            $extra['OR'] = $nameConditions; // to be merged with auto_search 'OR' conditions
        }
    }

    public function indexAfterAction(EventInterface $event, Query $query, ResultSet $data, ArrayObject $extra)
    {
        $reportCardId = $this->request->getQuery('report_card_id');
        $classId = $this->request->getQuery('class_id');
        //POCOR-7131 starts
        $loginUserIdUser = $this->Auth->User('id');
        $securityRoles = $this->AccessControl->getRolesByUser($loginUserIdUser)->toArray();
        $securityRoleIds = [];
        foreach ($securityRoles as $key => $value) {
            $securityRoleIds[] = $value->security_role_id;
        }//POCOR-7131 ends
        $userSuperAddmin = $this->Session->read('Auth.User.super_admin'); //POCOR-7163 :: Start
        if ($userSuperAddmin == 1) {
            if (!is_null($reportCardId) && !is_null($classId)) {
                $existingReportCard = $this->ReportCards->exists([$this->ReportCards->getPrimaryKey() => $reportCardId]);
                $existingClass = $this->InstitutionClasses->exists([$this->InstitutionClasses->getPrimaryKey() => $classId]);
                // only show toolbar buttons if request for report card and class is valid
                if ($existingReportCard && $existingClass) {
                    $generatedCount = 0;
                    $publishedCount = 0;
                    $dataCount = count($data);//POCOR-8300
                    // count statuses to determine which buttons are shown
                    foreach ($data as $student) {
                        // POCOR-9537 recheck the status
                        $conditions = [
                            'report_card_id IS' => $student->report_card_id,
                            'student_id' => $student->student_id,
                            'institution_id IS' => $this->getInstitutionID(),
                            'academic_period_id IS' => $student->academic_period_id,
                            'education_grade_id IS' => $student->education_grade_id,
                        ];
                        $finalStatus = $this->determineReportCardStatus($conditions);

                        if ($finalStatus == self::GENERATED) {
                            $generatedCount += 1;
                        } else if ($finalStatus == self::PUBLISHED) {
                            $generatedCount += 1;
                            $publishedCount += 1;
                        }
                    }

                    $toolbarAttr = [
                        'class' => 'btn btn-xs btn-default',
                        'data-toggle' => 'tooltip',
                        'data-placement' => 'bottom',
                        'escape' => false
                    ];

                    $params = [
                        'institution_id' => $this->getInstitutionID(),
                        'institution_class_id' => $classId,
                        'report_card_id' => $reportCardId
                    ];

                    $SecurityFunctions = TableRegistry::getTableLocator()->get('Security.SecurityFunctions');
                    $SecurityFunctionsAllExcelData = $SecurityFunctions
                        ->find()
                        ->where([
                            $SecurityFunctions->aliasField('name') => 'Download All Excel'])
                        ->first();

                    $SecurityRoleFunctionsTable = TableRegistry::getTableLocator()->get('Security.SecurityRoleFunctions');
                    $SecurityRoleFunctionsTableAllExcelData = $SecurityRoleFunctionsTable
                        ->find()
                        ->where([
                            $SecurityRoleFunctionsTable->aliasField('security_function_id') => $SecurityFunctionsAllExcelData->id,


                        ])
                        ->count();

                    $SecurityFunctions = TableRegistry::getTableLocator()->get('Security.SecurityFunctions');
                    $SecurityFunctionsAllPdfData = $SecurityFunctions
                        ->find()
                        ->where([
                            $SecurityFunctions->aliasField('name') => 'Download All Pdf'])
                        ->first();

                    $SecurityRoleFunctionsTable = TableRegistry::getTableLocator()->get('Security.SecurityRoleFunctions');
                    $SecurityRoleFunctionsTableAllPdfData = $SecurityRoleFunctionsTable
                        ->find()
                        ->where([
                            $SecurityRoleFunctionsTable->aliasField('security_function_id') => $SecurityFunctionsAllPdfData->id,
                            //$SecurityRoleFunctionsTable->aliasField('_execute') => 1
                        ])
                        ->count();

                    $SecurityFunctions = TableRegistry::getTableLocator()->get('Security.SecurityFunctions');
                    $SecurityFunctionsGenerateAllData = $SecurityFunctions
                        ->find()
                        ->where([
                            $SecurityFunctions->aliasField('name') => 'Generate All'])
                        ->first();

                    $SecurityRoleFunctionsTable = TableRegistry::getTableLocator()->get('Security.SecurityRoleFunctions');
                    $SecurityRoleFunctionsTableGenerateAllData = $SecurityRoleFunctionsTable
                        ->find()
                        ->where([
                            $SecurityRoleFunctionsTable->aliasField('security_function_id') => $SecurityFunctionsGenerateAllData->id,
                            //$SecurityRoleFunctionsTable->aliasField('_execute') => 1,/
                        ])
                        ->count();
                    // Start POCOR-7320
                    $SecurityFunctionsMergeGenerateAllData = $SecurityFunctions
                        ->find()
                        ->where([
                            $SecurityFunctions->aliasField('name') => 'Merge and Download PDF'])
                        ->first();

                    $SecurityRoleFunctionsTableMergeGenerateAllData = $SecurityRoleFunctionsTable
                        ->find()
                        ->where([
                            $SecurityRoleFunctionsTable->aliasField('security_function_id') => $SecurityFunctionsMergeGenerateAllData->id,
                            //$SecurityRoleFunctionsTable->aliasField('_execute') => 1,/
                        ])
                        ->count();

                    if (
                        // ($dataCount == $generatedCount) &&
                    ($generatedCount > 0 || $publishedCount > 0)) { //POCOR-9537
                        if ($this->AccessControl->isAdmin()) {
                            $downloadButtonPdf['url'] = $this->setQueryString($this->url('mergeAnddownloadAllPdf'), $params);
                            $downloadButtonPdf['type'] = 'button';
                            $downloadButtonPdf['label'] = '<i class="fa kd-download"></i>';
                            $downloadButtonPdf['attr'] = $toolbarAttr;
                            $downloadButtonPdf['attr']['title'] = __('Merge and Download PDF');
                            $downloadButtonPdf['attr']['target'] = '_blank';
                            $extra['toolbarButtons']['mergeAnddownloadAllPdf'] = $downloadButtonPdf;
                        } else {
                            if ($SecurityRoleFunctionsTableMergeGenerateAllData >= 1) {
                                $downloadButtonPdf['url'] = $this->setQueryString($this->url('mergeAnddownloadAllPdf'), $params);
                                $downloadButtonPdf['type'] = 'button';
                                $downloadButtonPdf['label'] = '<i class="fa kd-download"></i>';
                                $downloadButtonPdf['attr'] = $toolbarAttr;
                                $downloadButtonPdf['attr']['title'] = __('Merge and Download PDF');
                                $downloadButtonPdf['attr']['target'] = '_blank';
                                $extra['toolbarButtons']['mergeAnddownloadAllPdf'] = $downloadButtonPdf;
                            }
                        }
                    }
                    // End POCOR-7320
                    // Download all button
                    if ($generatedCount > 0 || $publishedCount > 0) {
                        if ($this->AccessControl->isAdmin()) {
                            $downloadButtonPdf['url'] = $this->setQueryString($this->url('downloadAllPdf'), $params);
                            $downloadButtonPdf['type'] = 'button';
                            $downloadButtonPdf['label'] = '<i class="fa kd-download"></i>';
                            $downloadButtonPdf['attr'] = $toolbarAttr;
                            $downloadButtonPdf['attr']['title'] = __('Download All PDF');
                            $extra['toolbarButtons']['downloadAllPdf'] = $downloadButtonPdf;
                        } else {
                            if ($SecurityRoleFunctionsTableAllPdfData >= 1) {
                                $downloadButtonPdf['url'] = $this->setQueryString($this->url('downloadAllPdf'), $params);
                                $downloadButtonPdf['type'] = 'button';
                                $downloadButtonPdf['label'] = '<i class="fa kd-download"></i>';
                                $downloadButtonPdf['attr'] = $toolbarAttr;
                                $downloadButtonPdf['attr']['title'] = __('Download All PDF');
                                $extra['toolbarButtons']['downloadAllPdf'] = $downloadButtonPdf;
                            }
                        }
                    }
                    if ($generatedCount > 0 || $publishedCount > 0) {
                        if ($this->AccessControl->isAdmin()) {
                            $downloadButton['url'] = $this->setQueryString($this->url('downloadAll'), $params);
                            $downloadButton['type'] = 'button';
                            $downloadButton['label'] = '<i class="fa kd-download"></i>';
                            $downloadButton['attr'] = $toolbarAttr;
                            $downloadButton['attr']['title'] = __('Download All Excel');
                            $extra['toolbarButtons']['downloadAll'] = $downloadButton;
                        } else {
                            //POCOR-7656 start
                            $ExcludedSecurityRoleEntity = $this->canGenerateAnyDate($reportCardId);  //POCOR-7551
                            //POCOR-7656 end
                            if (($SecurityRoleFunctionsTableAllExcelData >= 1) || ($ExcludedSecurityRoleEntity == 1)) {
                                $downloadButton['url'] = $this->setQueryString($this->url('downloadAll'), $params);
                                $downloadButton['type'] = 'button';
                                $downloadButton['label'] = '<i class="fa kd-download"></i>';
                                $downloadButton['attr'] = $toolbarAttr;
                                $downloadButton['attr']['title'] = __('Download All Excel');
                                $extra['toolbarButtons']['downloadAll'] = $downloadButton;
                            }
                        }
                    }
                    // Generate all button
                    $generateButton['url'] = $this->setQueryString($this->url('generateAll'), $params);
                    $generateButton['type'] = 'button';
                    $generateButton['label'] = '<i class="fa fa-refresh"></i>';
                    $generateButton['attr'] = $toolbarAttr;
                    $generateButton['attr']['title'] = __('Generate All');
                    //$ReportCards = TableRegistry::getTableLocator()->get('ReportCard.ReportCards');
                    if (!is_null($this->request->getQuery('report_card_id'))) {
                        $reportCardId = $this->request->getQuery('report_card_id');
                    }

                    $ReportCardsData = $this->ReportCards
                        ->find()
                        ->where([
                            $this->ReportCards->aliasField('id') => $reportCardId])
                        ->first();

                    if (!empty($ReportCardsData->generate_start_date)) {
                        $generateStartDate = $ReportCardsData->generate_start_date->format('Y-m-d');
                    }

                    if (!empty($ReportCardsData->generate_end_date)) {
                        $generateEndDate = $ReportCardsData->generate_end_date->format('Y-m-d');
                    }
                    $date = Time::now()->format('Y-m-d');

                    if ($this->AccessControl->isAdmin()) {
                        // if (!empty($generateStartDate) && !empty($generateEndDate) && $date >= $generateStartDate && $date <= $generateEndDate) {
                        // This condition is removed for allowing admin to generate report cards even if it is not within generate start and end date
                        if (!empty($generateStartDate) && !empty($generateEndDate)) {//POCOR-7761
                            $extra['toolbarButtons']['generateAll'] = $generateButton;
                        } else {
                            $generateButton['attr']['data-html'] = true;
                            $generateButton['attr']['title'] .= __('<br>' . $this->getMessage('ReportCardStatuses.date_closed'));
                            $generateButton['url'] = 'javascript:void(0)';
                            $extra['toolbarButtons']['generateAll'] = $generateButton;
                        }
                    } else {
                        if ($SecurityRoleFunctionsTableGenerateAllData >= 1) {
                            if (!empty($generateStartDate) && !empty($generateEndDate) && $date >= $generateStartDate && $date <= $generateEndDate) {
                                $extra['toolbarButtons']['generateAll'] = $generateButton;
                            } else {
                                $generateButton['attr']['data-html'] = true;
                                $generateButton['attr']['title'] .= __('<br>' . $this->getMessage('ReportCardStatuses.date_closed'));
                                $generateButton['url'] = 'javascript:void(0)';
                                $extra['toolbarButtons']['generateAll'] = $generateButton;
                            }
                        }
                    }

                    // Publish all button
                    if ($generatedCount > 0) {
                        $publishButton['url'] = $this->setQueryString($this->url('publishAll'), $params);
                        $publishButton['type'] = 'button';
                        $publishButton['label'] = '<i class="fa kd-publish"></i>';
                        $publishButton['attr'] = $toolbarAttr;
                        $publishButton['attr']['title'] = __('Publish All');
                        $extra['toolbarButtons']['publishAll'] = $publishButton;
                    }
                    // Unpublish all button
                    if ($publishedCount > 0) {
                        $unpublishButton['url'] = $this->setQueryString($this->url('unpublishAll'), $params);
                        $unpublishButton['type'] = 'button';
                        $unpublishButton['label'] = '<i class="fa kd-unpublish"></i>';
                        $unpublishButton['attr'] = $toolbarAttr;
                        $unpublishButton['attr']['title'] = __('Unpublish All');
                        $extra['toolbarButtons']['unpublishAll'] = $unpublishButton;
                    }
                    // Email all pdf button is published
                    if ($publishedCount > 0) {
                        $emailButton['url'] = $this->setQueryString($this->url('emailAllPdf'), $params);
                        $emailButton['type'] = 'button';
                        $emailButton['label'] = '<i class="fa fa-envelope"></i>';
                        $emailButton['attr'] = $toolbarAttr;
                        $emailButton['attr']['title'] = __('Email All PDF');
                        $extra['toolbarButtons']['emailAllPdf'] = $emailButton;
                    }
                    // Email all excel button is published
                    if ($publishedCount > 0) {
                        $emailExcelButton['url'] = $this->setQueryString($this->url('emailAllExcel'), $params);
                        $emailExcelButton['type'] = 'button';
                        $emailExcelButton['label'] = '<i class="fa fa-envelope"></i>';
                        $emailExcelButton['attr'] = $toolbarAttr;
                        $emailExcelButton['attr']['title'] = __('Email All Excel');
                        $extra['toolbarButtons']['emailAllExcel'] = $emailExcelButton;
                    }
                }
            }
        } else { //POCOR-7163 :: End here and condition same for other users
            if (!is_null($reportCardId) && !is_null($classId) && !empty($securityRoleIds)) { //POCOR-7148 check empty condition for securityRoleIds
                $existingReportCard = $this->ReportCards->exists([$this->ReportCards->getPrimaryKey() => $reportCardId]);
                $existingClass = $this->InstitutionClasses->exists([$this->InstitutionClasses->getPrimaryKey() => $classId]);
                // only show toolbar buttons if request for report card and class is valid
                if ($existingReportCard && $existingClass) {
                    $generatedCount = 0;
                    $publishedCount = 0;
                    $dataCount = count($data);//POCOR-8300
                    // count statuses to determine which buttons are shown
                    // POCOR-9537 recheck the status
                    foreach ($data as $student) {
                        $conditions = [
                            'report_card_id IS' => $student->report_card_id,
                            'student_id' => $student->student_id,
                            'institution_id IS' => $this->getInstitutionID(),
                            'academic_period_id IS' => $student->academic_period_id,
                            'education_grade_id IS' => $student->education_grade_id,
                        ];
                        $finalStatus = $this->determineReportCardStatus($conditions);

                        if ($finalStatus == self::GENERATED) {
                            $generatedCount += 1;
                        } else if ($finalStatus == self::PUBLISHED) {
                            $publishedCount += 1;
                        }
                    }

                    $toolbarAttr = [
                        'class' => 'btn btn-xs btn-default',
                        'data-toggle' => 'tooltip',
                        'data-placement' => 'bottom',
                        'escape' => false
                    ];

                    $params = [
                        'institution_id' => $this->getInstitutionID(),
                        'institution_class_id' => $classId,
                        'report_card_id' => $reportCardId
                    ];

                    //POCOR-6838: Start
                    $SecurityFunctions = TableRegistry::getTableLocator()->get('Security.SecurityFunctions');
                    $SecurityFunctionsAllExcelData = $SecurityFunctions
                        ->find()
                        ->where([
                            $SecurityFunctions->aliasField('name') => 'Download All Excel'])
                        ->first();

                    $SecurityRoleFunctionsTable = TableRegistry::getTableLocator()->get('Security.SecurityRoleFunctions');
                    $SecurityRoleFunctionsTableAllExcelData = $SecurityRoleFunctionsTable
                        ->find()
                        ->where([
                            $SecurityRoleFunctionsTable->aliasField('security_function_id') => $SecurityFunctionsAllExcelData->id,
                            $SecurityRoleFunctionsTable->aliasField('_execute') => 1,//POCOR-7131
                            $SecurityRoleFunctionsTable->aliasField('security_role_id IN') => $securityRoleIds//POCOR-7131
                        ])
                        ->count();//POCOR-7131

                    $SecurityFunctions = TableRegistry::getTableLocator()->get('Security.SecurityFunctions');
                    $SecurityFunctionsAllPdfData = $SecurityFunctions
                        ->find()
                        ->where([
                            $SecurityFunctions->aliasField('name') => 'Download All Pdf'])
                        ->first();

                    $SecurityRoleFunctionsTable = TableRegistry::getTableLocator()->get('Security.SecurityRoleFunctions');
                    $SecurityRoleFunctionsTableAllPdfData = $SecurityRoleFunctionsTable
                        ->find()
                        ->where([
                            $SecurityRoleFunctionsTable->aliasField('security_function_id') => $SecurityFunctionsAllPdfData->id,
                            $SecurityRoleFunctionsTable->aliasField('_execute') => 1,//POCOR-7131
                            $SecurityRoleFunctionsTable->aliasField('security_role_id IN') => $securityRoleIds])//POCOR-7131
                        ->count();//POCOR-7131

                    $SecurityFunctions = TableRegistry::getTableLocator()->get('Security.SecurityFunctions');
                    $SecurityFunctionsGenerateAllData = $SecurityFunctions
                        ->find()
                        ->where([
                            $SecurityFunctions->aliasField('name') => 'Generate All'])
                        ->first();

                    $SecurityRoleFunctionsTable = TableRegistry::getTableLocator()->get('Security.SecurityRoleFunctions');
                    $SecurityRoleFunctionsTableGenerateAllData = $SecurityRoleFunctionsTable
                        ->find()
                        ->where([
                            $SecurityRoleFunctionsTable->aliasField('security_function_id') => $SecurityFunctionsGenerateAllData->id,
                            $SecurityRoleFunctionsTable->aliasField('_execute') => 1,//POCOR-7131
                            $SecurityRoleFunctionsTable->aliasField('security_role_id IN') => $securityRoleIds])//POCOR-7131
                        ->count();//POCOR-7131
                    //POCOR-6838: End
                    // Start POCOR-7320
                    $SecurityFunctionsMergeGenerateAllData = $SecurityFunctions
                        ->find()
                        ->where([
                            $SecurityFunctions->aliasField('name') => 'Merge and Download PDF'])
                        ->first();

                    $SecurityRoleFunctionsTableMergeGenerateAllData = $SecurityRoleFunctionsTable
                        ->find()
                        ->where([
                            $SecurityRoleFunctionsTable->aliasField('security_function_id') => $SecurityFunctionsMergeGenerateAllData->id,
                            //$SecurityRoleFunctionsTable->aliasField('_execute') => 1,/
                        ])
                        ->count();
                    if (($dataCount == $generatedCount) && ($generatedCount > 0 || $publishedCount > 0)) { //POCOR-8300
                        if ($this->AccessControl->isAdmin()) {
                            $downloadButtonPdf['url'] = $this->setQueryString($this->url('mergeAnddownloadAllPdf'), $params);
                            $downloadButtonPdf['type'] = 'button';
                            $downloadButtonPdf['label'] = '<i class="fa kd-download"></i>';
                            $downloadButtonPdf['attr'] = $toolbarAttr;
                            $downloadButtonPdf['attr']['title'] = __('Merge and Download PDF');
                            $downloadButtonPdf['attr']['target'] = '_blank';
                            $extra['toolbarButtons']['mergeAnddownloadAllPdf'] = $downloadButtonPdf;
                        } else {
                            if ($SecurityRoleFunctionsTableMergeGenerateAllData >= 1) {
                                $downloadButtonPdf['url'] = $this->setQueryString($this->url('mergeAnddownloadAllPdf'), $params);
                                $downloadButtonPdf['type'] = 'button';
                                $downloadButtonPdf['label'] = '<i class="fa kd-download"></i>';
                                $downloadButtonPdf['attr'] = $toolbarAttr;
                                $downloadButtonPdf['attr']['title'] = __('Merge and Download PDF');
                                $downloadButtonPdf['attr']['target'] = '_blank';
                                $extra['toolbarButtons']['mergeAnddownloadAllPdf'] = $downloadButtonPdf;
                            }
                        }
                    }

                    // End POCOR-7320
                    // Download all button
                    if ($generatedCount > 0 || $publishedCount > 0) {
                        if ($this->AccessControl->isAdmin()) {
                            $downloadButtonPdf['url'] = $this->setQueryString($this->url('downloadAllPdf'), $params);
                            $downloadButtonPdf['type'] = 'button';
                            $downloadButtonPdf['label'] = '<i class="fa kd-download"></i>';
                            $downloadButtonPdf['attr'] = $toolbarAttr;
                            $downloadButtonPdf['attr']['title'] = __('Download All PDF');
                            $extra['toolbarButtons']['downloadAllPdf'] = $downloadButtonPdf;
                        } else {
                            if ($SecurityRoleFunctionsTableAllPdfData >= 1) {//POCOR-7131 change in if condition
                                $downloadButtonPdf['url'] = $this->setQueryString($this->url('downloadAllPdf'), $params);
                                $downloadButtonPdf['type'] = 'button';
                                $downloadButtonPdf['label'] = '<i class="fa kd-download"></i>';
                                $downloadButtonPdf['attr'] = $toolbarAttr;
                                $downloadButtonPdf['attr']['title'] = __('Download All PDF');
                                $extra['toolbarButtons']['downloadAllPdf'] = $downloadButtonPdf;
                            }
                        }
                    }
                    if ($generatedCount > 0 || $publishedCount > 0) {
                        if ($this->AccessControl->isAdmin()) {
                            $downloadButton['url'] = $this->setQueryString($this->url('downloadAll'), $params);
                            $downloadButton['type'] = 'button';
                            $downloadButton['label'] = '<i class="fa kd-download"></i>';
                            $downloadButton['attr'] = $toolbarAttr;
                            $downloadButton['attr']['title'] = __('Download All Excel');
                            $extra['toolbarButtons']['downloadAll'] = $downloadButton;
                        } else {
                            if ($SecurityRoleFunctionsTableAllExcelData >= 1) {//POCOR-7131 change in if condition
                                $downloadButton['url'] = $this->setQueryString($this->url('downloadAll'), $params);
                                $downloadButton['type'] = 'button';
                                $downloadButton['label'] = '<i class="fa kd-download"></i>';
                                $downloadButton['attr'] = $toolbarAttr;
                                $downloadButton['attr']['title'] = __('Download All Excel');
                                $extra['toolbarButtons']['downloadAll'] = $downloadButton;
                            }
                        }
                    }

                    // Generate all button
                    $generateButton['url'] = $this->setQueryString($this->url('generateAll'), $params);
                    $generateButton['type'] = 'button';
                    $generateButton['label'] = '<i class="fa fa-refresh"></i>';
                    $generateButton['attr'] = $toolbarAttr;
                    $generateButton['attr']['title'] = __('Generate All');
                    //$ReportCards = TableRegistry::getTableLocator()->get('ReportCard.ReportCards');
                    if (!is_null($this->request->getQuery('report_card_id'))) {
                        $reportCardId = $this->request->getQuery('report_card_id');
                    }

                    $ReportCardsData = $this->ReportCards
                        ->find()
                        ->where([
                            $this->ReportCards->aliasField('id') => $reportCardId])
                        ->first();
                    if (!empty($ReportCardsData->generate_start_date)) {
                        $generateStartDate = $ReportCardsData->generate_start_date->format('Y-m-d');
                    }

                    if (!empty($ReportCardsData->generate_end_date)) {
                        $generateEndDate = $ReportCardsData->generate_end_date->format('Y-m-d');
                    }
                    $date = Time::now()->format('Y-m-d');

                    if ($this->AccessControl->isAdmin()) {
                        if (!empty($generateStartDate) && !empty($generateEndDate) && $date >= $generateStartDate && $date <= $generateEndDate) {
                            $extra['toolbarButtons']['generateAll'] = $generateButton;
                        } else {
                            $generateButton['attr']['data-html'] = true;
                            $generateButton['attr']['title'] .= __('<br>' . $this->getMessage('ReportCardStatuses.date_closed'));
                            $generateButton['url'] = 'javascript:void(0)';
                            $extra['toolbarButtons']['generateAll'] = $generateButton;
                        }
                    } else {
                        //POCOR-7656 start
                        $ExcludedSecurityRoleEntity = $this->canGenerateAnyDate($reportCardId);  //POCOR-7551
                        //POCOR-7656 end
                        if ($SecurityRoleFunctionsTableGenerateAllData >= 1) {//POCOR-7131 change in if condition
                            if ((!empty($generateStartDate) && !empty($generateEndDate) && $date >= $generateStartDate && $date <= $generateEndDate) || ($ExcludedSecurityRoleEntity == 1)) {
                                $extra['toolbarButtons']['generateAll'] = $generateButton;
                            } else {
                                $generateButton['attr']['data-html'] = true;
                                $generateButton['attr']['title'] .= __('<br>' . $this->getMessage('ReportCardStatuses.date_closed'));
                                $generateButton['url'] = 'javascript:void(0)';
                                $extra['toolbarButtons']['generateAll'] = $generateButton;
                            }
                        }
                    }

                    // Publish all button
                    if ($generatedCount > 0) {
                        $publishButton['url'] = $this->setQueryString($this->url('publishAll'), $params);
                        $publishButton['type'] = 'button';
                        $publishButton['label'] = '<i class="fa kd-publish"></i>';
                        $publishButton['attr'] = $toolbarAttr;
                        $publishButton['attr']['title'] = __('Publish All');
                        $extra['toolbarButtons']['publishAll'] = $publishButton;
                    }
                    // Unpublish all button
                    if ($publishedCount > 0) {
                        $unpublishButton['url'] = $this->setQueryString($this->url('unpublishAll'), $params);
                        $unpublishButton['type'] = 'button';
                        $unpublishButton['label'] = '<i class="fa kd-unpublish"></i>';
                        $unpublishButton['attr'] = $toolbarAttr;
                        $unpublishButton['attr']['title'] = __('Unpublish All');
                        $extra['toolbarButtons']['unpublishAll'] = $unpublishButton;
                    }
                    // Email all pdf button is published
                    if ($publishedCount > 0) {
                        $emailButton['url'] = $this->setQueryString($this->url('emailAllPdf'), $params);
                        $emailButton['type'] = 'button';
                        $emailButton['label'] = '<i class="fa fa-envelope"></i>';
                        $emailButton['attr'] = $toolbarAttr;
                        $emailButton['attr']['title'] = __('Email All PDF');
                        $extra['toolbarButtons']['emailAllPdf'] = $emailButton;
                    }
                    // Email all excel button is published
                    if ($publishedCount > 0) {
                        $emailExcelButton['url'] = $this->setQueryString($this->url('emailAllExcel'), $params);
                        $emailExcelButton['type'] = 'button';
                        $emailExcelButton['label'] = '<i class="fa fa-envelope"></i>';
                        $emailExcelButton['attr'] = $toolbarAttr;
                        $emailExcelButton['attr']['title'] = __('Email All Excel');
                        $extra['toolbarButtons']['emailAllExcel'] = $emailExcelButton;
                    }
                }
            }
        }
    }

    // Start POCOR-7320

    public function mergeAnddownloadAllPdf(EventInterface $event, ArrayObject $extra)
    {
        // ini_set('max_execution_time', '1500');
        $params = $this->getQueryString();
        $statusArray = [self::GENERATED, self::PUBLISHED];
        $files = $this->StudentsReportCards->find()
            // POCOR-9976: only the columns the merge uses (not the Excel file, template or photo blobs)
            ->select([$this->StudentsReportCards->aliasField('id'), $this->StudentsReportCards->aliasField('file_content_pdf')])
            ->leftJoinWith('Students')
            ->where([
                $this->StudentsReportCards->aliasField('institution_id') => $params['institution_id'],
                $this->StudentsReportCards->aliasField('institution_class_id') => $params['institution_class_id'],
                $this->StudentsReportCards->aliasField('report_card_id') => $params['report_card_id'],
                $this->StudentsReportCards->aliasField('status IN ') => $statusArray,
                $this->StudentsReportCards->aliasField('file_name IS NOT NULL'),
                $this->StudentsReportCards->aliasField('file_content IS NOT NULL'),
                $this->StudentsReportCards->aliasField('file_content_pdf IS NOT NULL')
            ])
            // POCOR-9976: same order as the student list on the Report Cards page
            ->order(['Students.first_name' => 'ASC', 'Students.last_name' => 'ASC', $this->StudentsReportCards->aliasField('student_id') => 'ASC'])
            ->toArray();

        if (!empty($files)) {
            // POCOR-9976: the PDF headers are sent by mergePDFFiles() only when there is a PDF to send
            $filePaths = [];

            $path = WWW_ROOT . 'export' . DS . 'customexcel' . DS;
            // POCOR-9976: unique per request, so concurrent merges do not overwrite or delete each other's files
            $requestKey = bin2hex(random_bytes(8));
            $counter = 0;
            foreach ($files as $file) {
                $filename = 'ReportCards' . '_' . date('Ymd') . '_' . $requestKey . '_' . $counter . '.pdf';
                $filepath = $path . $filename;
                $pdfBinary = null;
                try {
                    $pdfBinary = $this->getFile($file->file_content_pdf);
                } catch (\Throwable $e) {
                    Log::error(sprintf(
                        'PDF decode failed for report_card_id=%s: %s',
                        $file->id ?? 'unknown',
                        $e->getMessage()
                    ));
                    continue; // skip this PDF, do NOT break the whole download
                }


// --- PDF sanity checks ---
                if (empty($pdfBinary) || strlen($pdfBinary) < 100) {
                    // skip broken/empty PDF
                    try {
                        $this->StudentsReportCards->updateAll(
                            ['file_content_pdf' => null],
                            ['id' => $file->id]
                        );
                    } catch (\Throwable $dbEx) {
                        Log::error(sprintf(
                            'Failed to clear PDF blob for report_card_id=%s: %s',
                            $file->id ?? 'unknown',
                            $dbEx->getMessage()
                        ));
                    }
                    continue;
                }

//                if (strncmp($pdfBinary, '%PDF', 4) !== 0) {
//                    // not a valid PDF header
//                    continue;
//                }
// -------------------------

                file_put_contents($filepath, $pdfBinary);
                $filePaths[] = $path . $filename;
                $counter++;  // POCOR-9537: Increment counter to ensure unique filenames

            }
            if (!empty($filePaths) && $this->mergePDFFiles($filePaths)) {
                exit();
            }
            // POCOR-9976: no PDF could be merged: show the message instead of a blank page or an error
            $event->stopPropagation();
            $this->Alert->warning('ReportCardStatuses.noFilesToDownload');
            return $this->controller->redirect($this->url('index'));
        } else {
            $event->stopPropagation();
            $this->Alert->warning('ReportCardStatuses.noFilesToDownload');
            return $this->controller->redirect($this->url('index'));
        }
    }


    private function mergePDFFiles(
        array $filenames,
              $outFile = '',
              $title = '',
              $author = '',
              $subject = ''
    )
    {
        // Detect base page size from first valid PDF
        $width = 297;
        $height = 210;

        try {
            $probe = new \Mpdf\Mpdf(['mode' => 'utf-8']);
            if (!empty($filenames[0]) && file_exists($filenames[0])) {
                $probe->SetSourceFile($filenames[0]);
                $tplId = $probe->ImportPage(1);
                $wh = $probe->getTemplateSize($tplId);
                $width = $wh['width'] ?? 297;
                $height = $wh['height'] ?? 210;
            }
        } catch (\Throwable $e) {
            Log::warning('PDF probe failed, using default size: ' . $e->getMessage());
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => [$width, $height],
        ]);

        $mpdf->SetTitle($title);
        $mpdf->SetAuthor($author);
        $mpdf->SetSubject($subject);
        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = true;

        $mergedCount = 0;

        foreach ($filenames as $curFile) {
            if (!file_exists($curFile)) {
                Log::warning("PDF missing, skipped: $curFile");
                continue;
            }

            try {
                $pageCount = $mpdf->SetSourceFile($curFile);

                for ($p = 1; $p <= $pageCount; $p++) {
                    $tplId = $mpdf->ImportPage($p);
                    $tplSize = $mpdf->getTemplateSize($tplId);

                    $orientation = $tplSize['orientation']
                        ?? (($tplSize['width'] > $tplSize['height']) ? 'L' : 'P');

                    $mpdf->AddPage(
                        $orientation,
                        '',
                        '',
                        '',
                        '',
                        $tplSize['width'],
                        $tplSize['height']
                    );

                    $mpdf->UseTemplate($tplId);
                }

                $mergedCount++;

            } catch (\Throwable $e) {
                Log::warning(
                    sprintf(
                        'Skipping broken PDF (%s): %s',
                        basename($curFile),
                        $e->getMessage()
                    )
                );
                continue;
            }
        }

        // Cleanup temp files
        foreach ($filenames as $filepath) {
            @unlink($filepath);
        }

        if ($mergedCount === 0) {
            // POCOR-9976: tell the caller instead of throwing after the headers were sent
            Log::warning('Merge and Download PDF: no valid PDFs to merge');
            return false;
        }

        header('Content-type: application/pdf');
        header('Content-Disposition: inline; filename="mergedPDFReport.pdf"');
        header('Content-Transfer-Encoding: binary');
        header('Accept-Ranges: bytes');
        $mpdf->Output(
            $outFile ?: 'mergedPDFReport.pdf',
            'D'
        );

        return true;
    }


    // End POCOR-7320
    public function getSearchableFields(EventInterface $event, ArrayObject $searchableFields)
    {
        $searchableFields[] = 'student_id';
        $searchableFields[] = 'openemis_no';
    }

    public function viewBeforeAction(EventInterface $event, ArrayObject $extra)
    {
        $this->field('academic_period_id');
        $this->field('institution_class_id', ['visible' => true]);
        $this->field('institution_class', ['visible' => true]);
        $this->field('openemis_no', ['sort' => ['field' => 'Users.openemis_no']]);
        $this->field('student_name');
        //$this->field('student_id', ['type' => 'hidden', 'sort' => ['field' => 'Users.first_name']]);
        $this->field('report_card');
        $this->field('status', ['sort' => ['field' => 'report_card_status']]);
        $this->field('started_on');
        $this->field('completed_on');
        //$this->field('email_status');
        $this->field('pdf_file_size'); //POCOR-9521
        $this->fields['next_institution_class_id']['visible'] = false;
        $this->fields['student_status_id']['visible'] = false;
        $this->setFieldOrder(['academic_period_id', 'institution_class', 'openemis_no', 'student_name', 'report_card', 'status', 'started_on', 'completed_on', 'report_queue', 'email_status']);
    }

    public function viewBeforeQuery(EventInterface $event, Query $query, ArrayObject $extra)
    {
        $params = $this->request->getQuery();
        $reportCardTable = TableRegistry::getTableLocator()->get('ReportCard.ReportCards');
        $this->institutionClass = TableRegistry::getTableLocator()->get('Institution.InstitutionClasses');
        //POCOR-7605 start
        $decodeParam = $this->paramsDecode($this->request->getAttribute('params')['pass'][1]);
        $conditions = [];
        $CheckStudent = $this->StudentsReportCards->find()->where([$this->StudentsReportCards->aliasField('student_id') => $decodeParam['student_id'], $this->StudentsReportCards->aliasField('report_card_id') => $params['report_card_id']])->first();
        if (!empty($CheckStudent)) {
            $conditions[$this->StudentsReportCards->aliasField('report_card_id')] = $params['report_card_id'];
        }
        //POCOR-7605 end
        $query
            ->select([
                'report_card_id' => $this->StudentsReportCards->aliasField('report_card_id'),
                'report_card_status' => $this->StudentsReportCards->aliasField('status'),
                'report_card_started_on' => $this->StudentsReportCards->aliasField('started_on'),
                'report_card_completed_on' => $this->StudentsReportCards->aliasField('completed_on'),
                'email_status_id' => $this->ReportCardEmailProcesses->aliasField('status'),
                'email_error_message' => $this->ReportCardEmailProcesses->aliasField('error_message'),
                //'gpa' => $this->StudentsReportCards->aliasField('gpa'),//POCOR-7318,
                'student_id' => $this->aliasField('student_id'),
                'openemis_no' => 'Users.openemis_no',
                'academic_period_id' => 'AcademicPeriods.name',
                'institution_class' => 'InstitutionClasses.name',
                'student_name' => $query->func()->group_concat([
                    'Users.first_name' => 'literal',
                    " ",
                    'Users.last_name' => 'literal'
                ]),
            ])
            ->contain(['Users', 'AcademicPeriods', 'InstitutionClasses'])
            ->leftJoin([$this->StudentsReportCards->getAlias() => $this->StudentsReportCards->getTable()],
                [
                    $this->StudentsReportCards->aliasField('student_id = ') . $this->aliasField('student_id'),
                    $this->StudentsReportCards->aliasField('institution_id = ') . $this->aliasField('institution_id'),
                    $this->StudentsReportCards->aliasField('academic_period_id = ') . $this->aliasField('academic_period_id'),
                    $this->StudentsReportCards->aliasField('education_grade_id = ') . $this->aliasField('education_grade_id'),
                    //$this->StudentsReportCards->aliasField('institution_class_id = ') . $this->aliasField('institution_class_id')//POCOR-8508
                ]
            )
            ->leftJoin([$this->ReportCardEmailProcesses->getAlias() => $this->ReportCardEmailProcesses->getTable()],
                [
                    $this->ReportCardEmailProcesses->aliasField('student_id = ') . $this->aliasField('student_id'),
                    $this->ReportCardEmailProcesses->aliasField('institution_id = ') . $this->aliasField('institution_id'),
                    $this->ReportCardEmailProcesses->aliasField('academic_period_id = ') . $this->aliasField('academic_period_id'),
                    $this->ReportCardEmailProcesses->aliasField('education_grade_id = ') . $this->aliasField('education_grade_id'),
                    //$this->ReportCardEmailProcesses->aliasField('institution_class_id = ') . $this->aliasField('institution_class_id'),//POCOR-8508
                    $this->ReportCardEmailProcesses->aliasField('report_card_id = ') . $params['report_card_id']
                ])
            ->where($conditions)
            ->order(['report_card_id' => 'DESC']);
    }

    /*public function onGetStatus(EventInterface $event, Entity $entity)
    {
        if ($entity->has('report_card_status')) {
            $value = $this->statusOptions[$entity->report_card_status];
        } else {
            $value = $this->statusOptions[self::NEW_REPORT];
        }
        return $value;
    }*/

    //POCOR-9411
    private function determineReportCardStatus(array $conditions)
    {
        $ProcessesTable = TableRegistry::getTableLocator()->get('ReportCard.ReportCardProcesses');
        $InstitutionTable = TableRegistry::getTableLocator()->get('Institution.InstitutionStudentsReportCards');

        $process = $ProcessesTable->find()
            ->select(['status'])
            ->where($conditions)
            ->enableHydration(false)
            ->first();

        $institution = $InstitutionTable->find()
            ->select(['status'])
            ->where($conditions)
            ->enableHydration(false)
            ->first();

        $processStatus = isset($process['status']) ? (int)$process['status'] : null;
        $institutionStatus = isset($institution['status']) ? (int)$institution['status'] : null;

        // Priority 1: Institution = 4 (Published) → always use
        if ($institutionStatus === 4) {
            return 4;
        }

        // Priority 2: Otherwise → use process status (even if -1)
        if ($processStatus !== null) {
            return $processStatus;
        }

        // Priority 3:  institution status
        if ($institutionStatus !== null) {
            return $institutionStatus;
        }

        return self::NEW_REPORT;
    }

    //POCOR-9411
    public function onGetStatus(EventInterface $event, Entity $entity)
    {
        if ($this->action === 'index') {
            $conditions = [
                'report_card_id IS' => $entity->report_card_id,
                'student_id' => $entity->student_id,
                'institution_id IS' => $this->getInstitutionID(),
                'academic_period_id IS' => $entity->academic_period_id,
                'education_grade_id IS' => $entity->education_grade_id,
            ];
            $finalStatus = $this->determineReportCardStatus($conditions);
            return $this->statusOptions[$finalStatus] ?? $this->statusOptions[self::NEW_REPORT];

        } else {
            if ($entity->has('report_card_status')) {
                $value = $this->statusOptions[$entity->report_card_status];
            } else {
                $value = $this->statusOptions[self::NEW_REPORT];
            }
            return $value;
        }
    }

    public function onGetStartedOn(EventInterface $event, Entity $entity)
    {
        //START: POCOR-6716
        // if ($entity->has('report_card_started_on')) {
        //     $startedOnValue = new Time($entity->report_card_started_on);
        //     $value = $this->formatDateTime($startedOnValue);
        // }
        $ConfigItemTable = TableRegistry::getTableLocator()->get('Configuration.ConfigItems');
        $ConfigItem = $ConfigItemTable
            ->find()
            ->select(['zonevalue' => 'ConfigItems.value'])
            ->where([
                $ConfigItemTable->aliasField('name') => 'Time Zone'
            ])
            ->first();
        $timZone = $ConfigItem->zonevalue;
        try { // POCOR-9336 start
            $dateTimeZone = new \DateTimeZone($timZone);
        } catch (\Exception $e) {
            $timZone = 'GMT';
        } // POCOR-9336 end
        $value = '';
        if ($timZone) {//POCOR-7581
            if ($entity->has('report_card_started_on')) {
                $date = new DateTime($entity->report_card_started_on, new DateTimeZone($timZone));
                $date->setTimezone(new DateTimeZone($timZone));
                $value = $date->format('F d, Y h:i:s');
            }
        }//POCOR-7581
        return $value;
        //END: POCOR-6716
    }

    public function onGetCompletedOn(EventInterface $event, Entity $entity)
    {
        //START: POCOR-6716
        // if ($entity->has('report_card_completed_on')) {
        //     $completedOnValue = new Time($entity->report_card_completed_on);
        //     $value = $this->formatDateTime($completedOnValue);
        // }
        $ConfigItemTable = TableRegistry::getTableLocator()->get('Configuration.ConfigItems');
        $ConfigItem = $ConfigItemTable
            ->find()
            ->select(['zonevalue' => 'ConfigItems.value'])
            ->where([
                $ConfigItemTable->aliasField('name') => 'Time Zone'
            ])
            ->first();
        $timZone = $ConfigItem->zonevalue;
        $value = '';
        if ($timZone) {//POCOR-7581
            if ($entity->has('report_card_completed_on')) {
                if (!empty($timZone)) {
                    $date = new DateTime($entity->report_card_completed_on, new DateTimeZone($timZone));
                    $date->setTimezone(new DateTimeZone($timZone));
                    $value = $date->format('F d, Y h:i:s');
                }
            }
        }//POCOR-7581
        return $value;
        //END: POCOR-6716
    }

    public function onGetReportQueue(EventInterface $event, Entity $entity)
    {
        if ($entity->has('report_card_id')) {
            $reportCardId = $entity->report_card_id;
        } else if (!is_null($this->request->getQuery('report_card_id'))) {
            $reportCardId = $this->request->getQuery('report_card_id');
        }

        $search = [
            'report_card_id' => $reportCardId,
            'institution_class_id' => $entity->institution_class_id,
            'student_id' => $entity->student_id,
            // 'institution_id' => $entity->institution_id,
            'institution_id' => $entity['institution']['id'],
            'education_grade_id' => $entity->education_grade_id,
            'academic_period_id' => $entity->academic_period_id
        ];
        $resultIndex = array_search($search, $this->reportProcessList);
        if ($resultIndex !== false) {
            $totalQueueCount = count($this->reportProcessList);
            return sprintf(__('%s of %s'), $resultIndex + 1, $totalQueueCount);
        } else {
            return '<i class="fa fa-minus"></i>';
        }
    }

    public function onGetOpenemisNo(EventInterface $event, Entity $entity)
    {

        $value = '';
        if ($entity->has('user')) {
            $value = $entity->user->openemis_no;
        }
        return $value;
    }


    public function onGetReportCard(EventInterface $event, Entity $entity)
    {
        $value = '';
        $params = $this->request->getQuery();
        if ($entity->has('report_card_id')) {
            $reportCardId = $params['report_card_id'];
        } else if (!is_null($this->request->getQuery('report_card_id'))) {
            // used if student report card record has not been created yet
            $reportCardId = $this->request->getQuery('report_card_id');
        }

        if (!empty($reportCardId)) {
            $reportCardEntity = $this->ReportCards->find()->where(['id' => $reportCardId])->first();
            if (!empty($reportCardEntity)) {
                $value = $reportCardEntity->code_name;
            }
        }
        return $value;
    }

    //POCOR-9521
    public function onGetPdfFileSize(EventInterface $event, Entity $entity)
    {
        $institutionId = $this->getInstitutionID();
        $query = $this->getQueryString();
        $reportCardId = !empty($entity->report_card_id)
            ? $entity->report_card_id
            : ($query['report_card_id'] ?? null);

        $studentId = !empty($entity->student_id)
            ? $entity->student_id
            : ($query['student_id'] ?? null);

        $academicPeriodId = $this->request->getQuery('academic_period_id');

        $gradeId = !empty($entity->education_grade_id)
            ? $entity->education_grade_id
            : ($query['education_grade_id'] ?? null);

        $classId = !empty($entity->institution_class_id)
            ? $entity->institution_class_id
            : ($query['institution_class_id'] ?? null);

        $conditions = [
            'student_id' => $studentId,
            'academic_period_id' => $academicPeriodId,
            'institution_id' => $institutionId,
        ];
        if (!empty($reportCardId)) {
            $conditions['report_card_id'] = $reportCardId;
        }

        if (!empty($gradeId)) {
            $conditions['education_grade_id'] = $gradeId;
        }

        if (!empty($classId)) {
            $conditions['institution_class_id'] = $classId;
        }
        $table = TableRegistry::getTableLocator()
            ->get('Institution.InstitutionStudentsReportCards');

        $record = $table->find()
            ->select([
                'pdf_size' => 'LENGTH(file_content_pdf)'
            ])
            ->where($conditions)
            ->enableHydration(false)
            ->first();
        if (!$record || empty($record['pdf_size'])) {
            return '';
        }
        $bytes = (int)$record['pdf_size'];

        if ($bytes >= 1048576) { // 1 MB
            return round($bytes / 1048576, 2) . ' MB';
        }
        return round($bytes / 1024, 2) . ' KB';
    }

    public function generate(EventInterface $event, ArrayObject $extra)
    {
        $queryString = $this->request->getQuery('queryString'); //POCOR-8898
        $params = $this->getQueryString(null, $queryString);//POCOR-8898

        $hasTemplate = $this->ReportCards->checkIfHasTemplate($params['report_card_id']);

        if ($hasTemplate) {
            $checkReportCard = $this->checkReportCardsToBeProcess($params['institution_class_id'], $params['report_card_id'], $params['academic_period_id']);

            if ($checkReportCard) {
                $this->Alert->warning('ReportCardStatuses.checkReportCardTemplatePeriod');
                return $this->controller->redirect($this->url('index'));
                die;
            }

            $this->addReportCardsToProcesses($params['institution_id'], $params['institution_class_id'], $params['report_card_id'], $params['student_id']);
            $this->triggerGenerateAllReportCardsShell($params['institution_id'], $params['institution_class_id'], $params['report_card_id'], $params['student_id']);
            $this->Alert->warning('ReportCardStatuses.generate');
        } else {
            $url = $this->url('index');
            $this->Alert->warning('ReportCardStatuses.noTemplate');
        }

        $event->stopPropagation();
        return $this->controller->redirect($this->url('index'));
    }

    public function generateAll(EventInterface $event, ArrayObject $extra)
    {
        $params = $this->getQueryString();
        $hasTemplate = $this->ReportCards->checkIfHasTemplate($params['report_card_id']);
        $institutionId = $this->getInstitutionID();//POCOR-6692
        $params['academic_period_id'] = $this->request->getQuery('academic_period_id');
        if ($hasTemplate) {
            $checkReportCard = $this->checkReportCardsToBeProcess($params['institution_class_id'], $params['report_card_id'], $params['academic_period_id']);

            if ($checkReportCard) {
                $this->Alert->warning('ReportCardStatuses.checkReportCardTemplatePeriod');
                return $this->controller->redirect($this->url('index'));
                die;
            }

            $ReportCardProcesses = TableRegistry::getTableLocator()->get('ReportCard.ReportCardProcesses');
            //POCOR-6692 start
            if ($params['class_id'] == 'all') {
                $inProgress = $ReportCardProcesses->find()
                    ->where([
                        $ReportCardProcesses->aliasField('report_card_id') => $params['report_card_id'],
                        $ReportCardProcesses->aliasField('institution_class_id') => $params['institution_class_id'],
                        $ReportCardProcesses->aliasField('institution_id') => $institutionId
                    ])
                    ->count();
            } else {
                $inProgress = $ReportCardProcesses->find()
                    ->where([
                        //  $ReportCardProcesses->aliasField('report_card_id') => $params['report_card_id'],
                        $ReportCardProcesses->aliasField('institution_class_id') => $params['institution_class_id'],
                        $ReportCardProcesses->aliasField('institution_id') => $institutionId,
                        $ReportCardProcesses->aliasField('status  IN') => [1, 2]//POCOR-7455
                    ])
                    ->count();
            }
            //POCOR-6692 end


            if (!$inProgress) {
                $this->addReportCardsToProcesses($params['institution_id'], $params['institution_class_id'], $params['report_card_id']);
                $this->triggerGenerateAllReportCardsShell($params['institution_id'], $params['institution_class_id'], $params['report_card_id']);
                $this->Alert->warning('ReportCardStatuses.generateAll');
            } else {
                $this->Alert->warning('ReportCardStatuses.inProgress');
            }
        } else {
            $this->Alert->warning('ReportCardStatuses.noTemplate');
        }

        $event->stopPropagation();
        return $this->controller->redirect($this->url('index'));
    }

    //POCOR-7321 start
    public function viewPDF(EventInterface $event, ArrayObject $extra)
    {

        $params = $this->getQueryString();
        // POCOR-9788: getQueryString() decodes the signed `queryString` URL param and
        // returns null if that decode fails (e.g. the session active at decode time
        // doesn't match the one active when the link was generated - see
        // SecurityTrait::paramsDecode()). Previously $params['x'] on a null $params
        // silently evaluated to null for every key, and CakePHP's query builder threw
        // an InvalidArgumentException ("... is missing operator (IS, IS NOT) with
        // `null` value") while assembling the WHERE clause - before any SQL ever ran.
        // Fail predictably instead of letting that exception surface as a bare 404.
        $requiredKeys = ['report_card_id', 'student_id', 'institution_id', 'academic_period_id', 'education_grade_id'];
        $missingKeys = array_filter($requiredKeys, function ($key) use ($params) {
            return empty($params) || !isset($params[$key]);
        });
        if (!empty($missingKeys)) {
            Log::write('error', 'ReportCardStatuses::viewPDF - missing required param(s) [' . implode(', ', $missingKeys) . ']; queryString likely failed to decode (stale/mismatched session).');
            $event->stopPropagation();
            $this->controller->Alert->error('general.notExists');
            return $this->controller->redirect($this->url('index'));
        }

        $statusArray = [self::GENERATED, self::PUBLISHED];
        $data = $this->StudentsReportCards->find()
            ->contain(['Students', 'ReportCards'])
            ->where([
                $this->StudentsReportCards->aliasField('report_card_id') => $params['report_card_id'],
                $this->StudentsReportCards->aliasField('student_id') => $params['student_id'],
                $this->StudentsReportCards->aliasField('institution_id') => $params['institution_id'],
                $this->StudentsReportCards->aliasField('academic_period_id') => $params['academic_period_id'],
                $this->StudentsReportCards->aliasField('education_grade_id') => $params['education_grade_id'],
                $this->StudentsReportCards->aliasField('status IN ') => $statusArray,
                $this->StudentsReportCards->aliasField('file_name IS NOT NULL'),
                $this->StudentsReportCards->aliasField('file_content IS NOT NULL')
            ])
            ->first();

        if (!empty($data)) {
            $fileName = $data->file_name;
            $fileNameData = explode(".", $fileName);
            $fileName = $fileNameData[0] . '.pdf';
            $pathInfo['extension'] = 'pdf';
            $file = $this->getFile($data->file_content_pdf);
            $fileType = 'image/jpg';
            if (array_key_exists($pathInfo['extension'], $this->fileTypes)) {
                $fileType = $this->fileTypes[$pathInfo['extension']];
            }
            // echo '<img src="data:image/jpg;base64,' .   base64_encode($file)  . '" />';
            header("Pragma: public", true);
            header("Expires: 0"); // set expiration time
            header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
            // header("Content-Type: application/force-download");
            header("Content-Type: application/octet-stream");
            header("Content-Type: " . $fileType);
            header('Content-Disposition: inline; filename="' . $fileName . '"');
            echo $file;
        }
        exit();
    }

    //POCOR-7321 ends
    public function downloadAll(EventInterface $event, ArrayObject $extra)
    {
        $params = $this->getQueryString();

        // only download report cards with generated or published status
        $statusArray = [self::GENERATED, self::PUBLISHED];

        $files = $this->StudentsReportCards->find()
            // POCOR-9976: only the columns used below (not the template, photo or other blobs)
            ->select([$this->StudentsReportCards->aliasField('file_name'), $this->StudentsReportCards->aliasField('file_content')])
            ->where([
                $this->StudentsReportCards->aliasField('institution_id') => $params['institution_id'],
                $this->StudentsReportCards->aliasField('institution_class_id') => $params['institution_class_id'],
                $this->StudentsReportCards->aliasField('report_card_id') => $params['report_card_id'],
                $this->StudentsReportCards->aliasField('status IN ') => $statusArray,
                $this->StudentsReportCards->aliasField('file_name IS NOT NULL'),
                $this->StudentsReportCards->aliasField('file_content IS NOT NULL')
            ])
            ->toArray();
        ConnectionManager::get('default')->disconnect();

        if (!empty($files)) {
            $path = WWW_ROOT . 'export' . DS . 'customexcel' . DS;
            $zipName = 'ReportCards' . '_' . date('Ymd') . 'T' . date('His') . '.zip';
            // POCOR-9976: unique name on disk, so downloads in the same second do not share one zip; the user still gets $zipName
            $filepath = $path . bin2hex(random_bytes(8)) . '_' . $zipName;

            $zip = new ZipArchive;
            $zip->open($filepath, ZipArchive::CREATE);
            foreach ($files as $file) {
                $content = $this->getFile($file->file_content);
                if ($content !== false) {
                    $zip->addFromString($file->file_name, $content);
                    unset($content); // Free up memory
                }
            }
            $zip->close();
            header("Pragma: public", true);
            header("Expires: 0"); // set expiration time
            header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
            header("Content-Type: application/force-download");
            header("Content-Type: application/zip");
            header("Content-Length: " . filesize($filepath));
            header("Content-Disposition: attachment; filename=" . $zipName);
            readfile($filepath);
            // ob_clean();
            // flush();
            // sleep(10);

            // delete file after download
            unlink($filepath);
            exit();
        } else {
            $event->stopPropagation();
            $this->Alert->warning('ReportCardStatuses.noFilesToDownload');
            return $this->controller->redirect($this->url('index'));
        }
    }

    /*
     *  Download pdf in bulk
     * */
    public function downloadAllPdf(EventInterface $event, ArrayObject $extra)
    {
        $params = $this->getQueryString();

        // only download report cards with generated or published status
        $statusArray = [self::GENERATED, self::PUBLISHED];

        $files = $this->StudentsReportCards->find()
            // POCOR-9976: only the columns used below (not the template, photo or other blobs)
            ->select([$this->StudentsReportCards->aliasField('file_name'), $this->StudentsReportCards->aliasField('file_content_pdf')])
            ->where([
                $this->StudentsReportCards->aliasField('institution_id') => $params['institution_id'],
                $this->StudentsReportCards->aliasField('institution_class_id') => $params['institution_class_id'],
                $this->StudentsReportCards->aliasField('report_card_id') => $params['report_card_id'],
                $this->StudentsReportCards->aliasField('status IN ') => $statusArray,
                $this->StudentsReportCards->aliasField('file_name IS NOT NULL'),
                $this->StudentsReportCards->aliasField('file_content IS NOT NULL'),
                $this->StudentsReportCards->aliasField('file_content_pdf IS NOT NULL')
            ])
            ->toArray();

        if (!empty($files)) {
            $path = WWW_ROOT . 'export' . DS . 'customexcel' . DS;
            $zipName = 'ReportCards' . '_' . date('Ymd') . 'T' . date('His') . '.zip';
            // POCOR-9976: unique name on disk, so downloads in the same second do not share one zip; the user still gets $zipName
            $filepath = $path . bin2hex(random_bytes(8)) . '_' . $zipName;

            $zip = new ZipArchive;
            $zip->open($filepath, ZipArchive::CREATE);

            foreach ($files as $file) {
                $fileName = $file->file_name;
                $fileNameData = explode(".", $fileName);
                $fileName = $fileNameData[0] . '.pdf';

                $zip->addFromString($fileName, $this->getFile($file->file_content_pdf));

            }
            $zip->close();

            header("Pragma: public", true);
            header("Expires: 0"); // set expiration time
            header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
            header("Content-Type: application/force-download");
            header("Content-Type: application/zip");
            header("Content-Length: " . filesize($filepath));
            header("Content-Disposition: attachment; filename=" . $zipName);
            readfile($filepath);

            // delete file after download
            unlink($filepath);
            exit();
        } else {
            $event->stopPropagation();
            $this->Alert->warning('ReportCardStatuses.noFilesToDownload');
            return $this->controller->redirect($this->url('index'));
        }
    }

    public function publish(EventInterface $event, ArrayObject $extra)
    {
        $params = $this->getQueryString();
        $result = $this->StudentsReportCards->updateAll(['status' => self::PUBLISHED], $params);
        $this->Alert->success('ReportCardStatuses.publish');
        $event->stopPropagation();
        return $this->controller->redirect($this->url('index'));
    }

    public function publishAll(EventInterface $event, ArrayObject $extra)
    {
        $params = $this->getQueryString();

        // only publish report cards with generated status to published status
        $result = $this->StudentsReportCards->updateAll(['status' => self::PUBLISHED], [
            $params,
            'status' => self::GENERATED
        ]);

        if ($result) {
            $this->Alert->success('ReportCardStatuses.publishAll');
        } else {
            $this->Alert->warning('ReportCardStatuses.noFilesToPublish');
        }

        $event->stopPropagation();
        return $this->controller->redirect($this->url('index'));
    }

    public function unpublish(EventInterface $event, ArrayObject $extra)
    {
        $params = $this->getQueryString();
        $result = $this->StudentsReportCards->updateAll(['status' => self::NEW_REPORT], $params);
        $this->Alert->success('ReportCardStatuses.unpublish');
        $event->stopPropagation();
        return $this->controller->redirect($this->url('index'));
    }

    public function unpublishAll(EventInterface $event, ArrayObject $extra)
    {
        $params = $this->getQueryString();

        // only unpublish report cards with published status to new status
        $result = $this->StudentsReportCards->updateAll(['status' => self::NEW_REPORT], [
            $params,
            'status' => self::PUBLISHED
        ]);

        if ($result) {
            $this->Alert->success('ReportCardStatuses.unpublishAll');
        } else {
            $this->Alert->warning('ReportCardStatuses.noFilesToUnpublish');
        }

        $event->stopPropagation();
        return $this->controller->redirect($this->url('index'));
    }

    public function emailPdf(EventInterface $event, ArrayObject $extra)
    {
        $params = $this->getQueryString();
        $this->addReportCardsToEmailProcesses($params['institution_id'], $params['institution_class_id'], $params['report_card_id'], $params['student_id']);
        $this->triggerEmailAllReportCardsShell($params['institution_id'], $params['institution_class_id'], $params['report_card_id'], $params['student_id']);
        $this->Alert->warning('ReportCardStatuses.email');

        $event->stopPropagation();
        return $this->controller->redirect($this->url('index'));
    }

    public function emailAllPdf(EventInterface $event, ArrayObject $extra)
    {
        $params = $this->getQueryString();

        $inProgress = $this->ReportCardEmailProcesses->find()
            ->where([
                $this->ReportCardEmailProcesses->aliasField('report_card_id') => $params['report_card_id'],
                $this->ReportCardEmailProcesses->aliasField('institution_class_id') => $params['institution_class_id'],
                $this->ReportCardEmailProcesses->aliasField('status') => $this->ReportCardEmailProcesses::SENDING
            ])
            ->count();

        if (!$inProgress) {
            $this->addReportCardsToEmailProcesses($params['institution_id'], $params['institution_class_id'], $params['report_card_id']);
            $this->triggerEmailAllReportCardsShell($params['institution_id'], $params['institution_class_id'], $params['report_card_id']);

            $this->Alert->warning('ReportCardStatuses.emailAll');
        } else {
            $this->Alert->warning('ReportCardStatuses.emailInProgress');
        }

        $event->stopPropagation();
        return $this->controller->redirect($this->url('index'));
    }

    private function addReportCardsToProcesses($institutionId, $institutionClassId, $reportCardId, $studentId = null)
    {
        //POCOR-7067 Starts
        $ConfigItems = TableRegistry::getTableLocator()->get('Configuration.ConfigItems');
        $timeZone = $ConfigItems->value("time_zone");
        date_default_timezone_set($timeZone);//POCOR-7067 Ends
        Log::write('debug', 'Initialize Add All Report Cards ' . $reportCardId . ' for Class ' . $institutionClassId . ' to processes (' . Time::now() . ')');

        $ReportCardProcesses = TableRegistry::getTableLocator()->get('ReportCard.ReportCardProcesses');
        $classStudentsTable = TableRegistry::getTableLocator()->get('Institution.InstitutionClassStudents');
        $where = [];
        $where[$classStudentsTable->aliasField('institution_class_id')] = $institutionClassId;

        if (!is_null($studentId)) {
            $where[$classStudentsTable->aliasField('student_id')] = $studentId;
        }
        // POCOR-9569: filter out students with withdrawn or transferred status
        $StudentStatuses = TableRegistry::getTableLocator()->get('Student.StudentStatuses');
        $where[$StudentStatuses->aliasField('code NOT IN ')] = ['WITHDRAWN']; //POCOR-9596-removed transfered status
        // POCOR-9569 end
        $classStudents = $classStudentsTable->find()
            ->contain('StudentStatuses')
            ->select([
                $classStudentsTable->aliasField('student_id'),
                $classStudentsTable->aliasField('institution_id'),
                $classStudentsTable->aliasField('academic_period_id'),
                $classStudentsTable->aliasField('education_grade_id'),
                $classStudentsTable->aliasField('institution_class_id')
            ])
            ->where($where)
            ->toArray();

        // POCOR-9965: do not queue a student again while they are already waiting (NEW) or being generated (RUNNING).
        // Re-saving them reset 'created', which sent them to the back of the queue, and put RUNNING rows back to NEW,
        // so another worker generated the same student again; repeated clicks kept growing the queue.
        // Rows stuck at RUNNING are marked as errors by the worker (GenerateAllReportCardsShell) and can then be queued again.
        $alreadyQueued = [];
        $studentIds = array_map(fn($classStudent) => $classStudent->student_id, $classStudents);
        if (!empty($studentIds)) {
            $queuedRows = $ReportCardProcesses->find()
                ->select([$ReportCardProcesses->aliasField('student_id'), $ReportCardProcesses->aliasField('status')])
                ->where([
                    $ReportCardProcesses->aliasField('report_card_id') => $reportCardId,
                    $ReportCardProcesses->aliasField('institution_class_id') => $institutionClassId,
                    $ReportCardProcesses->aliasField('student_id IN') => $studentIds,
                    $ReportCardProcesses->aliasField('status IN') => [$ReportCardProcesses::NEW_PROCESS, $ReportCardProcesses::RUNNING],
                ])
                ->disableHydration()
                ->toArray();
            $runningIds = [];
            foreach ($queuedRows as $queuedRow) {
                $alreadyQueued[$queuedRow['student_id']] = true;
                if ((int)$queuedRow['status'] === $ReportCardProcesses::RUNNING) {
                    $runningIds[] = $queuedRow['student_id'];
                }
            }
            // POCOR-9966: a student being generated now may be generated from data loaded before this click (e.g. a
            // corrected mark). Their row stays RUNNING (so no second worker takes them) and is marked "run again":
            // 'created' = the worker's claim stamp ('modified') + 1 second, set by MySQL from the row itself, so no
            // clock or time zone is compared (ORM and plain-string stamps can be in different zones). When the worker
            // finishes, a marked row goes back to the queue instead of being completed
            // (ReportCardsTable::onExcelTemplateAfterGenerate), and is generated again.
            if (!empty($runningIds)) {
                $ReportCardProcesses->updateAll(
                    ['created' => $ReportCardProcesses->query()->newExpr('modified + INTERVAL 1 SECOND')],
                    [
                        'report_card_id' => $reportCardId,
                        'institution_class_id' => $institutionClassId,
                        'student_id IN' => $runningIds,
                        'status' => $ReportCardProcesses::RUNNING,
                        'modified IS NOT' => null,
                    ]
                );
            }
            if (!empty($alreadyQueued)) {
                Log::write('debug', 'Report card ' . $reportCardId . ' class ' . $institutionClassId . ': ' . count($alreadyQueued)
                    . ' students already queued, not queued again; ' . count($runningIds) . ' of them being generated, to be generated again when done');
            }
        }

        foreach ($classStudents as $student) {
            if (isset($alreadyQueued[$student->student_id])) {
                continue;
            }
            // Report card processes
            // $checkgpaStudent = $student->student_id;//POCOR-7656
            $idKeys = [
                'report_card_id' => $reportCardId,
                'institution_class_id' => $student->institution_class_id,
                'student_id' => $student->student_id
            ];
            $educationGradeId = $student->education_grade_id;
            $data = [
                'status' => $ReportCardProcesses::NEW_REPORT, //POCOR-7989
                'institution_id' => $student->institution_id,
                'education_grade_id' => $student->education_grade_id,
                'academic_period_id' => $student->academic_period_id,
                'created' => date('Y-m-d H:i:s')
            ];
            $obj = array_merge($idKeys, $data);
            $newEntity = $ReportCardProcesses->newEntity($obj);
            $ReportCardProcesses->save($newEntity);
            // end

            // Report card email processes
            $emailIdKeys = $idKeys;
            if ($this->ReportCardEmailProcesses->exists($emailIdKeys)) {
                $reportCardEmailProcessEntity = $this->ReportCardEmailProcesses->find()
                    ->where($emailIdKeys)
                    ->first();
                $this->ReportCardEmailProcesses->delete($reportCardEmailProcessEntity);
            }
            // end
            //$getGpa = $this->addGpaReportCards($checkgpaStudent, $reportCardId, $student->academic_period_id);//POCOR-7318 get student GPA//POCOR-7656
            // Student report card
            $recordIdKeys = [
                'report_card_id' => $reportCardId,
                'student_id' => $student->student_id,
                'academic_period_id' => $student->academic_period_id,
                'education_grade_id' => $student->education_grade_id,
                'institution_id' => $student->institution_id //POCOR-8522
            ];
            if ($this->StudentsReportCards->exists($recordIdKeys)) {
                $studentsReportCardEntity = $this->StudentsReportCards->find()
                    ->where($recordIdKeys)
                    ->first();

                $newData = [
                    'status' => $this->StudentsReportCards::IN_PROGRESS,
                    'started_on' => date('Y-m-d H:i:s'),
                    'completed_on' => NULL,
                    'file_name' => NULL,
                    'file_content' => NULL,
                    'institution_class_id' => $studentsReportCardEntity->institution_class_id,
                    'gpa' => $getGpa,
                ];
                $newEntity = $this->StudentsReportCards->patchEntity($studentsReportCardEntity, $newData);

                if (!$this->StudentsReportCards->save($newEntity)) {
                    Log::write('debug', 'Error Add All Report Cards ' . $reportCardId . ' for Class ' . $institutionClassId . ' to processes (' . Time::now() . ')');
                    Log::write('debug', $newEntity->errors());
                }
            } else {
                //POCOR-6431[START]
                $StudentsReportCards = TableRegistry::getTableLocator()->get('Institution.InstitutionStudentsReportCards');
                $ReportCardProcesses = TableRegistry::getTableLocator()->get('ReportCard.ReportCardProcesses');
                if (!$StudentsReportCards->exists($recordIdKeys)) {
                    // insert student report card record if it does not exist
                    $recordIdKeys['status'] = $StudentsReportCards::IN_PROGRESS;
                    $recordIdKeys['started_on'] = date('Y-m-d H:i:s');
                    $recordIdKeys['gpa'] = $getGpa;
                    $recordIdKeys['institution_class_id'] = $student->institution_class_id;// POCOR-8522
                    $newEntity = $StudentsReportCards->newEntity($recordIdKeys);
                    $StudentsReportCards->save($newEntity);
                } else {
                    // update status to in progress if record exists
                    $StudentsReportCards->updateAll([
                        'status' => $StudentsReportCards::IN_PROGRESS,
                        'started_on' => date('Y-m-d H:i:s'),
                        'gpa' => $getGpa,
                    ], $recordIdKeys);
                }
                //POCOR-6431[END]
            }
            // end
        }
        Log::write('debug', 'End Add All Report Cards ' . $reportCardId . ' for Class ' . $institutionClassId . ' to processes (' . Time::now() . ')');
    }

    private function triggerGenerateAllReportCardsShell($institutionId, $institutionClassId, $reportCardId, $studentId = null)
    {
        $SystemProcesses = TableRegistry::getTableLocator()->get('SystemProcesses');
        $runningProcess = $SystemProcesses->getRunningProcesses($this->getRegistryAlias());

        foreach ($runningProcess as $key => $processData) {
            $systemProcessId = $processData['id'];
            $pId = !empty($processData['process_id']) ? $processData['process_id'] : 0;
            $createdDate = $processData['created'];

            // POCOR-9965: 'created' is an immutable date, so addMinutes() returns a new object.
            // The old clone + addMinutes() discarded it, so every click expired (and killed) every
            // running worker and the MAX_PROCESSES limit never held.
            $expiryDate = $createdDate->addMinutes(30);
            $today = Time::now();

            if ($expiryDate < $today) {
                $SystemProcesses->updateProcess($systemProcessId, Time::now(), $SystemProcesses::COMPLETED);
                $SystemProcesses->killProcess($pId);
            }
        }

        // POCOR-9966: same limit as the worker itself ('ReportCards.maxWorkersPerServer', default 3)
        if (count($runningProcess) < \ReportCard\Model\Table\ReportCardProcessesTable::maxWorkers()) {
            $processModel = $this->getRegistryAlias();
            $passArray = [
                'institution_id' => $institutionId,
                'institution_class_id' => $institutionClassId,
                'report_card_id' => $reportCardId
            ];
            if (!is_null($studentId)) {
                $passArray['student_id'] = $studentId;
            }
            $params = json_encode($passArray);

            $args = $processModel . " " . $params;

            $cmd = ROOT . DS . 'bin' . DS . 'cake GenerateAllReportCards ' . $args;
            $logs = ROOT . DS . 'logs' . DS . 'GenerateAllReportCards.log & echo $!';
            $shellCmd = $cmd . ' >> ' . $logs;
            //print_r($shellCmd);die();
            try {
                $pid = exec($shellCmd);
                Log::write('debug', $shellCmd);
            } catch (\Exception $ex) {
                Log::write('error', __METHOD__ . ' exception when generate all report cards : ' . $ex);
            }
        }
    }

    private function addReportCardsToEmailProcesses($institutionId, $institutionClassId, $reportCardId, $studentId = null)
    {
        //POCOR-7067 Starts
        $ConfigItems = TableRegistry::getTableLocator()->get('Configuration.ConfigItems');
        $timeZone = $ConfigItems->value("time_zone");
        date_default_timezone_set($timeZone);//POCOR-7067 Ends
        Log::write('debug', 'Initialize Add All Report Cards ' . $reportCardId . ' for Class ' . $institutionClassId . ' to email processes (' . Time::now() . ')');

        $classStudentsTable = TableRegistry::getTableLocator()->get('Institution.InstitutionClassStudents');

        $where = [];
        $where[$classStudentsTable->aliasField('institution_class_id')] = $institutionClassId;
        if (!is_null($studentId)) {
            $where[$classStudentsTable->aliasField('student_id')] = $studentId;
        }
        $classStudents = $classStudentsTable->find()
            ->select([
                $classStudentsTable->aliasField('student_id'),
                $classStudentsTable->aliasField('institution_id'),
                $classStudentsTable->aliasField('academic_period_id'),
                $classStudentsTable->aliasField('education_grade_id'),
                $classStudentsTable->aliasField('institution_class_id')
            ])
            ->innerJoin([$this->StudentsReportCards->getAlias() => $this->StudentsReportCards->getTable()],
                [
                    $this->StudentsReportCards->aliasField('student_id = ') . $classStudentsTable->aliasField('student_id'),
                    $this->StudentsReportCards->aliasField('institution_id = ') . $classStudentsTable->aliasField('institution_id'),
                    $this->StudentsReportCards->aliasField('academic_period_id = ') . $classStudentsTable->aliasField('academic_period_id'),
                    $this->StudentsReportCards->aliasField('education_grade_id = ') . $classStudentsTable->aliasField('education_grade_id'),
                    $this->StudentsReportCards->aliasField('institution_class_id = ') . $classStudentsTable->aliasField('institution_class_id'),
                    $this->StudentsReportCards->aliasField('report_card_id = ') . $reportCardId,
                    $this->StudentsReportCards->aliasField('status') => self::PUBLISHED
                ]
            )
            ->where($where)
            ->toArray();

        foreach ($classStudents as $student) {
            // Report card email processes
            $idKeys = [
                'report_card_id' => $reportCardId,
                'institution_class_id' => $student->institution_class_id,
                'student_id' => $student->student_id
            ];

            $data = [
                'status' => $this->ReportCardEmailProcesses::SENDING,
                'institution_id' => $student->institution_id,
                'education_grade_id' => $student->education_grade_id,
                'academic_period_id' => $student->academic_period_id,
                'created' => date('Y-m-d H:i:s')
            ];
            $obj = array_merge($idKeys, $data);
            $newEntity = $this->ReportCardEmailProcesses->newEntity($obj);
            $this->ReportCardEmailProcesses->save($newEntity);
            // end
        }

        Log::write('debug', 'End Add All Report Cards ' . $reportCardId . ' for Class ' . $institutionClassId . ' to email processes (' . Time::now() . ')');
    }

    private function triggerEmailAllReportCardsShell($institutionId, $institutionClassId, $reportCardId, $studentId = null)
    {
        $SystemProcesses = TableRegistry::getTableLocator()->get('SystemProcesses');
        $runningProcess = $SystemProcesses->getRunningProcesses($this->ReportCardEmailProcesses->getRegistryAlias());

        // to-do: add logic to purge shell which is 30 minutes old

        if (count($runningProcess) <= self::MAX_PROCESSES) {
            $name = 'EmailAllReportCards';
            $pid = '';
            $processModel = $this->ReportCardEmailProcesses->getRegistryAlias();
            $eventName = '';
            $passArray = [
                'institution_id' => $institutionId,
                'institution_class_id' => $institutionClassId,
                'report_card_id' => $reportCardId
            ];
            if (!is_null($studentId)) {
                $name = 'EmailReportCards';
                $passArray['student_id'] = $studentId;
            }
            $params = json_encode($passArray);
            $systemProcessId = $SystemProcesses->addProcess($name, $pid, $processModel, $eventName, $params);
            $SystemProcesses->updateProcess($systemProcessId, null, $SystemProcesses::RUNNING, 0);

            $args = '';
            $args .= !is_null($systemProcessId) ? ' ' . $systemProcessId : '';

            $cmd = ROOT . DS . 'bin' . DS . 'cake EmailAllReportCards' . $args;
            $logs = ROOT . DS . 'logs' . DS . 'EmailAllReportCards.log & echo $!';
            $shellCmd = $cmd . ' >> ' . $logs;

            try {
                $pid = exec($shellCmd);
                Log::write('debug', $shellCmd);
            } catch (\Exception $ex) {
                Log::write('error', __METHOD__ . ' exception when email all report cards : ' . $ex);
            }
        }
    }

    private function getFile($phpResourceFile)
    {
        $file = '';
        while (!feof($phpResourceFile)) {
            $file .= fread($phpResourceFile, 8192);
        }
        fclose($phpResourceFile);

        return $file;
    }

    private function checkReportCardsToBeProcess($institutionClassId, $reportCardId, $academicPeriodId = null)
    {
        $classStudentsTable = TableRegistry::getTableLocator()->get('Institution.InstitutionClassStudents');
        $where = [];
        $where[$classStudentsTable->aliasField('institution_class_id')] = $institutionClassId;
        $where[$classStudentsTable->aliasField('academic_period_id')] = $academicPeriodId;
        $classStudents = $classStudentsTable->find()
            ->select([
                $classStudentsTable->aliasField('education_grade_id'),
                $classStudentsTable->aliasField('academic_period_id')
            ])
            ->where($where)
            ->first();

        if (empty($classStudents)) {
            return false;
        }

        $condition = [];
        $Assessments = TableRegistry::getTableLocator()->get('Assessment.Assessments');
        $entityAssessment = $Assessments->find()
            ->where([
                $Assessments->aliasField('academic_period_id') => $classStudents->academic_period_id,
                $Assessments->aliasField('education_grade_id') => $classStudents->education_grade_id
            ])
            ->first();

        if (!empty($entityAssessment)) {
            $condition['assessment_id'] = $entityAssessment->id;
        }

        $ReportCards = TableRegistry::getTableLocator()->get('ReportCard.ReportCards');
        $entityReportCards = $ReportCards->get($reportCardId);

        $condition['report_card_start_date'] = $entityReportCards->start_date;
        $condition['report_card_end_date'] = $entityReportCards->end_date;

        if (isset($condition['assessment_id'])
            && isset($condition['report_card_start_date'])
            && isset($condition['report_card_end_date'])
        ) {
            $AssessmentPeriods = TableRegistry::getTableLocator()->get('Assessment.AssessmentPeriods');
            $entityAssessmentPeriods = $AssessmentPeriods->find()
                ->where([
                    $AssessmentPeriods->aliasField('assessment_id') => $condition['assessment_id'],
                    $AssessmentPeriods->aliasField('start_date >= ') => $condition['report_card_start_date'],
                    $AssessmentPeriods->aliasField('end_date <= ') => $condition['report_card_end_date']
                ])
                ->order([$AssessmentPeriods->aliasField('start_date')]);

            if (($entityAssessmentPeriods->count() > 0)) {

                return false;
            } else {
                //POCOR-7400 start
                $res = $this->canGenerateAnyDate($reportCardId);
                if ($res) {
                    return false;
                }
                //POCOR-7400 end

                return true;
            }

        }

        return false;

    }

    /**
     * send email of single student in excel format
     * @author Poonam Kharka <poonam.kharka@mail.valuecoders.com>
     * @ticket POCOR-6836
     */
    public function emailExcel(EventInterface $event, ArrayObject $extra)
    {
        $params = $this->getQueryString();
        $this->addReportCardsToEmailProcesses($params['institution_id'], $params['institution_class_id'], $params['report_card_id'], $params['student_id']);
        $this->triggerEmailAllExcelReportCardsShell($params['institution_id'], $params['institution_class_id'], $params['report_card_id'], $params['student_id']);
        $this->Alert->warning('ReportCardStatuses.email');

        $event->stopPropagation();
        return $this->controller->redirect($this->url('index'));
    }

    /**
     * send email of all students in excel format
     * @author Poonam Kharka <poonam.kharka@mail.valuecoders.com>
     * @ticket POCOR-6836
     */
    public function emailAllExcel(EventInterface $event, ArrayObject $extra)
    {
        $params = $this->getQueryString();

        $inProgress = $this->ReportCardEmailProcesses->find()
            ->where([
                $this->ReportCardEmailProcesses->aliasField('report_card_id') => $params['report_card_id'],
                $this->ReportCardEmailProcesses->aliasField('institution_class_id') => $params['institution_class_id'],
                $this->ReportCardEmailProcesses->aliasField('status') => $this->ReportCardEmailProcesses::SENDING
            ])
            ->count();

        if (!$inProgress) {
            $this->addReportCardsToEmailProcesses($params['institution_id'], $params['institution_class_id'], $params['report_card_id']);
            $this->triggerEmailAllExcelReportCardsShell($params['institution_id'], $params['institution_class_id'], $params['report_card_id']);

            $this->Alert->warning('ReportCardStatuses.emailAll');
        } else {
            $this->Alert->warning('ReportCardStatuses.emailInProgress');
        }

        $event->stopPropagation();
        return $this->controller->redirect($this->url('index'));
    }

    /**
     * trigger event to sent studnet's email in excel format
     * @author Poonam Kharka <poonam.kharka@mail.valuecoders.com>
     * @ticket POCOR-6836
     */
    private function triggerEmailAllExcelReportCardsShell($institutionId, $institutionClassId, $reportCardId, $studentId = null)
    {
        $SystemProcesses = TableRegistry::getTableLocator()->get('SystemProcesses');
        $runningProcess = $SystemProcesses->getRunningProcesses($this->ReportCardEmailProcesses->getRegistryAlias());

        // to-do: add logic to purge shell which is 30 minutes old

        if (count($runningProcess) <= self::MAX_PROCESSES) {
            $name = 'EmailAllReportExcelCards';
            $pid = '';
            $processModel = $this->ReportCardEmailProcesses->getRegistryAlias();
            $eventName = '';
            $passArray = [
                'institution_id' => $institutionId,
                'institution_class_id' => $institutionClassId,
                'report_card_id' => $reportCardId
            ];
            if (!is_null($studentId)) {
                $name = 'EmailReportCardsExcel';
                $passArray['student_id'] = $studentId;
            }
            $params = json_encode($passArray);
            $systemProcessId = $SystemProcesses->addProcess($name, $pid, $processModel, $eventName, $params);
            $SystemProcesses->updateProcess($systemProcessId, null, $SystemProcesses::RUNNING, 0);

            $args = '';
            $args .= !is_null($systemProcessId) ? ' ' . $systemProcessId : '';

            $cmd = ROOT . DS . 'bin' . DS . 'cake EmailAllExcelReportCards' . $args;
            $logs = ROOT . DS . 'logs' . DS . 'EmailAllExcelReportCardsExcel.log & echo $!';
            $shellCmd = $cmd . ' >> ' . $logs;

            try {
                $pid = exec($shellCmd);
                Log::write('debug', $shellCmd);
            } catch (\Exception $ex) {
                Log::write('error', __METHOD__ . ' exception when email all report cards : ' . $ex);
            }
        }
    }

    //POCOR-7400 start //POCOR-7998 refactored
    public function canGenerateAnyDate($report_card_id)
    {
        $security_role_ids = $this->getUserSecurityRoles();
        $ExcludedSecurityRoleCount = -1;
        if (!empty($security_role_ids)) {
            $ExcludedSecurityRoleTable = TableRegistry::getTableLocator()->get('ReportCard.ReportCardExcludedSecurityRoles');
            $ExcludedSecurityRoleCount = $ExcludedSecurityRoleTable->find('all')
                ->where([
                    'security_role_id IN' => $security_role_ids,
                    'report_card_id' => $report_card_id
                ])->count();
        }

        if (($ExcludedSecurityRoleCount > 0)) {
            return true;
        } else {
            return false;
        }
    }
    //POCOR-7400 end

    /*
    * POCOR-7318
    * query again change in POCOR-7628
    **/

    //POCOR-8020 :: modified the query
    private function addGpaReportCards($checkgpaStudent, $reportCardId, $selectedAcademicPeriodId)//POCOR-7807
    {
        $studentId = $checkgpaStudent;//POCOR-7656
        $this->AcademicPeriods = TableRegistry::getTableLocator()->get('AcademicPeriod.AcademicPeriods');
        $academicPeriodOptions = $this->AcademicPeriods->getYearList(['isEditable' => true]);
        // $selectedAcademicPeriodId =  $this->AcademicPeriods->getCurrent();//POCOR-7807 to check fot previous academic periods
        $gpa = 0.00;
        $connection = ConnectionManager::get('default');
        //POCOR-7876 start
        $statement = $connection->prepare("SELECT report_cards.id report_card_id
        ,subq3.student_id
        ,subq3.education_grade_id
        ,subq3.academic_period_id
        ,MAX(ROUND(subq3.gpa_per_student, 2)) gpa_per_student
    FROM
    (
        SELECT subq.academic_period_id
            ,subq.education_grade_id
            ,subq.assessment_period_start_date
            ,subq.assessment_period_end_date
            ,subq.institution_id
            ,subq.student_id
            ,ROUND(AVG(IFNULL(assessment_grading_options.point, 0)), 2) gpa_per_student
        FROM
        (
            SELECT institution_subject_students.academic_period_id
                ,institution_subject_students.institution_id
                ,institution_subject_students.education_grade_id
                ,institution_subject_students.education_subject_id
                ,institution_subject_students.student_id
                ,term_info.academic_term
                ,term_info.assessment_period_start_date
                ,term_info.assessment_period_end_date
                ,term_info.assessment_grading_type_id
                ,IFNULL(subq2.total_mark, 0) total_mark
            FROM institution_subject_students
            INNER JOIN
            (
                SELECT assessments.academic_period_id
                    ,assessments.education_grade_id
                    ,IFNULL(assessment_periods.academic_term, 1) academic_term
                    ,MIN(assessment_periods.start_date) assessment_period_start_date
                    ,MAX(assessment_periods.end_date) assessment_period_end_date
                    ,MAX(assessments.assessment_grading_type_id) assessment_grading_type_id
                FROM assessment_periods
                INNER JOIN assessments
                ON assessments.id = assessment_periods.assessment_id
                WHERE assessments.academic_period_id = $selectedAcademicPeriodId
                GROUP BY assessments.academic_period_id
                    ,assessments.education_grade_id
                    ,IFNULL(assessment_periods.academic_term, 1)
            ) term_info
            ON term_info.academic_period_id = institution_subject_students.academic_period_id
            AND term_info.education_grade_id = institution_subject_students.education_grade_id
            LEFT JOIN
            (
                SELECT assessment_item_results.academic_period_id
                        ,assessment_item_results.institution_id
                        ,assessment_item_results.education_grade_id
                        ,assessment_item_results.education_subject_id
                        ,assessment_item_results.student_id
                        ,IFNULL(assessment_periods.academic_term, 1) academic_term
                        ,IFNULL(ROUND(SUM(assessment_item_results.marks * assessment_periods.weight) / IFNULL(assessment_grading_types.max, CEILING(MAX(assessment_item_results.marks) / 10) * 10) * 100, 2), '') total_mark
                FROM assessment_item_results
                    INNER JOIN
                    (
                        SELECT assessment_item_results.academic_period_id
                            ,assessment_item_results.institution_id
                            ,assessment_item_results.education_grade_id
                            ,assessment_item_results.student_id
                            ,assessment_item_results.assessment_id
                            ,assessment_item_results.education_subject_id
                            ,assessment_item_results.assessment_period_id
                            ,MAX(assessment_item_results.created) latest_created
                        FROM assessment_item_results
                        WHERE assessment_item_results.academic_period_id = $selectedAcademicPeriodId
                        AND assessment_item_results.student_id = $studentId
                        GROUP BY assessment_item_results.academic_period_id
                            ,assessment_item_results.institution_id
                            ,assessment_item_results.education_grade_id
                            ,assessment_item_results.student_id
                            ,assessment_item_results.assessment_id
                            ,assessment_item_results.education_subject_id
                            ,assessment_item_results.assessment_period_id
                    ) latest_grades
                    ON latest_grades.academic_period_id = assessment_item_results.academic_period_id
                    AND latest_grades.institution_id = assessment_item_results.institution_id
                    AND latest_grades.education_grade_id = assessment_item_results.education_grade_id
                    AND latest_grades.student_id = assessment_item_results.student_id
                    AND latest_grades.assessment_id = assessment_item_results.assessment_id
                    AND latest_grades.education_subject_id = assessment_item_results.education_subject_id
                    AND latest_grades.assessment_period_id = assessment_item_results.assessment_period_id
                    AND latest_grades.latest_created = assessment_item_results.created
                    LEFT JOIN assessment_grading_options
                    ON assessment_grading_options.id = assessment_item_results.assessment_grading_option_id
                    LEFT JOIN assessment_grading_types
                    ON assessment_grading_types.id = assessment_grading_options.assessment_grading_type_id
                    INNER JOIN assessment_periods
                    ON assessment_periods.id = assessment_item_results.assessment_period_id
                    INNER JOIN education_subjects
                    ON education_subjects.id = assessment_item_results.education_subject_id
                    WHERE assessment_item_results.academic_period_id = $selectedAcademicPeriodId
                    AND assessment_item_results.student_id =$studentId
                    GROUP BY assessment_item_results.academic_period_id
                        ,assessment_item_results.institution_id
                        ,assessment_item_results.education_grade_id
                        ,assessment_item_results.education_subject_id
                        ,assessment_item_results.student_id
                        ,assessment_periods.academic_term
            ) subq2
            ON subq2.academic_period_id = institution_subject_students.academic_period_id
            AND subq2.institution_id = institution_subject_students.institution_id
            AND subq2.education_grade_id = institution_subject_students.education_grade_id
            AND subq2.student_id = institution_subject_students.student_id
            AND subq2.education_subject_id = institution_subject_students.education_subject_id
            AND subq2.academic_term = term_info.academic_term
            WHERE institution_subject_students.academic_period_id = $selectedAcademicPeriodId
            AND institution_subject_students.student_id = $studentId
            GROUP BY institution_subject_students.academic_period_id
                ,institution_subject_students.institution_id
                ,institution_subject_students.education_grade_id
                ,institution_subject_students.education_subject_id
                ,institution_subject_students.student_id
                ,term_info.academic_term
        ) subq
        LEFT JOIN assessment_grading_options
        ON subq.total_mark >= assessment_grading_options.min
        AND subq.total_mark <= assessment_grading_options.max
        AND subq.assessment_grading_type_id = assessment_grading_options.assessment_grading_type_id
        GROUP BY subq.academic_period_id
            ,subq.institution_id
            ,subq.education_grade_id
            ,subq.student_id
            ,subq.academic_term
    ) subq3
    INNER JOIN report_cards
    ON report_cards.academic_period_id = subq3.academic_period_id
    AND report_cards.education_grade_id = subq3.education_grade_id
    AND subq3.assessment_period_end_date BETWEEN report_cards.start_date AND report_cards.end_date
    WHERE report_cards.id=$reportCardId
    GROUP BY report_cards.id
        ,subq3.student_id
        ,subq3.academic_period_id
        ,subq3.education_grade_id");
        //POCOR-7876 end
        $statement->execute();
        $result = $statement->fetchAll(\PDO::FETCH_ASSOC);

        if (!empty($result)) {
            foreach ($result as $val) {
                $gpa = $val['gpa_per_student'];

            }
        }
        return $gpa;
    }

    //POCOR-7998:start

    /**
     * @return array
     */
    private function getUserSecurityRoles()
    {
        $SecurityGroupUsers = TableRegistry::getTableLocator()->get('Security.SecurityGroupUsers');
        $current_user = $this->Auth->user('id');
        $SecurityGroupUsersData = $SecurityGroupUsers
            ->find()
            ->select(['security_role_id'])
            ->distinct(['security_role_id'])
            ->where([
                $SecurityGroupUsers->aliasField('security_user_id') => $current_user
            ])
            ->group([$SecurityGroupUsers->aliasField('security_role_id')])
            ->toArray();
        $security_role_ids = array_column($SecurityGroupUsersData, 'security_role_id');
        if (empty($security_role_ids)) {
            $security_role_ids = [0];
        }
        return $security_role_ids;
    }

    /**
     * @param array $buttons
     * @param $downloadName
     * @param $downloadUrl
     * @param $buttonName
     * @return array
     */
    private function getDownloadButtons(array $buttons, $downloadName, $downloadUrl, $buttonName)
    {
        $indexAttr = ['role' => 'menuitem', 'tabindex' => '-1', 'escape' => false];
        $isAdmin = $this->AccessControl->isAdmin();

        if (!$isAdmin) {
            $security_role_ids = $this->getUserSecurityRoles();
            $SecurityRoleFunctions = TableRegistry::getTableLocator()->get('Security.SecurityRoleFunctions');
            $SecurityFunctions = TableRegistry::getTableLocator()->get('Security.SecurityFunctions');
            $where = [$SecurityRoleFunctions->aliasField('security_role_id IN') => $security_role_ids];
        }

        $canUserDownload = false;

        if ($isAdmin) {
            $canUserDownload = true;
        }
        if (!$isAdmin) {
            $canDownloadData = $SecurityFunctions
                ->find()
                ->where([
                    $SecurityFunctions->aliasField('name') => $downloadName])
                ->first();

            //$SecurityRoleFunctions = TableRegistry::getTableLocator()->get('Security.SecurityRoleFunctions');
            $canUserDownloadData = $SecurityRoleFunctions
                ->find()
                ->where([
                    $SecurityRoleFunctions->aliasField('security_function_id') => $canDownloadData->id,
                    $SecurityRoleFunctions->aliasField('_execute') => 1,
                    $where
                ])->first();
            $canUserDownload = !empty($canUserDownloadData);
        }

        if ($canUserDownload) {

            $buttons[$buttonName] = [
                'label' => '<i class="fa kd-download"></i>' . __($downloadName),
                'attr' => $indexAttr,
                'url' => $downloadUrl
            ];
        }
        return $buttons;
    }

    /**
     * @param array $buttons
     * @param array $params
     * @return array
     */
    private function addDownloadExcelButton(array $buttons, array $params)
    {
        $downloadExcelName = 'Download Excel';
        $buttonName = 'download';
        $downloadExcelUrl = [
            'plugin' => 'Institution',
            'controller' => 'Institutions',
            'action' => 'InstitutionStudentsReportCards',
            '0' => $buttonName,
            '1' => $this->paramsEncode($params)
        ];
        $buttons = $this->getDownloadButtons($buttons, $downloadExcelName, $downloadExcelUrl, $buttonName);
        return $buttons;
    }

    /**
     * @param array $buttons
     * @param array $params
     * @return array
     */
    private function addDownloadPdfButton(array $buttons, array $params)
    {
        $downloadPdfName = 'Download Pdf';
        $buttonName = 'downloadPdf';
        $downloadPdfUrl = [
            'plugin' => 'Institution',
            'controller' => 'Institutions',
            'action' => 'InstitutionStudentsReportCards',
            '0' => $buttonName,
            '1' => $this->paramsEncode($params)
        ];
        $buttons = $this->getDownloadButtons($buttons, $downloadPdfName, $downloadPdfUrl, $buttonName);
        return $buttons;
    }

    /**
     * @param array $buttons
     * @param array $params
     * @return array
     */
    private function addViewPdfButton(array $buttons, array $params)
    {

        if (isset($buttons['downloadPdf'])) {
            $params['institution_id'] = $this->getInstitutionID();
            $viewPdfUrl = $this->setQueryString($this->url('viewPDF'), $params);
            $buttons['viewPdf'] = [
                'label' => '<i class="fa fa-eye"></i>' . __('View PDF'),
                'attr' => ['role' => 'menuitem',
                    'tabindex' => '-1',
                    'escape' => false,
                    'target' => '_blank'],
                'url' => $viewPdfUrl
            ];
        }
        return $buttons;
    }

    /**
     * @param array $buttons
     * @param $params
     * @return array
     */
    private function addGenerateButton(array $buttons, $params)
    {
        $params['institution_id'] = $this->getInstitutionID();
        $generateAttr = ['role' => 'menuitem', 'tabindex' => '-1', 'escape' => false];
        $reportCardId = $this->request->getQuery('report_card_id');
        $isAdmin = $this->AccessControl->isAdmin();
        if (!$isAdmin) {
            $security_role_ids = $this->getUserSecurityRoles();
            $SecurityRoleFunctions = TableRegistry::getTableLocator()->get('Security.SecurityRoleFunctions');
            $SecurityFunctions = TableRegistry::getTableLocator()->get('Security.SecurityFunctions');
            $where = [$SecurityRoleFunctions->aliasField('security_role_id IN') => $security_role_ids];
        }
        $canGenerate = $this->AccessControl->check(['Institutions', 'ReportCardStatuses', 'generate']);


        if ($canGenerate) {
            $generateUrl = $this->setQueryString($this->url('generate'), $params);
            $canGenerateAnyDate = false;
            if ($isAdmin) {
                $canGenerateAnyDate = true;
            }
            if (!$canGenerateAnyDate) {
                $canGenerateAnyDate = $this->canGenerateAnyDate($reportCardId);  //POCOR-7551
            }
            if ($canGenerateAnyDate) {
                $buttons['generate'] = [
                    'label' => '<i class="fa fa-refresh"></i>' . __('Generate'),
                    'attr' => $generateAttr,
                    'url' => $generateUrl,
                ];
            }

            if (!$canGenerateAnyDate) {
                $reportCard = $this->ReportCards
                    ->find()
                    ->where([
                        $this->ReportCards->aliasField('id') => $reportCardId])
                    ->first();

                if (!empty($reportCard->generate_start_date)) {
                    $generateStartDate = $reportCard->generate_start_date->format('Y-m-d');
                }

                if (!empty($reportCard->generate_end_date)) {
                    $generateEndDate = $reportCard->generate_end_date->format('Y-m-d');
                }
                $date = Time::now()->format('Y-m-d');

                //POCOR-6838: Start

                $canGenerateData = $SecurityFunctions
                    ->find()
                    ->where([
                        $SecurityFunctions->aliasField('name') => 'Generate'])
                    ->first();

                $canUserGenerateData = $SecurityRoleFunctions
                    ->find()
                    ->where([
                        $SecurityRoleFunctions->aliasField('security_function_id') => $canGenerateData->id,
                        $where
                    ])
                    ->first();

                if ($canUserGenerateData) {
                    if ((!empty($generateStartDate)
                            && !empty($generateEndDate))
                        && ($date >= $generateStartDate && $date <= $generateEndDate)) {
                        $buttons['generate'] = [
                            'label' => '<i class="fa fa-refresh"></i>' . __('Generate'),
                            'attr' => $generateAttr,
                            'url' => $generateUrl
                        ];
                    } else {
                        $generateAttr['title'] = $this->getMessage('ReportCardStatuses.date_closed');
                        $buttons['generate'] = [
                            'label' => '<i class="fa fa-refresh"></i>' . __('Generate'),
                            'attr' => $generateAttr,
                            'url' => 'javascript:void(0)'
                        ];
                    }
                }
            }
        }
        return $buttons;
    }//POCOR-7998:end


    /*public function onGetEmailStatus(EventInterface $event, Entity $entity)
    {
        $emailStatuses = $this->ReportCardEmailProcesses->getEmailStatus();
        $value = '<i class="fa fa-minus"></i>';

        if ($entity->has('email_status_id')) {
            $value = $emailStatuses[$entity->email_status_id];

            if ($entity->email_status_id == $this->ReportCardEmailProcesses::ERROR && $entity->has('email_error_message')) {
                $value .= '&nbsp&nbsp;<i class="fa fa-exclamation-circle fa-lg table-tooltip icon-red" data-placement="right" data-toggle="tooltip" data-animation="false" data-container="body" title="" data-html="true" data-original-title="' . $entity->email_error_message . '"></i>';
            }
        }

        return $value;
    }*/
}
