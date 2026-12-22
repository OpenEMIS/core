<?php

namespace Attendance\Model\Table;

use ArrayObject;
use App\Model\Table\AppTable;
use Cake\Event\EventInterface;
use Cake\ORM\Entity;
use Cake\ORM\Query;
use Cake\ORM\TableRegistry;
use Cake\Datasource\ResultSetInterface;
use Cake\Datasource\ConnectionManager; //POCOR-7023
use Cake\Log\Log; //POCOR-9652
use Institution\Model\Table\InstitutionClassSubjectsTable; //POCOR-9946

class StudentAttendanceMarkedRecordsTable extends AppTable
{
    const NOT_VALID = -1;
    const NOT_MARKED = 0;
    const MARKED = 1;
    const PARTIAL_MARKED = 2;
    const DAY_COLUMN_PREFIX = 'day_';

    // POCOR-9955: per-request cache of academic_period_id => editable, so bulk saves
    // (eg import) do not look up the same period once per row
    private array $editablePeriodCache = [];

    /**
     * POCOR-9955: (int) id so a missing value resolves to "not editable" instead of
     * get(null) throwing InvalidPrimaryKeyException
     */
    private function isAcademicPeriodEditable(int $academicPeriodId): bool
    {
        if (!array_key_exists($academicPeriodId, $this->editablePeriodCache)) {
            $this->editablePeriodCache[$academicPeriodId] = (bool)$this->AcademicPeriods->getEditable($academicPeriodId);
        }
        return $this->editablePeriodCache[$academicPeriodId];
    }

    public function initialize(array $config): void
    {
        $this->setTable('student_attendance_marked_records');
        parent::initialize($config);

        $this->belongsTo('Institutions', ['className' => 'Institution.Institutions']);
        $this->belongsTo('AcademicPeriods', ['className' => 'AcademicPeriod.AcademicPeriods']);
        $this->belongsTo('InstitutionClasses', ['className' => 'Institution.InstitutionClasses']);

        $this->addBehavior('Restful.RestfulAccessControl', [
            'StudentAttendances' => ['index', 'add', 'edit']
        ]);
    }

    //POCOR-7023 starts
    public function beforeSave(EventInterface $event, Entity $entity, ArrayObject $options)
    {
        // POCOR-9955: block marking attendance (incl. direct REST add/edit) in a non-editable Academic Period
        if (!$this->isAcademicPeriodEditable((int)$entity->academic_period_id)) {
            $entity->setError('academic_period_id', __('Academic Period is not editable'));
            $event->stopPropagation();
            return false;
        }

        $path_uri = '/restful/v2/Attendance-StudentAttendanceMarkedRecords.json';
        $requestMethod = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : ''; //POCOR-9617
        if (is_int(strpos($_SERVER['REQUEST_URI'], $path_uri)) && in_array($requestMethod, ['POST', 'PUT', 'PATCH'])) { //POCOR-9617: skip on GET (internal saves from findNoScheduledClass)
            $institution_id = $entity['institution_id'];
            $academic_period_id = $entity['academic_period_id'];
            $institution_class_id = $entity['institution_class_id'];
            $education_grade_id = $entity['education_grade_id'];
            $date = date('Y-m-d', strtotime($entity['date']));
            $connection = ConnectionManager::get('default');
            // $statement = $connection->prepare("SELECT
            //                 education_systems.academic_period_id,
            //                 correct_grade.id AS correct_grade_id,
            //                 student_attendance_marked_records.*
            //             FROM
            //                 `student_attendance_marked_records`
            //             INNER JOIN education_grades wrong_grade ON
            //                 wrong_grade.id = student_attendance_marked_records.education_grade_id
            //             INNER JOIN education_grades correct_grade ON
            //                 correct_grade.code = wrong_grade.code
            //             INNER JOIN education_programmes ON correct_grade.education_programme_id = education_programmes.id
            //             INNER JOIN education_cycles ON education_programmes.education_cycle_id = education_cycles.id
            //             INNER JOIN education_levels ON education_cycles.education_level_id = education_levels.id
            //             INNER JOIN education_systems ON education_levels.education_system_id = education_systems.id AND education_systems.academic_period_id = student_attendance_marked_records.academic_period_id
            //             WHERE
            //                 (correct_grade.id != student_attendance_marked_records.education_grade_id) AND student_attendance_marked_records.academic_period_id = ".$academic_period_id." Group by correct_grade_id LIMIT 1");

            //  Start POCOR-7375

            $statement = $connection->prepare("SELECT
                        education_systems.academic_period_id,
                        correct_grade.id AS correct_grade_id,
                        student_attendance_marked_records.*
                    FROM
                        `student_attendance_marked_records`
                    INNER JOIN education_grades wrong_grade ON
                        wrong_grade.id = student_attendance_marked_records.education_grade_id
                    INNER JOIN education_grades correct_grade ON
                        correct_grade.code = wrong_grade.code
                    INNER JOIN education_programmes ON correct_grade.education_programme_id = education_programmes.id
                    INNER JOIN education_cycles ON education_programmes.education_cycle_id = education_cycles.id
                    INNER JOIN education_levels ON education_cycles.education_level_id = education_levels.id
                    INNER JOIN education_systems ON education_levels.education_system_id = education_systems.id AND education_systems.academic_period_id = student_attendance_marked_records.academic_period_id
                    WHERE
                        (correct_grade.id != student_attendance_marked_records.education_grade_id) AND student_attendance_marked_records.academic_period_id = " . $academic_period_id . " AND student_attendance_marked_records.institution_id = " . $institution_id . " AND student_attendance_marked_records.institution_class_id = " . $institution_class_id . " AND student_attendance_marked_records.education_grade_id = " . $education_grade_id . " Group by correct_grade_id");

            //  End POCOR-7375

            $statement->execute();
            $row = $statement->fetchAll(\PDO::FETCH_ASSOC);
            $StudentAttendanceMarkedRecords = TableRegistry::getTableLocator()->get('student_attendance_marked_records');
            $studentMarkTypeStatusGrades = TableRegistry::getTableLocator()->get('student_mark_type_status_grades');
            $studentMarkTypeStatuses = TableRegistry::getTableLocator()->get('student_mark_type_statuses');
            $studentAttendanceMarkTypes = TableRegistry::getTableLocator()->get('student_attendance_mark_types');
            $studentAttendanceTypes = TableRegistry::getTableLocator()->get('student_attendance_types');
            if (!empty($row)) {
                $data = $StudentAttendanceMarkedRecords
                    ->find()
                    ->select([
                        $StudentAttendanceMarkedRecords->aliasField('institution_id'),
                        $StudentAttendanceMarkedRecords->aliasField('academic_period_id'),
                        $StudentAttendanceMarkedRecords->aliasField('institution_class_id'),
                        $StudentAttendanceMarkedRecords->aliasField('education_grade_id'),
                        $StudentAttendanceMarkedRecords->aliasField('date'),
                        $StudentAttendanceMarkedRecords->aliasField('period'),
                        $StudentAttendanceMarkedRecords->aliasField('subject_id'),
                        $studentMarkTypeStatusGrades->aliasField('education_grade_id'),
                        $studentMarkTypeStatuses->aliasField('student_attendance_mark_type_id'),
                        $studentAttendanceMarkTypes->aliasField('name'),
                        $studentAttendanceTypes->aliasField('id'),
                        $studentAttendanceTypes->aliasField('code'),
                        $studentAttendanceTypes->aliasField('name')
                    ])
                    ->leftJoin([$studentMarkTypeStatusGrades->alias() => $studentMarkTypeStatusGrades->table()], [
                        $studentMarkTypeStatusGrades->aliasField('education_grade_id = ') . $row[0]['correct_grade_id']
                    ])
                    ->leftJoin([$studentMarkTypeStatuses->alias() => $studentMarkTypeStatuses->table()], [
                        $studentMarkTypeStatuses->aliasField('id = ') . $studentMarkTypeStatusGrades->aliasField('student_mark_type_status_id'),
                        $studentMarkTypeStatuses->aliasField('academic_period_id = ') . $StudentAttendanceMarkedRecords->aliasField('academic_period_id')
                    ])
                    ->leftJoin([$studentAttendanceMarkTypes->alias() => $studentAttendanceMarkTypes->table()], [
                        $studentAttendanceMarkTypes->aliasField('id = ') . $studentMarkTypeStatuses->aliasField('student_attendance_mark_type_id')
                    ])
                    ->leftJoin([$studentAttendanceTypes->alias() => $studentAttendanceTypes->table()], [
                        $studentAttendanceTypes->aliasField('id = ') . $studentAttendanceMarkTypes->aliasField('student_attendance_type_id')
                    ])
                    ->where([
                        $StudentAttendanceMarkedRecords->aliasField('institution_id') => $entity['institution_id'],
                        $StudentAttendanceMarkedRecords->aliasField('academic_period_id') => $entity['academic_period_id'],
                        $StudentAttendanceMarkedRecords->aliasField('institution_class_id') => $entity['institution_class_id'],
                        $StudentAttendanceMarkedRecords->aliasField('education_grade_id') => $entity['education_grade_id']
                    ])
                    ->group([$StudentAttendanceMarkedRecords->aliasField('education_grade_id')])
                    ->toArray();
                if (empty($data)) {
                    $response = array('error' => 'No record found for this request.');
                    $entity->errors($response);
                    return false;
                } else {
                    if (!empty($data[0]->student_attendance_types) && $data[0]->student_attendance_types['code'] == 'DAY') {
                        if (!empty($entity['subject_id'])) {
                            $response = array('error' => 'The Education Grade for which you are trying to send the API attendance request is configured to mark attendance per Period. Please ensure that the subject_id parameter is equal to 0.');
                            $entity->errors($response);
                            return false;
                        }
                    } else if (!empty($data[0]->student_attendance_types) && $data[0]->student_attendance_types['code'] == 'SUBJECT') {
                        if (!empty($entity['period']) && $entity['period'] > 1) {
                            $response = array('error' => 'The Education Grade for which you are trying to send the API attendance request is configured to mark attendance per Subject. Please ensure that the period_id parameter is equal to 1.');
                            $entity->errors($response);
                            return false;
                        }
                    }
                }
            } else {
                $data = $StudentAttendanceMarkedRecords
                    ->find()
                    ->select([
                        $StudentAttendanceMarkedRecords->aliasField('institution_id'),
                        $StudentAttendanceMarkedRecords->aliasField('academic_period_id'),
                        $StudentAttendanceMarkedRecords->aliasField('institution_class_id'),
                        $StudentAttendanceMarkedRecords->aliasField('education_grade_id'),
                        $StudentAttendanceMarkedRecords->aliasField('date'),
                        $StudentAttendanceMarkedRecords->aliasField('period'),
                        $StudentAttendanceMarkedRecords->aliasField('subject_id'),
                        $studentMarkTypeStatusGrades->aliasField('education_grade_id'),
                        $studentMarkTypeStatuses->aliasField('student_attendance_mark_type_id'),
                        $studentAttendanceMarkTypes->aliasField('name'),
                        $studentAttendanceTypes->aliasField('id'),
                        $studentAttendanceTypes->aliasField('code'),
                        $studentAttendanceTypes->aliasField('name')
                    ])
                    ->leftJoin([$studentMarkTypeStatusGrades->alias() => $studentMarkTypeStatusGrades->table()], [
                        $studentMarkTypeStatusGrades->aliasField('education_grade_id = ') . $education_grade_id
                    ])
                    ->leftJoin([$studentMarkTypeStatuses->alias() => $studentMarkTypeStatuses->table()], [
                        $studentMarkTypeStatuses->aliasField('id = ') . $studentMarkTypeStatusGrades->aliasField('student_mark_type_status_id'),
                        $studentMarkTypeStatuses->aliasField('academic_period_id = ') . $StudentAttendanceMarkedRecords->aliasField('academic_period_id')
                    ])
                    ->leftJoin([$studentAttendanceMarkTypes->alias() => $studentAttendanceMarkTypes->table()], [
                        $studentAttendanceMarkTypes->aliasField('id = ') . $studentMarkTypeStatuses->aliasField('student_attendance_mark_type_id')
                    ])
                    ->leftJoin([$studentAttendanceTypes->alias() => $studentAttendanceTypes->table()], [
                        $studentAttendanceTypes->aliasField('id = ') . $studentAttendanceMarkTypes->aliasField('student_attendance_type_id')
                    ])
                    ->where([
                        $StudentAttendanceMarkedRecords->aliasField('institution_id') => $entity['institution_id'],
                        $StudentAttendanceMarkedRecords->aliasField('academic_period_id') => $entity['academic_period_id'],
                        $StudentAttendanceMarkedRecords->aliasField('institution_class_id') => $entity['institution_class_id'],
                        $StudentAttendanceMarkedRecords->aliasField('education_grade_id') => $entity['education_grade_id']
                    ])
                    ->group([$StudentAttendanceMarkedRecords->aliasField('education_grade_id')])
                    ->toArray();
                if (empty($data)) {
                    $response = array('error' => 'No record found for this request.');
                    $entity->errors($response);
                    return false;
                } else {
                    if (!empty($data[0]->student_attendance_types) && $data[0]->student_attendance_types['code'] == 'DAY') {
                        if (!empty($entity['subject_id'])) {
                            $response = array('error' => 'The Education Grade for which you are trying to send the API attendance request is configured to mark attendance per Period. Please ensure that the subject_id parameter is equal to 0.');
                            $entity->errors($response);
                            return false;
                        }
                    } else if (!empty($data[0]->student_attendance_types) && $data[0]->student_attendance_types['code'] == 'SUBJECT') {
                        if (!empty($entity['period']) && $entity['period'] > 1) {
                            $response = array('error' => 'The Education Grade for which you are trying to send the API attendance request is configured to mark attendance per Subject. Please ensure that the period_id parameter is equal to 1.');
                            $entity->errors($response);
                            return false;
                        }
                    }
                }
            }
        }
    } //POCOR-7023 ends

    public function findPeriodIsMarked(Query $query, array $options)
    {
        $institutionId = $options['institution_id'];
        $academicPeriodId = $options['academic_period_id'];
        $institutionClassId = $options['institution_class_id'];
        $educationGradeId = $options['education_grade_id'];
        $day = $options['day_id'];

        $period = $options['attendance_period_id'];
        $subjectId = $options['subject_id'];

        // POCOR-9946: Class "All" - marked when the day is marked for any class of the subject
        // name, each with the subject of that class (the page then shows each student by their
        // own class's marker)
        if (InstitutionClassSubjectsTable::isAllClasses($institutionClassId)) {
            $group = $this->getAllClassesSubjectGroup($options);
            foreach ($group as $row) {
                $this->markedRecordAfterSave(array_merge($options, [
                    'institution_class_id' => $row['institution_class_id'],
                    'subject_id' => $row['institution_subject_id'],
                ])); //POCOR-7143
            }
            return $query->where(array_merge($this->allClassesConditions($group), [
                $this->aliasField('education_grade_id') => $educationGradeId,
                $this->aliasField('institution_id') => $institutionId,
                $this->aliasField('academic_period_id') => $academicPeriodId,
                $this->aliasField('date') => $day,
            ]));
        }

        $data = $this->markedRecordAfterSave($options); //POCOR-7143
        // POCOR-8874 start
        $condition = [];

        if ($subjectId != 0) {
            $condition = [
                $this->aliasField('institution_class_id') => $institutionClassId,
                $this->aliasField('education_grade_id') => $educationGradeId,
                $this->aliasField('institution_id') => $institutionId,
                $this->aliasField('academic_period_id') => $academicPeriodId,
                $this->aliasField('date') => $day,
                // $this->aliasField('period') => $period,
                $this->aliasField('subject_id = ') => $subjectId
            ];
        } else {
            $condition = [
                $this->aliasField('institution_class_id') => $institutionClassId,
                $this->aliasField('education_grade_id') => $educationGradeId,
                $this->aliasField('institution_id') => $institutionId,
                $this->aliasField('academic_period_id') => $academicPeriodId,
                $this->aliasField('date') => $day,
                $this->aliasField('period') => $period,
                // $this->aliasField('subject_id = ') => $subjectId
            ];
        }

        return $query
        ->where($condition);
        // POCOR-8874 end

        // return $query
        //     ->where([
        //     $this->aliasField('institution_class_id') => $institutionClassId,
        //     $this->aliasField('education_grade_id') => $educationGradeId,
        //     $this->aliasField('institution_id') => $institutionId,
        //     $this->aliasField('academic_period_id') => $academicPeriodId,
        //     $this->aliasField('date') => $day,
        //     $this->aliasField('period') => $period,
        //     $this->aliasField('subject_id = ') => $subjectId
        // ]);
    }

    //POCOR-7143[START]
    public function markedRecordAfterSave($options)
    {
        $ClassAttendanceRecords = TableRegistry::getTableLocator()->get('Institution.ClassAttendanceRecords');
        $institutionClassId = $options['institution_class_id'];
        $educationGradeId = $options['education_grade_id'];
        $institutionId = $options['institution_id'];
        $academicPeriodId = $options['academic_period_id'];
        $date = $options['day_id'];
        $explodedData = explode("-", $date);
        $numberOfperiodByClass = $this->numberOfperiodByClass($options);

        $year = (int) $explodedData[0];
        $month = (int) $explodedData[1];
        $day = (int) $explodedData[2];

        $StudentAttendanceMarkedRecords = TableRegistry::getTableLocator()->get('Attendance.StudentAttendanceMarkedRecords');
        $totalMarkedCount = $StudentAttendanceMarkedRecords
            ->find()
            ->where([
                $StudentAttendanceMarkedRecords->aliasField('institution_id') => $institutionId,
                $StudentAttendanceMarkedRecords->aliasField('academic_period_id') => $academicPeriodId,
                $StudentAttendanceMarkedRecords->aliasField('institution_class_id') => $institutionClassId,
                $StudentAttendanceMarkedRecords->aliasField('education_grade_id') => $educationGradeId,
                $StudentAttendanceMarkedRecords->aliasField('date') => $date
            ])
            ->count();

        $StudentAttendanceMarkTypes = TableRegistry::getTableLocator()->get('Attendance.StudentAttendanceMarkTypes');
        $attendancePerDay = $StudentAttendanceMarkTypes->getAttendancePerDayByClass($institutionClassId, $academicPeriodId);

        $ClassAttendanceRecordsData = $ClassAttendanceRecords
            ->find()
            ->where([
                $ClassAttendanceRecords->aliasField('institution_class_id') => $institutionClassId,
                $ClassAttendanceRecords->aliasField('academic_period_id') => $academicPeriodId,
                $ClassAttendanceRecords->aliasField('year') => $year,
                $ClassAttendanceRecords->aliasField('month') => $month
            ])
            ->first();
        if (empty($ClassAttendanceRecordsData)) {
            $markedType = self::NOT_MARKED;
        } else if ($totalMarkedCount > count($attendancePerDay)) {
            $markedType = self::MARKED;
        } else {
            $markedType = self::PARTIAL_MARKED;
        }
        if (count($numberOfperiodByClass) == $totalMarkedCount) {
            $markedType = self::MARKED;
        }

        $entityData = [
            'institution_class_id' => $institutionClassId,
            'academic_period_id' => $academicPeriodId,
            'year' => $year,
            'month' => $month,
            self::DAY_COLUMN_PREFIX . $day => $markedType
        ];

        $entity = $ClassAttendanceRecords->newEntity($entityData);
        $ClassAttendanceRecords->save($entity);
    }
    //POCOR-7143[END]

    public function numberOfperiodByClass($options)
    {
        $StudentAttendanceMarkTypes = TableRegistry::getTableLocator()->get('Attendance.StudentAttendanceMarkTypes');
        $institionClassId = $options['institution_class_id'];
        $academicPeriodId = $options['academic_period_id'];
        $dayId = $options['day_id'];
        $educationGradeId = $options['education_grade_id'];
        // return "Hi";
        // $attendanceOptions = $this->getAttendancePerDayOptionsByClass($institionClassId, $academicPeriodId, $dayId, $educationGradeId);
        $attendanceOptions = $StudentAttendanceMarkTypes->getAttendancePerDayOptionsByClass($institionClassId, $academicPeriodId, $dayId, $educationGradeId);
        return $attendanceOptions;
        // ->formatResults(function (ResultSetInterface $results) use ($attendanceOptions) {
        //     return $attendanceOptions;
        // });
    }

    public function afterSaveCommit(EventInterface $event, Entity $entity)
    {

        $ClassAttendanceRecords = TableRegistry::getTableLocator()->get('Institution.ClassAttendanceRecords');
        $ClassAttendanceRecords->dispatchEvent('Model.StudentAttendances.afterSaveCommit', [$entity], $ClassAttendanceRecords);
    }

    /*POCOR-6021 starts*/
    public function findNoScheduledClass(Query $query, array $options)
    {
        // POCOR-9946: Class "All" toggles every class of the subject together
        if (InstitutionClassSubjectsTable::isAllClasses($options['institution_class_id'] ?? null)) {
            return $this->toggleNoScheduledClassForAllClasses($options);
        }

        $institutionId = $options['institution_id'];
        $academicPeriodId = $options['academic_period_id'];
        $institutionClassId = $options['institution_class_id'];
        $educationGradeId = $options['education_grade_id'];
        $day = $options['day_id'];
        $period = $options['attendance_period_id']; //POCOR-8383
        $subjectId = isset($options['subject_id']) ? (int)$options['subject_id'] : 0; //POCOR-9617

        // POCOR-9960: build every result on the $query passed in. RestfulV2Component calls
        // $query->find('NoScheduledClass') and ignores the return value, so a new $this->find()
        // left the API running its own unfiltered query (_limit=0): the whole table was loaded
        // and PHP died at the 2 GB memory limit.
        // The values below also go into raw SQL, so normalise them: ids as integers and the day
        // only as a valid Y-m-d date (the page always sends one; anything else changes nothing).
        $institutionId = (int)$institutionId;
        $academicPeriodId = (int)$academicPeriodId;
        $institutionClassId = (int)$institutionClassId;
        $educationGradeId = (int)$educationGradeId;
        if ($institutionId <= 0 || $academicPeriodId <= 0 || $institutionClassId <= 0 || $educationGradeId <= 0) {
            return $query->where(['1 = 0']);
        }
        $day = is_string($day) ? $day : '';
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $day, $dayParts)
            || !checkdate((int)$dayParts[2], (int)$dayParts[3], (int)$dayParts[1])) {
            return $query->where(['1 = 0']);
        }

        // POCOR-9955: no toggling of No Scheduled Class in a non-editable Academic Period;
        // return the current state unchanged so the page simply reloads it
        if (!$this->isAcademicPeriodEditable((int)$academicPeriodId)) {
            $storedPeriod    = ($subjectId > 0) ? 0 : (int)$period;
            $storedSubjectId = ($subjectId > 0) ? $subjectId : 0;
            return $query->where([
                $this->aliasField('institution_class_id') => $institutionClassId,
                $this->aliasField('education_grade_id')   => $educationGradeId,
                $this->aliasField('institution_id')       => $institutionId,
                $this->aliasField('academic_period_id')   => $academicPeriodId,
                $this->aliasField('date')                 => $day,
                $this->aliasField('period')               => $storedPeriod,
                $this->aliasField('subject_id')           => $storedSubjectId,
                $this->aliasField('no_scheduled_class')   => 1,
            ])->limit(1);
        }

        // Log::debug('[TEMP-LOG] findNoScheduledClass: START class=' . $institutionClassId . ' date=' . $day . ' period=' . $period . ' subject=' . $subjectId);

        //POCOR-9617: start
        //POCOR-9617: raw SQL existence check — bypasses ORM, zero entity hydration, safe on large datasets
        $connection = ConnectionManager::get('default');
        $tableName = $this->getTable();

        //POCOR-9652: start - enforce XOR rule: period-based → period=X,subject_id=0; subject-based → period=0,subject_id=X
        $storedPeriod    = ($subjectId > 0) ? 0          : (int)$period;
        $storedSubjectId = ($subjectId > 0) ? $subjectId : 0;
        // Log::debug('[TEMP-LOG] findNoScheduledClass: storedPeriod=' . $storedPeriod . ' storedSubjectId=' . $storedSubjectId);

        // Toggle: if no_scheduled_class=1 already exists for this period/subject, delete it (undo)
        $alreadySetSql = "SELECT 1 FROM `{$tableName}`
            WHERE institution_class_id = {$institutionClassId}
              AND education_grade_id = {$educationGradeId}
              AND institution_id = {$institutionId}
              AND academic_period_id = {$academicPeriodId}
              AND `date` = ?
              AND period = {$storedPeriod}
              AND subject_id = {$storedSubjectId}
              AND no_scheduled_class = 1
            LIMIT 1";
        $alreadySet = !empty($connection->execute($alreadySetSql, [$day])->fetchAll('assoc'));
        // Log::debug('[TEMP-LOG] findNoScheduledClass: alreadySet=' . ($alreadySet ? 'YES — will UNDO' : 'NO — will SET'));

        if ($alreadySet) {
            $deleted = $this->deleteAll([
                'institution_id'       => $institutionId,
                'academic_period_id'   => $academicPeriodId,
                'institution_class_id' => $institutionClassId,
                'education_grade_id'   => $educationGradeId,
                'date'                 => $day,
                'period'               => $storedPeriod,
                'subject_id'           => $storedSubjectId,
                'no_scheduled_class'   => 1,
            ]);
            // Log::debug('[TEMP-LOG] findNoScheduledClass: UNDO complete — deleted=' . $deleted . ' rows');
            return $query->where([
                $this->aliasField('institution_class_id') => $institutionClassId,
                $this->aliasField('education_grade_id')   => $educationGradeId, // POCOR-9960: same filter as the deleteAll above
                $this->aliasField('institution_id')       => $institutionId,
                $this->aliasField('academic_period_id')   => $academicPeriodId,
                $this->aliasField('date')                 => $day,
                $this->aliasField('period')               => $storedPeriod,
                $this->aliasField('subject_id')           => $storedSubjectId,
                $this->aliasField('no_scheduled_class')   => 1,
            ])->limit(1); //POCOR-9652: row was just deleted, so this returns 0 rows → total=0 → JS clears state
        }
        //POCOR-9652: end

        $existsSql = "SELECT 1 FROM `{$tableName}`
            WHERE institution_class_id = {$institutionClassId}
              AND education_grade_id = {$educationGradeId}
              AND institution_id = {$institutionId}
              AND academic_period_id = {$academicPeriodId}
              AND `date` = ?
              AND period = {$storedPeriod}
              AND subject_id = {$storedSubjectId}
            LIMIT 1";
        $existsResult = $connection->execute($existsSql, [$day])->fetchAll('assoc');
        $existsCount = count($existsResult);

        // Log::debug('[TEMP-LOG] findNoScheduledClass: markerRowExists=' . $existsCount);

        if ($existsCount > 0) {
            //POCOR-9652: use storedPeriod/storedSubjectId so subject-based rows store period=0,subject_id=X
            $updateQuery = $this->query();
            $updateQuery->update()
                ->set(['period' => $storedPeriod, 'subject_id' => $storedSubjectId, 'no_scheduled_class' => 1])
                ->where([
                    $this->aliasField('institution_class_id') => $institutionClassId,
                    $this->aliasField('education_grade_id')   => $educationGradeId,
                    $this->aliasField('institution_id')       => $institutionId,
                    $this->aliasField('academic_period_id')   => $academicPeriodId,
                    $this->aliasField('date')                 => $day,
                    $this->aliasField('period')               => $storedPeriod,
                    $this->aliasField('subject_id')           => $storedSubjectId,
                ])
                ->execute();
            // Log::debug('[TEMP-LOG] findNoScheduledClass: SET via UPDATE');
        } else {
            //POCOR-9652: use storedPeriod/storedSubjectId so subject-based rows store period=0,subject_id=X
            $newRecord = $this->newEntity([
                'institution_class_id' => $institutionClassId,
                'education_grade_id'   => $educationGradeId,
                'institution_id'       => $institutionId,
                'academic_period_id'   => $academicPeriodId,
                'date'                 => $day,
                'period'               => $storedPeriod,
                'subject_id'           => $storedSubjectId,
                'no_scheduled_class'   => 1,
            ]);
            $this->save($newRecord);
            // Log::debug('[TEMP-LOG] findNoScheduledClass: SET via INSERT');
        }

        $InstitutionStudentAbsenceDetails = TableRegistry::getTableLocator()->get('Institution.InstitutionStudentAbsenceDetails');
        $absenceConditions = [
            $InstitutionStudentAbsenceDetails->aliasField('institution_id') => $institutionId,
            $InstitutionStudentAbsenceDetails->aliasField('academic_period_id') => $academicPeriodId,
            $InstitutionStudentAbsenceDetails->aliasField('institution_class_id') => $institutionClassId,
            $InstitutionStudentAbsenceDetails->aliasField('date') => $day,
            $InstitutionStudentAbsenceDetails->aliasField('period') => $period,
        ];
        if ($subjectId > 0) {
            $absenceConditions[$InstitutionStudentAbsenceDetails->aliasField('subject_id')] = $subjectId;
        }
        $deleted = $InstitutionStudentAbsenceDetails->deleteAll($absenceConditions);
        // Log::debug('[TEMP-LOG] findNoScheduledClass: cleared absence details=' . $deleted . ' rows');
        //POCOR-9617: end

        //POCOR-7143[START]
        //POCOR-9617: raw SQL existence check for POCOR-7143 block — bypasses ORM memory overhead
        //POCOR-9652: use storedPeriod so subject-based rows (period=0) are found correctly
        $markedCheckSql = "SELECT 1 FROM `{$tableName}`
            WHERE institution_id = {$institutionId}
              AND academic_period_id = {$academicPeriodId}
              AND institution_class_id = {$institutionClassId}
              AND education_grade_id = {$educationGradeId}
              AND `date` = ?
              AND period = {$storedPeriod}
              AND subject_id = {$storedSubjectId}
            LIMIT 1";
        $markedCheckResult = $connection->execute($markedCheckSql, [$day])->fetchAll('assoc');
        if (!empty($markedCheckResult)) {
            $explodedData = explode("-", $day);
            $year = (int) $explodedData[0];
            $month = (int) $explodedData[1];
            $daydata = (int) $explodedData[2];
            $ClassAttendanceRecords = TableRegistry::getTableLocator()->get('Institution.ClassAttendanceRecords');
            $ClassAttendanceRecords->updateAll(
                [self::DAY_COLUMN_PREFIX . $daydata => self::PARTIAL_MARKED],
                [
                    $ClassAttendanceRecords->aliasField('academic_period_id') => $academicPeriodId,
                    $ClassAttendanceRecords->aliasField('institution_class_id') => $institutionClassId,
                    $ClassAttendanceRecords->aliasField('year') => $year,
                    $ClassAttendanceRecords->aliasField('month') => $month
                ]
            );
            // Log::debug('[TEMP-LOG] findNoScheduledClass: updated ClassAttendanceRecords day=' . $daydata);
        }
        //POCOR-7143[END]

        //POCOR-9617: return a fresh query that confirms the saved record exists,
        //so the restful API returns total > 0 and the JS sets isMarked = true
        //POCOR-9652: use storedPeriod/storedSubjectId so subject-based rows are found correctly
        $query = $query->where([
            $this->aliasField('institution_class_id') => $institutionClassId,
            $this->aliasField('education_grade_id')   => $educationGradeId,
            $this->aliasField('institution_id')       => $institutionId,
            $this->aliasField('academic_period_id')   => $academicPeriodId,
            $this->aliasField('date')                 => $day,
            $this->aliasField('period')               => $storedPeriod,
            $this->aliasField('subject_id')           => $storedSubjectId,
            $this->aliasField('no_scheduled_class')   => 1,
        ])->limit(1);
        // Log::debug('[TEMP-LOG] findNoScheduledClass: END — returning confirmation query');
        //POCOR-9617: end

        return $query;
    }
    /*POCOR-6021 ends*/

    /**
     * POCOR-9946: the classes behind Class "All", each with its own institution subject of the
     * selected subject name (see InstitutionClassSubjectsTable::getAllClassesSubjectGroup()).
     */
    private function getAllClassesSubjectGroup(array $options): array
    {
        return TableRegistry::getTableLocator()->get('Institution.InstitutionClassSubjects')
            ->getAllClassesSubjectGroup($options['subject_id'] ?? 0, $options['user'] ?? null);
    }

    /**
     * POCOR-9946: conditions matching the marked records of a Class "All" subject group, ie one
     * (class, subject) pair per class.
     */
    private function allClassesConditions(array $group): array
    {
        if (empty($group)) {
            return ['1 = 0'];
        }
        $pairs = [];
        foreach ($group as $row) {
            $pairs[] = [
                $this->aliasField('institution_class_id') => $row['institution_class_id'],
                $this->aliasField('subject_id') => $row['institution_subject_id'],
            ];
        }
        return ['OR' => $pairs];
    }

    /**
     * POCOR-9946: No Scheduled Class with Class "All" (Attendance By: Subject). The students
     * come from every class of the subject name, so all of those classes are switched together:
     * if any of them is already set, all are undone, otherwise all are set. Each class is toggled
     * with the single-class logic above (with its own subject), only where it is not already in
     * the wanted state.
     */
    private function toggleNoScheduledClassForAllClasses(array $options): Query
    {
        $group = $this->getAllClassesSubjectGroup($options);

        $setConditions = array_merge($this->allClassesConditions($group), [
            $this->aliasField('education_grade_id')      => (int)$options['education_grade_id'],
            $this->aliasField('institution_id')          => (int)$options['institution_id'],
            $this->aliasField('academic_period_id')      => (int)$options['academic_period_id'],
            $this->aliasField('date')                    => $options['day_id'],
            $this->aliasField('period')                  => 0,
            $this->aliasField('no_scheduled_class')      => 1,
        ]);

        if (!empty($group)) {
            $setPairs = $this->find()
                ->select([$this->aliasField('institution_class_id'), $this->aliasField('subject_id')])
                ->where($setConditions)
                ->enableHydration(false)
                ->all()
                ->map(function ($row) {
                    return (int)$row['institution_class_id'] . '-' . (int)$row['subject_id'];
                })
                ->toList();
            $undo = !empty($setPairs);

            foreach ($group as $row) {
                $isSet = in_array($row['institution_class_id'] . '-' . $row['institution_subject_id'], $setPairs, true);
                if ($isSet === $undo) {
                    $this->findNoScheduledClass($this->find(), array_merge($options, [
                        'institution_class_id' => $row['institution_class_id'],
                        'subject_id' => $row['institution_subject_id'],
                    ]));
                }
            }
        }

        return $this->find()->where($setConditions)->limit(1);
    }

}
