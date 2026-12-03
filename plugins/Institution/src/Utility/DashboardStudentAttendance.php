<?php
namespace Institution\Utility;

/**
 * POCOR-9951: daily student attendance counts for the Institution / personal dashboard.
 *
 * Pure counting rules with no database access, so they can be unit tested.
 * StudentsTable::getNumberOfStudentsByAttendanceType() runs the queries and
 * passes the rows in.
 */
class DashboardStudentAttendance
{
    /** calculate_daily_attendance = 1: absent in any marked period => absent for the day */
    const ABSENT_IN_ANY_PERIOD = 1;

    /** calculate_daily_attendance = 2: absent only if absent in every period marked today */
    const ABSENT_IN_ALL_PERIODS = 2;

    const ABSENT_CODES = ['EXCUSED', 'UNEXCUSED'];
    const LATE_CODE = 'LATE';

    /**
     * @param array $markedRows    Classes marked today, one row per class + grade + subject:
     *                             institution_class_id, education_grade_id (0 = whole class),
     *                             subject_id (0 or missing = period marking), marked_slots
     * @param array $classStudents Enrolled class students, already in education-structure order:
     *                             student_id, institution_class_id, education_grade_id, education_grade_name
     * @param array $absenceRows   Today's absence records grouped by student, class and type:
     *                             student_id, institution_class_id, absence_type_id, slots
     * @param array $absenceCodes  absence_type_id => code (EXCUSED, UNEXCUSED, LATE)
     * @param mixed $dailyConfig   calculate_daily_attendance value; anything other than 2 is treated as 1
     * @param array $subjectEnrolments Subjects each student takes (institution_subject_students):
     *                             student_id, institution_class_id, institution_subject_id.
     *                             A marked subject only counts as a slot for students who take it.
     * @return array ['grades' => [gradeId => name], 'Present' => [gradeId => n], 'Absent' => [...], 'Late' => [...]]
     *               Grades keep the order of $classStudents. Late students are also counted as Present,
     *               the same as the Student Attendances page. A student with no marked slot today
     *               (e.g. only subjects they do not take were marked) is not counted.
     */
    public static function count(array $markedRows, array $classStudents, array $absenceRows, array $absenceCodes, $dailyConfig, array $subjectEnrolments = [])
    {
        $result = ['grades' => [], 'Present' => [], 'Absent' => [], 'Late' => []];
        $dailyConfig = ((int)$dailyConfig === self::ABSENT_IN_ALL_PERIODS) ? self::ABSENT_IN_ALL_PERIODS : self::ABSENT_IN_ANY_PERIOD;

        // "class|grade" => ['period' => slots, 'subjects' => [subjectId => slots]]
        $marked = [];
        foreach ($markedRows as $row) {
            $key = $row['institution_class_id'] . '|' . $row['education_grade_id'];
            if (!isset($marked[$key])) {
                $marked[$key] = ['period' => 0, 'subjects' => []];
            }
            $subjectId = isset($row['subject_id']) ? (int)$row['subject_id'] : 0;
            if ($subjectId === 0) {
                $marked[$key]['period'] += (int)$row['marked_slots'];
            } else {
                $marked[$key]['subjects'][$subjectId] = (isset($marked[$key]['subjects'][$subjectId]) ? $marked[$key]['subjects'][$subjectId] : 0)
                    + (int)$row['marked_slots'];
            }
        }

        $takesSubject = [];
        foreach ($subjectEnrolments as $row) {
            $takesSubject[$row['student_id'] . '|' . $row['institution_class_id'] . '|' . (int)$row['institution_subject_id']] = true;
        }

        $absentSlots = [];
        $lateSlots = [];
        foreach ($absenceRows as $row) {
            $key = $row['student_id'] . '|' . $row['institution_class_id'];
            $code = isset($absenceCodes[$row['absence_type_id']]) ? $absenceCodes[$row['absence_type_id']] : null;
            if (in_array($code, self::ABSENT_CODES, true)) {
                $absentSlots[$key] = (isset($absentSlots[$key]) ? $absentSlots[$key] : 0) + (int)$row['slots'];
            } elseif ($code === self::LATE_CODE) {
                $lateSlots[$key] = (isset($lateSlots[$key]) ? $lateSlots[$key] : 0) + (int)$row['slots'];
            }
        }

        $counted = [];
        foreach ($classStudents as $student) {
            $classId = $student['institution_class_id'];
            $gradeId = $student['education_grade_id'];

            if (isset($marked[$classId . '|' . $gradeId])) {
                $markedForGrade = $marked[$classId . '|' . $gradeId];
            } elseif (isset($marked[$classId . '|0'])) {
                $markedForGrade = $marked[$classId . '|0'];
            } else {
                continue; // this grade of the class has not been marked today
            }

            // the student's own slots: marked periods + marked subjects they take
            $slots = $markedForGrade['period'];
            foreach ($markedForGrade['subjects'] as $subjectId => $subjectSlots) {
                if (isset($takesSubject[$student['student_id'] . '|' . $classId . '|' . $subjectId])) {
                    $slots += $subjectSlots;
                }
            }
            if ($slots === 0) {
                continue; // nothing marked today that applies to this student
            }

            // a student is counted once, under their own class grade
            if (isset($counted[$student['student_id']])) {
                continue;
            }
            $counted[$student['student_id']] = true;

            if (!isset($result['grades'][$gradeId])) {
                $result['grades'][$gradeId] = $student['education_grade_name'];
                $result['Present'][$gradeId] = 0;
                $result['Absent'][$gradeId] = 0;
                $result['Late'][$gradeId] = 0;
            }

            $key = $student['student_id'] . '|' . $classId;
            $absent = isset($absentSlots[$key]) ? $absentSlots[$key] : 0;
            $late = isset($lateSlots[$key]) ? $lateSlots[$key] : 0;
            $isAbsent = ($dailyConfig === self::ABSENT_IN_ALL_PERIODS)
                ? ($absent > 0 && $absent >= $slots)
                : ($absent > 0);

            if ($isAbsent) {
                $result['Absent'][$gradeId]++;
            } else {
                $result['Present'][$gradeId]++;
                if ($late > 0) {
                    $result['Late'][$gradeId]++;
                }
            }
        }

        return $result;
    }
}
