<?php

namespace Report\Model\Table;

use ArrayObject;
use Cake\ORM\Entity;
use Cake\ORM\Query;
use Cake\Event\EventInterface;
use Cake\Http\ServerRequest;
use Cake\Datasource\ResultSetInterface;
use App\Model\Table\AppTable;
use Cake\ORM\TableRegistry;

class InstitutionStudentsTable extends AppTable
{
    private $_dynamicFieldName = 'custom_field_data';
    public function initialize(array $config): void
    {
        $this->setTable('institution_students');
        parent::initialize($config);

        $this->belongsTo('Users',           ['className' => 'Security.Users', 'foreignKey' => 'student_id']);
        $this->belongsTo('StudentStatuses', ['className' => 'Student.StudentStatuses']);
        $this->belongsTo('EducationGrades', ['className' => 'Education.EducationGrades']);
        $this->belongsTo('Institutions',    ['className' => 'Institution.Institutions', 'foreignKey' => 'institution_id']);
        $this->belongsTo('AcademicPeriods', ['className' => 'AcademicPeriod.AcademicPeriods']);
        $this->addBehavior('Report.ReportList');
        $this->addBehavior('Excel', [
            'excludes' => ['start_year', 'end_year', 'previous_institution_student_id'],
            'pages' => false,
            'autoFields' => false
        ]);
        $this->addBehavior('Report.InstitutionSecurity');
        $this->addBehavior('Report.AreaList'); //POCOR-7794
        $this->statuses = $this->StudentStatuses->findCodeList();
    }

    public function onExcelBeforeStart(EventInterface $event, ArrayObject $settings, ArrayObject $sheets)
    {
        $sheets[] = [
            'name' => $this->getAlias(),
            'table' => $this,
            'query' => $this->find(),
            'orientation' => 'landscape'
        ];
    }

    // Thed-to-do: We should write data patch to delete orphan institution student records instead of auto delete from this report
    // public function onExcelBeforeWrite(EventInterface $event, ArrayObject $settings, $rowProcessed, $percentCount) {
    //     if (empty($settings['entity']->user)) {
    //         $entity = $settings['entity'];
    //         return $this->delete($entity);
    //     }
    // }

    public function onExcelBeforeQuery(EventInterface $event, ArrayObject $settings, Query $query)
    {
        // Setting request data and modifying fetch condition
        $requestData = json_decode($settings['process']['params']);
        $academicPeriodId = $requestData->academic_period_id;
        $educationProgrammeId = $requestData->education_programme_id;
        $statusId = $requestData->status;

        //POCOR-9561 start
        $currentAcademicPeriodId = (int)$academicPeriodId;
        $previousAcademicPeriodId = null;

        if ($currentAcademicPeriodId > 0) {
            $AcademicPeriods = TableRegistry::getTableLocator()->get('AcademicPeriods');

            $prevAcademicPeriod = $AcademicPeriods->find()
                ->select(['id', 'start_year'])
                ->where([
                    'academic_period_level_id' => 1,
                    'visible' => 1,
                    'start_year <' => $AcademicPeriods->find()
                        ->select(['start_year'])
                        ->where(['id' => $currentAcademicPeriodId])
                        ->limit(1)
                ])
                ->order(['start_year' => 'DESC'])
                ->limit(1)
                ->first();

            $previousAcademicPeriodId = $prevAcademicPeriod ? $prevAcademicPeriod->id : null;
        }
        //POCOR-9561 end

        //POCOR-8416[START]
        $StudentStatuses = TableRegistry::getTableLocator()->get('Student.StudentStatuses');
        $statuses = $StudentStatuses->findCodeList();
        //POCOR-8416[END]
        $educationlevelId = $requestData->education_level_id;

        $Class = TableRegistry::getTableLocator()->get('Institution.InstitutionClasses');
        $ClassStudents = TableRegistry::getTableLocator()->get('Institution.InstitutionClassStudents');
        $InstitutionStudentRisks = TableRegistry::getTableLocator()->get('Institution.InstitutionStudentRisks');
        $Risks = TableRegistry::getTableLocator()->get('Institution.Risks');
        $UserIdentities = TableRegistry::getTableLocator()->get('User.UserIdentities');
        $IdentityType = TableRegistry::getTableLocator()->get('FieldOption.IdentityTypes');
        $institution_id = $requestData->institution_id;
        $areaLevelId = $requestData->area_level_id; //POCOR-7794

        $filterInstitutionIds = [];
        if (is_object($institution_id) && isset($institution_id->_ids)) {
            $filterInstitutionIds = array_values(array_filter((array)$institution_id->_ids, function ($id) {
                return $id !== '' && $id !== null && $id !== '0' && $id !== 0;
            }));
        } elseif (is_array($institution_id) && isset($institution_id['_ids'])) {
            $filterInstitutionIds = array_values(array_filter((array)$institution_id['_ids'], function ($id) {
                return $id !== '' && $id !== null && $id !== '0' && $id !== 0;
            }));
        } elseif (!empty($institution_id) && $institution_id != 0 && $institution_id != '0') {
            $filterInstitutionIds = [(int)$institution_id];
        }

        //POCOR-9478 start
        $selectedArea = $requestData->area_education_id;
        if ($selectedArea != -1 && $selectedArea != '') {
            $areaIds = [];
            $allgetArea = $this->getChildren($selectedArea, $areaIds);
            $selectedArea1[]= $selectedArea;
            if(!empty($allgetArea)){
                $allselectedAreas = array_merge($selectedArea1, $allgetArea);
            }else{
                $allselectedAreas = $selectedArea1;
            }

            $query->where(['Institutions.area_id IN' => $allselectedAreas]);
        } //POCOR-9478 end

        $grades = [];
        if ($academicPeriodId != 0) {
            $query->where([$this->aliasField('academic_period_id') => $academicPeriodId]);
        }
        /**POCOR-6919 starts - modified query to fetch result on the basis of selected education programme*/
        if ($educationProgrammeId != 0) {
            $gradesObj = $this->EducationGrades
                ->find()
                ->select(['grade_id' => $this->EducationGrades->aliasField('id')])
                ->where([$this->EducationGrades->aliasField('education_programme_id') => $educationProgrammeId])
                ->toArray();
            if (!empty($gradesObj)) {
                foreach ($gradesObj as $grade) {
                    $grades[] = $grade->grade_id;
                }
            }
            $query->where([$this->aliasField('education_grade_id IN') => $grades]);
        }
        /**POCOR-6919 ends*/

        //POCOR-8416[START]
        if ($statusId != 0) {
            if ($statusId != -1) {
                $query->where([$this->aliasField('student_status_id') => $statusId]);
            } else {
                $query->where([$this->aliasField('student_status_id IN') => [$statuses['GRADUATED'], $statuses['PROMOTED'], $statuses['CURRENT'], $statuses['REPEATED'], $statuses['TRANSFERRED'], $statuses['WITHDRAWN']]]);
            }
        }
        //POCOR-8416[END]
        // POCOR-9845: exclude inactive (status=0) users, matching the Students
        // listing and the dashboard student-count charts.
        $query->where([$this->Users->aliasField('status') . ' IN' => [1, 2]]); //POCOR-9973: Active + Locked
        if (!empty($filterInstitutionIds)) {
            $query->where([$this->aliasField('institution_id') . ' IN' => $filterInstitutionIds]);
        }
        
        /**POCOR-6919 starts - modified query to fetch result on the basis of selected education level*/
        if ($educationlevelId > 0) {
            $gradesArr = $this->EducationGrades
                ->find()
                ->contain(['EducationProgrammes.EducationCycles.EducationLevels'])
                ->select(['grade_id' => $this->EducationGrades->aliasField('id')])
                ->where(['EducationLevels.id' => $educationlevelId])
                ->toArray();
            if (!empty($gradesArr)) {
                foreach ($gradesArr as $grade) {
                    $grades[] = $grade->grade_id;
                }
            }
            $query->where([$this->aliasField('education_grade_id IN') => $grades]);
        }
        /**POCOR-6919 ends*/
        $statusOptions = $this->StudentStatuses
            ->find('list', ['keyField' => 'id', 'valueField' => 'code'])
            ->toArray();

        $query
            ->select([
                $this->aliasField('id'),
                $this->aliasField('student_id'),
                $this->aliasField('student_status_id'),
                $this->aliasField('education_grade_id'),
                $this->aliasField('institution_id'),
                $this->aliasField('academic_period_id'),
                $this->aliasField('start_date'),
                $this->aliasField('end_date'),
                'class_name' => 'InstitutionClasses.name',
                'student_extracurriculars' => 'StudentExtracurriculars.name',
                'total_risk' => $InstitutionStudentRisks->aliasField('total_risk'),
                'identity_type' => $IdentityType->aliasField('name'),
                'identity_number' => $UserIdentities->aliasField('number')
            ])
            ->contain([
                'Users' => [
                    'fields' => [
                        'openemis_no' => 'Users.openemis_no',
                        'Users.id', // this field is needed for Nationalities and NationalitiesLookUp to appear
                        'Users.first_name',
                        'Users.middle_name',
                        'Users.third_name',
                        'Users.last_name',
                        'Users.preferred_name',
                        'date_of_birth' => 'Users.date_of_birth',
                        'username' => 'Users.username',
                        'address' => 'Users.address'
                    ]
                ],
                'Users.Genders' => [
                    'fields' => [
                        'gender_name' => 'Genders.name'
                    ]
                ],
                'Users.MainNationalities' => [
                    'fields' => [
                        'preferred_nationality' => 'MainNationalities.name'
                    ]
                ],
                'Users.Nationalities' => [
                    'fields' => [
                        'Nationalities.security_user_id'
                    ],
                ],
                'Users.Nationalities.NationalitiesLookUp' => [
                    'fields' => [
                        'NationalitiesLookUp.name'
                    ]
                ],
                'Institutions' => [
                    'fields' => [
                        'code' => 'Institutions.code',
                        'Institutions.name'
                    ]
                ],
                'Institutions.Types' => [
                    'fields' => [
                        'institution_type' => 'Types.name'
                    ]
                ],
                'Institutions.Providers' => [
                    'fields' => [
                        'institution_provider' => 'Providers.name',
                    ]
                ],
                'Institutions.Ownerships' => [
                    'fields' => [
                        'institution_ownership' => 'Ownerships.name', //POCOR-7919
                    ]
                ],
                'Institutions.Areas' => [
                    'fields' => [
                        'area_code' => 'Areas.code',
                        'area_name' => 'Areas.name'
                    ]
                ],
                'Institutions.AreaAdministratives' => [
                    'fields' => [
                        'area_administrative_code' => 'AreaAdministratives.code',
                        'area_administrative_name' => 'AreaAdministratives.name'
                    ]
                ], //POCOR-5388 starts
                'Institutions.Localities' => [
                    'fields' => [
                        'locality_name' => 'Localities.name'
                    ]
                ],
                'Institutions.Sectors' => [
                    'fields' => [
                        'sector_name' => 'Sectors.name'
                    ]
                ], //POCOR-5388 ends
                'StudentStatuses' => [
                    'fields' => [
                        'StudentStatuses.name'
                    ]
                ],
                'EducationGrades' => [
                    'fields' => [
                        'EducationGrades.code',
                        'EducationGrades.name'
                    ]
                ],
                'EducationGrades.EducationProgrammes' => [
                    'fields' => [
                        'EducationProgrammes.id'
                    ]
                ],
                'AcademicPeriods' => [
                    'fields' => [
                        'AcademicPeriods.code',
                        'AcademicPeriods.name'
                    ]
                ]
            ])
            ->leftJoin([$ClassStudents->getAlias() => $ClassStudents->getTable()], [
                $ClassStudents->aliasField('student_id = ') . $this->aliasField('student_id'),
                $ClassStudents->aliasField('institution_id = ') . $this->aliasField('institution_id'),
                $ClassStudents->aliasField('education_grade_id = ') . $this->aliasField('education_grade_id'),
                $ClassStudents->aliasField('student_status_id = ') . $this->aliasField('student_status_id'),
                $ClassStudents->aliasField('academic_period_id = ') . $this->aliasField('academic_period_id')
            ])
            ->leftJoin([$Class->getAlias() => $Class->getTable()], [
                $Class->aliasField('id = ') . $ClassStudents->aliasField('institution_class_id')
            ])
            ->leftJoin(['StudentExtracurriculars' => 'student_extracurriculars'], [
                'StudentExtracurriculars.security_user_id = ' . $this->aliasField('student_id')
            ])
            ->leftJoin([$InstitutionStudentRisks->getAlias() => $InstitutionStudentRisks->getTable()], [
                $InstitutionStudentRisks->aliasField('student_id = ') . $this->aliasField('student_id')
            ])
            ->leftJoin([$UserIdentities->getAlias() => $UserIdentities->getTable()], [
                $UserIdentities->aliasField('security_user_id = ') . $this->aliasField('student_id')
            ])
            ->leftJoin([$IdentityType->getAlias() => $IdentityType->getTable()], [
                $IdentityType->aliasField('id = ') . $UserIdentities->aliasField('identity_type_id')
            ])
            ->group([$this->aliasField('student_id'), $this->aliasField('student_status_id')]) // POCOR-8416 Added $this->aliasField('student_status_id') for all status
            ->order([$this->aliasField('education_grade_id')])
            ->formatResults(function (ResultSetInterface $results) use ($statusOptions, $statusId) {
                return $results->map(function ($row) use ($statusOptions, $statusId) {
                    $statusCode = $statusOptions[$statusId];

                    $studentId = $row['student_id'];
                    $institutionId = $row['institution_id'];
                    $educationGradeId = $row['education_grade_id'];
                    $academicPeriodId = $row['academic_period_id'];

                    switch ($statusCode) {
                        case 'TRANSFERRED':
                            $StudentTransfers = TableRegistry::getTableLocator()->get('Institution.InstitutionStudentTransfers');
                            $approvedStatuses = $StudentTransfers->getStudentTransferWorkflowStatuses('APPROVED');

                            $query = $StudentTransfers->find()
                                ->contain(['StudentTransferReasons', 'Institutions.Areas', 'Institutions.AreaAdministratives'])
                                ->where([
                                    $StudentTransfers->aliasField('student_id') => $studentId,
                                    $StudentTransfers->aliasField('previous_institution_id') => $institutionId,
                                    $StudentTransfers->aliasField('previous_education_grade_id') => $educationGradeId,
                                    $StudentTransfers->aliasField('previous_academic_period_id') => $academicPeriodId,
                                    $StudentTransfers->aliasField('status_id IN ') => $approvedStatuses
                                ])
                                ->first();

                            if (!empty($query)) {
                                $row['transfer_institution'] = $query->institution->code_name;
                                $row['transfer_institution_area_name'] = $query->institution->area->name;
                                $row['transfer_institution_area_code'] = $query->institution->area->code;
                                $row['transfer_institution_area_administrative_name'] = $query->institution->area_administrative->name;
                                $row['transfer_institution_area_administrative_code'] = $query->institution->area_administrative->code;
                                $row['transfer_comment'] = $query->comment;
                                $row['transfer_reason'] = $query->student_transfer_reason->name;
                            }
                            break;

                        case 'WITHDRAWN':
                            $StudentWithdraw = TableRegistry::getTableLocator()->get('Institution.StudentWithdraw');
                            $WorkflowModelsTable = TableRegistry::getTableLocator()->get('Workflow.WorkflowModels');
                            $approvedStatuses = $WorkflowModelsTable->getWorkflowStatusSteps('Institution.StudentWithdraw', 'APPROVED');
                            $studentWithdrawEntity = $StudentWithdraw
                                ->find()
                                ->contain(['StudentWithdrawReasons'])
                                ->where([
                                    $StudentWithdraw->aliasField('student_id') => $studentId,
                                    $StudentWithdraw->aliasField('institution_id') => $institutionId,
                                    $StudentWithdraw->aliasField('education_grade_id') => $educationGradeId,
                                    $StudentWithdraw->aliasField('academic_period_id') => $academicPeriodId,
                                    $StudentWithdraw->aliasField('status_id IN') => $approvedStatuses
                                ])
                                ->first();

                            if (!empty($studentWithdrawEntity)) {
                                $row['withdraw_comment'] = $studentWithdrawEntity->comment;
                                $row['withdraw_reason'] = $studentWithdrawEntity->student_withdraw_reason->name;
                            }
                            break;

                        case 'GRADUATED':
                            break;

                        case 'PROMOTED':
                            break;

                        case 'REPEATED':
                            break;

                        default:
                            break;
                    }

                    return $row;
                });
            })
            ->formatResults(function (\Cake\Collection\CollectionInterface $results) use ($previousAcademicPeriodId) {
                return $results->map(function ($row) use ($previousAcademicPeriodId) {

                    $InstitutionStudents = TableRegistry::getTableLocator()->get('InstitutionStudents');

                    $InstitutionStudentsQuery = $InstitutionStudents
                        ->find()
                        ->select([
                            'InstitutionStudents.id',
                            'InstitutionStudents.student_status_id',
                            'InstitutionStudents.previous_institution_student_id'
                        ])
                        ->where([
                            $InstitutionStudents->aliasField('student_id') => $row->student_id,
                        ]);

                    if ($previousAcademicPeriodId !== null) {
                        $InstitutionStudentsQuery->where([
                            $InstitutionStudents->aliasField('academic_period_id') => $previousAcademicPeriodId
                        ]);
                    }

                    $InstitutionStudentsCurrentData = $InstitutionStudentsQuery
                        ->order([
                            $InstitutionStudents->aliasField('student_status_id') => 'DESC'
                        ])
                        ->first();
                        
                    if ($row->student_status->name == "Enrolled") {
                        if (($InstitutionStudentsCurrentData->student_status_id == 8)) {
                            $student_status = "Enrolled (Repeater)";
                        } else {
                            $student_status = $row->student_status->name;
                        }
                    } else {
                        $student_status = $row->student_status->name;
                    }

                    $row['student_status'] = $student_status;
                    return $row;
                });
            });
        $query->formatResults(function (\Cake\Collection\CollectionInterface $results) {
            return $results->map(function ($row) {
                // POCOR-6338 starts

                $Users = TableRegistry::getTableLocator()->get('Security.Users');
                $institutionStudents = TableRegistry::getTableLocator()->get('Institution.InstitutionStudents');
                // POCOR-6129 custome fields code
                $Guardians = TableRegistry::getTableLocator()->get('StudentCustomField.StudentCustomFieldValues');
                $studentCustomFieldOptions = TableRegistry::getTableLocator()->get('StudentCustomField.StudentCustomFieldOptions');
                $studentCustomFields = TableRegistry::getTableLocator()->get('StudentCustomField.StudentCustomFields');
                $guardianData = $Guardians->find()
                    ->select([
                        'id'                             => $Guardians->aliasField('id'),
                        'student_id'                     => $Guardians->aliasField('student_id'),
                        'student_custom_field_id'        => $Guardians->aliasField('student_custom_field_id'),
                        'text_value'                     => $Guardians->aliasField('text_value'),
                        'number_value'                   => $Guardians->aliasField('number_value'),
                        'decimal_value'                  => $Guardians->aliasField('decimal_value'),
                        'textarea_value'                 => $Guardians->aliasField('textarea_value'),
                        'date_value'                     => $Guardians->aliasField('date_value'),
                        'time_value'                     => $Guardians->aliasField('time_value'),
                        'checkbox_value_text'            => 'studentCustomFieldOptions.name',
                        'question_name'                  => 'studentCustomField.name',
                        'field_type'                     => 'studentCustomField.field_type',
                        'field_description'              => 'studentCustomField.description',
                        'question_field_type'            => 'studentCustomField.field_type',
                    ])->leftJoin(
                        ['studentCustomField' => 'student_custom_fields'],
                        [
                            'studentCustomField.id = ' . $Guardians->aliasField('student_custom_field_id')
                        ]
                    )->leftJoin(
                        ['studentCustomFieldOptions' => 'student_custom_field_options'],
                        [
                            'studentCustomFieldOptions.id = ' . $Guardians->aliasField('number_value')
                        ]
                    )
                    ->where([
                        $Guardians->aliasField('student_id') => $row->student_id,
                    ])->toArray();
                $existingCheckboxValue = '';
                foreach ($guardianData as $guadionRow) {
                    $fieldType = $guadionRow->field_type;
                    if ($fieldType == 'TEXT') {
                        $row[$this->_dynamicFieldName . '_' . $guadionRow->student_custom_field_id] = $guadionRow->text_value;
                    } else if ($fieldType == 'CHECKBOX') {
                        $existingCheckboxValue = trim($row[$this->_dynamicFieldName . '_' . $guadionRow->student_custom_field_id], ',') . ',' . $guadionRow->checkbox_value_text;
                        $row[$this->_dynamicFieldName . '_' . $guadionRow->student_custom_field_id] = trim($existingCheckboxValue, ',');
                    } else if ($fieldType == 'NUMBER') {
                        $row[$this->_dynamicFieldName . '_' . $guadionRow->student_custom_field_id] = $guadionRow->number_value;
                    } else if ($fieldType == 'DECIMAL') {
                        $row[$this->_dynamicFieldName . '_' . $guadionRow->student_custom_field_id] = $guadionRow->decimal_value;
                    } else if ($fieldType == 'TEXTAREA') {
                        $row[$this->_dynamicFieldName . '_' . $guadionRow->student_custom_field_id] = $guadionRow->textarea_value;
                    } else if ($fieldType == 'DROPDOWN') {
                        $row[$this->_dynamicFieldName . '_' . $guadionRow->student_custom_field_id] = $guadionRow->checkbox_value_text;
                    } else if ($fieldType == 'DATE') {
                        $row[$this->_dynamicFieldName . '_' . $guadionRow->student_custom_field_id] = date('Y-m-d', strtotime($guadionRow->date_value));
                    } else if ($fieldType == 'TIME') {
                        $row[$this->_dynamicFieldName . '_' . $guadionRow->student_custom_field_id] = date('h:i A', strtotime($guadionRow->time_value));
                    } else if ($fieldType == 'COORDINATES') {
                        $row[$this->_dynamicFieldName . '_' . $guadionRow->student_custom_field_id] = $guadionRow->text_value;
                    } else if ($fieldType == 'NOTE') {
                        $row[$this->_dynamicFieldName . '_' . $guadionRow->student_custom_field_id] = $guadionRow->field_description;
                    }
                }
                // POCOR-6129 custome fields code

                return $row;
            });
        });
    }

    public function onExcelRenderAge(EventInterface $event, Entity $entity, $attr)
    {
        $age = '';
        if ($entity->has('date_of_birth') && !empty($entity->date_of_birth)) {
            $dateOfBirth = $entity->date_of_birth->format('Y-m-d');
            $today = date('Y-m-d');
            $age = date_diff(date_create($dateOfBirth), date_create($today))->y;
        }
        return $age;
    }
    //POCOR-8768 starts
    public function onExcelRenderDateOfBirth(EventInterface $event, Entity $entity, $attr)
    {
        $dateOfBirth = '';
        if ($entity->has('date_of_birth') && !empty($entity->date_of_birth)) {
            $dateOfBirth = $entity->date_of_birth->format('d/m/Y');
        }
        return $dateOfBirth;
    }
    //POCOR-8768 ends
    //POCOR-9302 start
    public function onExcelGetStartDate(EventInterface $event, Entity $entity)
    {

        $startDate = '';
        if ($entity->has('start_date') && !empty($entity->start_date)) {
            $startDate = $entity->start_date->format('Y-m-d');
        }
        return $startDate;
    }
    //POCOR-9302 end
    public function onExcelGetEndDate(EventInterface $event, Entity $entity)
    {

        $endDate = '';
        if ($entity->has('end_date') && !empty($entity->end_date)) {
            $endDate = $entity->end_date->format('Y-m-d');
        }
        return $endDate;
    }

    public function onExcelRenderOpenemisNo(EventInterface $event, Entity $entity, $attr)
    {
        $student_id = $entity->student_id;
        $StudentGuardians = TableRegistry::getTableLocator()->get('Student.StudentGuardians');
        $GuardianRelations = TableRegistry::getTableLocator()->get('Student.GuardianRelations');
        $MotherUser = TableRegistry::getTableLocator()->get('Security.Users');
        $FatherUser = TableRegistry::getTableLocator()->get('Security.Users');
        $GuardianUser = TableRegistry::getTableLocator()->get('Security.Users');
        $StudentGuardiansData = $StudentGuardians
            ->find()
            ->where([
                $StudentGuardians->aliasField('student_id') => $student_id
            ])
            ->toArray();
        foreach ($StudentGuardiansData as $data) {
            $GuardianRelationsData = $GuardianRelations
                ->find()
                ->where([$GuardianRelations->aliasField('id') => $data->guardian_relation_id])
                ->toArray();

            if ($GuardianRelationsData[0]->name == 'Mother') {
                $MotherData = $MotherUser
                    ->find()
                    ->where([$MotherUser->aliasField('id') => $data->guardian_id])
                    ->toArray();
                $entity->MotherData = $MotherData;
            } else if ($GuardianRelationsData[0]->name == 'Father') {
                $FatherData = $FatherUser
                    ->find()
                    ->where([$FatherUser->aliasField('id') => $data->guardian_id])
                    ->toArray();
                $entity->FatherData = $FatherData;
            } else {
                $GuardianData = $GuardianUser
                    ->find()
                    ->where([$GuardianUser->aliasField('id') => $data->guardian_id])
                    ->toArray();
                $entity->GuardianData = $GuardianData;
            }
        }

        return $entity->openemis_no;
    }


    public function onExcelRenderMotherOpenemisNo(EventInterface $event, Entity $entity, $attr)
    {
        $entity->mother_openemis_no = '';
        if (!empty($entity->MotherData[0])) {
            $entity->mother_openemis_no = $entity->MotherData[0]->openemis_no;
        }

        return $entity->mother_openemis_no;
    }

    public function onExcelRenderMotherName(EventInterface $event, Entity $entity, $attr)
    {
        $entity->mother_name = '';
        if (!empty($entity->MotherData[0])) {
            $entity->mother_name = $entity->MotherData[0]->first_name . ' ' . $entity->MotherData[0]->last_name;
        }

        return $entity->mother_name;
    }

    public function onExcelRenderMotherContact(EventInterface $event, Entity $entity, $attr)
    {
        $UserContacts = TableRegistry::getTableLocator()->get('User.Contacts');
        $entity->mother_contact = '';
        if (!empty($entity->MotherData[0])) {
            $motherContactData = $UserContacts
                ->find()
                ->where([
                    $UserContacts->aliasField('security_user_id') => $entity->MotherData[0]->id
                ])
                ->toArray();
            if (!empty($motherContactData[0])) {
                $entity->mother_contact = $motherContactData[0]->value;
            }
        }

        return $entity->mother_contact;
    }

    public function onExcelRenderFatherOpenemisNo(EventInterface $event, Entity $entity, $attr)
    {
        $entity->father_openemis_no = '';
        if (!empty($entity->FatherData[0])) {
            $entity->father_openemis_no = $entity->FatherData[0]->openemis_no;
        }

        return $entity->father_openemis_no;
    }

    public function onExcelRenderFatherName(EventInterface $event, Entity $entity, $attr)
    {
        $entity->father_name = '';
        if (!empty($entity->FatherData[0])) {
            $entity->father_name = $entity->FatherData[0]->first_name . ' ' . $entity->FatherData[0]->last_name;
        }

        return $entity->father_name;
    }

    public function onExcelRenderFatherContact(EventInterface $event, Entity $entity, $attr)
    {
        $UserContacts = TableRegistry::getTableLocator()->get('User.Contacts');
        $entity->father_contact = '';
        if (!empty($entity->FatherData[0])) {
            $fatherContactData = $UserContacts
                ->find()
                ->where([
                    $UserContacts->aliasField('security_user_id') => $entity->FatherData[0]->id
                ])
                ->toArray();
            if (!empty($fatherContactData[0])) {
                $entity->father_contact = $fatherContactData[0]->value;
            }
        }

        return $entity->father_contact;
    }

    public function onExcelRenderGuardianOpenemisNo(EventInterface $event, Entity $entity, $attr)
    {
        $entity->guardian_openemis_no = '';
        if (!empty($entity->GuardianData[0])) {
            $entity->guardian_openemis_no = $entity->GuardianData[0]->openemis_no;
        }

        return $entity->guardian_openemis_no;
    }

    public function onExcelRenderGuardianName(EventInterface $event, Entity $entity, $attr)
    {
        $entity->guardian_name = '';
        if (!empty($entity->GuardianData[0])) {
            $entity->guardian_name = $entity->GuardianData[0]->first_name . ' ' . $entity->GuardianData[0]->last_name;
        }

        return $entity->guardian_name;
    }

    public function onExcelRenderGuardianGender(EventInterface $event, Entity $entity, $attr)
    {
        $Genders = TableRegistry::getTableLocator()->get('User.Genders');
        $entity->guardian_gender = '';
        if (!empty($entity->GuardianData[0])) {
            $gender = $Genders
                ->find()
                ->where([
                    $Genders->aliasField('id') => $entity->GuardianData[0]->gender_id
                ])
                ->toArray();
            $entity->guardian_gender = $gender[0]->name;
        }

        return $entity->guardian_gender;
    }

    public function onExcelRenderGuardianDateOfBirth(EventInterface $event, Entity $entity, $attr)
    {
        $entity->guardian_date_of_birth = '';
        if (!empty($entity->GuardianData[0])) {
            $dateOfBirth = $entity->GuardianData[0]->date_of_birth ?? null;

            $entity->guardian_date_of_birth = !empty($dateOfBirth)
                ? $dateOfBirth->format('F d, Y')
                : null;
        }

        return $entity->guardian_date_of_birth;
    }

    public function onExcelGetAllNationalities(EventInterface $event, Entity $entity)
    {
        $return = [];
        if ($entity->has('user')) {
            if ($entity->user->has('nationalities')) {
                if (!empty($entity->user->nationalities)) {
                    foreach ($entity->user->nationalities as $userNationality) {
                        if ($userNationality->has('nationalities_look_up')) {
                            $return[] = $userNationality->nationalities_look_up->name;
                        }
                    }
                }
            }
        }

        return implode(', ', array_values($return));
    }

    public function onExcelUpdateFields(EventInterface $event, ArrayObject $settings, ArrayObject $fields)
    {

        $requestData = json_decode($settings['process']['params']);
        $statusId = $requestData->status;

        // To update to this code when upgrade server to PHP 5.5 and above
        // unset($fields[array_search('institution_id', array_column($fields, 'field'))]);


        foreach ($fields as $key => $field) {

            if ($field['field'] == 'institution_id') {
                unset($fields[$key]);
                // break;
            }
            //POCOR-9302
            if ($field['field'] == 'start_date' || $field['field'] == 'end_date') {
                $fields[$key]['type'] = 'string';
            }
        }


        $PrimaryField[] = [
            'key' => 'Institutions.code',
            'field' => 'code',
            'type' => 'string',
            'label' => __('Institution Code')
        ];


        if ($statusId == $this->statuses['TRANSFERRED']) {
            $PrimaryField[] = [
                'key' => 'Students.institution_id',
                'field' => 'institution_id',
                'type' => 'integer',
                'label' => __('Institution Transferred From')
            ];
        } else {
            $PrimaryField[] = [
                'key' => 'Students.institution_id',
                'field' => 'institution_id',
                'type' => 'integer',
                'label' => __('Institution Name')
            ];
        }
        //POCOR-7919 :: start
        $PrimaryField[] = [
            'key' => 'Institutions.institution_type_id',
            'field' => 'institution_ownership',
            'type' => 'integer',
            'label' => __('Ownewship'),
        ];
        //POCOR-7919 :: End

        $PrimaryField[] = [
            'key' => 'Institutions.institution_type_id',
            'field' => 'institution_type',
            'type' => 'integer',
            'label' => __('Type'),
        ];
        //POCOR-5388 starts
        $PrimaryField[] = [
            'key' => 'Institutions.sector_name',
            'field' => 'sector_name',
            'type' => 'string',
            'label' => __('Sector')
        ];
        //POCOR-5388 ends
        $PrimaryField[] = [
            'key' => 'Institutions.institution_provider_id',
            'field' => 'institution_provider',
            'type' => 'integer',
            'label' => __('Provider'),
        ];
        //POCOR-5388 starts
        $PrimaryField[] = [
            'key' => 'Institutions.locality_name',
            'field' => 'locality_name',
            'type' => 'string',
            'label' => __('Locality')
        ];
        //POCOR-5388 ends
        if ($statusId == $this->statuses['TRANSFERRED']) {
            $PrimaryField[] = [
                'key' => 'Institutions.area_code',
                'field' => 'area_code',
                'type' => 'string',
                'label' => __('Area Education Code Transferred From')
            ];

            $PrimaryField[] = [
                'key' => 'Institutions.area_name',
                'field' => 'area_name',
                'type' => 'string',
                'label' => __('Area Education Transferred From')
            ];

            $PrimaryField[] = [
                'key' => 'Institutions.area_administrative_code',
                'field' => 'area_administrative_code',
                'type' => 'string',
                'label' => __('Area Administrative Code Transferred From')
            ];

            $PrimaryField[] = [
                'key' => 'Institutions.area_administrative_name',
                'field' => 'area_administrative_name',
                'type' => 'string',
                'label' => __('Area Administrative Transferred From')
            ];
        } else {
            $PrimaryField[] = [
                'key' => 'Institutions.area_code',
                'field' => 'area_code',
                'type' => 'string',
                'label' => __('Area Education Code')
            ];

            $PrimaryField[] = [
                'key' => 'Institutions.area_name',
                'field' => 'area_name',
                'type' => 'string',
                'label' => __('Area Education')
            ];

            $PrimaryField[] = [
                'key' => 'Institutions.area_administrative_code',
                'field' => 'area_administrative_code',
                'type' => 'string',
                'label' => __('Area Administrative Code')
            ];

            $PrimaryField[] = [
                'key' => 'Institutions.area_administrative_name',
                'field' => 'area_administrative_name',
                'type' => 'string',
                'label' => __('Area Administrative')
            ];
        }
        if ($statusId == $this->statuses['CURRENT']) {
            $extraField[] = [
                'key' => 'InstitutionClasses.name',
                'field' => 'class_name',
                'type' => 'string',
                'label' => __('Class Name')
            ];
        }
        $extraField[] = [
            'key' => 'Users.openemis_no',
            'field' => 'openemis_no',
            'type' => 'openemis_no',
            'label' => __('Student OpenEMIS ID'),
            'formatting' => 'string'
        ];

        $extraField[] = [
            'key' => 'InstitutionStudents.student_id',
            'field' => 'student_id',
            'type' => 'integer',
            'label' => __('Student Name'),
            'formatting' => 'string'
        ];

        $extraField[] = [
            // 'key' => 'InstitutionStudents.student_status_id',
            // 'field' => 'student_status_id',
            'key' => '',
            'field' => 'student_status',
            'type' => 'integer',
            'label' => __('Student Status'),
            'formatting' => 'string'
        ];

        $extraField[] = [
            'key' => 'Users.gender_id',
            'field' => 'gender_name',
            'type' => 'string',
            'label' => __('Gender')
        ];

        $extraField[] = [
            'key' => 'Users.date_of_birth',
            'field' => 'date_of_birth',
            'type' => 'date_of_birth',
            'label' => __('Date Of Birth')
        ];

        $extraField[] = [
            'key' => 'Age',
            'field' => 'age',
            'type' => 'age',
            'label' => __('Age')
        ];

        $studentData = array();
        $remove = ['student_status_id', 'student_id'];

        for ($i = 0; $i < count($fields); $i++) {
            if (($fields[$i]['field'] == 'student_status_id') || ($fields[$i]['field'] == 'student_id')) {
                unset($fields[$i]);
            }
        }

        $newFields = array_merge($PrimaryField, $fields->getArrayCopy(), $extraField);

        $enrolledExtraField[] = [
            'key' => 'MainNationalities.name',
            'field' => 'preferred_nationality',
            'type' => 'string',
            'label' => __('Preferred Nationality')
        ];

        $enrolledExtraField[] = [
            'key' => 'NationalitiesLookUp.name',
            'field' => 'all_nationalities',
            'type' => 'string',
            'label' => __('All Nationalities')
        ];

        $newFields = array_merge($newFields, $enrolledExtraField);

        if ($statusId == $this->statuses['WITHDRAWN']) {
            $withdrawExtraField[] = [
                'key' => 'StudentWithdraw.comment',
                'field' => 'withdraw_comment',
                'type' => 'string',
                'label' => __('Withdraw Comment')
            ];

            $withdrawExtraField[] = [
                'key' => 'StudentWithdrawReasons.name',
                'field' => 'withdraw_reason',
                'type' => 'string',
                'label' => __('Withdraw Reason')
            ];

            $outputFields = array_merge($newFields, $withdrawExtraField);
            $fields->exchangeArray($outputFields);
        } else if ($statusId == $this->statuses['TRANSFERRED']) {
            $transferExtraField[] = [
                'key' => 'StudentTransfer.comment',
                'field' => 'transfer_comment',
                'type' => 'string',
                'label' => __('Transfer Comment')
            ];

            $transferExtraField[] = [
                'key' => 'StudentTransfer.name',
                'field' => 'transfer_reason',
                'type' => 'string',
                'label' => __('Transfer Reason')
            ];

            $transferExtraField[] = [
                'key' => 'StudentTransfer.institution_id',
                'field' => 'transfer_institution',
                'type' => 'string',
                'label' => __('Institution Transferred to')
            ];

            $transferExtraField[] = [
                'key' => 'StudentTransfer.institution_area_code',
                'field' => 'transfer_institution_area_code',
                'type' => 'string',
                'label' => __('Area Education Code Transferred to')
            ];

            $transferExtraField[] = [
                'key' => 'StudentTransfer.institution_area_name',
                'field' => 'transfer_institution_area_name',
                'type' => 'string',
                'label' => __('Area Education Transferred to')
            ];

            $transferExtraField[] = [
                'key' => 'StudentTransfer.institution_area_administrative_code',
                'field' => 'transfer_institution_area_administrative_code',
                'type' => 'string',
                'label' => __('Area Administrative Code Transferred to')
            ];

            $transferExtraField[] = [
                'key' => 'StudentTransfer.institution_area_administrative_name',
                'field' => 'transfer_institution_area_administrative_name',
                'type' => 'string',
                'label' => __('Area Administrative Transferred to')
            ];

            $outputFields = array_merge($newFields, $transferExtraField);
            $fields->exchangeArray($outputFields);
        } else {
            $fields->exchangeArray($newFields);
        }

        $DataField[] = [
            'key' => 'IdentityType.name',
            'field' => 'identity_type',
            'type' => 'string',
            'label' => __('Default Identity type')
        ];

        $DataField[] = [
            'key' => 'UserIdentities.number',
            'field' => 'identity_number',
            'type' => 'string',
            'label' => __('Identity Number')
        ];

        $DataField[] = [
            'key' => 'InstitutionStudentRisks.total_risk',
            'field' => 'total_risk',
            'type' => 'string',
            'label' => __('Risk Index')
        ];

        $DataField[] = [
            'key' => 'StudentExtracurriculars.name',
            'field' => 'student_extracurriculars',
            'type' => 'string',
            'label' => __('Extra Activities')
        ];

        $DataField[] = [
            'key' => 'Users.address',
            'field' => 'address',
            'type' => 'string',
            'label' => __('Address')
        ];

        $DataField[] = [
            'key' => '',
            'field' => 'mother_openemis_no',
            'type' => 'mother_openemis_no',
            'label' => __('Mother OpenEMIS ID')
        ];

        $DataField[] = [
            'key' => '',
            'field' => 'mother_name',
            'type' => 'mother_name',
            'label' => __('Mother Name')
        ];

        $DataField[] = [
            'key' => '',
            'field' => 'mother_contact',
            'type' => 'mother_contact',
            'label' => __('Mother Contact')
        ];

        $DataField[] = [
            'key' => '',
            'field' => 'father_openemis_no',
            'type' => 'father_openemis_no',
            'label' => __('Father OpenEMIS ID')
        ];

        $DataField[] = [
            'key' => '',
            'field' => 'father_name',
            'type' => 'father_name',
            'label' => __('Father Name')
        ];

        $DataField[] = [
            'key' => '',
            'field' => 'father_contact',
            'type' => 'father_contact',
            'label' => __('Father Contact')
        ];

        $DataField[] = [
            'key' => '',
            'field' => 'guardian_openemis_no',
            'type' => 'guardian_openemis_no',
            'label' => __('Guardian OpenEMIS ID')
        ];

        $DataField[] = [
            'key' => '',
            'field' => 'guardian_name',
            'type' => 'guardian_name',
            'label' => __('Guardian Name')
        ];

        $DataField[] = [
            'key' => '',
            'field' => 'guardian_gender',
            'type' => 'guardian_gender',
            'label' => __('Guardian Gender')
        ];

        $DataField[] = [
            'key' => '',
            'field' => 'guardian_date_of_birth',
            'type' => 'guardian_date_of_birth',
            'label' => __('Guardian Date of Birth')
        ];

        $InfrastructureCustomFields = TableRegistry::getTableLocator()->get('StudentCustomField.StudentCustomFields');
        $customFieldData = $InfrastructureCustomFields->find()->select([
            'custom_field_id' => $InfrastructureCustomFields->aliasfield('id'),
            'custom_field' => $InfrastructureCustomFields->aliasfield('name')
        ])->group($InfrastructureCustomFields->aliasfield('id'))->toArray();

        if (!empty($customFieldData)) {
            foreach ($customFieldData as $data) {
                $custom_field_id = $data->custom_field_id;
                $custom_field = $data->custom_field;
                $DataField[] = [
                    'key' => '',
                    'field' => $this->_dynamicFieldName . '_' . $custom_field_id,
                    'type' => 'string',
                    'label' => __($custom_field)
                ];
            }
        }
        $fields_new = array_merge($fields->getArrayCopy(), $DataField);
        $fields->exchangeArray($fields_new);
    }

    //POCOR-9478
    public function getChildren($id, $idArray) {
        $Areas = TableRegistry::get('Area.Areas');
        $result = $Areas->find()
                           ->where([
                               $Areas->aliasField('parent_id') => $id
                            ])
                             ->toArray();
       foreach ($result as $key => $value) {
            $idArray[] = $value['id'];
           $idArray = $this->getChildren($value['id'], $idArray);
        }
        return $idArray;
    }
}
