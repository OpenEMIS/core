<?php
namespace Student\Model\Table;

use ArrayObject;

use Cake\Event\EventInterface;
use Cake\Http\ServerRequest;
use Cake\ORM\Query;
use Cake\ORM\ResultSet;
use Cake\ORM\Entity;
use Cake\ORM\TableRegistry;
use Cake\Validation\Validator;
use Cake\Log\Log;
use App\Model\Traits\MessagesTrait;

use App\Model\Table\ControllerActionTable;

class TransitionTable extends ControllerActionTable
{
    use MessagesTrait;

	public function initialize(array $config): void
	{
		$this->setTable('institution_students');
		parent::initialize($config);

		$this->belongsTo('Users', ['className' => 'User.Users', 'foreignKey' => 'student_id']);
		$this->belongsTo('StudentStatuses', ['className' => 'Student.StudentStatuses']);
		$this->belongsTo('EducationGrades', ['className' => 'Education.EducationGrades']);
		$this->belongsTo('AcademicPeriods', ['className' => 'AcademicPeriod.AcademicPeriods']);
		$this->belongsTo('Institutions', ['className' => 'Institution.Institutions', 'foreignKey' => 'institution_id']);
        $this->belongsTo('PreviousInstitutionStudents', ['className' => 'Institution.Students', 'foreignKey' => 'previous_institution_student_id']);

        $this->addBehavior('Year', ['start_date' => 'start_year', 'end_date' => 'end_year']);
        $this->EducationProgrammes      = TableRegistry::getTableLocator()->get('Education.EducationProgrammes');
        $this->EducationGrades          = TableRegistry::getTableLocator()->get('Education.EducationGrades');
        $this->addBehavior('Institution.InstitutionTab');
	}

    public function validationDefault(Validator $validator): Validator
    {
        $validator = parent::validationDefault($validator);
        $validator->setProvider('custom', $this);
        $validator
            ->notEmpty('education_programme_id');

        return $validator;
    }

    public function onGetEducationGradeId(EventInterface $event, Entity $entity)
    {
        return $entity->education_grade->code_name;
    }

    public function onGetEducationProgrammeId(EventInterface $event, Entity $entity)
    {
        return $entity->education_grade->education_programme->cycle_programme_name;
    }

	public function indexBeforeAction(EventInterface $event, ArrayObject $extra)
    {
        $this->fields['student_id']['visible'] = 'false';
        $this->fields['start_year']['visible'] = 'false';
        $this->fields['end_year']['visible'] = 'false';
        $this->fields['photo_content']['visible'] = 'false';
        $this->fields['openemis_no']['visible'] = 'false';
        $this->fields['institution_id']['type'] = 'integer';
        $this->fields['academic_period_id']['sort'] = ['field' => 'AcademicPeriods.name'];

        $this->setFieldOrder([
            'academic_period_id', 'institution_id', 'education_grade_id', 'start_date', 'end_date', 'student_status_id'
        ]);
    }

    public function indexBeforeQuery(EventInterface $event, Query $query, ArrayObject $extra)
    {
        $session = $this->request->getSession();
        if ($this->controller->getName() == 'Profiles') {
            $sId = $session->read('Student.Students.id');
            if (!empty($sId)) {
                $studentId = $this->ControllerAction->paramsDecode($sId)['id'];
            } else {
                $studentId = $session->read('Auth.User.id');
            }
        } else {
                $studentId = $this->getStudentID();
        }
        
        // end POCOR-1893
        $sortList = ['AcademicPeriods.name'];
        
        if (array_key_exists('sortWhitelist', $extra['options'])) {
            $sortList = array_merge($extra['options']['sortWhitelist'], $sortList);
        }
        $extra['options']['sortWhitelist'] = $sortList;

        $query->where([$this->aliasField('student_id') => $studentId]);
        $extra['auto_contain_fields'] = ['Institutions' => ['code']];
    }

    private function setupTabElements()
    {
        $options['type'] = 'student';
        //POCOR-8713 Start
		$tabElements = $this->getAcademicTabElements($options);
		if($this->controller->getName() == 'GuardianNavs' || $this->controller->getName() == 'Directories') {
			$tabElements = $this->controller->getAcademicTabElements($options);
		}  //POCOR-8713 End
        $this->controller->set('tabElements', $tabElements);
        $this->controller->set('selectedAction', $this->getAlias());
    }

    public function indexAfterAction(EventInterface $event, Query $query, ResultSet $data, ArrayObject $extra)
    {
        $this->setupTabElements();
    }

    public function viewAfterAction(EventInterface $event, Entity $entity, ArrayObject $extra)
    {   
        $this->field('photo_content', ['type' => 'image', 'before' => 'openemis_no']);
        $this->field('openemis_no',['before' => 'student_id']);
        $this->field('student_status_id',['after' => 'student_id']);
        $this->field('start_year', ['visible' => 'false']);
        $this->field('end_year', ['visible' => 'false']);
        $this->setupTabElements();
        //POCOR-5671 
        $institutionId = $this->Session->read('Institution.Institutions.id');

        $btnAttr = [
            'class' => 'btn btn-xs btn-default icon-big',
            'data-toggle' => 'tooltip',
            'data-placement' => 'bottom',
            'escape' => false
        ];
 
        $extraButtons = [
            'process' => [
                'Institution' => ['Institution', 'Institutions'],
                'action' => 'StudentTransition',
                'icon' => '<i class="kd-process"></i>',
                'title' => __('Transition')
            ]
        ];

        foreach ($extraButtons as $key => $attr) {
            if ($this->AccessControl->check($attr['permission'])) {
                $button = [
                    'type' => 'button',
                    'attr' => $btnAttr,
                    'url' => [0 => 'edit', $this->paramsEncode(['id' => $entity->id,'institution_id' => $entity->institution_id, 'student_id'=>$entity->student_id]),
                'institution_id' => $entity->institution->id]
                ];
                $button['url']['action'] = $attr['action'];
                $button['attr']['title'] = $attr['title'];
                $button['label'] = $attr['icon'];

                $extra['toolbarButtons'][$key] = $button;
            }
        }

        // overwrite back button
        $btnAttr = [
            'class' => 'btn btn-xs btn-default',
            'data-toggle' => 'tooltip',
            'data-placement' => 'bottom',
            'escape' => false
        ];
        
        $extraButtons = [
            'back' => [
                'Institution' => ['Institutions', 'Institutions', 'index'],
                'action' => 'StudentProgrammes',
                'icon' => '<i class="fa kd-back"></i>',
                'title' => __('Back')
            ]
        ];
        foreach ($extraButtons as $key => $attr) {
            if ($this->AccessControl->check($attr['permission'])) {
                $button = [
                    'type' => 'button',
                    'attr' => $btnAttr,
                    'url' => [0 => 'index', $this->paramsEncode(['institution_id' => $entity->institution_id, 'student_id'=>$entity->student_id])]
                   // 'url' => [0 => 'index'] 
                ];
                $button['url']['action'] = $attr['action'];
                $button['attr']['title'] = $attr['title'];
                $button['label'] = $attr['icon'];

                $extra['toolbarButtons'][$key] = $button;
            }
        }
        // back button
        //POCOR-5671
    }

    public function onUpdateFieldEducationProgrammeId(EventInterface $event, array $attr, $action, ServerRequest $request)
    {   
        $EducationProgrammes = TableRegistry::getTableLocator()->get('Education.EducationProgrammes');
        $EducationSystems = TableRegistry::getTableLocator()->get('Education.EducationSystems');
        $EducationLevels = TableRegistry::getTableLocator()->get('Education.EducationLevels');
        $EducationCycles = TableRegistry::getTableLocator()->get('Education.EducationCycles');
        $AcademicPeriods = $attr['entity']['academic_period']->id;
        $getCycle = $EducationCycles ->find()
                    ->select([$EducationCycles->aliasField('id')])
                    ->leftJoin([$EducationLevels->getAlias() => $EducationLevels->getTable()], [
                                $EducationLevels->aliasField('id = ') . $EducationCycles->aliasField('education_level_id')
                    ])
                    ->leftJoin([$EducationSystems->getAlias() => $EducationSystems->getTable()], [
                                $EducationSystems->aliasField('id = ') . $EducationLevels->aliasField('education_system_id')
                    ])
                    ->where([$EducationSystems->aliasField('academic_period_id') => $AcademicPeriods]);
        $cycleId = [];
        if (!empty($getCycle)) {
            foreach ($getCycle as $key => $value) {
                $cycleId[] = $value->id;
            }
        }
        // Start: POCOR-6344
        $institution_id = (isset($attr['entity']->institution_id)) ? $attr['entity']->institution_id : 0;
        $instacademic_period_iditution_id = (isset($attr['entity']->academic_period_id)) ? $attr['entity']->academic_period_id : 0;
        $InstitutionGrades = TableRegistry::getTableLocator()->get('Institution.InstitutionGrades');
        $entity = $InstitutionGrades->find()->select(['programme_id'  => 'EducationProgrammes.id'])
                    ->innerJoin(['EducationGrades' => 'education_grades'], ['EducationGrades.id = '. $InstitutionGrades->aliasField('education_grade_id')])
                    ->LeftJoin(['EducationProgrammes' => 'education_programmes'],['EducationProgrammes.id = EducationGrades.education_programme_id'])
                    ->LeftJoin(['EducationCycles' => 'education_cycles'],['EducationCycles.id = EducationProgrammes.education_cycle_id'])
                    ->LeftJoin(['EducationLevels' => 'education_levels'],['EducationLevels.id = EducationCycles.education_level_id'])
                    ->LeftJoin(['EducationSystems' => 'education_systems'],['EducationSystems.id = EducationLevels.education_system_id'])
                    ->where([
                        $InstitutionGrades->aliasField('institution_id') => $institution_id,
                        'EducationSystems.academic_period_id' => $instacademic_period_iditution_id
                    ])->enableHydration(false)->toArray();
        if (empty($entity)) {
            $programmeOptions = [];
        } else {
        $programmeOptions = $EducationProgrammes
                ->find('list', ['keyField' => 'id', 'valueField' => 'cycle_programme_name'])
                ->contain(['EducationCycles'])
                //->where([$EducationProgrammes->aliasField('education_cycle_id IN') => $cycleId])
                ->where([$EducationProgrammes->aliasField('id IN') => array_unique(array_column($entity, 'programme_id'))])
                ->toArray();

        }
        // End: POCOR-6344
        if ($action == 'edit') {
            if ($attr['entity']->education_grade_id < 0 || $attr['entity']->education_grade_id == null) {
                $programmeId = $this->EducationGrades->find()->first()->education_programme_id;
            } else {
                $programmeId = $this->EducationGrades->get($attr['entity']->education_grade_id)->education_programme_id;
            }
            $attr['type'] = 'select';
            $attr['options'] = $programmeOptions;
            $attr['default'] = $programmeId;
            $attr['onChangeReload'] = 'changeEducationProgrammeId';

        }
        
        return $attr;
    }

    public function addEditOnChangeEducationProgrammeId(EventInterface $event, Entity $entity, ArrayObject $data, ArrayObject $options, ArrayObject $extra)
    {
        $request = $this->request;
        $queryParams = $request->getQueryParams();
        unset($queryParams['programme']);
        $request = $request->withQueryParams($queryParams);
        if ($request->is(['post', 'put'])) {
            if (array_key_exists($this->getAlias(), $request->getData())) {
                if (array_key_exists('education_programme_id', $request->getData()[$this->getAlias()])) {
                    $selectedGrade = $request->getData()[$this->getAlias()]['education_programme_id'];
                    $queryParams['programme'] = $selectedGrade;
                    $request = $request->withQueryParams($queryParams);
                }
            }
        }
    }

    public function onUpdateFieldEducationGradeId(EventInterface $event, array $attr, $action, ServerRequest $request)
    {
        $institution_id = (isset($attr['entity']->institution_id)) ? $attr['entity']->institution_id : 0;
        $instacademic_period_iditution_id = (isset($attr['entity']->academic_period_id)) ? $attr['entity']->academic_period_id : 0;
        $InstitutionGrades = TableRegistry::getTableLocator()->get('Institution.InstitutionGrades');
        $entity = $InstitutionGrades->find()->select(['grade_id' => $InstitutionGrades->aliasField('education_grade_id')])
                    ->innerJoin(['EducationGrades' => 'education_grades'], ['EducationGrades.id = '. $InstitutionGrades->aliasField('education_grade_id')])
                    ->LeftJoin(['EducationProgrammes' => 'education_programmes'],['EducationProgrammes.id = EducationGrades.education_programme_id'])
                    ->LeftJoin(['EducationCycles' => 'education_cycles'],['EducationCycles.id = EducationProgrammes.education_cycle_id'])
                    ->LeftJoin(['EducationLevels' => 'education_levels'],['EducationLevels.id = EducationCycles.education_level_id'])
                    ->LeftJoin(['EducationSystems' => 'education_systems'],['EducationSystems.id = EducationLevels.education_system_id'])
                    ->where([
                        $InstitutionGrades->aliasField('institution_id') => $institution_id,
                        'EducationSystems.academic_period_id' => $instacademic_period_iditution_id
                    ])->enableHydration(false)->toArray();
        $EducationGrades = TableRegistry::getTableLocator()->get('Education.EducationGrades');
        $EducationProgrammes = TableRegistry::getTableLocator()->get('Education.EducationProgrammes');
        // $selectedProgramme = $EducationProgrammes
        //                      ->find()
        //                     //  ->where([$EducationProgrammes->aliasField('id') => $request['data']['Transition']['education_programme_id']])->first()->id;
        //                      ->where([$EducationProgrammes->aliasField('id') => $request->getData('Transition.education_programme_id')])->first()->id;
        $requestData = $request->getData(); //POCOR-8713
        if (!empty($requestData)) {//die("if");
            $programmeId = $requestData['Transition']['education_programme_id'];
            $gradeOptions = $EducationGrades
                        ->find('list', ['keyField' => 'id', 'valueField' => 'name'])
                        ->contain(['EducationProgrammes'])
                        ->where([$EducationGrades->aliasField('education_programme_id') => $programmeId, $EducationGrades->aliasField('id IN') => array_unique(array_column($entity, 'grade_id'))])
                        ->toArray();
        } else {//die("else");
            $programmeId = $attr['entity']['education_grade']->education_programme_id;
            $gradeOptions = $EducationGrades
                        ->find('list', ['keyField' => 'id', 'valueField' => 'programme_grade_name'])
                        ->contain(['EducationProgrammes'])
                        ->where([$EducationGrades->aliasField('education_programme_id') => $programmeId, $EducationGrades->aliasField('id IN') => array_unique(array_column($entity, 'grade_id'))])
                        ->toArray();
        }
        if ($action == 'edit') {
            if ($attr['entity']->education_grade_id < 1 || $attr['entity']->education_grade_id == null) {
                $gradeId = $this->EducationGrades->find()->first();
            } else {
                $gradeId = $this->EducationGrades->get($attr['entity']->education_grade_id);
            }
            $attr['type'] = 'select';
            $attr['options'] = $gradeOptions;
            $attr['default'] = $gradeId;
            $attr['onChangeReload'] = 'changeEducationGradeId';
        }
        
        return $attr;
    }

    public function addEditOnChangeEducationGrade(EventInterface $event, Entity $entity, ArrayObject $data, ArrayObject $options, ArrayObject $extra)
    {
        $request = $this->request;
        $query = $request->getQueryParams();
        unset($query['grade']);
        $request = $request->withQueryParams($query);

        if ($request->is(['post', 'put'])) {
            if (array_key_exists($this->getAlias(), $request->getData())) {
                if (array_key_exists('education_grade_id', $request->getData()[$this->getAlias()])) {
                    $selectedGrade = $request->getData()[$this->getAlias()]['education_grade_id'];
                    $query['grade'] = $selectedGrade;
                    $request = $request->withQueryParams($query);
                }
            }
        }
    }


    public function editBeforeQuery(EventInterface $event, Query $query)
    {
        $query->contain(['Users', 'EducationGrades', 'AcademicPeriods', 'EducationGrades.EducationProgrammes']);
    }

    public function editAfterAction(EventInterface $event, Entity $entity, ArrayObject $extra)
    {
        $this->field('start_year', ['visible' => 'false']);
        $this->field('end_year', ['visible' => 'false']);

        // Start PHPOE-1897
        $statuses = $this->StudentStatuses->findCodeList();
        if ($entity->student_status_id != $statuses['CURRENT']) {
            $event->stopPropagation();
            $urlParams = $this->url('view');
            return $this->controller->redirect($urlParams);
        // End PHPOE-1897
        } else {
            $this->field('student_id', [
                'type' => 'readonly',
                'order' => 10,
                'attr' => ['value' => $entity->user->name_with_id]
            ]);
            //$this->field('academic_period_id', ['type' => 'select', 'entity' => $entity]);
            $this->field('academic_period_id', ['type' => 'readonly', 'attr' => ['value' => $entity->academic_period->name]]);
            $this->field('education_programme_id', ['type' => 'select', 'entity' => $entity]);
            $this->field('education_grade_id', ['type' => 'select', 'entity' => $entity, 'empty' => true]);
            $this->field('student_status_id', ['type' => 'hidden', 'attr' => ['value' => $entity->student_status->name]]);
            $this->field('start_date');
            $this->field('end_date');
        }

        // hide list button
        $btnAttr = [
            'class' => 'btn btn-xs btn-default',
            'data-toggle' => 'tooltip',
            'data-placement' => 'bottom',
            'escape' => false
        ];
        
        $extraButtons = [
            'list' => [
                'Institution' => ['Institutions', 'Institutions', 'StudentTransition'],
                'action' => 'StudentTransition',
                'icon' => '<i class="fa kd-lists"></i>',
                'title' => __('List')
            ]
        ];
        foreach ($extraButtons as $key => $attr) {
            if ($this->AccessControl->check($attr['permission'])) {
                $button = [
                    'type' => 'hidden',
                    'attr' => $btnAttr,
                    'url' =>  [0 => 'index', $this->paramsEncode(['institution_id' => $entity->institution_id, 'student_id'=>$entity->student_id])]//[0 => 'index'] 
                ];
                $button['url']['action'] = $attr['action'];
                $button['attr']['title'] = $attr['title'];
                $button['label'] = $attr['icon'];

                $extra['toolbarButtons'][$key] = $button;
            }
        }

        // overwrite back button
        $btnAttr = [
            'class' => 'btn btn-xs btn-default',
            'data-toggle' => 'tooltip',
            'data-placement' => 'bottom',
            'escape' => false
        ];
        
        $extraButtons = [
            'back' => [
                'Institution' => ['Institutions', 'Institutions', 'index'],
                'action' => 'StudentProgrammes',
                'icon' => '<i class="fa kd-back"></i>',
                'title' => __('Back')
            ]
        ];
        foreach ($extraButtons as $key => $attr) {
            if ($this->AccessControl->check($attr['permission'])) {
                $button = [
                    'type' => 'button',
                    'attr' => $btnAttr,
                    'url' =>  [0 => 'index', $this->paramsEncode(['institution_id' => $entity->institution_id, 'student_id'=>$entity->student_id])]//[0 => 'index'] 
                ];
                $button['url']['action'] = $attr['action'];
                $button['attr']['title'] = $attr['title'];
                $button['label'] = $attr['icon'];

                $extra['toolbarButtons'][$key] = $button;
            }
        }
        // back button
    }

    public function editAfterSave(EventInterface $event, Entity $entity, ArrayObject $requestData, ArrayObject $options)
    {
        // POCOR-9972: editAfterSave also runs when the save failed - only act on a saved record
        if ($entity->isNew() || !empty($entity->getErrors())) {
            return;
        }

        $classChanges = ['removed' => [], 'moved' => []];
        try {
            $this->getConnection()->transactional(function () use ($entity, &$classChanges) {
                $classChanges = $this->syncClassAndSubjectGrade($entity);
                $this->updatePreviousYearStatus($entity);
            });
        } catch (\Exception $e) {
            // the enrolment itself is already saved - report instead of an error page
            Log::write('error', 'POCOR-9972 Transition class/subject sync failed for institution_students '
                . $entity->id . ': ' . $e->getMessage());
            if (isset($this->Alert)) {
                $this->Alert->error(__('The class and subject records of the student could not be updated to the new grade. Please check them in the class.'), ['type' => 'text']);
            }
            return;
        }

        // code review: messages only once the changes are committed
        $this->alertClassChanges($classChanges);
    }

    private function alertClassChanges(array $classChanges): void
    {
        if (!isset($this->Alert)) {
            return;
        }
        if (!empty($classChanges['removed'])) {
            $this->Alert->warning(
                __('The student has been removed from the class') . ' ' . implode(', ', $classChanges['removed']) . ' '
                . __('and its subjects because the class could not keep the student under the new grade. Please assign the student to a class.'),
                ['type' => 'text']
            );
        }
        if (!empty($classChanges['moved'])) {
            // only auto-allocated subjects are added on a class assignment
            $this->Alert->info(
                __('The student has been moved to the new grade in the class') . ' ' . implode(', ', $classChanges['moved']) . ' '
                . __('with its auto-allocated subjects. Please assign any optional subjects of the new grade.'),
                ['type' => 'text']
            );
        }
    }

    /**
     * POCOR-9972: this screen saves institution_students under its own alias (Transition), so
     * the Model.Students.afterSave listeners that keep the class and subject records in step
     * never run, and the student stayed in the class and subjects under the old grade.
     *
     * Every current class record of the student in this institution and academic period with
     * another grade than the enrolment now follows the enrolment:
     * - the class offers the new grade: the student stays in the class under the new grade and
     *   gets the class's subjects of that grade (auto-allocated ones, as on any class
     *   assignment);
     * - otherwise the student is removed from the class and its subjects, with a message that
     *   they need assigning to a class.
     * Current subject records of another grade are removed. Assessment results are kept.
     * Checking against the enrolment grade (not only "the grade changed in this save") also
     * repairs records left wrong by earlier transitions: saving the Transition page again
     * fixes them.
     */
    private function syncClassAndSubjectGrade(Entity $entity): array
    {
        $ClassStudents = TableRegistry::getTableLocator()->get('Institution.InstitutionClassStudents');
        $SubjectStudents = TableRegistry::getTableLocator()->get('Institution.InstitutionSubjectStudents');
        $ClassGrades = TableRegistry::getTableLocator()->get('Institution.InstitutionClassGrades');
        $currentStatusId = $this->StudentStatuses->getIdByCode('CURRENT');
        $gradeId = (int)$entity->education_grade_id;
        $changes = ['removed' => [], 'moved' => []];

        // records of a grade the student is also enrolled in here (another current enrolment
        // in the same institution and year) belong to that enrolment - leave them
        $keepGradeIds = $this->find()
            ->select(['education_grade_id'])
            ->where([
                $this->aliasField('student_id') => $entity->student_id,
                $this->aliasField('institution_id') => $entity->institution_id,
                $this->aliasField('academic_period_id') => $entity->academic_period_id,
                $this->aliasField('student_status_id') => $currentStatusId,
                $this->aliasField('id') . ' <>' => $entity->id,
            ])
            ->enableHydration(false)
            ->all()
            ->extract('education_grade_id')
            ->toList();
        $keepGradeIds[] = $gradeId;

        $classRows = $ClassStudents->find()
            ->contain(['InstitutionClasses'])
            ->where([
                $ClassStudents->aliasField('student_id') => $entity->student_id,
                $ClassStudents->aliasField('institution_id') => $entity->institution_id,
                $ClassStudents->aliasField('academic_period_id') => $entity->academic_period_id,
                $ClassStudents->aliasField('student_status_id') => $currentStatusId,
                $ClassStudents->aliasField('education_grade_id') . ' NOT IN' => $keepGradeIds,
            ])
            ->all();

        $subjectWhere = [
            $SubjectStudents->aliasField('student_id') => $entity->student_id,
            $SubjectStudents->aliasField('institution_id') => $entity->institution_id,
            $SubjectStudents->aliasField('academic_period_id') => $entity->academic_period_id,
            $SubjectStudents->aliasField('student_status_id') => $currentStatusId,
        ];

        foreach ($classRows as $classRow) {
            $classId = $classRow->institution_class_id;
            $className = $classRow->has('institution_class') ? $classRow->institution_class->name : $classId;

            // the student's subjects in this class (deleted one by one: afterDelete updates
            // the subject's student counts)
            $classSubjects = $SubjectStudents->find()
                ->where($subjectWhere + [$SubjectStudents->aliasField('institution_class_id') => $classId])
                ->all();
            foreach ($classSubjects as $subjectRow) {
                $SubjectStudents->delete($subjectRow);
            }

            // afterDelete updates the class's student counts
            $ClassStudents->delete($classRow);

            $classOffersGrade = $ClassGrades->exists([
                $ClassGrades->aliasField('institution_class_id') => $classId,
                $ClassGrades->aliasField('education_grade_id') => $gradeId,
            ]);
            if (!$classOffersGrade) {
                $changes['removed'][] = $className;
                continue;
            }

            // code review: a record of the student under the new grade in this class already
            // exists (the class primary key is student + class + grade)
            $existing = $ClassStudents->find()
                ->select(['student_status_id'])
                ->where([
                    $ClassStudents->aliasField('student_id') => $entity->student_id,
                    $ClassStudents->aliasField('institution_class_id') => $classId,
                    $ClassStudents->aliasField('education_grade_id') => $gradeId,
                ])
                ->first();
            if (!empty($existing)) {
                if ($existing->student_status_id != $currentStatusId) {
                    // a historical (e.g. Withdrawn) record - kept as history, never deleted;
                    // it blocks a new record, so the student has to be assigned again
                    $changes['removed'][] = $className;
                }
                // otherwise the student is already in the class under the new grade
                continue;
            }

            // a new class record: InstitutionSubjectStudents adds the class's auto-allocated
            // subjects of the new grade, and the class counts are updated
            $ClassStudents->autoInsertClassStudent([
                'student_id' => $entity->student_id,
                'education_grade_id' => $gradeId,
                'institution_class_id' => $classId,
                'student_status_id' => $classRow->student_status_id,
                'institution_id' => $entity->institution_id,
                'academic_period_id' => $entity->academic_period_id,
                'next_institution_class_id' => $classRow->next_institution_class_id,
            ]);
            // autoInsertClassStudent() does not return the save result - if the record was
            // not saved the student is out of the class, so say so
            $reAdded = $ClassStudents->exists([
                $ClassStudents->aliasField('student_id') => $entity->student_id,
                $ClassStudents->aliasField('institution_class_id') => $classId,
                $ClassStudents->aliasField('education_grade_id') => $gradeId,
            ]);
            $changes[$reAdded ? 'moved' : 'removed'][] = $className;
        }

        // subjects of another grade left outside a class record
        $otherGradeSubjects = $SubjectStudents->find()
            ->where($subjectWhere + [$SubjectStudents->aliasField('education_grade_id') . ' NOT IN' => $keepGradeIds])
            ->all();
        foreach ($otherGradeSubjects as $subjectRow) {
            $SubjectStudents->delete($subjectRow);
        }

        return $changes;
    }

    /**
     * Status of the student's enrolment in this institution in the previous academic year:
     * Repeated for the same grade (or a lower one), Promoted for a higher grade of the same
     * programme, Transferred for another programme.
     *
     * POCOR-9972: each academic year has its own copy of the education structure (e.g. Primary
     * Grade 1 is grade 558 in 2025-2026 and 669 in 2026-2027), so the programme and grade ids of
     * two years never match and every transition fell into "Transferred". Compare the codes
     * instead. The previous year was also found as id - 1, which assumes consecutive ids.
     */
    private function updatePreviousYearStatus(Entity $entity): void
    {
        $InstitutionStudents = TableRegistry::getTableLocator()->get('Institution.Students');
        $EducationGrades = TableRegistry::getTableLocator()->get('Education.EducationGrades');

        $previousYearId = $this->getPreviousAcademicPeriodId($entity->academic_period_id);
        if (empty($previousYearId)) {
            return;
        }

        $previous = $InstitutionStudents->find()
            ->select([
                'id' => $InstitutionStudents->aliasField('id'),
                'student_status_id' => $InstitutionStudents->aliasField('student_status_id'),
                'start_date' => $InstitutionStudents->aliasField('start_date'),
                'grade_code' => 'EducationGrades.code',
                'grade_name' => 'EducationGrades.name',
                'grade_order' => 'EducationGrades.order',
                'programme_code' => 'EducationProgrammes.code',
                'programme_name' => 'EducationProgrammes.name',
                'same_grade_promotion' => 'EducationProgrammes.same_grade_promotion',
            ])
            ->innerJoin(['EducationGrades' => 'education_grades'], [
                'EducationGrades.id = ' . $InstitutionStudents->aliasField('education_grade_id')
            ])
            ->innerJoin(['EducationProgrammes' => 'education_programmes'], [
                'EducationProgrammes.id = EducationGrades.education_programme_id'
            ])
            ->where([
                $InstitutionStudents->aliasField('student_id') => $entity->student_id,
                $InstitutionStudents->aliasField('academic_period_id') => $previousYearId,
                $InstitutionStudents->aliasField('institution_id') => $entity->institution_id,
            ])
            ->order([$InstitutionStudents->aliasField('start_date') => 'DESC'])
            ->enableHydration(false)
            ->first();

        $current = $EducationGrades->find()
            ->select([
                'grade_code' => $EducationGrades->aliasField('code'),
                'grade_name' => $EducationGrades->aliasField('name'),
                'grade_order' => $EducationGrades->aliasField('order'),
                'programme_code' => 'EducationProgrammes.code',
                'programme_name' => 'EducationProgrammes.name',
                'same_grade_promotion' => 'EducationProgrammes.same_grade_promotion',
            ])
            ->innerJoin(['EducationProgrammes' => 'education_programmes'], [
                'EducationProgrammes.id = ' . $EducationGrades->aliasField('education_programme_id')
            ])
            ->where([$EducationGrades->aliasField('id') => $entity->education_grade_id])
            ->enableHydration(false)
            ->first();

        if (empty($previous) || empty($current)) {
            return;
        }

        // code review: a real transfer out of this institution last year - the student was
        // enrolled at another institution, starting after this enrolment started. A transfer
        // INTO this institution (the other enrolment started before) is not one.
        $transferredOut = $InstitutionStudents->exists([
            $InstitutionStudents->aliasField('student_id') => $entity->student_id,
            $InstitutionStudents->aliasField('academic_period_id') => $previousYearId,
            $InstitutionStudents->aliasField('institution_id') . ' <>' => $entity->institution_id,
            $InstitutionStudents->aliasField('start_date') . ' >' => $previous['start_date'],
        ]);

        $statusCode = self::previousYearStatusCode(
            $this->StudentStatuses->get($previous['student_status_id'])->code,
            $previous,
            $current,
            $transferredOut,
            // POCOR-4746: Student Promotion reads the flag from the from-grade's programme
            // (last year's) - honour it when set on either year's programme
            !empty($previous['same_grade_promotion']) || !empty($current['same_grade_promotion'])
        );
        if ($statusCode === null) {
            return;
        }

        $InstitutionStudents->updateAll(
            ['student_status_id' => $this->StudentStatuses->getIdByCode($statusCode)],
            ['id' => $previous['id']]
        );
    }

    /**
     * POCOR-9972: the status code the previous year's enrolment should get, or null to leave it.
     * Only a status a grade change decides is overwritten: Promoted, Repeated, or a Transferred
     * that is not a real transfer out of the institution (code review: e.g. the student left
     * mid-year and came back - that transfer stays). Enrolled, Withdrawn, Graduated and any other
     * status are left as they are.
     *
     * @param string $previousStatusCode student_statuses.code of the previous year's enrolment
     * @param array $previous grade_code, grade_name, grade_order, programme_code, programme_name
     * @param array $current the same keys for the grade of the current enrolment
     * @param bool $transferredOut the student moved to another institution during that year
     * @param bool $sameGradePromotion the programme promotes into the same-named grade
     *   (education_programmes.same_grade_promotion = 1)
     */
    public static function previousYearStatusCode(string $previousStatusCode, array $previous, array $current, bool $transferredOut, bool $sameGradePromotion = false): ?string
    {
        if (!in_array($previousStatusCode, ['PROMOTED', 'REPEATED', 'TRANSFERRED'])) {
            return null;
        }
        if ($previousStatusCode === 'TRANSFERRED' && $transferredOut) {
            return null;
        }

        $sameProgramme = self::educationKey($previous, 'programme') === self::educationKey($current, 'programme');
        if (!$sameProgramme) {
            return 'TRANSFERRED';
        }
        $sameGrade = self::educationKey($previous, 'grade') === self::educationKey($current, 'grade');
        // code review: with same-grade promotion (POCOR-4746) Student Promotion sets Promoted and
        // moves the student into the same-named grade - that is a promotion, not a repeat
        if ($sameGrade && $sameGradePromotion && $previousStatusCode === 'PROMOTED') {
            return null;
        }
        if ($sameGrade || $current['grade_order'] < $previous['grade_order']) {
            return 'REPEATED';
        }
        return 'PROMOTED';
    }

    // POCOR-9972: what identifies a programme / grade across academic years - its code, or its
    // name when it has no code
    private static function educationKey(array $row, string $type): string
    {
        $code = trim((string)$row[$type . '_code']);
        return strtolower($code !== '' ? $code : trim((string)$row[$type . '_name']));
    }

    // POCOR-9972: the academic period of the same level that starts right before this one
    private function getPreviousAcademicPeriodId($academicPeriodId)
    {
        $AcademicPeriods = TableRegistry::getTableLocator()->get('AcademicPeriod.AcademicPeriods');
        $current = $AcademicPeriods->find()
            ->select(['start_date', 'academic_period_level_id'])
            ->where([$AcademicPeriods->aliasField('id') => $academicPeriodId])
            ->first();
        if (empty($current) || empty($current->start_date)) {
            return null;
        }

        $previous = $AcademicPeriods->find()
            ->select(['id'])
            ->where([
                $AcademicPeriods->aliasField('academic_period_level_id') => $current->academic_period_level_id,
                $AcademicPeriods->aliasField('start_date') . ' <' => $current->start_date,
            ])
            ->order([$AcademicPeriods->aliasField('start_date') => 'DESC'])
            ->first();

        return !empty($previous) ? $previous->id : null;
    }
}
