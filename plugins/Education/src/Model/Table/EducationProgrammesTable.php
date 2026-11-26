<?php

namespace Education\Model\Table;

use ArrayObject;
use Cake\ORM\Query;
use Cake\Event\EventInterface;
use Cake\ORM\Entity;
use Cake\ORM\TableRegistry;
use Cake\Validation\Validator;
use App\Model\Traits\HtmlTrait;
use App\Model\Table\ControllerActionTable;
use Cake\Http\ServerRequest;

class EducationProgrammesTable extends ControllerActionTable {

    use HtmlTrait;

    private $_contain = ['EducationNextProgrammes._joinData'];
    private $_fieldOrder = ['academic_period',
        'code',
        'name',
        'duration',
        'visible',
        'education_field_of_study_id',
        'education_cycle_id',
        'education_certification_id',
        'same_grade_promotion',
        'limit_student_admission_first_grade', //POCOR-9925
        'next_programme_option_id',
        'next_programmes'];//POCOR-4746 //POCOR-9485
    private  $arrayNextProgrammes = []; // POCOR-9403
    public function initialize(array $config): void {
        parent::initialize($config);
        $this->belongsTo('EducationCycles', ['className' => 'Education.EducationCycles']);
        $this->belongsTo('EducationCertifications', ['className' => 'Education.EducationCertifications']);
        $this->belongsTo('EducationFieldOfStudies', ['className' => 'Education.EducationFieldOfStudies']);
        $this->hasMany('EducationGrades', ['className' => 'Education.EducationGrades']);

        $this->belongsToMany('EducationNextProgrammes', [
            'className' => 'Education.EducationNextProgrammes',
            'joinTable' => 'education_programmes_next_programmes',
            'foreignKey' => 'education_programme_id',
            'targetForeignKey' => 'next_programme_id',
            'through' => 'Education.EducationProgrammesNextProgrammes',
            'dependent' => true,
        ]);

        if ($this->behaviors()->has('Reorder')) {
            $reorderBehavior = $this->behaviors()->get('Reorder');
        	$reorderBehavior->setConfig('filter', 'education_cycle_id');
        }
        if ($this->behaviors()->has('ControllerAction')) {
            $controllerActionBehavior = $this->behaviors()->get('ControllerAction');
            $controllerActionBehavior->setConfig(['actions' => ['reorder' => false]]);
        }
        $this->addBehavior('Configuration.CallWebhook', // POCOR-9403
            [
                'entity_create' => 'education_programme_create',
                'entity_delete' => 'education_programme_delete',
                'entity_update' => 'education_programme_update',
                'table_alias' => 'Education.EducationProgrammes',
                'contain' => ['EducationNextProgrammes']
            ]
        ); // for webhook

        $this->setDeleteStrategy('restrict');
    }

    /*public function validationDefault(Validator $validator): Validator {
        $validator = parent::validationDefault($validator);
        if (isset($this->action) && $this->action == 'add') {
            return $validator
                        ->add('code', 'ruleUnique', [
                            //'rule' => 'validateUnique',
                            'rule' => 'educationProgrammesCode',
                            'provider' => 'table'
            ]);
        } else {
            return $validator;
        }
    }*/

    public function beforeAction(EventInterface $event, ArrayObject $extra) {
        if ($this->action != 'index') {
            $this->field('academic_period', ['before' => 'code']); // POCOR-9485: show which period this programme belongs to
            $this->field('same_grade_promotion');//POCOR-4746
            //POCOR-9925: per-programme replacement for the old system-wide "Limit student addition to first grade only"
            $this->field('limit_student_admission_first_grade', ['after' => 'same_grade_promotion']);
            $this->field('next_programme_option_id', ['before' => 'same_grade_promotion']); // POCOR-9485
            $this->field('next_programmes', ['after' => 'next_programme_option_id',
                'type' => 'custom_next_programme',
                'valueClass' => 'table-full-width'
                ]);
        }
    }

    public function afterAction(EventInterface $event, ArrayObject $extra) {
        $this->setFieldOrder($this->_fieldOrder);
    }

    // POCOR-9485: pass the entity through so onUpdateFieldAcademicPeriod can resolve
    // the readonly period name from the currently-picked cycle on BOTH add and edit
    // (edit needs it for the initial render; add needs it after the cycle onChangeReload).
    // View uses onGetAcademicPeriod (entity arrives natively).
    public function addEditAfterAction(EventInterface $event, Entity $entity, ArrayObject $extra) {
        $this->field('academic_period', ['entity' => $entity]);
    }

    public function indexBeforeAction(EventInterface $event, ArrayObject $extra) {
        $this->fields['education_field_of_study_id']['sort'] = ['field' => 'EducationFieldOfStudies.name'];
        $this->fields['education_cycle_id']['sort'] = ['field' => 'EducationCycles.name'];
        $this->fields['education_certification_id']['sort'] = ['field' => 'EducationCertifications.name'];
        $this->field('same_grade_promotion',['visible'=>'hidden']);//POCOR-4746
        $this->field('next_programme_option_id', ['visible' => false]); // POCOR-9485: hide from index list
        $this->field('limit_student_admission_first_grade', ['visible' => false]); //POCOR-9925: hide from index list
        // Start POCOR-5188
		$is_manual_exist = $this->getManualUrl('Administration','Education Programmes','Education');
		if(!empty($is_manual_exist)){
			$btnAttr = [
				'class' => 'btn btn-xs btn-default icon-big',
				'data-toggle' => 'tooltip',
				'data-placement' => 'bottom',
				'escape' => false,
				'target'=>'_blank'
			];

			$helpBtn['url'] = $is_manual_exist['url'];
			$helpBtn['type'] = 'button';
			$helpBtn['label'] = '<i class="fa fa-question-circle"></i>';
			$helpBtn['attr'] = $btnAttr;
			$helpBtn['attr']['title'] = __('Help');
			$extra['toolbarButtons']['help'] = $helpBtn;
		}
		// End POCOR-5188
    }


    public function afterDelete(EventInterface $event, Entity $entity, ArrayObject $options): void
    {
        // Always perform related child cleanup
        $this->deleteChildProgrammes($entity); // POCOR-9403 cleancoded

    }

    //
    /**
     * Delete child entries from EducationProgrammesNextProgrammes when a programme is removed.
     */
    private function deleteChildProgrammes(Entity $entity): void
    {
        $EducationProgrammesNextProgrammes = TableRegistry::getTableLocator()
            ->get('Education.EducationProgrammesNextProgrammes');

        $EducationProgrammesNextProgrammes->deleteAll([
            $EducationProgrammesNextProgrammes->aliasField('next_programme_id') => $entity->id,
        ]);
    }

    public function indexBeforeQuery(EventInterface $event, Query $query, ArrayObject $extra) {
        $serverRequest = $this->request;
        /*list($academicPeriodOptions, $selectedAcademicPeriod, $levelOptions, $selectedLevel, $cycleOptions, $selectedCycle) = array_values($this->getSelectOptions());
        $this->controller->set(compact('academicPeriodOptions', 'selectedAcademicPeriod','levelOptions', 'selectedLevel', 'cycleOptions', 'selectedCycle'));
        $extra['elements']['controls'] = ['name' => 'Education.controls', 'data' => [], 'options' => [], 'order' => 1];
        $query->where([$this->aliasField('education_cycle_id') => $selectedCycle]);*/

        // Academic period filter
        $EducationSystems = TableRegistry::getTableLocator()->get('Education.EducationSystems');
        $academicPeriodOptions = $this->EducationCycles->EducationLevels->EducationSystems->AcademicPeriods->getYearList(['isEditable' => true]);
        $selectedAcademicPeriod = !is_null($serverRequest->getQuery('academic_period_id')) ? $serverRequest->getQuery('academic_period_id') : $this->EducationCycles->EducationLevels->EducationSystems->AcademicPeriods->getCurrentYear();
        $this->controller->set(compact('academicPeriodOptions', 'selectedAcademicPeriod'));
        $where[$EducationSystems->aliasField('academic_period_id')] = $selectedAcademicPeriod;

        //level filter
        $levelOptions = $this->EducationCycles->EducationLevels->getEducationLevelOptions($selectedAcademicPeriod);
        if (!empty($levelOptions)) {
            $selectedLevel = !empty($serverRequest->getQuery('level')) ? $serverRequest->getQuery('level') : key($levelOptions);
        } else{
            $levelOptions = ['0' => '-- '.__('No Education Level').' --'] + $levelOptions;
            $selectedLevel = !empty($serverRequest->getQuery('level')) ?$serverRequest->getQuery('level') : 0;
        }

        $this->controller->set(compact('levelOptions', 'selectedLevel'));

        $cycleOptions = $this->EducationCycles
                ->find('list')
                ->find('visible')
                ->find('order')
                ->where([$this->EducationCycles->aliasField('education_level_id') => $selectedLevel])
                ->toArray();
        $selectedCycle = !is_null($serverRequest->getQuery('cycle')) ? $serverRequest->getQuery('cycle') : key($cycleOptions);

        $cycleOptions = $cycleOptions;
        if (!empty($cycleOptions)) {
            $selectedCycle = !empty($serverRequest->getQuery('cycle')) ? $serverRequest->getQuery('cycle') : key($cycleOptions);
        } else{
            $cycleOptions = ['0' => '-- '.__('No Education Cycle').' --'] + $cycleOptions;
            $selectedCycle = !empty($serverRequest->getQuery('cycle')) ? $serverRequest->getQuery('cycle') : 0;
        }

        $this->controller->set(compact('cycleOptions', 'selectedCycle'));
        $extra['elements']['controls'] = ['name' => 'Education.controls', 'data' => [], 'options' => [], 'order' => 1];
        $query->where([$this->aliasField('education_cycle_id') => $selectedCycle])
                        ->order([$this->aliasField('order') => 'ASC']);



        $sortList = ['order','code', 'name', 'EducationFieldOfStudies.name', 'EducationCycles.name', 'EducationCertifications.name'];
        if (array_key_exists('sortWhitelist', $extra['options'])) {
            $sortList = array_merge($extra['options']['sortWhitelist'], $sortList);
        }
        $extra['options']['sortWhitelist'] = $sortList;
    }

    public function addEditBeforeAction(EventInterface $event, ArrayObject $extra) {
        $this->field('education_cycle_id');
        $this->fields['next_programme_option_id']['type'] = 'select'; // POCOR-9485
        $this->fields['education_field_of_study_id']['type'] = 'select';
        $this->fields['education_certification_id']['type'] = 'select';
        $this->fields['same_grade_promotion']['type'] = 'select';//POCOR-4746
        $this->fields['limit_student_admission_first_grade']['type'] = 'select';//POCOR-9925
    }

    public function onUpdateFieldEducationCycleId(EventInterface $event, array $attr, $action, ServerRequest $request) {
        //POCOR-5908 starts
        list(,,,, $cycleOptions, $selectedCycle) = array_values($this->getSelectOptions());
        //POCOR-5908 ends
        $attr['options'] = $cycleOptions;
        if ($action == 'add') { //POCOR-8644 add select option
            $attr['type'] = 'select';
            //$attr['default'] =   $selectedCycle;
            $attr['options'] = ['' => '-- ' . __('Select') . ' --'] + $cycleOptions;
        }
        // POCOR-9485: reload on cycle change so the Academic Period readonly field
        // refreshes immediately on both add and edit (was previously add-only).
        if ($action == 'add' || $action == 'edit') {
            $attr['onChangeReload'] = true;
        }

        return $attr;
    }

    public function deleteOnInitialize(EventInterface $event, Entity $entity, Query $query, ArrayObject $extra) {
        $query->where([$this->aliasField('education_cycle_id') => $entity->education_cycle_id]);
    }

    public function findWithCycle(Query $query, array $options) {
        return $query
                        ->contain(['EducationCycles'])
                        ->order(['EducationCycles.order' => 'ASC', $this->aliasField('order') => 'ASC']);
    }

    public function findAvailableProgrammes(Query $query, array $options) {
        $EducationCycles = TableRegistry::getTableLocator()->get('Education.EducationCycles');
        $EducationLevels = TableRegistry::getTableLocator()->get('Education.EducationLevels');

        return $query
                        ->find('visible')
                        ->innerJoin(
                                [$EducationCycles->getAlias() => $EducationCycles->getTable()], [
                            $EducationCycles->aliasField('id =') . $this->aliasField('education_cycle_id'),
                            $EducationCycles->aliasField('visible') => 1
                                ]
                        )
                        ->innerJoin(
                                [$EducationLevels->getAlias() => $EducationLevels->getTable()], [
                            $EducationLevels->aliasField('id =') . $EducationCycles->aliasField('education_level_id'),
                            $EducationLevels->aliasField('visible') => 1
                                ]
                        )
                        ->order([
                            $EducationLevels->aliasField('order') => 'ASC',
                            $EducationCycles->aliasField('order') => 'ASC',
                            $this->aliasField('order') => 'ASC'
        ]);
    }

    public function getSelectOptions() {
        // Academic period filter
        $EducationSystems = TableRegistry::getTableLocator()->get('Education.EducationSystems');
        $academicPeriodOptions = $this->EducationCycles->EducationLevels->EducationSystems->AcademicPeriods->getYearList(['isEditable' => true]);
        $selectedAcademicPeriod = !is_null($this->request->getQuery('academic_period_id')) ? $this->request->getQuery('academic_period_id') : $this->EducationCycles->EducationLevels->EducationSystems->AcademicPeriods->getCurrentYear();
        $where[$EducationSystems->aliasField('academic_period_id')] = $selectedAcademicPeriod;

        $levelOptions = $this->EducationCycles->EducationLevels->getLevelOptions($selectedAcademicPeriod);

        // POCOR-5973 starts
        $selectedLevel = !is_null($this->request->getQuery('level')) ? (array)$this->request->getQuery('level') : array_keys($levelOptions);

        // POCOR-8735 -- Check Conditions for where
        if (!empty($selectedLevel)) {
            $cycleOptions = $this->EducationCycles
                ->find('list')
                ->find('visible')
                ->find('order')
                ->where([$this->EducationCycles->aliasField('education_level_id') . ' IN' => $selectedLevel])
                ->toArray();
        } else {
            $cycleOptions = [];
        }
        // POCOR-5973 ends

        $selectedCycle = !is_null($this->request->getQuery('cycle')) ? $this->request->getQuery('cycle') : key($cycleOptions);

        return compact('academicPeriodOptions', 'selectedAcademicPeriod', 'levelOptions', 'selectedLevel', 'cycleOptions', 'selectedCycle');
    }

    // POCOR-9403 cleancoded

    public function onGetCustomNextProgrammeElement(EventInterface $event, $action, $entity, $attr, $options = [])
    {
        $EducationProgrammesNextProgrammes = TableRegistry::get('Education.EducationProgrammesNextProgrammes');

        switch ($action) {
            case 'index':
                $attr['value'] = $this->countNextProgrammes($entity->id);
                break;

            case 'view':
                $attr = $this->buildViewTable($entity, $attr);
                break;

            case 'edit':
            case 'add':
                $attr = $this->buildEditAddTable($event, $entity, $attr);
                break;
        }

        return $event->getSubject()->renderElement('Education.next_programmes', ['attr' => $attr]);
    }

    private function countNextProgrammes(int $programmeId): int
    {
        return TableRegistry::get('Education.EducationProgrammesNextProgrammes')
            ->find()
            ->where(['education_programme_id' => $programmeId])
            ->count();
    }

    private function buildViewTable($entity, array $attr): array
    {
        $attr['tableHeaders'] = [__('Cycle - (Programme)')];
        $attr['tableCells'] = [];

        $nextProgrammes = $entity->education_next_programmes ?? [];

        foreach ($nextProgrammes as $item) {
            if (empty($item->_joinData?->next_programme_id)) {
                continue;
            }

            $programme = $this->find()
                ->contain(['EducationCycles'])
                ->where([$this->aliasField('id') => $item->_joinData->next_programme_id])
                ->first();

            if ($programme) {
                $attr['tableCells'][] = [$programme->cycle_programme_name];
            }
        }

        return $attr;
    }

    private function buildEditAddTable(EventInterface $event, $entity, array $attr): array
    {
        $requestData = $this->request->getData()[$this->getAlias()] ?? [];
        $form = $event->getSubject()->Form;
        $cycleId = $requestData['education_cycle_id'];
        if (empty($cycleId)) {
            $cycleId = $entity->education_cycle_id;
        }
        if (empty($cycleId)) {
            return $attr;
        }

        [$academicPeriodId, $cycleInfo] = $this->getCycleAndLevelInfo($cycleId);
        if (empty($cycleInfo)) {
            return $attr;
        }

        $nextProgrammeOptions = $this->getNextProgrammeOptions($cycleInfo, $academicPeriodId);

        $arrayNextProgrammes = $this->collectSelectedNextProgrammes($entity);

        // Build table rows
        [$headers, $cells] = $this->buildProgrammeTableRows($form, $attr['model'], $arrayNextProgrammes, $nextProgrammeOptions);

        $attr['tableHeaders'] = $headers;
        $attr['tableCells'] = $cells;

        // Add "Add Next Programme" dropdown
        $nextProgrammeOptions[0] = "-- " . __('Add Next Programme') . " --";
        ksort($nextProgrammeOptions);
        $attr['options'] = $nextProgrammeOptions;

        return $attr;
    }

    /**
     * Collects selected next programmes from the entity or request data.
     * Supports cumulative additions across reloads.
     */
    /**
     * Collects selected next programmes from the entity or request data.
     * Supports cumulative additions and caches within request.
     */
    private function collectSelectedNextProgrammes($entity): array
    {
        // Initialize persistent cache per request
        if (!property_exists($this, 'arrayNextProgrammes')) {
            $this->arrayNextProgrammes = [];
        }

        $arrayNextProgrammes = $this->arrayNextProgrammes;

        $EducationProgrammes = TableRegistry::getTableLocator()->get('Education.EducationProgrammes');
        $EducationProgrammesNext = TableRegistry::getTableLocator()->get('Education.EducationProgrammesNextProgrammes');

        // Load existing ones from DB only on GET — on POST/PUT the hidden fields are the source of truth.
        // Loading from DB on POST causes deleted rows to reappear because the DB still holds old data.
        if (empty($arrayNextProgrammes) && !empty($entity->id) && !$this->request->is(['post', 'put'])) {
            $existingRows = $EducationProgrammesNext
                ->find()
                ->select([
                    $EducationProgrammesNext->aliasField('id'),
                    $EducationProgrammesNext->aliasField('next_programme_id'),
                ])
                ->where([
                    $EducationProgrammesNext->aliasField('education_programme_id') => $entity->id,
                ])
                ->enableHydration(false)
                ->all()
                ->toArray();

            if ($existingRows) {
                $nextIds = array_column($existingRows, 'next_programme_id');

                $existingProgrammes = $EducationProgrammes->find()
                    ->where([$EducationProgrammes->aliasField('id IN') => $nextIds])
                    ->contain(['EducationCycles'])
                    ->all();

                foreach ($existingProgrammes as $programme) {
                    $arrayNextProgrammes[$programme->id] = [
                        'id'                     => $programme->id,
                        'education_programme_id' => $entity->id,
                        'next_programme_id'      => $programme->id,
                        'name'                   => $programme->cycle_programme_name,
                    ];
                }
            }
            $this->arrayNextProgrammes = $arrayNextProgrammes;
        }

        // If POST / PUT — merge what's in the current form (hidden fields)
        if ($this->request->is(['post', 'put'])) {
            $requestData = (array)$this->request->getData();

            // Existing ones already shown in the table
            $posted = $requestData[$this->getAlias()]['education_next_programmes'] ?? [];
//            dd($requestData[$this->getAlias()]);
            foreach ($posted as $obj) {
                if (!empty($obj['_joinData'])) {
                    $joinData = $obj['_joinData'];
                    $id = $joinData['next_programme_id'] ?? null;
                    if ($id && !isset($arrayNextProgrammes[$id])) {
                        $arrayNextProgrammes[$id] = $joinData;
                    }
                }
            }

            // Add the new selection (dropdown)
            $nextProgrammeId = $requestData[$this->getAlias()]['next_programme_id'] ?? null;
            if (!empty($nextProgrammeId) && !isset($arrayNextProgrammes[$nextProgrammeId])) {
                $programmeObj = $EducationProgrammes->find()
                    ->where([$EducationProgrammes->aliasField('id') => $nextProgrammeId])
                    ->contain(['EducationCycles'])
                    ->first();

                if ($programmeObj) {
                    $arrayNextProgrammes[$programmeObj->id] = [
                        'education_programme_id' => $entity->id,
                        'next_programme_id'      => $programmeObj->id,
                        'name'                   => $programmeObj->cycle_programme_name,
                    ];
                }
            }
        }

        // Cache for next use within same request
        $this->arrayNextProgrammes = $arrayNextProgrammes;

        // Return flat array for table rendering
        return array_values($arrayNextProgrammes);
    }

    private function getCycleAndLevelInfo($cycleId): array
    {
        $EducationCycles  = TableRegistry::getTableLocator()->get('Education.EducationCycles');
        $EducationLevels  = TableRegistry::getTableLocator()->get('Education.EducationLevels');
        $EducationSystems = TableRegistry::getTableLocator()->get('Education.EducationSystems');

        $cycleRecord = $EducationCycles->find()
            ->select([
                'education_level_id' => $EducationCycles->aliasField('education_level_id'),
                'cycle_order'        => $EducationCycles->aliasField('order'),
                'level_order'        => $EducationLevels->aliasField('order'),
                'level_id'           => $EducationLevels->aliasField('id'),
                'system_id'          => $EducationSystems->aliasField('id'),
                // Use the academic period that owns this programme's education system,
                // not the system-wide current period (POCOR-9485 fix).
                'academic_period_id' => $EducationSystems->aliasField('academic_period_id'),
            ])
            ->innerJoin(
                [$EducationLevels->getAlias() => $EducationLevels->getTable()],
                [
                    $EducationLevels->aliasField('id =') . $EducationCycles->aliasField('education_level_id'),
                    $EducationLevels->aliasField('visible') => 1,
                ]
            )
            ->innerJoin(
                [$EducationSystems->getAlias() => $EducationSystems->getTable()],
                [
                    $EducationSystems->aliasField('id =') . $EducationLevels->aliasField('education_system_id'),
                    $EducationSystems->aliasField('visible') => 1,
                ]
            )
            ->where([$EducationCycles->aliasField('id') => $cycleId])
            ->enableHydration(false)
            ->first();

        $academicPeriodId = is_array($cycleRecord) ? (int)($cycleRecord['academic_period_id'] ?? 0) : 0;
        return [$academicPeriodId, $cycleRecord];
    }

    private function getNextProgrammeOptions($cycleInfo, $academicPeriodId): array
    {
        $academicPeriodId = $academicPeriodId ?? 0;

        $AcademicPeriods = $this->EducationCycles->EducationLevels->EducationSystems->AcademicPeriods;
        $nextAcademicPeriodId = $AcademicPeriods->getNextAcademicPeriodId($academicPeriodId) ?? $AcademicPeriods->getCurrent();

        // 1) Build excluded IDs as a simple array [1,2,3]
        $EducationSystems     = TableRegistry::getTableLocator()->get('Education.EducationSystems');
        $EducationLevels      = TableRegistry::getTableLocator()->get('Education.EducationLevels');
        $EducationCycles      = TableRegistry::getTableLocator()->get('Education.EducationCycles');
        $EducationProgrammes  = TableRegistry::getTableLocator()->get('Education.EducationProgrammes');

// If you previously aliased the table as "EducationProgrammesClone", keep it consistent
//        $EducationProgrammes->setAlias('EducationProgrammesClone');

        $excludedIds = $EducationProgrammes->find()
            ->innerJoin(
                [$EducationCycles->getAlias() => $EducationCycles->getTable()],
                [
                    $EducationCycles->aliasField('id =') . $EducationProgrammes->aliasField('education_cycle_id'),
                ]
            )
            ->select(['id' => $EducationProgrammes->aliasField('id')]) // alias to plain "id" for easy extract()
            ->where([
                $EducationCycles->aliasField('order <=')          => $cycleInfo['cycle_order'],
                $EducationCycles->aliasField('education_level_id') => $cycleInfo['level_id'],
            ])
            ->enableHydration(false)
            ->all()
            ->extract('id')
            ->toList(); // -> e.g. [1,2,3]

// 2) Main query using NOT IN (only if list is non-empty)
        $query = $EducationSystems->find('list', [
            'keyField'   => 'programme_id',
            'valueField' => 'cycle_programme_name',
        ])
            ->find('visible')
            ->innerJoin(
                [$EducationLevels->getAlias() => $EducationLevels->getTable()],
                [
                    $EducationLevels->aliasField('education_system_id =') . $EducationSystems->aliasField('id'),
                    $EducationLevels->aliasField('visible') => 1,
                ]
            )
            ->innerJoin(
                [$EducationCycles->getAlias() => $EducationCycles->getTable()],
                [
                    $EducationCycles->aliasField('education_level_id =') . $EducationLevels->aliasField('id'),
                    $EducationCycles->aliasField('visible') => 1,
                ]
            )
            ->innerJoin(
                [$EducationProgrammes->getAlias() => $EducationProgrammes->getTable()],
                [
                    $EducationProgrammes->aliasField('education_cycle_id =') . $EducationCycles->aliasField('id'),
                    $EducationProgrammes->aliasField('visible') => 1,
                ]
            )
            ->select([
                'programme_id' => $EducationProgrammes->aliasField('id'),
                'cycle_programme_name' => $EducationSystems->query()->newExpr()->add([
                    'CONCAT(' .
                    $EducationSystems->aliasField('name') . ', " - ", ' .
                    $EducationCycles->aliasField('name') . ', " - (", ' .
                    $EducationProgrammes->aliasField('name') . ', ")"' .
                    ')'
                ])
            ])
            ->where([
                $EducationSystems->aliasField('academic_period_id') => $nextAcademicPeriodId,
                $EducationLevels->aliasField('order >=')            => $cycleInfo['level_order'],
            ])
            ->order([
                $EducationSystems->aliasField('order')    => 'ASC',
                $EducationLevels->aliasField('order')     => 'ASC',
                $EducationCycles->aliasField('order')     => 'ASC',
                $EducationProgrammes->aliasField('order') => 'ASC',
            ]);

// Add NOT IN only when needed (avoid empty IN () SQL)
        if (!empty($excludedIds)) {
            $query->andWhere([
                $EducationProgrammes->aliasField('id NOT IN') => $excludedIds,
            ]);
        }

        $result = $query->enableHydration(false)->toArray();

        return $result;
    }

    private function buildProgrammeTableRows($form, string $model, array $programmes, array &$options): array
    {
        $headers = [__('Cycle - (Programme)'), ''];
        $cells = [];
        $count = 0;

        foreach ($programmes as $obj) {
            $prefix = $model . ".education_next_programmes.{$count}";
            $joinPrefix = "{$prefix}._joinData";

            $id = $obj['next_programme_id'] ?? null;
            $name = $obj['name'] ?? null;

            $hidden = implode('', [
                $form->hidden("{$prefix}.id", ['value' => $id]),
                $form->hidden("{$joinPrefix}.name", ['value' => $name]),
                $form->hidden("{$joinPrefix}.education_programme_id", ['value' => $obj['education_programme_id'] ?? null]),
                $form->hidden("{$joinPrefix}.next_programme_id", ['value' => $obj['next_programme_id'] ?? null]),
            ]);

            $cells[] = [
                $name,
                $hidden . ' ' . $this->getDeleteButton(['onclick' => 'jsTable.doRemove(this); $(\'#reload\').click();']),
            ];
            unset($options[$id]);
            $count++;
        }

        return [$headers, $cells];
    }

    public function addEditBeforePatch(EventInterface $event, Entity $entity, ArrayObject $data, ArrayObject $options) {

        // $data[$this->alias()]['setVisible'] = true;
        // To handle when delete all programmes
        if (!array_key_exists('education_next_programmes', $data[$this->getAlias()])) {
            $data[$this->getAlias()]['education_next_programmes'] = [];
        }
        // Required by patchEntity for associated data
        $newOptions = [];
        $newOptions['associated'] = $this->_contain;

        $arrayOptions = $options->getArrayCopy();
        $arrayOptions = array_merge_recursive($arrayOptions, $newOptions);
        $options->exchangeArray($arrayOptions);
    }

    public function viewEditBeforeQuery(EventInterface $event, Query $query) {
        $query->contain(['EducationNextProgrammes']);
    }

    public function getEducationProgrammesList($educationLevelId) {
        return $this->find('list', ['keyField' => 'id', 'valueField' => 'cycle_programme_name'])
                        ->find('visible')
                        ->contain(['EducationCycles'])
                        ->where([
                            'EducationCycles.education_level_id' => $educationLevelId
                        ])
                        ->order(['EducationCycles.order' => 'ASC', $this->aliasField('order') => 'ASC'])
                        ->toArray();
    }
    //POCOR-4746 start
    public function onUpdateFieldSameGradePromotion(EventInterface $event, array $attr, $action, ServerRequest $request) {
        $options = [1 => "Enabled", 0 => "Disabled"];
        $attr['options'] = $options;
        $attr['onChangeReload'] = 'changeCurrent';
        return $attr;
    }

    //POCOR-9925: Enabled/Disabled toggle. Column is NOT NULL DEFAULT 0, so no "-- Select --" placeholder.
    public function onUpdateFieldLimitStudentAdmissionFirstGrade(EventInterface $event, array $attr, $action, ServerRequest $request) {
        $attr['type']   = 'select';
        $attr['options'] = $this->getEnabledDisabledOptions();
        $attr['select'] = false;
        return $attr;
    }

    //POCOR-9925
    public function onGetLimitStudentAdmissionFirstGrade(EventInterface $event, Entity $entity) {
        return $this->getEnabledDisabledOptions()[(int)$entity->limit_student_admission_first_grade] ?? '';
    }

    //POCOR-9925
    private function getEnabledDisabledOptions(): array {
        return [0 => __('Disabled'), 1 => __('Enabled')];
    }

    // POCOR-9485: show the academic period this programme's education system belongs to (readonly)
    public function onUpdateFieldAcademicPeriod(EventInterface $event, array $attr, $action, ServerRequest $request)
    {
        $entity = $attr['entity'] ?? null;
        $cycleId = ($entity && $entity->has('education_cycle_id')) ? $entity->education_cycle_id : null;

        $periodName = '';
        if (!empty($cycleId)) {
            $EducationCycles = TableRegistry::getTableLocator()->get('Education.EducationCycles');
            $cycle = $EducationCycles->find()
                ->contain(['EducationLevels.EducationSystems.AcademicPeriods'])
                ->where([$EducationCycles->aliasField('id') => $cycleId])
                ->first();
            // Null-safe traversal — any intermediate relation may be unloaded for legacy rows.
            $periodName = $cycle?->education_level?->education_system?->academic_period?->name ?? '';
        }

        $attr['type']          = 'readonly';
        $attr['attr']['value'] = $periodName;
        return $attr;
    }

    // POCOR-9485: column is NOT NULL DEFAULT 1 — no "-- Select --" placeholder needed
    // (it would silently mis-save as 0 = Show All Grades if a user picked it).
    public function onUpdateFieldNextProgrammeOptionId(EventInterface $event, array $attr, $action, ServerRequest $request) {
        $attr['type']           = 'select';
        $attr['options']        = $this->getNextProgrammeOptionLabels();
        $attr['select']         = false; // suppress the meaningless first-row placeholder
        $attr['onChangeReload'] = false;
        return $attr;
    }

    public function onGetSameGradePromotion(EventInterface $event, Entity $entity)
    {
       if($entity->same_grade_promotion==1){
          return $entity->same_grade_promotion="Enabled";
       }
       if($entity->same_grade_promotion==0){
          return $entity->same_grade_promotion="Disabled";
       }
    }

    // POCOR-9485: convert the raw next_programme_option_id (0/1) into its UI label on view/index.
    // The column is NOT NULL DEFAULT 1, so the lookup always resolves — empty-string fallback is
    // a safety net for legacy data that pre-dates the default.
    public function onGetNextProgrammeOptionId(EventInterface $event, Entity $entity)
    {
        return $this->getNextProgrammeOptionLabels()[$entity->next_programme_option_id] ?? '';
    }

    // POCOR-9485: derive the academic period name from the programme's cycle on view.
    // Equivalent to onUpdateFieldAcademicPeriod (used on edit) but reads the entity directly
    // — onGet fires for view/index where there is no $attr['entity'] passthrough.
    public function onGetAcademicPeriod(EventInterface $event, Entity $entity)
    {
        $cycleId = $entity->has('education_cycle_id') ? $entity->education_cycle_id : null;
        if (empty($cycleId)) {
            return '';
        }
        $EducationCycles = TableRegistry::getTableLocator()->get('Education.EducationCycles');
        $cycle = $EducationCycles->find()
            ->contain(['EducationLevels.EducationSystems.AcademicPeriods'])
            ->where([$EducationCycles->aliasField('id') => $cycleId])
            ->first();
        return $cycle?->education_level?->education_system?->academic_period?->name ?? '';
    }

    // POCOR-9485: single source of truth for the next_programme_option_id ↔ label mapping
    private function getNextProgrammeOptionLabels(): array
    {
        return [
            1 => __('Show One Grade'),
            0 => __('Show All Grades'),
        ];
    }

    public function beforeSave(EventInterface $event, Entity $entity, ArrayObject $options)
    {
        $connection = $this->getConnection();
        $connection->getDriver()->enableAutoQuoting();
    }

    public function beforeDelete(EventInterface $event, Entity $entity)
    {
        $connection = $this->getConnection();
        $connection->getDriver()->enableAutoQuoting();
    }

    public function onGetFieldLabel(EventInterface $event, $module, $field, $language, $autoHumanize=true)
    {
        if ($field == 'name') {
            return __('Name');
        }elseif ($field == 'code') {
            return __('Code');
        } elseif ($field == 'education_field_of_study_id') {
            return __('Education field of Study');
        } elseif ($field == 'modified_user_id') {
            return __('Modified User');
        } elseif ($field == 'modified') {
            return __('Modified');
        } elseif ($field == 'created_user_id') {
            return __('Created User');
        } elseif ($field == 'created') {
            return __('Created');
        }elseif ($field == 'duration') {
            return __('Duration');
        }elseif ($field == 'visible') {
            return __('Visible');
        }elseif ($field == 'education_cycle_id') {
            return __('Education Cycle');
        }elseif ($field == 'academic_period') {
            return __('Academic Period');
        }elseif ($field == 'education_certification_id') {
            return __('Education Certifications');
        }elseif ($field == 'same_grade_promotion') {
            return __('Same Grade Promotion');
        }elseif ($field == 'limit_student_admission_first_grade') { //POCOR-9925
            return __('Limit Student Admission to First Grade');
        }elseif ($field == 'next_programme_option_id') {
            return __('Next Programme Options');
        }elseif ($field == 'next_programmes') {
            return __('Next Programme');
        }else {
            return parent::onGetFieldLabel($event, $module, $field, $language, $autoHumanize);
        }
    }

    // POCOR-8507
    public function onBeforeDelete(EventInterface $event, Entity $entity, ArrayObject $extra) {
        if ($this->hasAssociatedRecords($this, $entity, $extra)) {
            $this->Alert->error('general.delete.restrictDeleteBecauseAssociation', ['reset' => true]);
            $event->stopPropagation();
            return $this->controller->redirect($this->url('remove'));
        }
    }
}
