<?php
namespace Report\Model\Table;

use ArrayObject;
use Cake\ORM\Entity;
use Cake\ORM\Query;
use Cake\Event\EventInterface;
use Cake\ORM\TableRegistry;
use App\Model\Table\AppTable;
use Cake\ORM\Table; // POCOR-8157
use Cake\Utility\Inflector; // POCOR-8157

class InstitutionSubjectsTable extends AppTable  {
    public function initialize(array $config): void {
        $this->setTable('institution_subjects');
        parent::initialize($config);

        $this->belongsTo('AcademicPeriods', ['className' => 'AcademicPeriod.AcademicPeriods']);
        $this->belongsTo('Institutions', ['className' => 'Institution.Institutions']);
        $this->belongsTo('EducationSubjects', ['className' => 'Education.EducationSubjects']);
        $this->belongsTo('EducationGrades', ['className' => 'Education.EducationGrades']);

    $this->addBehavior('Excel', [
            'autoFields' => false
        ]);
        $this->addBehavior('Report.ReportList');
        $this->addBehavior('Report.InstitutionSecurity');
        $this->addBehavior('Report.AreaList');//POCOR-7794
    }

    public function beforeAction(EventInterface $event) {
        $this->fields = [];
        $this->ControllerAction->field('feature');
        $this->ControllerAction->field('format');
    }

    //POCOR-8999 changes in logic for count.
    public function onExcelBeforeQuery(EventInterface $event, ArrayObject $settings, Query $query)
    {
        $requestData = json_decode($settings['process']['params']);
        $academicPeriodId = $requestData->academic_period_id;
        $institutionId = $requestData->institution_id;
        $areaId = $requestData->area_education_id;
    //    $areaLevelId = $requestData->area_level_id;
        $AreaAdministratives = $this->getDynamicTableInstance('area_administratives');
        $Institutions = $this->getDynamicTableInstance('institutions');
        $Areas = $this->getDynamicTableInstance('areas');
        $AreaLevels = $this->getDynamicTableInstance('area_levels');
        //POCOR-9874: Education Programme filter only for Institution > Statistics > Standard; Reports > Institutions unchanged
        $educationProgrammeId = ($settings['process']['module'] ?? '') == 'InstitutionStandards' ? ($requestData->education_programme_id ?? null) : null;
        $conditions = $this->buildConditions($academicPeriodId, $institutionId, $requestData->education_subject_id, $areaId, $educationProgrammeId);

        $InstitutionClassSubjects = $this->getDynamicTableInstance('Institution.InstitutionClassSubjects');
        $InstitutionClasses = $this->getDynamicTableInstance('Institution.InstitutionClasses');
        $EducationGrades = $this->getDynamicTableInstance('Education.EducationGrades');
        $Users = $this->getDynamicTableInstance('security_users');
        $InstitutionSubjectStudents = $this->getDynamicTableInstance('institution_subject_students');

        $total_condition = array_merge(
            $this->getCountedStudentConditions($InstitutionSubjectStudents, $academicPeriodId), //POCOR-9981
            [$InstitutionSubjectStudents->aliasField('academic_period_id = ') . (int)$academicPeriodId]
        );
        $filterInstitutionIds = $this->parseFilterInstitutionIds($institutionId);
        if (!empty($filterInstitutionIds)) {
            $idsList = implode(',', array_map('intval', $filterInstitutionIds));
            $total_condition[] = $InstitutionSubjectStudents->aliasField('institution_id IN (') . $idsList . ')';
        }

        $totalStudentsSubquery = $InstitutionSubjectStudents->find()
            ->select([
                'institution_subject_id' => $InstitutionSubjectStudents->aliasField('institution_subject_id'),
                'institution_class_id' => $InstitutionSubjectStudents->aliasField('institution_class_id'),
                'total_students' => $InstitutionSubjectStudents->find()->func()->count('DISTINCT student_id')
            ])
            ->where($total_condition)
            ->group(['institution_subject_id', 'institution_class_id']);

        // Subquery to count male students
        $maleStudentsSubquery = $InstitutionSubjectStudents->find()
            ->select([
                'institution_subject_id' => $InstitutionSubjectStudents->aliasField('institution_subject_id'),
                'institution_class_id' => $InstitutionSubjectStudents->aliasField('institution_class_id'),
                'total_male_students' => $InstitutionSubjectStudents->find()->func()->count('DISTINCT student_id')
            ])
            ->innerJoin(
                [$Users->getAlias() => $Users->getTable()],
                [$Users->aliasField('id') . ' = ' . $InstitutionSubjectStudents->aliasField('student_id')]
            )
            ->where([
                $total_condition,
                $Users->aliasField('gender_id = 1') // Male
            ])
            ->group(['institution_subject_id', 'institution_class_id']);

        // Subquery to count female students
        $femaleStudentsSubquery = $InstitutionSubjectStudents->find()
            ->select([
                'institution_subject_id' => $InstitutionSubjectStudents->aliasField('institution_subject_id'),
                'institution_class_id' => $InstitutionSubjectStudents->aliasField('institution_class_id'),
                'total_female_students' => $InstitutionSubjectStudents->find()->func()->count('DISTINCT student_id')
            ])
            ->innerJoin(
                [$Users->getAlias() => $Users->getTable()],
                [$Users->aliasField('id') . ' = ' . $InstitutionSubjectStudents->aliasField('student_id')]
            )
            ->where([
                $total_condition,
                $Users->aliasField('gender_id = 2') // Female
            ])
            ->group(['institution_subject_id', 'institution_class_id']);

        $query
            ->select(array_merge(
                $this->getSelectFields(),
                [
                    'x_students' => 'TotalStudents.total_students',
                    'x_male_students' => 'MaleStudents.total_male_students',
                    'x_female_students' => 'FemaleStudents.total_female_students'
                ]
            ))
            ->contain($this->getContainModels())

            // 🔹 FIRST: Ensure InstitutionClasses is joined before subqueries reference it
            ->innerJoin(
                [$InstitutionClassSubjects->getAlias() => $InstitutionClassSubjects->getTable()],
                [$this->aliasField('id') . ' = ' . $InstitutionClassSubjects->aliasField('institution_subject_id')]
            )
            ->innerJoin(
                [$InstitutionClasses->getAlias() => $InstitutionClasses->getTable()],
                [$InstitutionClassSubjects->aliasField('institution_class_id') . ' = ' . $InstitutionClasses->aliasField('id')]
            )

            // Add the subquery joins
            ->leftJoin(
                ['TotalStudents' => $totalStudentsSubquery],
                ['TotalStudents.institution_subject_id = ' . $this->aliasField('id'),
                'TotalStudents.institution_class_id = ' . $InstitutionClasses->aliasField('id')]
            )
            ->leftJoin(
                ['MaleStudents' => $maleStudentsSubquery],
                ['MaleStudents.institution_subject_id = ' . $this->aliasField('id'),
                'MaleStudents.institution_class_id = ' . $InstitutionClasses->aliasField('id')]
            )
            ->leftJoin(
                ['FemaleStudents' => $femaleStudentsSubquery],
                ['FemaleStudents.institution_subject_id = ' . $this->aliasField('id'),
                'FemaleStudents.institution_class_id = ' . $InstitutionClasses->aliasField('id')]
            )

            // rest of the joins
            ->innerJoin(
                [$EducationGrades->getAlias() => $EducationGrades->getTable()],
                [$EducationGrades->aliasField('id') . ' = ' . $this->aliasField('education_grade_id')]
            )
            ->innerJoin(
                ['Institutions' => $Institutions->getTable()],
                [
                    'Institutions.id = ' . $this->aliasField('institution_id'),
                ]
            )
            ->leftJoin(
                ['AreaAdministratives' => $AreaAdministratives->getTable()],
                [
                    'AreaAdministratives.id = Institutions.area_administrative_id',
                ]
            )
            ->leftJoin(
                ['Areas' => $Areas->getTable()],
                [
                    'Areas.id = Institutions.area_id',
                ]
            )
            ->leftJoin(
                ['ParentAreas' => $Areas->getTable()],
                [
                    'ParentAreas.id = Areas.parent_id',
                ]
            )
            ->leftJoin(
                ['AreaLevels' => $AreaLevels->getTable()],
                ['ParentAreas.area_level_id = AreaLevels.id',
                'AreaLevels.level != 1']
            )
            ->where([
                $conditions,
                'TotalStudents.total_students > 0'
            ]);
    }


    /**
     * POCOR-9981: which subject students the report counts - same rule as the
     * Subjects page (POCOR-9975, InstitutionSubjectStudentsTable::getEnrolledCountBySubject())
     * and Classes (POCOR-9908 / POCOR-9973). The report previously counted only
     * student_status_id = 1 (Enrolled). Because the query keeps only subject/class rows
     * with total_students > 0, every past-year row (students Promoted / Graduated /
     * Repeated) was filtered out and the report came out blank. That filter is kept.
     *  - Current academic period: subject row CURRENT + account Active or Locked
     *    + a CURRENT institution_students record for the same institution / period / grade.
     *  - Past academic periods: subject row CURRENT, PROMOTED, GRADUATED or REPEATED.
     */
    private function getCountedStudentConditions(Table $SubjectStudents, $academicPeriodId): array
    {
        $statuses = TableRegistry::getTableLocator()->get('Student.StudentStatuses')->findCodeList();
        $isCurrentPeriod = TableRegistry::getTableLocator()->get('AcademicPeriod.AcademicPeriods')
            ->exists(['id' => (int)$academicPeriodId, 'current' => 1]);
        $f = function ($field) use ($SubjectStudents) {
            return $SubjectStudents->aliasField($field);
        };

        if (!$isCurrentPeriod) {
            $ids = array_map('intval', array_filter([
                $statuses['CURRENT'] ?? null, $statuses['PROMOTED'] ?? null,
                $statuses['GRADUATED'] ?? null, $statuses['REPEATED'] ?? null,
            ]));
            return [$f('student_status_id') . ' IN (' . implode(',', $ids) . ')'];
        }

        $current = (int)$statuses['CURRENT'];
        return [
            $f('student_status_id') . ' = ' . $current,
            'EXISTS (SELECT 1 FROM security_users su WHERE su.id = ' . $f('student_id') . ' AND su.status IN (1, 2))',
            'EXISTS (SELECT 1 FROM institution_students ist WHERE ist.student_id = ' . $f('student_id')
                . ' AND ist.institution_id = ' . $f('institution_id')
                . ' AND ist.academic_period_id = ' . $f('academic_period_id')
                . ' AND ist.education_grade_id = ' . $f('education_grade_id')
                . ' AND ist.student_status_id = ' . $current . ')',
        ];
    }

    //POCOR-8157 refactored
    public function onExcelBeforeQueryOld(EventInterface $event, ArrayObject $settings, Query $query)
    {
        $requestData = json_decode($settings['process']['params']);
        $academicPeriodId = $requestData->academic_period_id;
        $institutionId = $requestData->institution_id;
        $areaId = $requestData->area_education_id;
//        $areaLevelId = $requestData->area_level_id;
        $AreaAdministratives = $this->getDynamicTableInstance('area_administratives');
        $Institutions = $this->getDynamicTableInstance('institutions');
        $Areas = $this->getDynamicTableInstance('areas');
        $AreaLevels = $this->getDynamicTableInstance('area_levels');
        //POCOR-9874: Education Programme filter only for Institution > Statistics > Standard; Reports > Institutions unchanged
        $educationProgrammeId = ($settings['process']['module'] ?? '') == 'InstitutionStandards' ? ($requestData->education_programme_id ?? null) : null;
        $conditions = $this->buildConditions($academicPeriodId, $institutionId, $requestData->education_subject_id, $areaId, $educationProgrammeId);

        $InstitutionClassSubjects = $this->getDynamicTableInstance('Institution.InstitutionClassSubjects');
        $InstitutionClasses = $this->getDynamicTableInstance('Institution.InstitutionClasses');
        $EducationGrades = $this->getDynamicTableInstance('Education.EducationGrades');
        $Users = $this->getDynamicTableInstance('security_users');
        $InstitutionSubjectStudents = $this->getDynamicTableInstance('institution_subject_students');

        $total_condition = [
            $InstitutionSubjectStudents->aliasField('student_status_id = 1'),
            $InstitutionSubjectStudents->aliasField('academic_period_id = ') . $academicPeriodId,
        ];
        if($institutionId > 0){
            $total_condition[] = $InstitutionSubjectStudents->aliasField('institution_id = ') . $institutionId;
        }
        $totalStudentsSubquery = $InstitutionSubjectStudents->find()
            ->select([
                'institution_subject_id' =>  $InstitutionSubjectStudents->aliasField('institution_subject_id'),
                'total_students' => $InstitutionSubjectStudents->find()->func()->count('DISTINCT student_id')
            ])
            ->where($total_condition)
            ->group(['institution_subject_id']);

        // Subquery to count male students
        $maleStudentsSubquery = $InstitutionSubjectStudents->find()
            ->select([
                'institution_subject_id' =>  $InstitutionSubjectStudents->aliasField('institution_subject_id'),
                'total_male_students' => $InstitutionSubjectStudents->find()->func()->count('DISTINCT student_id')
            ])
            ->innerJoin(
                [$Users->getAlias() => $Users->getTable()],
                [$Users->aliasField('id') . ' = ' . $InstitutionSubjectStudents->aliasField('student_id')]
            )
            ->where([
                $total_condition,
                $Users->aliasField('gender_id = 1') // Male
            ])
            ->group(['institution_subject_id']);

        // Subquery to count female students
        $femaleStudentsSubquery = $InstitutionSubjectStudents->find()
            ->select([
                'institution_subject_id' =>  $InstitutionSubjectStudents->aliasField('institution_subject_id'),
                'total_female_students' => $InstitutionSubjectStudents->find()->func()->count('DISTINCT student_id')
            ])
            ->innerJoin(
                [$Users->getAlias() => $Users->getTable()],
                [$Users->aliasField('id') . ' = ' . $InstitutionSubjectStudents->aliasField('student_id')]
            )
            ->where([
                $total_condition,
                $Users->aliasField('gender_id = 2') // Female
            ])
            ->group(['institution_subject_id']);

        $query
            ->select(array_merge(
                $this->getSelectFields(),
                [
                    'x_students' => 'TotalStudents.total_students',
                    'x_male_students' => 'MaleStudents.total_male_students',
                    'x_female_students' => 'FemaleStudents.total_female_students'
                ]))
            ->contain($this->getContainModels())
                ->leftJoin(
                    ['TotalStudents' => $totalStudentsSubquery],
                    ['TotalStudents.institution_subject_id = ' . $this->aliasField('id')]
                )
                ->leftJoin(
                    ['MaleStudents' => $maleStudentsSubquery],
                    ['MaleStudents.institution_subject_id = ' . $this->aliasField('id')]
                )
                ->leftJoin(
                    ['FemaleStudents' => $femaleStudentsSubquery],
                    ['FemaleStudents.institution_subject_id = ' . $this->aliasField('id')]
                )
            ->innerJoin(
                [$InstitutionClassSubjects->getAlias() => $InstitutionClassSubjects->getTable()],
                [$this->aliasField('id') . ' = ' . $InstitutionClassSubjects->aliasField('institution_subject_id')]
            )
            ->innerJoin(
                [$InstitutionClasses->getAlias() => $InstitutionClasses->getTable()],
                [$InstitutionClassSubjects->aliasField('institution_class_id') . ' = ' . $InstitutionClasses->aliasField('id')]
            )
            ->innerJoin(
                [$EducationGrades->getAlias() => $EducationGrades->getTable()],
                [$EducationGrades->aliasField('id') . ' = ' . $this->aliasField('education_grade_id')]
            )
            ->innerJoin(
                ['Institutions' => $Institutions->getTable()],
                [
                    'Institutions.id = ' . $this->aliasField('institution_id'),
                ]
            )
            ->leftJoin(
                ['AreaAdministratives' => $AreaAdministratives->getTable()],
                [
                    'AreaAdministratives.id = Institutions.area_administrative_id',
                ]
            )
            ->leftJoin(
                ['Areas' => $Areas->getTable()],
                [
                    'Areas.id = Institutions.area_id',
                ]
            )
            ->leftJoin(
                ['ParentAreas' => $Areas->getTable()],
                [
                    'ParentAreas.id = Areas.parent_id',
                ]
            )
            ->leftJoin(
                ['AreaLevels' => $AreaLevels->getTable()],
                ['ParentAreas.area_level_id = AreaLevels.id',
                 'AreaLevels.level != 1']
            )
            ->where([
                $conditions,
                    'TotalStudents.total_students > 0'
            ]);
//        Log::debug($query->sql());
//        $query->formatResults([$this, 'formatQueryResults']);
    }

    /**
     * POCOR-8391 added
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

    private function parseFilterInstitutionIds($institutionId)
    {
        $filterInstitutionIds = [];
        if (is_object($institutionId) && isset($institutionId->_ids)) {
            $filterInstitutionIds = array_values(array_filter((array)$institutionId->_ids, function ($id) {
                return $id !== '' && $id !== null && $id !== '0' && $id !== 0;
            }));
        } elseif (is_array($institutionId) && isset($institutionId['_ids'])) {
            $filterInstitutionIds = array_values(array_filter((array)$institutionId['_ids'], function ($id) {
                return $id !== '' && $id !== null && $id !== '0' && $id !== 0;
            }));
        } elseif (!empty($institutionId) && $institutionId != 0 && $institutionId != '0') {
            $filterInstitutionIds = [(int)$institutionId];
        }

        return $filterInstitutionIds;
    }

    private function buildConditions($academicPeriodId, $institutionId, $educationSubjectId, $areaId, $educationProgrammeId = null)
    {
        $conditions = [];
        $filterInstitutionIds = $this->parseFilterInstitutionIds($institutionId);
        if (!empty($academicPeriodId)) {
            $conditions[] = $this->aliasField('academic_period_id = ') . $academicPeriodId;
        }
        if (!empty($filterInstitutionIds)) {
            $idsList = implode(',', array_map('intval', $filterInstitutionIds));
            $conditions[] = 'Institutions.id IN (' . $idsList . ')';
        } else {
            if (!empty($areaId) && $areaId > 0) {
                $areaList = $this->getAreaList($areaId);
                if (!empty($areaList)) {
                    $conditions['Institutions.area_id IN'] = $areaList;
                }
            }
        }
        if (!empty($educationSubjectId)) {
            $conditions[] = $this->aliasField('education_subject_id =') . $educationSubjectId;
        }
        //POCOR-9874: Education Programme filter (0/empty = All Programmes)
        if (!empty($educationProgrammeId)) {
            $conditions[] = $this->aliasField('education_grade_id') . ' IN (SELECT id FROM education_grades WHERE education_programme_id = ' . (int)$educationProgrammeId . ')';
        }

        return $conditions;
    }


    private function getSelectFields()
    {
        return [
            'id' => $this->aliasField('id'),
            $this->aliasField('institution_id'),
            $this->aliasField('education_grade_id'),
            $this->aliasField('education_subject_id'),
            $this->aliasField('academic_period_id'),
            $this->aliasField('name'),
            $this->aliasField('no_of_seats'),
            'institution_code' => 'Institutions.code',
            'institution_name' => 'Institutions.name',
            'area_code' => 'Areas.code',
            'area_name' => 'Areas.name',
            'area_administrative_code' => 'AreaAdministratives.code',
            'area_administrative_name' => 'AreaAdministratives.name',
            'institution_subject_name' => 'InstitutionSubjects.name',
            'education_subject_name' => 'EducationSubjects.name',
            'education_grade_name' => 'EducationGrades.name',
            'class_name' => 'InstitutionClasses.name',
            'institution_class_id' => 'InstitutionClasses.id',
            'AcademicPeriods.name',
            'Institutions.area_id',
            'region_code' => 'ParentAreas.code',
            'region_name' => 'ParentAreas.name'
        ];
    }

    private function getContainModels()
    {
        return [
            'EducationGrades',
            'EducationSubjects',
            'AcademicPeriods'
        ];
    }

    public function onUpdateFieldFeature(EventInterface $event, array $attr, $action, $request)
    {
            $attr['options'] = $this->controller->getFeatureOptions('Institutions');
            return $attr;
    }

    public function onExcelGetStaffName(EventInterface $event, Entity $entity)
    {
        $InstitutionSubjects = self::getDynamicTableInstance('Report.InstitutionSubjects');
        $InstitutionClassSubjects = self::getDynamicTableInstance('Institution.InstitutionClassSubjects');
        $InstitutionClasses = self::getDynamicTableInstance('Institution.InstitutionClasses');
        $InstitutionSubjectStaff = self::getDynamicTableInstance('Institution.InstitutionSubjectStaff');
        $Staff = self::getDynamicTableInstance('User.Users');
        $conditions = [
            $this->aliasField('education_subject_id') => $entity->education_subject_id,
            $this->aliasField('institution_id') => $entity->institution_id,
            $this->aliasField('education_grade_id') => $entity->education_grade_id,
            $this->aliasField('academic_period_id') => $entity->academic_period_id,
            $InstitutionClassSubjects->aliasField('institution_class_id =') => $entity->institution_class_id,
            $InstitutionClassSubjects->aliasField('institution_subject_id =') => $entity->id, //POCOR-8999
            ];

        $staffResult = $InstitutionSubjects
                ->find()
                ->select([
                    'staff_id' => 'InstitutionSubjectStaff.staff_id',
                    'Users.openemis_no',
                    'Users.first_name',
                    'Users.last_name'
                ])
                ->leftJoin([$InstitutionClassSubjects->getAlias() => $InstitutionClassSubjects->getTable()], [
                    $this->aliasField('id =') . $InstitutionClassSubjects->aliasField('institution_subject_id')
                ])
                ->leftJoin([$InstitutionClasses->getAlias() => $InstitutionClasses->getTable()], [
                    $InstitutionClassSubjects->aliasField('institution_class_id =') . $InstitutionClasses->aliasField('id')
                ])
                ->leftJoin([$InstitutionSubjectStaff->getAlias() => $InstitutionSubjectStaff->getTable()], [
                    $InstitutionSubjectStaff->aliasField('institution_subject_id =') . $InstitutionClassSubjects->aliasField('institution_subject_id')
                ])
                ->leftJoin([$Staff->getAlias() => $Staff->getTable()], [
                    $Staff->aliasField('id =') . $InstitutionSubjectStaff->aliasField('staff_id')
                ])
                ->where($conditions)
                ->disableHydration()
                ->toArray()
                ;
        $staffName = [];
        foreach($staffResult as $result){
            if(!empty($result['Users']['openemis_no'])){
                $staffName[] = $result['Users']['openemis_no'].' - '.$result['Users']['first_name'].' '.$result['Users']['last_name'];
            }
        }

        return implode(',', $staffName);
    }

    public function onExcelUpdateFields(EventInterface $event, ArrayObject $settings, $fields)
    {
        foreach ($fields as $key => $value) {
            if ($value['field'] == 'education_subject_id') {
                $fields[$key] = array('key' => 'InstitutionClasses.name',
                    'field' => 'class_name',
                    'type' => 'string',
                    'label' => __('Institution Class'));
            }
        }

        $cloneFields = $fields->getArrayCopy();
        $newFields = [];

        foreach ($cloneFields as $key => $value) {

            if (in_array($value['field'], ['academic_period_id'])) {
                    unset($cloneFields[$key]);
                    break;
            }

            if ($value['field'] == 'class_name') {
                $newFields[] = [
                    'key' => 'institution_code',
                    'field' => 'institution_code',
                    'type' => 'string',
                    'label' => __('Institution Code')
                ];

                $newFields[] = [
                    'key' => 'institution_name',
                    'field' => 'institution_name',
                    'type' => 'string',
                    'label' => __('Institution Name')
                ];
                /**POCOR-6726 starts - uncommented area column*/
                $AreaLevelTbl = self::getDynamicTableInstance('area_levels');
                $AreaLevelArr = $AreaLevelTbl
                    ->find()
                    ->select(['id','name'])
                    ->order(['id'=>'DESC'])
                    ->limit(2)
                    ->disableHydration()
                    ->toArray();

                $newFields[] = [
                    'key' => '',
                    'field' => 'region_name',
                    'type' => 'string',
                    'label' => __($AreaLevelArr[1]['name'])
                ];

                $newFields[] = [
                    'key' => '',
                    'field' => 'area_name',
                    'type' => 'string',
                    'label' => __($AreaLevelArr[0]['name'])
                ];
                /**POCOR-6726 ends*/
                $newFields[] = [
                    'key' => 'InstitutionClasses.name',
                    'field' => 'class_name',
                    'type' => 'string',
                    'label' => __('Institution Class')
                ];

                $newFields[] = [
                    'key' => '',
                    'field' => 'institution_subject_name',
                    'type' => 'string',
                    'label' => __('Institution Subject Name')
                ];

                $newFields[] = [
                    'key' => '',
                    'field' => 'education_subject_name',
                    'type' => 'string',
                    'label' => __('Education Subject Name')
                ];

                $newFields[] = [
                    'key' => '',
                    'field' => 'education_grade_name',
                    'type' => 'string',
                    'label' => __('Education Grade')
                ];

                $newFields[] = [
                    'key' => 'staff_name',
                    'field' => 'staff_name',
                    'type' => 'string',
                    'label' => __('Subject Teacher')
                ];

                /* POCOR-8999
                $newFields[] = [
                    'key' => 'InstitutionSubjects.no_of_seats',
                    'field' => 'no_of_seats',
                    'type' => 'integer',
                    'label' => __('Number of seats')
                ];*/

                $newFields[] = [
                    'key' => 'x_male_students',
                    'field' => 'x_male_students',
                    'type' => 'integer',
                    'label' => __('Male students')
                ];

                $newFields[] = [
                    'key' => 'x_female_students',
                    'field' => 'x_female_students',
                    'type' => 'integer',
                    'label' => __('Female students')
                ];

                $newFields[] = [
                    'key' => 'x_students',
                    'field' => 'x_students',
                    'type' => 'integer',
                    'label' => __('Total students')
                ];

            }
        }

        $fields->exchangeArray($newFields);
    }

}
