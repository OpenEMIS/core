<?php
namespace Institution\Model\Table;

use ArrayObject;
use Cake\Event\EventInterface;
use Cake\ORM\Query;
use Cake\ORM\TableRegistry;
use Cake\Network\Request;
use Cake\Validation\Validator;
use App\Model\Table\AppTable;
use Cake\ORM\Entity;
use Cake\I18n\Time;
use App\Model\Table\ControllerActionTable;

class InstitutionClassSubjectsTable extends ControllerActionTable
{
    // POCOR-9946: Student Attendance, Attendance By: Subject - the "All" option of the Class
    // filter (students of the selected institution subject, whatever their class).
    const ALL_CLASSES = 'all';

    public static function isAllClasses($institutionClassId): bool
    {
        return $institutionClassId === self::ALL_CLASSES;
    }

    /**
     * POCOR-9946: classes linked to an institution subject, i.e. the classes whose students
     * are listed when the Student Attendance Class filter is "All".
     */
    public function getClassIdsBySubject($institutionSubjectId): array
    {
        if (empty($institutionSubjectId)) {
            return [];
        }
        return $this->find()
            ->select([$this->aliasField('institution_class_id')])
            ->where([$this->aliasField('institution_subject_id') => $institutionSubjectId])
            ->distinct([$this->aliasField('institution_class_id')])
            ->enableHydration(false)
            ->all()
            ->extract('institution_class_id')
            ->map(function ($id) {
                return (int)$id;
            })
            ->toList();
    }

    /**
     * POCOR-9946: with Class "All" the Subject list shows each subject name once, and the
     * option's id is one of the institution subjects with that name. This returns every
     * institution subject of the same grade, institution and academic period with that name
     * that the user can access, with its class:
     * [['institution_subject_id' => .., 'institution_class_id' => ..], ...]
     */
    public function getAllClassesSubjectGroup($institutionSubjectId, $user): array
    {
        if (empty($institutionSubjectId) || empty($user)) {
            return [];
        }
        $InstitutionSubjects = TableRegistry::getTableLocator()->get('Institution.InstitutionSubjects');
        $subject = $InstitutionSubjects->find()
            ->select(['name', 'institution_id', 'academic_period_id', 'education_grade_id'])
            ->where([$InstitutionSubjects->aliasField('id') => (int)$institutionSubjectId])
            ->enableHydration(false)
            ->first();
        if (empty($subject)) {
            return [];
        }

        $query = $this->find()
            ->select([
                'institution_subject_id' => $this->aliasField('institution_subject_id'),
                'institution_class_id' => $this->aliasField('institution_class_id'),
            ])
            ->innerJoin(
                [$InstitutionSubjects->getAlias() => $InstitutionSubjects->getTable()],
                [$InstitutionSubjects->aliasField('id = ') . $this->aliasField('institution_subject_id')]
            )
            ->where([
                $InstitutionSubjects->aliasField('name') => $subject['name'],
                $InstitutionSubjects->aliasField('institution_id') => $subject['institution_id'],
                $InstitutionSubjects->aliasField('academic_period_id') => $subject['academic_period_id'],
                $InstitutionSubjects->aliasField('education_grade_id') => $subject['education_grade_id'],
            ])
            ->distinct([$this->aliasField('institution_subject_id'), $this->aliasField('institution_class_id')])
            ->enableHydration(false);
        $this->applySubjectAccessConditions($query, $user, $subject['institution_id'], $InstitutionSubjects->aliasField('id'));

        return $query->all()->map(function ($row) {
            return [
                'institution_subject_id' => (int)$row['institution_subject_id'],
                'institution_class_id' => (int)$row['institution_class_id'],
            ];
        })->toList();
    }

    /**
     * POCOR-9946: subjects a user can access (unchanged rules, moved out of
     * findAllSubjectsByClassPerAcademicPeriod so the Class "All" subject group uses them too).
     */
    private function applySubjectAccessConditions(Query $query, $user, $institutionId, $subjectIdField): void
    {
        if (empty($user['super_admin'])) {
            $staffId = $user['id'];
            $allSubjectsPermission = $this->getRolePermissionAccessForAllSubjects($staffId, $institutionId);
            if (!$allSubjectsPermission) {
                // POCOR-7538 points 3.4/3.5: subjects a user can access, regardless of role -
                // subjects they teach, plus every subject of a class they are homeroom/secondary
                // teacher of.
                // POCOR-9881: client confirmed a homeroom teacher should see their class's
                // subjects as a whole, not just their own personally-taught subject - the
                // narrower condition previously here was based on a misread of the
                // requirement; reverted back to 7538's original, correct behaviour.
                $query->where(TableRegistry::getTableLocator()->get('Institution.InstitutionClasses')
                    ->getTeacherSubjectConditions($staffId, $subjectIdField));
            }
        }
    }

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->belongsTo('InstitutionClasses', ['className' => 'Institution.InstitutionClasses']);
        $this->belongsTo('InstitutionSubjects', ['className' => 'Institution.InstitutionSubjects']);
        
        // $this->addBehavior('Restful.RestfulAccessControl', [
        //     'ScheduleTimetable' => ['index']
        // ]);
        $this->addBehavior('Restful.RestfulAccessControl', [
            'Students' => ['index'],
            'Staff' => ['index'],
            'Results' => ['index'],
            'StudentExaminationResults' => ['index'],
            'OpenEMIS_Classroom' => ['index', 'view'],
            'InstitutionStaffAttendances' => ['index', 'view'],
            'StudentAttendances' => ['index', 'view'],
            'ScheduleTimetable' => ['index']
        ]);
    }

    public function afterDelete(EventInterface $event, Entity $entity, ArrayObject $options)
    {
        $subjectEntity = $this->InstitutionSubjects->get($entity->institution_subject_id);
        $this->InstitutionSubjects->delete($subjectEntity);
    }
    
    public function findAllSubjects(Query $query, array $options)
    {       
        $institutionClassId = $options['institution_class_id'];
        $InstitutionSubjects = TableRegistry::getTableLocator()->get('Institution.InstitutionSubjects');
        $query
            ->select([
                 $this->aliasField('id'),
                 'institution_subject_id'=>$InstitutionSubjects->aliasField('id'),
                 'institution_subject_name'=>$InstitutionSubjects->aliasField('name'),
            ])
            ->contain(['InstitutionSubjects'])
            ->where([
                $this->aliasField('institution_class_id') => $institutionClassId
            ])
            ->order([
                $InstitutionSubjects->aliasField('name')=>'DESC'
            ]);
        
        return $query;
    }

    public function findAllSubjectsByClassPerAcademicPeriod(Query $query, array $options)
    {
        $institutionId = $options['institution_id'];       
        $institutionClassId = $options['institution_class_id'];
        $academicPeriodId = $options['academic_period_id'];
        $day_id = (new Time($options['day_id']))->format('w');
        $educationGradeId = $options['education_grade_id'];
        $InstitutionSubjects = TableRegistry::getTableLocator()->get('Institution.InstitutionSubjects');
        $ScheduleTimetables = TableRegistry::getTableLocator()->get('Schedule.ScheduleTimetables');
        // $ScheduleCurriculumLessons = TableRegistry::getTableLocator()->get('Schedule.ScheduleCurriculumLessons');
        // $ScheduleNonCurriculumLessons = TableRegistry::getTableLocator()->get('Schedule.ScheduleNonCurriculumLessons');
        // $ScheduleLessonDetails = TableRegistry::getTableLocator()->get('Schedule.ScheduleLessonDetails');
        $InstitutionSubjectStaff = TableRegistry::getTableLocator()->get('Institution.InstitutionSubjectStaff');
        $InstitutionClassGrades = TableRegistry::getTableLocator()->get('Institution.InstitutionClassGrades');
        $allClasses = self::isAllClasses($institutionClassId); // POCOR-9946
        $scheduleTimetablesData = $allClasses ? [] : $ScheduleTimetables->find()
                                    ->where([
                                        $ScheduleTimetables->aliasField('institution_class_id') => $institutionClassId,
                                        $ScheduleTimetables->aliasField('academic_period_id') => $academicPeriodId
                                    ])
                                    ->toArray();

       /* if (count($scheduleTimetablesData) > 0) {
                    $query
                    ->select([
                        'id' => $InstitutionSubjects->aliasField('id'),
                        'name' => $InstitutionSubjects->aliasField('name')
                    ])                    
                    ->leftJoin(
                        [$ScheduleTimetables->alias() => $ScheduleTimetables->table()],
                        [
                            $ScheduleTimetables->aliasField('institution_class_id = ') . $this->aliasField('institution_class_id')
                        ]
                    )
                    ->innerJoin(
                        [$ScheduleLessonDetails->alias() => $ScheduleLessonDetails->table()],
                        [
                            $ScheduleLessonDetails->aliasField('institution_schedule_timetable_id = ') . $ScheduleTimetables->aliasField('id')
                        ]
                    )
                    ->innerJoin(
                        [$ScheduleCurriculumLessons->alias() => $ScheduleCurriculumLessons->table()],
                        [
                            $ScheduleCurriculumLessons->aliasField('institution_schedule_lesson_detail_id = ') . $ScheduleLessonDetails->aliasField('id')
                        ]
                    )
                    ->innerJoin(
                        [$InstitutionSubjects->alias() => $InstitutionSubjects->table()],
                        [
                            $InstitutionSubjects->aliasField('id = ') . $ScheduleCurriculumLessons->aliasField('institution_subject_id')
                        ]
                    )
                    ->leftJoin(
                        [$ScheduleNonCurriculumLessons->alias() => $ScheduleNonCurriculumLessons->table()],
                        [
                            $ScheduleNonCurriculumLessons->aliasField('institution_schedule_lesson_detail_id = ') . $ScheduleLessonDetails->aliasField('id')
                        ]
                    )
                    ->where([$ScheduleTimetables->aliasField('institution_class_id') => $institutionClassId,
                        // $ScheduleLessonDetails->aliasField('day_of_week') => $day_id
                    ])
                    ->group([
                        $InstitutionSubjects->aliasField('id')
                    ]);
                } else {*/
                    $query
                        ->innerJoin(
                        [$InstitutionSubjects->getAlias() => $InstitutionSubjects->getTable()],
                            [
                                $InstitutionSubjects->aliasField('id = ') . $this->aliasField('institution_subject_id')
                            ]
                        )
                        ->where([
                            $InstitutionSubjects->aliasField('education_grade_id') => $educationGradeId
                        ])
                        ->order([
                            $InstitutionSubjects->aliasField('name')=>'DESC'
                        ]);

                    if ($allClasses) {
                        // POCOR-9946: Class "All" - each subject name once (reporter: "Math" taught in
                        // several classes is one option). The option's id is the lowest id of the
                        // accessible subjects with that name; getAllClassesSubjectGroup() turns it
                        // back into all of them.
                        $query
                            ->select([
                                'id' => $query->func()->min($InstitutionSubjects->aliasField('id')),
                                'name' => $InstitutionSubjects->aliasField('name'),
                            ])
                            ->where([
                                $InstitutionSubjects->aliasField('institution_id') => $institutionId,
                                $InstitutionSubjects->aliasField('academic_period_id') => $academicPeriodId
                            ])
                            ->group([$InstitutionSubjects->aliasField('name')]);
                    } else {
                        $query
                            ->select([
                                'id' => $InstitutionSubjects->aliasField('id'),
                                'name' => $InstitutionSubjects->aliasField('name'),
                            ])
                            ->where([$this->aliasField('institution_class_id') => $institutionClassId]);
                    }

                    $this->applySubjectAccessConditions($query, $options['user'], $institutionId, $InstitutionSubjects->aliasField('id'));

        return $query;
    }

    // POCOR-7538 point 3.7: now the role-level "Access All Subjects" flag instead of
    // the hidden All Subjects security_function.
    public function getRolePermissionAccessForAllSubjects($userId, $institutionId)
    {
        $roles = TableRegistry::getTableLocator()->get('Institution.Institutions')->getInstitutionRoles($userId, $institutionId);
        return TableRegistry::getTableLocator()->get('Security.SecurityRoles')->hasAccessAllSubjects($roles);
    }

    
}
