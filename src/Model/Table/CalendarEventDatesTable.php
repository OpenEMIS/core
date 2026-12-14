<?php
namespace App\Model\Table;

use Cake\ORM\TableRegistry;

class CalendarEventDatesTable extends AppTable
{
    public function initialize(array $config): void
    {
        $this->setTable('calendar_event_dates');
        parent::initialize($config);

        $this->belongsTo('Calendars', ['className' => 'Calendars', 'foreignKey' => 'calendar_event_id']);
    }

    public function isSchoolClosed($date, $institutionId = null) 
    {
        // POCOR-9967: "All Institutions" events count only for an institution running the event's shift
        if (is_null($institutionId)) {
            $institutionCondition = ['Calendars.institution_id' => -1];
        } else {
            $institutionCondition = [CalendarsTable::institutionEventsCondition('Calendars', $institutionId)];
        }

        $dateEvents = $this
            ->find()
            ->contain(['Calendars.CalendarTypes'])
            ->where([
                $institutionCondition,
                $this->aliasField('date') => $date
            ])
            ->toArray();

        if (!empty($dateEvents)) {
            $isAttendanceRequired = [];
            foreach ($dateEvents as $event) {
                $isAttendanceRequired[] = $event->calendar->calendar_type->is_attendance_required;
            }

            // if in $isAttendanceRequired got 1 means school is open
            if (in_array('1', $isAttendanceRequired)) {
                return false;
            } else {
                return true;
            }
        }

        // false = school is open, true = school is closed
        return false;
    }

    public function getInstitutionClosedDates($startDate, $endDate, $institutionList)
    {
        $startDate = $startDate->format('Y-m-d');
        $endDate = $endDate->format('Y-m-d');
        $institutionList = (array)$institutionList;

        $institutionDateEvents = $this
            ->find()
            ->select([
                'date' => $this->aliasField('date'),
                'institution_id' => 'Calendars.institution_id',
                'is_attendance_required' => 'CalendarTypes.is_attendance_required'
            ])
            ->contain(['Calendars', 'Calendars.CalendarTypes'])
            ->where([
                $this->aliasField('date') . ' >= ' => $startDate,
                $this->aliasField('date') . ' <= ' => $endDate,
                'Calendars.institution_id IN' => $institutionList
            ])
            ->toArray();

        $allInstitutionDateEvents = $this
            ->find()
            ->select([
                'date' => $this->aliasField('date'),
                'is_attendance_required' => 'CalendarTypes.is_attendance_required',
                'academic_period_id' => 'Calendars.academic_period_id',
                'shift_option_id' => 'Calendars.institution_shift_id'
            ])
            ->contain(['Calendars', 'Calendars.CalendarTypes'])
            ->where([
                $this->aliasField('date') . ' >= ' => $startDate,
                $this->aliasField('date') . ' <= ' => $endDate,
                'Calendars.institution_id' => '-1'
            ])
            ->toArray();

        // POCOR-9967: shift options each institution runs per academic period, to match "All Institutions" events
        $periodIds = [];
        foreach ($allInstitutionDateEvents as $dateEventObj) {
            if (!empty($dateEventObj->shift_option_id)) {
                $periodIds[$dateEventObj->academic_period_id] = $dateEventObj->academic_period_id;
            }
        }
        $institutionShiftOptions = $this->getInstitutionShiftOptions($institutionList, $periodIds);

        // dates for all institutions (-1), set per institution for the events that apply to it
        $schoolClosedList = [];
        foreach ($institutionList as $institutionId) {
            $schoolClosedList[$institutionId] = [];
            foreach ($allInstitutionDateEvents as $dateEventObj) {
                $shiftOptionId = (int)$dateEventObj->shift_option_id;
                $periodId = $dateEventObj->academic_period_id;
                if ($shiftOptionId > 0 && isset($institutionShiftOptions[$institutionId][$periodId])
                    && !isset($institutionShiftOptions[$institutionId][$periodId][$shiftOptionId])) {
                    continue; // institution has shifts in this period, but not the event's shift
                }

                $dateFormat = $dateEventObj->date->format('Y-m-d');
                // if is not set, or if is set, and the entity attendance is required
                if (!isset($schoolClosedList[$institutionId][$dateFormat]) || $dateEventObj->is_attendance_required == 1) {
                    $schoolClosedList[$institutionId][$dateFormat] = $dateEventObj->is_attendance_required;
                }
            }
        }

        // dates merged with individual institutions event dates
        foreach ($institutionDateEvents as $dateEventObj) {
            $institutionId = $dateEventObj->institution_id;
            $dateFormat = $dateEventObj->date->format('Y-m-d');

            if (!isset($schoolClosedList[$institutionId][$dateFormat]) || $dateEventObj->is_attendance_required == 1) {
                $schoolClosedList[$institutionId][$dateFormat] = $dateEventObj->is_attendance_required;
            }
        }
        
        return $schoolClosedList;
    }

    /**
     * POCOR-9967: shift options run by each institution (as owner or location), per academic period.
     *
     * @return array [institution_id => [academic_period_id => [shift_option_id => true]]]
     */
    private function getInstitutionShiftOptions(array $institutionList, array $periodIds)
    {
        $institutionList = array_values(array_filter($institutionList, function ($id) {
            return $id > 0;
        }));
        if (empty($institutionList) || empty($periodIds)) {
            return [];
        }

        $InstitutionShifts = TableRegistry::getTableLocator()->get('Institution.InstitutionShifts');
        $shifts = $InstitutionShifts->find()
            ->select([
                'institution_id' => $InstitutionShifts->aliasField('institution_id'),
                'location_institution_id' => $InstitutionShifts->aliasField('location_institution_id'),
                'academic_period_id' => $InstitutionShifts->aliasField('academic_period_id'),
                'shift_option_id' => $InstitutionShifts->aliasField('shift_option_id')
            ])
            ->where([
                $InstitutionShifts->aliasField('academic_period_id IN') => array_values($periodIds),
                'OR' => [
                    $InstitutionShifts->aliasField('institution_id IN') => $institutionList,
                    $InstitutionShifts->aliasField('location_institution_id IN') => $institutionList
                ]
            ])
            ->enableHydration(false)
            ->toArray();

        $wanted = array_flip($institutionList);
        $list = [];
        foreach ($shifts as $shift) {
            foreach (array_unique([$shift['institution_id'], $shift['location_institution_id']]) as $institutionId) {
                if (isset($wanted[$institutionId])) {
                    $list[$institutionId][$shift['academic_period_id']][$shift['shift_option_id']] = true;
                }
            }
        }
        return $list;
    }
}
