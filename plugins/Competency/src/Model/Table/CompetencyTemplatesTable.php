<?php

namespace Competency\Model\Table;

use ArrayObject;
use Cake\ORM\Query;
use Cake\ORM\Entity;
use Cake\ORM\TableRegistry;
use Cake\Event\EventInterface;
use Cake\Validation\Validator;
use Cake\Utility\Inflector;
use Cake\Http\ServerRequest;

use App\Model\Table\ControllerActionTable;

class CompetencyTemplatesTable extends ControllerActionTable
{
    public function initialize(array $config): void
    {

        parent::initialize($config);
        $this->belongsTo('AcademicPeriods', ['className' => 'AcademicPeriod.AcademicPeriods']);
        $this->belongsTo('EducationGrades', ['className' => 'Education.EducationGrades']);
        $this->hasMany('Items', ['className' => 'Competency.CompetencyItems', 'foreignKey' => ['competency_template_id', 'academic_period_id'], 'dependent' => true, 'cascadeCallbacks' => true, 'bindingKey' => ['id', 'academic_period_id']]);
        $this->hasMany('Periods', ['className' => 'Competency.CompetencyPeriods', 'foreignKey' => ['competency_template_id', 'academic_period_id'], 'dependent' => true, 'cascadeCallbacks' => true, 'bindingKey' => ['id', 'academic_period_id']]);
        $this->hasMany('Criterias', ['className' => 'Competency.CompetencyCriterias', 'foreignKey' => ['competency_template_id', 'academic_period_id'], 'dependent' => true, 'cascadeCallbacks' => true, 'bindingKey' => ['id', 'academic_period_id']]);
        $this->hasMany('InstitutionCompetencyResults', ['className' => 'Institution.InstitutionCompetencyResults', 'foreignKey' => ['competency_template_id', 'academic_period_id'], 'dependent' => true, 'cascadeCallbacks' => true, 'bindingKey' => ['id', 'academic_period_id']]);
        $this->hasMany('CompetencyPeriodComments', ['className' => 'Institution.InstitutionCompetencyPeriodComments', 'foreignKey' => ['competency_template_id', 'academic_period_id'], 'bindingKey' => ['id', 'academic_period_id'], 'dependent' => true, 'cascadeCallbacks' => true]);
        $this->hasMany('CompetencyItemComments', ['className' => 'Institution.InstitutionCompetencyItemComments', 'foreignKey' => ['competency_template_id', 'academic_period_id'], 'bindingKey' => ['id', 'academic_period_id'], 'dependent' => true, 'cascadeCallbacks' => true]);

        $this->addBehavior('Restful.RestfulAccessControl', [
            'StudentCompetencies' => ['view'],
            'StudentCompetencyComments' => ['view']
        ]);

        $this->setDeleteStrategy('restrict');
        $this->addBehavior('Import.ImportLink', ['import_model' => 'ImportCompetencyTemplates']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator = parent::validationDefault($validator);

        return $validator
            ->add('code', [
                'ruleUniqueCode' => [
                    'rule' => ['validateUnique', ['scope' => 'academic_period_id']],
                    'provider' => 'table'
                ]
            ])
            ->notEmpty('name')
            ->notEmpty('education_programme_id')
            ->notEmpty('education_grade_id');
    }


    public function beforeAction(EventInterface $event, ArrayObject $extra)
    {

        if ($this->action == 'index' || $this->action == 'add') {
            $this->controller->getCompetencyTabs();
        }
    }

    public function indexBeforeAction(EventInterface $event, ArrayObject $extra)
    {
        $serverRequest = $this->request;
        list($periodOptions, $selectedPeriod) = array_values($this->getAcademicPeriodOptions($serverRequest->getQuery('period')));

        $extra['selectedPeriod'] = $selectedPeriod;
        $extra['elements']['control'] = [
            'name' => 'Competency.templates_controls',
            'data' => [
                'periodOptions' => $periodOptions,
                'selectedPeriod' => $selectedPeriod,
            ],
            'order' => 3
        ];

        $this->field('type', [
            'visible' => false
        ]);


        // Start POCOR-5188
        $is_manual_exist = $this->getManualUrl('Administration', 'Import Competency Templates', 'Competencies');
        if (!empty($is_manual_exist)) {
            $btnAttr = [
                'class' => 'btn btn-xs btn-default icon-big',
                'data-toggle' => 'tooltip',
                'data-placement' => 'bottom',
                'escape' => false,
                'target' => '_blank'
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

    // POCOR-9970: ViewBehavior/EditBehavior pass `false` here when the record is not found
    // (stale/incomplete key). A strict `Entity` type hint raised a TypeError that was shown
    // as a 404; returning early lets the behavior redirect back to the index instead.
    // The same event is also handled by ImportLinkBehavior::viewAfterActionImportv4 and
    // OpenEmisBehavior::editAfterAction - both must accept `false` too.
    public function viewAfterAction(EventInterface $event, Entity|bool|null $entity, ArrayObject $extra)
    {
        if (!$entity instanceof Entity) {
            return;
        }

        $this->controller->getCompetencyTemplateTabs();
        $header = $entity->name . ' - ' . __('Overview');
        $this->controller->set('contentHeader', $header);
        $this->controller->Navigation->substituteCrumb(Inflector::humanize(Inflector::underscore($this->getAlias())), $header);
    }

    public function editAfterAction(EventInterface $event, Entity|bool|null $entity, ArrayObject $extra)
    {
        if (!$entity instanceof Entity) { // POCOR-9970
            return;
        }

        $this->controller->getCompetencyTemplateTabs();
        $header = $entity->name . ' - ' . __('Overview');
        $this->controller->set('contentHeader', $header);
        $this->controller->Navigation->substituteCrumb($this->getAlias(), $header);
    }

    public function indexBeforeQuery(EventInterface $event, Query $query, ArrayObject $extra)
    {
        $query->where([$this->aliasField('academic_period_id') => $extra['selectedPeriod']]);
    }

    public function addEditAfterAction(EventInterface $event, Entity|bool|null $entity, ArrayObject $extra)
    {
        if (!$entity instanceof Entity) { // POCOR-9970
            return;
        }
        $this->field('academic_period_id', [
            'type' => 'hidden',
            'select' => false,
            'entity' => $entity
        ]);
        $this->field('education_programme_id', [
            'type' => 'select',
            'entity' => $entity
        ]);
        $this->field('education_grade_id', [
            'type' => 'select',
            'entity' => $entity
        ]);

        $this->setFieldOrder([
            'code', 'name', 'description', 'academic_period_id', 'education_programme_id', 'education_grade_id'//, 'assessment_items'
        ]);
    }

    public function onUpdateFieldAcademicPeriodId(EventInterface $event, array $attr, $action, ServerRequest $request)
    {
        if ($action == 'add') {
            list($periodOptions, $selectedPeriod) = array_values($this->getAcademicPeriodOptions($this->request->getQuery('period')));
            $attr['value'] = $selectedPeriod; //POCOR-7066
        } else if ($action == 'edit') {
            $academicPeriodId = $attr['entity']->academic_period_id;
            $attr['type'] = 'readonly';
            $attr['value'] = $academicPeriodId;
            $attr['attr']['value'] = $this->AcademicPeriods->get($academicPeriodId)->name;
        }
        return $attr;
    }

    public function onUpdateFieldEducationProgrammeId(EventInterface $event, array $attr, $action, ServerRequest $request)
    {
        $EducationProgrammes = TableRegistry::getTableLocator()->get('Education.EducationProgrammes');

        if ($action == 'view') {
            $attr['visible'] = false;
        } else if ($action == 'add') {
            // POCOR-9944: default must match the Academic Period dropdown (a year, not a term)
            $academicPeriodId = $request->getData($this->aliasField('academic_period_id'));
            if (empty($academicPeriodId)) {
                $academicPeriodId = $this->getAcademicPeriodOptions($this->request->getQuery('period'))['selectedPeriod'];
            }

            $programmeOptions = $EducationProgrammes
                ->find('list', ['keyField' => 'id', 'valueField' => 'cycle_programme_name'])
                ->find('availableProgrammes')
                ->contain(['EducationCycles.EducationLevels.EducationSystems'])
                ->where(['EducationSystems.academic_period_id' => $academicPeriodId])
                ->toArray();

            $attr['options'] = $programmeOptions;
            $attr['onChangeReload'] = 'changeEducationProgrammeId';

        } else if ($action == 'edit') {
            //since programme_id is not stored, then during edit need to get from grade
            $programmeId = $this->EducationGrades->get($attr['entity']->education_grade_id)->education_programme_id;
            $attr['type'] = 'readonly';
            $attr['value'] = $programmeId;
            $attr['attr']['value'] = $EducationProgrammes->get($programmeId)->name;
        }
        return $attr;
    }

    public function addEditOnChangeEducationProgrammeId(EventInterface $event, Entity $entity, ArrayObject $data, ArrayObject $options, ArrayObject $extra)
    {
        $request = $this->request;
        unset($request->getQuery['programme']);

        if ($request->is(['post', 'put'])) {
            if (array_key_exists($this->getAlias(), $request->getData())) {
                if (array_key_exists('education_programme_id', $request->getData()[$this->getAlias()])) {
                    $request->getQuery['programme'] = $request->getData()[$this->getAlias()]['education_programme_id'];
                }
            }
        }
    }

    public function onUpdateFieldEducationGradeId(EventInterface $event, array $attr, $action, ServerRequest $request)
    {
        if ($action == 'add') {

            // $selectedProgramme = $request->getQuery('programme');
            $selectedProgramme = $this->request->getData()['CompetencyTemplates']['education_programme_id'];
            $gradeOptions = [];
            if (!is_null($selectedProgramme)) {
                $gradeOptions = $this->EducationGrades
                    ->find('list')
                    ->find('visible')
                    ->contain(['EducationProgrammes'])
                    ->where([$this->EducationGrades->aliasField('education_programme_id') => $selectedProgramme])
                    ->order(['EducationProgrammes.order' => 'ASC', $this->EducationGrades->aliasField('order') => 'ASC'])
                    ->toArray();
            }

            $attr['options'] = $gradeOptions;

        } else if ($action == 'edit') {

            $attr['type'] = 'readonly';
            $attr['attr']['value'] = $this->EducationGrades->get($attr['entity']->education_grade_id)->name;
        }

        return $attr;
    }

    //Start:POCOR-7066
   public function beforeSave(EventInterface $event, Entity $entity, ArrayObject $options)
    {
        $action = $this->request->getAttribute('params')['pass'][0];
        if($action != 'edit'){ // POCOR-9377
            $RecordAlready = $this->find()->where(['education_grade_id' => $entity->education_grade_id, 'academic_period_id' => $entity->academic_period_id])->first();
            if (!empty($RecordAlready)) {
                $entity->alreayexit = 1;
                $this->Alert->error('CopyData.alreadyexist', ['reset' => true]);
                return false;
            } else {
                $entity->alreayexit = 0;
            }
        }
    }

    //End:POCOR-7066

    public function addAfterSave(EventInterface $event, Entity $entity, ArrayObject $requestData, ArrayObject $extra)
    {
        if (empty($entity->getErrors())) {
            $extra['redirect'] = [
                'plugin' => 'Competency',
                'controller' => 'Competencies',
                'action' => 'Items',
                '0' => 'index',
                'template' => $entity->id,
                'period' => $entity->academic_period_id
            ];

            $pass = $this->paramsEncode(['id' => $entity->id,'competency_template_id' => $entity->id, 'academic_period_id' => $entity->academic_period_id]);
            $url = $this->url('view');
            $url[] = $pass;
            // POCOR-9970: include `id` so the Overview tab (built from this query string)
            // carries the full composite key (id, academic_period_id) and does not 404.
            $extra['redirect'] = $this->setQueryString($url, ['id' => $entity->id, 'competency_template_id' => $entity->id, 'academic_period_id' => $entity->academic_period_id]);
            //Start:POCOR-7066
            if ($entity->alreayexit == 1) {
                $this->Alert->error('Templates.alreadyexist', ['reset' => true]);
            } else {
                $this->Alert->success('Templates.addSuccess', ['reset' => true]);
            }
            //End:POCOR-7066

        }
    }

    public function getAcademicPeriodOptions($querystringPeriod)
    {
        $periodOptions = $this->AcademicPeriods->getYearList();
        if ($querystringPeriod && array_key_exists($querystringPeriod, $periodOptions)) {
            $selectedPeriod = $querystringPeriod;
        } else {
            $selectedPeriod = $this->AcademicPeriods->getCurrent();

            // POCOR-9944: getCurrent() can return a non-year period (e.g. a term),
            // which is not in the year dropdown. Walk up to its parent year.
            $visited = [];
            while ($selectedPeriod && !array_key_exists($selectedPeriod, $periodOptions) && !in_array($selectedPeriod, $visited)) {
                $visited[] = $selectedPeriod;
                $period = $this->AcademicPeriods->find()
                    ->select([$this->AcademicPeriods->aliasField('parent_id')])
                    ->where([$this->AcademicPeriods->aliasField('id') => $selectedPeriod])
                    ->first();
                $selectedPeriod = !empty($period) ? $period->parent_id : null;
            }

            // Still not a listed year: default to the first year in the dropdown
            if (!$selectedPeriod || !array_key_exists($selectedPeriod, $periodOptions)) {
                $selectedPeriod = !empty($periodOptions) ? key($periodOptions) : 0;
            }
        }

        return compact('periodOptions', 'selectedPeriod');
    }

    public function onUpdateActionButtons(EventInterface $event, Entity $entity, array $buttons)
    {
        //POCOR-8074-5 start
        $buttons = parent::onUpdateActionButtons($event, $entity, $buttons);

        // POCOR-9970: the old code decoded `$button['url'][1]` and only overwrote
        // competency_template_id. When the index URL carried an extra pass segment, url[1]
        // was that stale segment (not this row's key), so rows opened another template's
        // record, or a missing one -> 404. View/Edit read the FIRST pass segment after the
        // action, so rebuild the pass part as [action, this row's key] and drop stale ones.
        $rowKey = $this->getEncodedKeys($entity);
        $templateKey = $this->paramsEncode([
            'id' => $entity->getOriginal('id'),
            'academic_period_id' => $entity->getOriginal('academic_period_id'),
            'competency_template_id' => $entity->getOriginal('id'),
        ]);

        foreach ($buttons as $key => $button) {
            if (empty($button['url']) || !is_array($button['url'])
                || !isset($button['url'][0]) || !in_array($rowKey, $button['url'], true)) {
                continue; // e.g. cascade-delete buttons carry the key in attr, not the url
            }
            $url = array_filter($button['url'], 'is_string', ARRAY_FILTER_USE_KEY);
            $url[0] = $button['url'][0]; // action: view / edit / remove
            $url[1] = $templateKey;
            $buttons[$key]['url'] = $url;
        }
        return $buttons;
        //POCOR-8074-5 end
    }

    public function onGetFieldLabel(EventInterface $event, $module, $field, $language, $autoHumanize = true)
    {
        switch ($field) {
            case 'created':
                return __('Created');
            case 'created_user_id':
                    return __('Created User');
            case 'modified':
                return __('Modified');
            case 'modified_user_id':
                return __('Modified User');

            default:
                return parent::onGetFieldLabel($event, $module, $field, $language, $autoHumanize);
        }
    }

    
}
