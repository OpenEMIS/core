<?php

namespace Institution\Model\Table;

use App\Model\Traits\UserTrait;
use ArrayObject;
use Cake\Datasource\ResultSetInterface;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\I18n\Time;
use Cake\Event\EventInterface;
use Cake\ORM\Query;
use Cake\ORM\Entity;
use Cake\ORM\TableRegistry;
use App\Model\Table\AppTable;
use Cake\Log\Log;
use Cake\ORM\Locator\TableLocator;
use Cake\Utility\Hash;

class InstitutionSubjectStudentsTable extends AppTable
{
    public function initialize(array $config): void
    {

        parent::initialize($config);

        $this->belongsTo('Users', ['className' => 'API.Students', 'foreignKey' => 'student_id']);
        $this->belongsTo('InstitutionSubjects', ['className' => 'Institution.InstitutionSubjects']);
        $this->belongsTo('InstitutionClasses', ['className' => 'Institution.InstitutionClasses']);
        $this->belongsTo('Institutions', ['className' => 'Institution.Institutions', 'foreignKey' => 'institution_id']);
        $this->belongsTo('AcademicPeriods', ['className' => 'AcademicPeriod.AcademicPeriods']);
        $this->belongsTo('EducationSubjects', ['className' => 'Education.EducationSubjects', 'foreignKey' => 'education_subject_id']);
        $this->belongsTo('EducationGrades', ['className' => 'Education.EducationGrades']);
        $this->belongsTo('StudentStatuses', ['className' => 'Student.StudentStatuses', 'foreignKey' => 'student_status_id']);
        $this->belongsTo('InstitutionClassStudents', ['className' => 'Institution.InstitutionClassStudents']);

        $this->belongsTo('ClassStudents', [
            'className' => 'Institution.InstitutionClassStudents',
            'foreignKey' => [
                'institution_class_id',
                'student_id'
            ],
            'bindingKey' => [
                'institution_class_id',
                'student_id'
            ]
        ]);

        $this->addBehavior('CompositeKey');

        $this->addBehavior('Restful.RestfulAccessControl', [
            'Results' => ['index', 'add'],
            'SubjectStudents' => ['index'],
            'OpenEMIS_Classroom' => ['index']
        ]);
    }

    public function implementedEvents(): array
    {
        $events = parent::implementedEvents();
        $events['Model.Students.afterSave'] = 'studentsAfterSave';
        $events['Model.InstitutionClassStudents.afterSave'] = 'institutionClassStudentsAfterSave';
        $events['Model.InstitutionClassStudents.afterDelete'] = 'institutionClassStudentsAfterDelete';
        $events['Model.AssessmentResults.afterSave'] = 'assessmentResultsAfterSave';
        return $events;
    }

    public function studentsAfterSave(EventInterface $event, $student)
    {
        // saving of new subject students is handled by institutionClassStudentsAfterSave
        if (!$student->isNew()) {
            //POCOR-9977: same rule as the class row - leave the subject rows of the CURRENT
            // enrolment alone when an older enrolment in the same grade and period is saved.
            if (TableRegistry::getTableLocator()->get('Institution.InstitutionClassStudents')->hasOtherCurrentEnrolment($student)) {
                return;
            }
            // to update student status in subject if student status in school has been changed
            $subjectStudents = $this->find()
                ->where([
                    $this->aliasField('institution_id') => $student->institution_id,
                    $this->aliasField('academic_period_id') => $student->academic_period_id,
                    $this->aliasField('student_id') => $student->student_id,
                    $this->aliasField('education_grade_id') => $student->education_grade_id
                ])->toArray();

            if (!empty($subjectStudents)) {
                foreach ($subjectStudents as $subjectStudentToSave) {
                    if ($subjectStudentToSave->student_status_id != $student->student_status_id) {
                        $subjectStudentToSave->student_status_id = $student->student_status_id;
                        $this->save($subjectStudentToSave);
                    }
                }
            }
        }/*POCOR-6542 starts*/ else {
            //update student status in subject when student transferred to another intitution and have graducate status
            $subjectStudent = $this->find()
                ->matching('InstitutionSubjects')
                ->where([
                    'InstitutionSubjects.institution_id' => $student->institution_id,
                    'InstitutionSubjects.academic_period_id' => $student->academic_period_id,
                    $this->aliasField('education_grade_id') => $student->education_grade_id,
                    $this->aliasField('student_id') => $student->student_id,
                ])->first();
            $StudentStatuses = TableRegistry::getTableLocator()->get('Student.StudentStatuses');
            $statuses = $StudentStatuses->findCodeList();

            if (!empty($subjectStudent) && $subjectStudent->student_status_id != $student->student_status_id) {
                if ($subjectStudent->student_status_id == $statuses['GRADUATED']) {
                    $subjectStudent->student_status_id = $statuses['GRADUATED'];
                } else {
                    $subjectStudent->student_status_id = $student->student_status_id;
                }
                $this->save($subjectStudent);
            }
        }
        /*POCOR-6542 ends*/
    }

    public function institutionClassStudentsAfterSave(EventInterface $event, Entity $student)
    {
        if ($student->isNew()) {
            // to automatically add the student into class subjects when the student is added to a class
            $ClassSubjects = TableRegistry::getTableLocator()->get('Institution.InstitutionClassSubjects');
            $studentEducationGradeId = $student->education_grade_id;
            $classId = $student->institution_class_id;

            $classSubjectsData = $ClassSubjects->find()
                ->select([
                    'education_subject_id' => 'InstitutionSubjects.education_subject_id',
                    'education_grade_id' => 'InstitutionSubjects.education_grade_id',
                    'institution_subject_id' => 'InstitutionSubjects.id'
                ])
                ->innerJoinWith('InstitutionSubjects')
                ->where([$ClassSubjects->aliasField('institution_class_id') => $classId])
                ->toArray();

            $subjectStudent = $student->toArray();
            foreach ($classSubjectsData as $classSubject) {
                $isAutoAddSubject = $this->isAutoAddSubject($classSubject);
                $subjectEducationGradeId = $classSubject['education_grade_id'];

                // only add subjects that have auto_allocation flag set as true
                if ($isAutoAddSubject && $subjectEducationGradeId == $studentEducationGradeId) {
                    $subjectStudent['education_subject_id'] = $classSubject['education_subject_id'];
                    $subjectStudent['institution_subject_id'] = $classSubject['institution_subject_id'];
                    $entity = $this->newEntity($subjectStudent);
                    $this->save($entity); // POCOR-9975: afterSave() refreshes the subject's stored counters
                }
            }
        }
    }

    public function institutionClassStudentsAfterDelete(EventInterface $event, Entity $student)
    {   //comment delete code for POCOR-6468 starts
        /*$deleteSubjectStudent = $this->find()
            ->where([
                $this->aliasField('student_id') => $student->student_id,
                $this->aliasField('institution_class_id') => $student->institution_class_id
            ])
            ->toArray();

        // delete one by one so that afterDelete() will be triggered
        foreach ($deleteSubjectStudent as $key => $value) {
            $this->delete($value);
        }*///comment delete code for POCOR-6468 ends
    }

    public function assessmentResultsAfterSave(EventInterface $event, $results)
    {
        // used to update total mark whenever an assessment mark is added or updated
        $studentId = $results->student_id;
        $academicPeriodId = $results->academic_period_id;
        $educationSubjectId = $results->education_subject_id;
        $educationGradeId = $results->education_grade_id;
        $institutionId = $results->institution_id;
        $institutionClassesId = $results->institution_classes_id; //POCOR-6479
        $assessmentPeriodId = $results->assessment_period_id; //POCOR-6479

        $ItemResults = TableRegistry::getTableLocator()->get('Assessment.AssessmentItemResults');
        $totalMark = $ItemResults->getTotalMarks($studentId, $academicPeriodId, $educationSubjectId, $educationGradeId, $institutionClassesId, $assessmentPeriodId, $institutionId);//POCOR-6479

        if (!empty($totalMark)) {
            // update all records of student regardless of institution
            $modifiedUserId = (isset($event->getData()[0]->modified_user_id) && $event->getData()[0]->modified_user_id) ? $event->getData()[0]->modified_user_id : $event->getData()[0]->created_user_id;

            $this->query()
                ->update()
                ->set([
                    // 'total_mark' => $totalMark->calculated_total,//POCOR-6479 comment code
                    'total_mark' => $totalMark,//POCOR-6479
                    'modified_user_id' => $modifiedUserId,
                    'modified' => Time::now()
                ])
                ->where([
                    'student_id' => $studentId,
                    'academic_period_id' => $academicPeriodId,
                    'education_subject_id' => $educationSubjectId,
                    'education_grade_id' => $educationGradeId,
                    'institution_id' => $institutionId,//POCOR-6516
                    //'institution_class_id' => $institutionClassesId,//POCOR-6479 comment this code of POCOR-6468
                ])
                ->execute();
            //update created date in assesment_item_results table  //POCOR-6573 starts
            $ItemResults->updateAll(['created' => Time::now()],
                [
                    'student_id' => $studentId,
                    'academic_period_id' => $academicPeriodId,
                    'education_subject_id' => $educationSubjectId,
                    'education_grade_id' => $educationGradeId,
                    'institution_classes_id' => $institutionClassesId,
                    'assessment_period_id' => $assessmentPeriodId,
                    'institution_id' => $institutionId
                ]); //POCOR-6573 ends
        }
    }

    public function findInstitutionSubjectStudentsTableResults(Query $query, array $options)
    {
        $institutionId = $options['institution_id'];
        $classId = $options['class_id'];
        $assessmentId = $options['assessment_id'];
        $periodId = $options['academic_period_id'];
        $subjectId = $options['subject_id'];
        $gradeId = $options['grade_id'];
        $Users = $this->Users;
        $InstitutionSubjects = $this->InstitutionSubjects;
        $StudentStatuses = $this->StudentStatuses;
        $ItemResults = TableRegistry::getTableLocator()->get('Assessment.AssessmentItemResults');
        $InstitutionClassStudents = TableRegistry::getTableLocator()->get('institution_class_students');//POCOR-6468 starts
        $enrolledStatus = TableRegistry::getTableLocator()->get('Student.StudentStatuses')->getIdByCode('CURRENT');//POCOR-6468 starts

        $query
            ->select([
                $ItemResults->aliasField('id'),
                $ItemResults->aliasField('marks'),
                $ItemResults->aliasField('assessment_grading_option_id'),
                $ItemResults->aliasField('assessment_period_id'),
                $this->aliasField('student_id'),
                $this->aliasField('institution_id'),
                $this->aliasField('academic_period_id'),
                $this->aliasField('education_grade_id'),
                $this->aliasField('education_subject_id'),//POCOR-6479
                $this->aliasField('student_status_id'),
                $this->aliasField('total_mark'),
                $Users->aliasField('id'),
                $Users->aliasField('openemis_no'),
                $Users->aliasField('first_name'),
                $Users->aliasField('middle_name'),
                $Users->aliasField('third_name'),
                $Users->aliasField('last_name'),
                $Users->aliasField('preferred_name'),
                $StudentStatuses->aliasField('code'),
                $StudentStatuses->aliasField('name')
            ])
            ->matching('Users')->formatResults(function (\Cake\Collection\CollectionInterface $results) {
                return $results->map(function ($row) {
                    unset($row['Users']['name_with_id']);
                    unset($row['Users']['name_with_id_role']);
                    unset($row['Users']['default_identity_type']);
                    unset($row['Users']['has_special_needs']);
                    // Remove any other virtual fields you want to exclude
                    return $row;
                });
            })
            ->contain('StudentStatuses')
            ->innerJoin(
                [$InstitutionSubjects->getAlias() => $InstitutionSubjects->getTable()],
                [
                    $InstitutionSubjects->aliasField('id = ') . $this->aliasField('institution_subject_id'),
                    $InstitutionSubjects->aliasField('institution_id') => $institutionId,
                    $InstitutionSubjects->aliasField('academic_period_id') => $periodId,
                    $InstitutionSubjects->aliasField('education_subject_id') => $subjectId
                ]
            )
            ->leftJoin(
                [$ItemResults->getAlias() => $ItemResults->getTable()],
                [
                    $ItemResults->aliasField('student_id = ') . $this->aliasField('student_id'),
                    $ItemResults->aliasField('assessment_id') => $assessmentId,
                    $ItemResults->aliasField('academic_period_id') => $periodId,
                    $ItemResults->aliasField('education_subject_id') => $subjectId,
                    $ItemResults->aliasField('education_grade_id') => $gradeId
                ]
            )
            ->leftJoin(
                [$StudentStatuses->getAlias() => $StudentStatuses->getTable()],
                [
                    $this->aliasField('student_status_id = ') . $StudentStatuses->aliasField('id')
                ]
            )//POCOR-6468 starts
            ->innerJoin(
                [$InstitutionClassStudents->getAlias() => $InstitutionClassStudents->getTable()],
                [
                    $InstitutionClassStudents->aliasField('student_id = ') . $this->aliasField('student_id'),
                    $InstitutionClassStudents->aliasField('institution_class_id =') . $this->aliasField('institution_class_id')
                    //POCOR-6503[START]
                    //$InstitutionClassStudents->aliasField('student_status_id') => $enrolledStatus,
                    //POCOR-6503[END]
                ]
            )//POCOR-6468 ends
            ->where([
                $InstitutionSubjects->aliasField('institution_id') => $institutionId,
                $this->aliasField('education_grade_id') => $gradeId,
                $this->aliasField('institution_class_id') => $classId, //POCOR-6479
                //$StudentStatuses->aliasField('code NOT IN ') => ['TRANSFERRED','WITHDRAWN']//POCOR-6479
            ])
            ->group([
                $this->aliasField('student_id'),
                $ItemResults->aliasField('assessment_period_id')
            ])
            ->order([
                $this->aliasField('student_id')
            ])
            ->formatResults(function ($results) {
                $arrResults = is_array($results) ? $results : $results->toArray();
                foreach ($arrResults as &$result) {
                    $InstitutionStudents = TableRegistry::getTableLocator()->get('institution_students');
                    $StudentStatuses = TableRegistry::getTableLocator()->get('student_statuses');
                    $StudentStatusesData = $InstitutionStudents->find()
                        ->select([
                            $InstitutionStudents->aliasField('student_status_id'),
                            $StudentStatuses->aliasField('code'),
                            $StudentStatuses->aliasField('name')
                        ])
                        ->innerJoin(
                            [$StudentStatuses->getAlias() => $StudentStatuses->getTable()],
                            [
                                $InstitutionStudents->aliasField('student_status_id = ') . $StudentStatuses->aliasField('id')
                            ]
                        )
                        ->order([
                            $InstitutionStudents->aliasField('created') => 'DESC'
                        ])
                        ->where([
                            $InstitutionStudents->aliasField('student_id') => $result['student_id'],
                            $InstitutionStudents->aliasField('institution_id') => $result['institution_id'],
                            $InstitutionStudents->aliasField('academic_period_id') => $result['academic_period_id'],
                            $InstitutionStudents->aliasField('education_grade_id') => $result['education_grade_id'],
                            $InstitutionStudents->aliasField('student_status_id') => $result['student_status_id'],
                        ])
                        ->first();
                    $result['student_status_id'] = $StudentStatusesData->student_status_id;
                    $result['student_status']['name'] = $StudentStatusesData->student_statuses['name'];
                }
                return $arrResults;
            });
        //POCOR-6479 starts
        $query->formatResults(function ($results1) {
            $arrResults1 = is_array($results1) ? $results1 : $results1->toArray();
            foreach ($arrResults1 as &$result) {
                $assessmentItemResults = TableRegistry::getTableLocator()->get('assessment_item_results');
                $assessmentItemResultsData = $assessmentItemResults->find()
                    ->select([
                        $assessmentItemResults->aliasField('marks')
                    ])
                    ->order([
                        $assessmentItemResults->aliasField('modified') => 'DESC',
                        $assessmentItemResults->aliasField('created') => 'DESC'
                    ])
                    ->where([
                        $assessmentItemResults->aliasField('student_id') => $result['student_id'],
                        $assessmentItemResults->aliasField('academic_period_id') => $result['academic_period_id'],
                        $assessmentItemResults->aliasField('education_grade_id') => $result['education_grade_id'],
                        $assessmentItemResults->aliasField('assessment_period_id') => $result['AssessmentItemResults']['assessment_period_id'],
                        $assessmentItemResults->aliasField('education_subject_id') => $result['education_subject_id'],
                    ])
                    ->first();
                $result['AssessmentItemResults']['marks'] = $assessmentItemResultsData->marks;
            }
            return $arrResults1;
        }); //POCOR-6479 ends
        return $query;
    }

    /*
     * $isst = Cake\ORM\TableRegistry::getTableLocator()->get('Institution.InstitutionSubjectStudents');
     * $query = $isst->find('studentResults', ['institution_class_id' => 583, 'education_subject_id' => 60]);
     * $array = $query->toArray();
     */
    /**
     * @param Query $query
     * @param array $options
     * @return array|Query
     */
    public function findStudentResults(Query $query, array $options)
    {
        //POCOR-7419-KH
        $institution_id = self::getFromArray($options, 'institution_id');
        $institution_class_id = self::getFromArray($options, 'institution_class_id'); //568
        $assessment_id = self::getFromArray($options, 'assessment_id');
        $academic_period_id = self::getFromArray($options, 'academic_period_id');
        $education_subject_id = self::getFromArray($options, 'education_subject_id'); //60
        $institution_subject_id = self::getFromArray($options, 'institution_subject_id'); //60
        $education_grade_id = self::getFromArray($options, 'education_grade_id');
        $archive = self::getFromArray($options, 'archive');
        if($archive){
            $archive = true;
        }
        //POCOR-9468 -- FIX subject filtering to use institution_subject_id
        // if ($institution_subject_id) {
        //     $education_subject_id = $this->getStrictEdicationSubjectIdForResults($institution_subject_id, $education_subject_id);
        // }
        // if ($education_subject_id) {
        //     $options['education_subject_id'] = $education_subject_id;
        // } else {
        //     $options['education_subject_id'] = -1;
        // }
        //POCOR-9468 -- END FIX
        $where = [
            $this->aliasField('institution_class_id = ') . $institution_class_id,
            $this->aliasField('institution_id = ') . $institution_id,
            $this->aliasField('academic_period_id = ') . $academic_period_id,
        ];

        //POCOR-9468 --- FIX: USE institution_subject_id for filtering ---
        if ($institution_subject_id) {
            $where[] = $this->aliasField('institution_subject_id = ') . $institution_subject_id;
        }

        //POCOR-9468 remove education_subject_id filter completely
        // if ($options['education_subject_id'] > 0) {
        //     $where[] = $this->aliasField('education_subject_id = ') . $education_subject_id;
        // }

        if ($options['education_grade_id'] > 0) {
            $where[] = $this->aliasField('education_grade_id = ') . $education_grade_id;
        }

        if(!$archive){
            $where[$this->StudentStatuses->aliasField('code NOT IN ')] = ['TRANSFERRED', 'WITHDRAWN', 'REPEATED'];
            //POCOR-9953: current academic year only - skip inactive (e.g. merged duplicate) accounts
            if ($this->AcademicPeriods->exists(['id' => $academic_period_id, 'current' => 1])) {
                $where['Users.status IN'] = [1, 2]; //POCOR-9973: Active + Locked
            }
        }
        $query = $this->getBasicAssessmentQuery($query, $where, $assessment_id);
        $query = $this->getBasicAssessmentStatusesQuery($query);
        $query = $this->getBasicAssessmentUsersQuery($query);
        $query = $this->getBasicAssessmentMarksQuery($query, $options, $archive);
        // echo "<pre>";print_r('sfs');die;
        return $query;
    }

    /**
     * common proc to show related field with id in the index table
     * @param $tableName
     * @param $relatedField
     *
     */
    public static function getRelatedRecord($tableName, $relatedField)
    {
        if (!$relatedField) {
            return "";
        }
        $Table = TableRegistry::getTableLocator()->get($tableName);
        try {
            $related = $Table->get($relatedField);
            return $related->toArray();
        } catch (RecordNotFoundException $e) {
            return $relatedField;
        }
        return $relatedField;
    }

    /**
     * common proc to show related field with id in the index table
     * @param $tableName
     * @param $relatedField
     *
     */
    public static function getRelatedName($tableName, $relatedField)
    {
        if (!$relatedField) {
            return "";
        }
        $Table = TableRegistry::getTableLocator()->get($tableName);
        try {
            $related = $Table->get($relatedField);
            return $related->name;
        } catch (RecordNotFoundException $e) {
            return 'RecordNotFoundException';
        }
        return 'Not tried';
    }

    private static function getFromArray($array, $key)
    {
        return isset($array[$key]) ? $array[$key] : null;
    }

    //POCOR-9620
    public function findStudentResultsArchived(Query $query, array $options)
    {
        $institutionId = (int)$options['institution_id'];
        $classId = (int)$options['institution_class_id'];
        $assessmentId = (int)$options['assessment_id'];
        $periodId = (int)$options['academic_period_id'];
        $subjectId = (int)$options['institution_subject_id'];
        $gradeId = (int)$options['education_grade_id'];

        $Users = $this->Users;
        $InstitutionSubjects = $this->InstitutionSubjects;
        $StudentStatuses = $this->StudentStatuses;
        $ItemResults = TableRegistry::getTableLocator()->get('Institution.AssessmentItemResultsArchived');
        $InstitutionClassStudents = TableRegistry::getTableLocator()->get('Institution.InstitutionClassStudents');
        $AssessmentPeriods = TableRegistry::getTableLocator()->get('Assessment.AssessmentPeriods');
        $educationId = $InstitutionSubjects->find()->select(['education_subject_id'])->where(['id' => $subjectId])->first();

        if (empty($educationId)) {
            return $query->where('1 = 0');
        }

        $itemResultsAlias = $ItemResults->getAlias();
        $educationSubjectIdOption = $educationId->get('education_subject_id');

        // Mirror findStudentResults: inner join assessment_periods so each row is one (student, assessment period).
        // Grouping only on archive.assessment_period_id collapses all periods when the archive join fails.
        return $query
            ->select([
                $ItemResults->aliasField('id'),
                $ItemResults->aliasField('academic_period_id'),
                $ItemResults->aliasField('education_grade_id'),
                $ItemResults->aliasField('education_subject_id'),
                $ItemResults->aliasField('assessment_grading_option_id'),
                'assessment_period_id' => $AssessmentPeriods->aliasField('id'),
                $this->aliasField('student_id'),
                $this->aliasField('student_status_id'),
                $this->aliasField('total_mark'),
                'iss_academic_period_id' => $this->aliasField('academic_period_id'),
                'iss_education_grade_id' => $this->aliasField('education_grade_id'),
                'iss_education_subject_id' => $this->aliasField('education_subject_id'),
                'total_weighted_marks' => $this->aliasField('total_mark'),
                'the_student_code' => $Users->aliasField('openemis_no'),
                $Users->aliasField('first_name'),
                $Users->aliasField('middle_name'),
                $Users->aliasField('third_name'),
                $Users->aliasField('last_name'),
                $Users->aliasField('preferred_name'),
                $StudentStatuses->aliasField('code'),
                $StudentStatuses->aliasField('name'),
            ])
            ->matching('Users')
            ->contain('StudentStatuses')
            ->innerJoin(
                [$InstitutionSubjects->getAlias() => $InstitutionSubjects->getTable()],
                [
                    $InstitutionSubjects->aliasField('id') => $subjectId,
                    $InstitutionSubjects->aliasField('institution_id') => $institutionId,
                    $InstitutionSubjects->aliasField('academic_period_id') => $periodId,
                ]
            )
            ->innerJoin(
                [$AssessmentPeriods->getAlias() => $AssessmentPeriods->getTable()],
                [
                    $AssessmentPeriods->aliasField('assessment_id') => $assessmentId,
                ]
            )
            ->leftJoin(
                [$ItemResults->getAlias() => $ItemResults->getTable()],
                [
                    $ItemResults->aliasField('student_id = ') . $this->aliasField('student_id'),
                    $ItemResults->aliasField('assessment_id') => $assessmentId,
                    $ItemResults->aliasField('academic_period_id') => $periodId,
                    $ItemResults->aliasField('education_subject_id') => $educationSubjectIdOption,
                    $ItemResults->aliasField('education_grade_id') => $gradeId,
                    $ItemResults->aliasField('assessment_period_id = ') . $AssessmentPeriods->aliasField('id'),
                ]
            )
            ->leftJoin(
                [$StudentStatuses->getAlias() => $StudentStatuses->getTable()],
                [
                    $this->aliasField('student_status_id') => $StudentStatuses->aliasField('id'),
                ]
            )
            ->innerJoin(
                [$InstitutionClassStudents->getAlias() => $InstitutionClassStudents->getTable()],
                [
                    $InstitutionClassStudents->aliasField('student_id = ') . $this->aliasField('student_id'),
                ]
            )
            ->where([
                $this->aliasField('institution_subject_id') => $subjectId,
                $this->aliasField('institution_class_id') => $classId,
                $this->aliasField('academic_period_id') => $periodId,
                $InstitutionSubjects->aliasField('institution_id') => $institutionId,
                $InstitutionClassStudents->aliasField('institution_class_id') => $classId,
                $InstitutionClassStudents->aliasField('institution_id') => $institutionId,
                $InstitutionClassStudents->aliasField('academic_period_id') => $periodId,
                $StudentStatuses->aliasField('code NOT IN ') => ['TRANSFERRED', 'WITHDRAWN', 'REPEATED'],
            ])
            ->group([
                $this->aliasField('student_id'),
                $AssessmentPeriods->aliasField('id'),
            ])
            ->order([
                $this->aliasField('student_id'),
                $AssessmentPeriods->aliasField('id'),
            ])
            ->formatResults(function ($results) use (
                $ItemResults,
                $itemResultsAlias,
                $periodId,
                $gradeId,
                $assessmentId,
                $institutionId,
                $educationSubjectIdOption,
                $classId
            ) {
                $readJoinedField = function (array $result, string $field) use ($itemResultsAlias) {
                    if (isset($result[$itemResultsAlias][$field])) {
                        return $result[$itemResultsAlias][$field];
                    }
                    $flatKey = $itemResultsAlias . '__' . $field;
                    if (array_key_exists($flatKey, $result)) {
                        return $result[$flatKey];
                    }

                    return null;
                };

                return $results->map(function ($row) use (
                    $ItemResults,
                    $itemResultsAlias,
                    $readJoinedField,
                    $periodId,
                    $gradeId,
                    $assessmentId,
                    $institutionId,
                    $educationSubjectIdOption,
                    $classId
                ) {
                    $result = $row instanceof Entity ? $row->toArray() : (array)$row;
                    if (isset($result['student_status']['name'])) {
                        $result['student_status']['name'] = __($result['student_status']['name']);
                    }
                    $result['student_status_name'] = Hash::get($result, 'student_status.name', '');
                    $result['the_student_name'] = $this->getUserName($result);
                    if (!isset($result['the_student_code']) && isset($result['openemis_no'])) {
                        $result['the_student_code'] = $result['openemis_no'];
                    }
                    if (!isset($result['total_weighted_marks']) && isset($result['total_mark'])) {
                        $result['total_weighted_marks'] = $result['total_mark'];
                    }

                    // assessment_period_id is selected from Assessment.AssessmentPeriods (one row per period column).
                    $joinedAssessmentPeriodId = Hash::get($result, 'assessment_period_id')
                        ?? $readJoinedField($result, 'assessment_period_id');
                    $joinedGradingOptionId = $readJoinedField($result, 'assessment_grading_option_id');

                    $academicPeriodId = $readJoinedField($result, 'academic_period_id')
                        ?? Hash::get($result, 'iss_academic_period_id')
                        ?? $periodId;
                    $educationGradeId = $readJoinedField($result, 'education_grade_id')
                        ?? Hash::get($result, 'iss_education_grade_id')
                        ?? $gradeId;
                    $educationSubjectId = $readJoinedField($result, 'education_subject_id')
                        ?? Hash::get($result, 'iss_education_subject_id')
                        ?? $educationSubjectIdOption;

                    $result['assessment_period_id'] = $joinedAssessmentPeriodId;
                    $result['assessment_grading_option_id'] = $joinedGradingOptionId;

                    $studentId = Hash::get($result, 'student_id');
                    if ($studentId === null || $academicPeriodId === null || $educationGradeId === null
                        || $educationSubjectId === null || $joinedAssessmentPeriodId === null) {
                        $result['mark'] = null;
                        return $result;
                    }

                    $baseMarksWhere = [
                        $ItemResults->aliasField('student_id') => $studentId,
                        $ItemResults->aliasField('academic_period_id') => $academicPeriodId,
                        $ItemResults->aliasField('education_grade_id') => $educationGradeId,
                        $ItemResults->aliasField('education_subject_id') => $educationSubjectId,
                        $ItemResults->aliasField('assessment_id') => $assessmentId,
                        $ItemResults->aliasField('assessment_period_id') => $joinedAssessmentPeriodId,
                    ];

                    $marksAttempts = [
                        $baseMarksWhere + [
                            $ItemResults->aliasField('institution_id') => $institutionId,
                            $ItemResults->aliasField('institution_classes_id') => $classId,
                        ],
                        $baseMarksWhere + [
                            $ItemResults->aliasField('institution_id') => $institutionId,
                        ],
                        $baseMarksWhere + [
                            $ItemResults->aliasField('institution_classes_id') => $classId,
                        ],
                        $baseMarksWhere,
                    ];

                    $assessmentItemResultsData = null;
                    foreach ($marksAttempts as $marksWhere) {
                        $assessmentItemResultsData = $ItemResults->find()
                            ->select([
                                $ItemResults->aliasField('marks'),
                                $ItemResults->aliasField('assessment_grading_option_id'),
                                $ItemResults->aliasField('assessment_period_id'),
                            ])
                            ->order([
                                $ItemResults->aliasField('created') => 'DESC',
                                $ItemResults->aliasField('modified') => 'DESC',
                            ])
                            ->where($marksWhere)
                            ->first();
                        if ($assessmentItemResultsData !== null) {
                            break;
                        }
                    }

                    $marks = $assessmentItemResultsData ? $assessmentItemResultsData->get('marks') : null;
                    $result['mark'] = $marks;
                    if ($joinedGradingOptionId === null && $assessmentItemResultsData) {
                        $result['assessment_grading_option_id'] = $assessmentItemResultsData->get(
                            'assessment_grading_option_id'
                        );
                    }
                    if (!isset($result[$itemResultsAlias])) {
                        $result[$itemResultsAlias] = [];
                    }
                    $result[$itemResultsAlias]['marks'] = $marks;

                    return $result;
                });
            }); //POCOR-6573 ends
    }
    //POCOR-9620

    public function findAssessmentResults(Query $query, array $options)
    {

        $institutionId = $options['institution_id'];
        $academicPeriodId = $options['academic_period_id'];
        $classId = $options['institution_class_id'];
        $assessmentId = $options['assessment_id'];
        $educationGradeId = $options['education_grade_id'];
        $educationSubjectId = $options['education_subject_id'];
        $assessmentPeriodId = $options['assessment_period_id'];

        $Users = $this->Users;
        $InstitutionSubjects = $this->InstitutionSubjects;
        $ItemResults = TableRegistry::getTableLocator()->get('Assessment.AssessmentItemResults');
        $GradingOptions = TableRegistry::getTableLocator()->get('Assessment.AssessmentGradingOptions');

        $query
            ->select([
                $ItemResults->aliasField('id'),
                $ItemResults->aliasField('marks'),
                $ItemResults->aliasField('assessment_grading_option_id'),
                $ItemResults->aliasField('assessment_period_id'),
                $GradingOptions->aliasField('code'),
                $GradingOptions->aliasField('name')
            ])
            ->matching('Users')
            ->innerJoin(
                [$InstitutionSubjects->getAlias() => $InstitutionSubjects->getTable()],
                [
                    $InstitutionSubjects->aliasField('id = ') . $this->aliasField('institution_subject_id'),
                    $InstitutionSubjects->aliasField('institution_id') => $institutionId,
                    $InstitutionSubjects->aliasField('academic_period_id') => $academicPeriodId,
                    $InstitutionSubjects->aliasField('education_subject_id') => $educationSubjectId
                ]
            )
            ->leftJoin(
                [$ItemResults->getAlias() => $ItemResults->getTable()],
                [
                    $ItemResults->aliasField('student_id = ') . $this->aliasField('student_id'),
                    $ItemResults->aliasField('academic_period_id') => $academicPeriodId,
                    $ItemResults->aliasField('assessment_id') => $assessmentId,
                    $ItemResults->aliasField('education_grade_id') => $educationGradeId,
                    $ItemResults->aliasField('education_subject_id') => $educationSubjectId,
                    $ItemResults->aliasField('assessment_period_id') => $assessmentPeriodId
                ]
            )
            ->leftJoin(
                [$GradingOptions->getAlias() => $GradingOptions->getTable()],
                [
                    $GradingOptions->aliasField('id = ') . $ItemResults->aliasField('assessment_grading_option_id')
                ]
            )
            ->where([
                $this->aliasField('institution_class_id') => $classId
            ])
            ->group([
                $this->aliasField('student_id')
            ])
            ->order([
                $Users->aliasField('first_name'), $Users->aliasField('last_name')
            ])
            ->autoFields(true);

        //POCOR-9953: current academic year only - skip inactive (e.g. merged duplicate) accounts
        if ($this->AcademicPeriods->exists(['id' => $academicPeriodId, 'current' => 1])) {
            $query->where([$Users->aliasField('status') . ' IN' => [1, 2]]); //POCOR-9973: Active + Locked
        }

        return $query;
    }

    public function getMaleCountBySubject($subjectId)
    {
        return $this->getEnrolledCountBySubject($subjectId, 1); // male
    }

    public function getFemaleCountBySubject($subjectId)
    {
        return $this->getEnrolledCountBySubject($subjectId, 2); // female
    }

    /**
     * POCOR-9975: single counting rule for a subject's student totals - the subject
     * equivalent of InstitutionClassStudentsTable::getEnrolledCountByClass() (POCOR-9908).
     *
     * Subject in the CURRENT academic period - aligned with Institutions > Students,
     * Classes and the dashboard (POCOR-9410 / POCOR-9845 / POCOR-9908). A student
     * counts when ALL hold:
     *  - the subject row is CURRENT (Enrolled),
     *  - the user account is Active or Locked (security_users.status IN (1, 2), POCOR-9973),
     *  - the student holds a CURRENT enrolment in institution_students for the
     *    same institution, academic period and grade as the subject row.
     *
     * Subject in a PAST academic period: a student counts when the subject row is
     * CURRENT, PROMOTED, GRADUATED or REPEATED - i.e. was enrolled in that period.
     * Account status is ignored, so a later deactivation never reduces history.
     *
     * Counted DISTINCT by student (a student can sit in a subject through more than
     * one class row). Mirrored in SQL in config/Migrations/*_POCOR9975.php (backfill
     * + trigger); keep the two in sync.
     *
     * @param int $subjectId institution_subjects.id
     * @param int|null $genderId 1 male, 2 female, null for all
     * @param bool|null $isCurrentPeriod whether the subject's academic period is current;
     *   pass it when already known (Subjects index resolves it once per period),
     *   null to look it up fresh (save paths, so a period switch is never missed)
     * @return int
     */
    public function getEnrolledCountBySubject($subjectId, $genderId = null, ?bool $isCurrentPeriod = null)
    {
        if ($isCurrentPeriod === null) {
            $isCurrentPeriod = $this->InstitutionSubjects->find()
                ->innerJoinWith('AcademicPeriods', function ($q) {
                    return $q->where(['AcademicPeriods.current' => 1]);
                })
                ->where([$this->InstitutionSubjects->aliasField('id') => $subjectId])
                ->count() > 0;
        }

        $userConditions = [];
        if ($genderId !== null) {
            $userConditions[$this->Users->aliasField('gender_id')] = $genderId;
        }

        $query = $this->find()
            ->select(['total' => 'COUNT(DISTINCT ' . $this->aliasField('student_id') . ')'])
            ->where([$this->aliasField('institution_subject_id') => $subjectId])
            ->disableHydration();

        if (!$isCurrentPeriod) {
            $row = $query
                ->innerJoinWith('Users', function ($q) use ($userConditions) {
                    return $q->where($userConditions);
                })
                ->innerJoinWith('StudentStatuses', function ($q) {
                    return $q->where(['StudentStatuses.code IN' => ['CURRENT', 'PROMOTED', 'GRADUATED', 'REPEATED']]);
                })
                ->first();

            return $row ? (int)$row['total'] : 0;
        }

        $InstitutionStudents = TableRegistry::getTableLocator()->get('Institution.InstitutionStudents');
        $currentEnrolment = $InstitutionStudents->find()
            ->select(['id' => $InstitutionStudents->aliasField('id')])
            ->innerJoin(['EnrolmentStatuses' => 'student_statuses'], [
                'EnrolmentStatuses.id = ' . $InstitutionStudents->aliasField('student_status_id'),
                'EnrolmentStatuses.code' => 'CURRENT'
            ])
            ->where([
                $InstitutionStudents->aliasField('student_id') . ' = ' . $this->aliasField('student_id'),
                $InstitutionStudents->aliasField('institution_id') . ' = ' . $this->aliasField('institution_id'),
                $InstitutionStudents->aliasField('academic_period_id') . ' = ' . $this->aliasField('academic_period_id'),
                $InstitutionStudents->aliasField('education_grade_id') . ' = ' . $this->aliasField('education_grade_id'),
            ]);

        $userConditions[$this->Users->aliasField('status') . ' IN'] = [1, 2]; //POCOR-9973: Active + Locked

        $row = $query
            ->innerJoinWith('Users', function ($q) use ($userConditions) {
                return $q->where($userConditions);
            })
            ->innerJoinWith('StudentStatuses', function ($q) {
                return $q->where(['StudentStatuses.code' => 'CURRENT']);
            })
            ->where(function ($exp) use ($currentEnrolment) {
                return $exp->exists($currentEnrolment);
            })
            ->first();

        return $row ? (int)$row['total'] : 0;
    }

    public function afterSave(EventInterface $event, Entity $entity, ArrayObject $options)
    {

        if ($entity->isNew() || $entity->isDirty('student_status_id')) { // POCOR-9975: getDirty() takes no field in CakePHP 5
            $id = $entity->institution_subject_id;
            $countMale = $this->getMaleCountBySubject($id);
            $countFemale = $this->getFemaleCountBySubject($id);

            // POCOR-9975: keep the stored counters (Excel export, report cards) in step with
            // status changes such as promotion / graduation / withdrawal.
            $this->InstitutionSubjects->updateAll(['total_male_students' => $countMale, 'total_female_students' => $countFemale], ['id' => $id]);
        }
    }

    public function afterDelete(EventInterface $event, Entity $entity, ArrayObject $options)
    {
        $res = $this->InstitutionSubjects->find()->select(['InstitutionSubjects.id'])->join([
            'institution_subject_students' => [
                'table' => 'institution_subject_students',
                'type' => 'LEFT',
                'conditions' => 'institution_subject_students.institution_subject_id = InstitutionSubjects.id'
            ]])->where(['institution_subject_students.academic_period_id' => $entity->academic_period_id, 'institution_subject_students.education_grade_id' => $entity->education_grade_id, 'institution_subject_students.education_subject_id' => $entity->education_subject_id, 'institution_subject_students.institution_class_id' => $entity->institution_class_id])
            ->group('institution_subject_students.institution_subject_id')
            ->first();
        if(empty($res)){
            return;
        }
        $oldCount = $this->InstitutionSubjects->find()->select(['total_male_students', 'total_female_students'])
            ->where(['id' => $res['id']])
            ->first();
        $id = $entity->institution_subject_id;
        $prevCount = $this->InstitutionSubjects->find()->select(['total_male_students', 'total_female_students'])->where(['id' => $id])->first();
        $id = $entity->institution_subject_id;
        $countMale = $this->getMaleCountBySubject($id);
        $countFemale = $this->getFemaleCountBySubject($id);
        $totalMale = $oldCount['total_male_students'] + $prevCount['total_male_students'] - $countMale;
        $totalFemale = $oldCount['total_female_students'] + $prevCount['total_female_students'] - $countFemale;

        $this->InstitutionSubjects->updateAll(['total_male_students' => $countMale, 'total_female_students' => $countFemale], ['id' => $id]);

        //$this->InstitutionSubjects->updateAll(['total_male_students' => $totalMale, 'total_female_students' => $totalFemale], ['id' => $res['id']]);//POCOR-6583 commented unnecessary line
        // Disabled this logic because results should never be deleted when removing students from subjects

        //PHPOE-2338 - implement afterDelete to delete records in AssessmentItemResultsTable
        // find related classes and grades
        // $InstitutionSubjects = TableRegistry::getTableLocator()->get('Institution.InstitutionSubjects');
        // $institutionClassData = $InstitutionSubjects->find()
        //     ->contain('Classes.ClassGrades')
        //     ->where([$InstitutionSubjects->aliasField($InstitutionSubjects->primaryKey()) => $entity->institution_subject_id])
        //     ->first()
        //     ;
        // $gradeArray = [];
        // if (!empty($institutionClassData->institution_classes)) {
        //     foreach ($institutionClassData->institution_classes as $skey => $svalue) {
        //         if (!empty($svalue->institution_class_grades)) {
        //             foreach ($svalue->institution_class_grades as $gkey => $gvalue) {
        //                 $gradeArray[] = $gvalue->education_grade_id;
        //             }
        //         }
        //     }
        // }
        // $gradeArray = array_unique($gradeArray);

        // $AssessmentItemResults = TableRegistry::getTableLocator()->get('Assessment.AssessmentItemResults');
        // conditions: 'assessment_item_results' removing from student_id, institution_id, academic_period_id, assessment_item_id->education_subject_id;
        // $deleteAssessmentItemResults = $AssessmentItemResults->find()
        //     ->where([
        //         $AssessmentItemResults->aliasField('student_id') => $entity->student_id,
        //         $AssessmentItemResults->aliasField('institution_id') => $institutionClassData->institution_id,
        //         $AssessmentItemResults->aliasField('academic_period_id') => $institutionClassData->academic_period_id,
        //         $AssessmentItemResults->aliasField('education_subject_id') => $institutionClassData->education_subject_id,
        //         $AssessmentItemResults->aliasField('education_grade_id') => $entity->education_grade_id
        //     ])
        //     ;

        // foreach ($deleteAssessmentItemResults as $key => $value) {
        // $AssessmentItemResults->delete($value);
        // }
    }

    public function getEnrolledStudentBySubject($period, $class, $subject)
    {
        $StudentStatuses = TableRegistry::getTableLocator()->get('Student.StudentStatuses');
        $enrolled = $StudentStatuses->getIdByCode('CURRENT');

        $Users = $this->Users;

        $students = $this
            ->find()
            ->matching('Users')
            ->matching('ClassStudents', function ($q) use ($enrolled) {
                return $q->where([
                    'ClassStudents.student_status_id' => $enrolled
                ]);
            })
            ->where([
                $this->aliasField('academic_period_id') => $period,
                $this->aliasField('institution_class_id') => $class,
                $this->aliasField('education_subject_id') => $subject
            ])
            ->select([
                $this->aliasField('student_id'),
                $Users->aliasField('openemis_no'),
                $Users->aliasField('first_name'),
                $Users->aliasField('middle_name'),
                $Users->aliasField('third_name'),
                $Users->aliasField('last_name'),
                $Users->aliasField('preferred_name')
            ])
            ->toArray();

        $studentList = [];
        foreach ($students as $key => $value) {
            $studentList[$value->student_id] = $value->_matchingData['Users']['name_with_id'];
        }

        return $studentList;
    }

    // POCOR-7362 starts
    public function getEnrolledStudent($period, $subject, $educationGradeId)
    {
        $StudentStatuses = TableRegistry::getTableLocator()->get('Student.StudentStatuses');
        $enrolled = $StudentStatuses->getIdByCode('CURRENT');

        $Users = $this->Users;

        $students = $this
            ->find()
            ->matching('Users')
            ->matching('ClassStudents', function ($q) use ($enrolled) {
                return $q->where([
                    'ClassStudents.student_status_id' => $enrolled
                ]);
            })
            ->where([
                $this->aliasField('academic_period_id') => $period,
                $this->aliasField('education_subject_id') => $subject,
                $this->aliasField('education_grade_id') => $educationGradeId
            ])
            ->select([
                $this->aliasField('student_id'),
                $Users->aliasField('openemis_no'),
                $Users->aliasField('first_name'),
                $Users->aliasField('middle_name'),
                $Users->aliasField('third_name'),
                $Users->aliasField('last_name'),
            ])
            ->toArray();

        $studentList = [];
        foreach ($students as $key => $value) {
            $studentList[$value->student_id] = $value->_matchingData['Users']['name_with_id'];
        }

        return $studentList;
    }
    // POCOR-7362 ends

    public function getStudentClassGradeDetails($period, $institution, $student, $subject) //function return class and grade of student.
    {
        return $this
            ->find()
            ->innerJoin(
                ['InstitutionClassGrades' => 'institution_class_grades'],
                [
                    'InstitutionClassGrades.institution_class_id = ' . $this->aliasField('institution_class_id'),
                ]
            )
            ->where([
                $this->aliasField('student_id') => $student,
                $this->aliasField('institution_id') => $institution,
                $this->aliasField('academic_period_id') => $period,
                $this->aliasField('education_subject_id') => $subject
            ])
            ->select([
                $this->aliasField('institution_class_id'),
                'education_grade_id' => 'InstitutionClassGrades.education_grade_id'
            ])
            ->toArray();
    }

    private function isAutoAddSubject($subject)
    {
        $EducationGradesSubjects = TableRegistry::getTableLocator()->get('Education.EducationGradesSubjects');
        $educationGradeId = $subject['education_grade_id'];
        $educationSubjectId = $subject['education_subject_id'];

        $educationGradesSubjectsData = $EducationGradesSubjects->find()
            ->where([
                $EducationGradesSubjects->aliasField('education_grade_id') => $educationGradeId,
                $EducationGradesSubjects->aliasField('education_subject_id') => $educationSubjectId
            ])
            ->first();
        $autoAddSubject = $educationGradesSubjectsData['auto_allocation'];

        return $autoAddSubject;
    }

    /**
     * @param $institution_subject_id
     * @param $education_subject_id
     * @return mixed
     */
    private function getStrictEdicationSubjectIdForResults($institution_subject_id, $education_subject_id)
    {
        if ($institution_subject_id) {
            if (!$education_subject_id) {
                $tableName = 'Institution.InstitutionSubjects';
                $institution_subject = self::getRelatedRecord($tableName, $institution_subject_id);
                $education_subject_id = $institution_subject['education_subject_id'];
            }
        }
        return $education_subject_id;
    }

    /**
     * @param Query $query
     * @param array $where
     * @param $assessment_id
     * @return Query
     */

    private function getBasicAssessmentQuery(Query $query, array $where, $assessment_id)
    {
        $AssessmentPeriods = TableRegistry::getTableLocator()->get('Assessment.AssessmentPeriods');

        return $query
            ->select([
                $this->aliasField('total_mark'),
                $this->aliasField('academic_period_id'),
                $this->aliasField('education_grade_id'),
                $this->aliasField('education_subject_id'),
                'assessment_id' => $AssessmentPeriods->aliasField('assessment_id'),
                'assessment_period_id' => $AssessmentPeriods->aliasField('id'),
            ])
            ->contain('StudentStatuses')
            ->where($where)
            ->group([
                $this->aliasField('student_id'),
                $AssessmentPeriods->aliasField('id'),
                $this->aliasField('education_subject_id'),
            ])
            ->innerJoin(
                [$AssessmentPeriods->getAlias() => $AssessmentPeriods->getTable()],
                [
                    $AssessmentPeriods->aliasField('assessment_id = ') . $assessment_id,
                ]
            );
    }

    /**
     * @param Query $query
     * @return array|Query
     */
    private function getBasicAssessmentStatusesQuery(Query $query)
    {
        $query =$query->contain('StudentStatuses')
            ->select([
                $this->aliasField('student_status_id'),
                'the_student_status' => $this->StudentStatuses->aliasField('name'),
                'student_status_code' => $this->StudentStatuses->aliasField('code'),
            ])
            ->formatResults(function (ResultSetInterface $results) {
                return $results->map(function ($row) {
                    $row['student_status_name'] = __($row->the_student_status);
                    return $row;
                });
            });
        return $query;
    }
    /**
     * @param Query $query
     * @return array|Query
     */
    private function getBasicAssessmentUsersQuery(Query $query)
    {
        $Users = TableRegistry::getTableLocator()->get('User.Users');
        $query =$query->contain('Users')
            ->select([
                $this->aliasField('student_id'),
                'first_name' => $Users->aliasField('first_name'),
                'middle_name' => $Users->aliasField('middle_name'),
                'third_name' => $Users->aliasField('third_name'),
                'last_name' => $Users->aliasField('last_name'),
                'preferred_name' => $Users->aliasField('preferred_name'),
                'the_student_code' => $Users->aliasField('openemis_no'),
            ])->formatResults(function ($results) {
                return $results->map(function ($row) {
                    $row['the_student_name'] = $this->getUserName($row);
                    //$row['the_student_name'] = 'Only for testing';
                    return $row;
                });
            });
        return $query;
    }

    /**
     * @param Query $query
     * @param $archive
     * @return array|Query
     */
    private function getBasicAssessmentMarksQuery(Query $query, $options, $archive)
    {
        $Results = TableRegistry::getTableLocator()->get('Assessment.AssessmentItemResults');
        try {
            $marksPerStudent = $Results::getClassAssessmentItemResults($options, $archive);
        } catch (\Exception $exception) {
            Log::debug('getClassAssessmentItemResults error');
        }
        $exemptPerStudent = $Results::getClassExemptions($options);
        $query = $query->formatResults(function ($results) use ($marksPerStudent, $exemptPerStudent) {
            return $results->map(function ($row) use ($marksPerStudent, $exemptPerStudent) {

                $education_subject_id = $row->education_subject_id;
                $student_id = $row->student_id;
                $assessment_period_id = $row->assessment_period_id;
                $exempt = isset($exemptPerStudent[$student_id][$education_subject_id][$assessment_period_id])
                    ? $exemptPerStudent[$student_id][$education_subject_id][$assessment_period_id]
                    : null;

                // If exempt, set 'EXEMPT' flag, otherwise fetch the mark
                if ($exempt) {
                    $row['mark'] = $exempt;
                    $row['mark_id'] = null;
                    $row['assessment_grading_option_id'] = null;
                } else {
                    $mark = isset($marksPerStudent[$student_id][$education_subject_id][$assessment_period_id][0])
                        ? $marksPerStudent[$student_id][$education_subject_id][$assessment_period_id][0]
                        : null;

                    $row['mark_id'] = $mark ? self::getFromArray($mark, 'id') : null;
                    $row['mark'] = $mark ? self::getFromArray($mark, 'marks') : null;

                    $row['assessment_grading_option_id'] = $mark ? self::getFromArray($mark, 'assessment_grading_option_id') : null;
                    // POCOR-9759: the weight frozen when this mark was saved - null when
                    // there's no saved mark yet, so the results grid falls back to the
                    // live period weight as a preview until something is actually entered.
                    $row['applied_weight'] = $mark ? self::getFromArray($mark, 'applied_weight') : null;
                }
                $row['assessment_period_id'] = $assessment_period_id;
                $row['marks'] = $row['mark'];
                return $row;
            });
        });
//        Log::debug($query->sql());
        return $query;
    }

    protected function getUserName($row) {
        $name = '';
        $separator = ' ';
        //$keys = $this->getNameKeys();
        /*foreach($keys as $k=>$v){
            if(isset($row->{$k})&&$v){
                if($k!='last_name'){
                    if($k=='preferred_name'){
                        $name .= $separator . '('. $row->{$k} .')';
                    } else {
                        if (!empty($row->{$k})) {
                            $name .= $row->{$k} . $separator;
                        }
                    }
                } else {
                    $name .= $row->{$k};
                }
            }
        }*/
        $keys = ['first_name', 'middle_name', 'third_name', 'last_name', 'preferred_name'];
        foreach ($keys as $key) {
            if (!empty($row[$key])) {
                if ($key == 'preferred_name') {
                    $name .= $separator . '(' . $row[$key] . ')';
                } else {
                    $name .= $row[$key] . $separator;
                }
            }
        }

        return trim(sprintf('%s', $name));
    }

}
