<?php
namespace Institution\Model\Table;

use Cake\ORM\Table;
use Cake\ORM\TableRegistry;
use Cake\ORM\Query;
use Cake\Validation\Validator;
use Cake\Http\ServerRequest;
use App\Model\Table\AppTable;
use App\Model\Table\ControllerActionTable;
use ArrayObject;
use Cake\Event\EventInterface;
use Cake\ORM\Entity;
use Cake\Core\Configure;
use Cake\Http\Session;

class CounsellingsTable extends ControllerActionTable
{
    const ASSIGNED = 1;

    public function initialize(array $config): void
    {
        $this->setTable('counsellings');
        parent::initialize($config);

        // one counselling record can have multiple guidance types, via the counselling_guidance_types join table

        //POCOR-9771
        $this->belongsToMany('GuidanceTypes', [
            'className' => 'Student.GuidanceTypes',
            'through' => 'Student.CounsellingGuidanceTypes', // use AppTable so created_user_id / created are auto-filled
            'foreignKey' => 'counselling_id',
            'targetForeignKey' => 'guidance_type_id',
            'dependent' => true,
            'cascadeCallbacks' => true,
        ]);
        $this->belongsTo('Counselors', ['className' => 'Security.Users', 'foreign_key' => 'counselor_id']);
        $this->belongsTo('Requesters', ['className' => 'Security.Users', 'foreign_key' => 'requester_id']);
        /*$this->addBehavior('Page.FileUpload', [
            'fieldMap' => ['file_name' => 'file_content'],
            'size' => '2MB'
        ]);*/
        $this->addBehavior('ControllerAction.FileUpload', [
            'name' => 'file_name',
            'content' => 'file_content',
            'size' => Configure::read('Attachment.fileSize'),
            'contentEditable' => true,
            'allowable_file_types' => 'all',
            'useDefaultName' => true
        ]);

        $this->addBehavior('User.UserTab', [
            'appliedAction' => ['Counsellings'=>['id']]
        ]);
        $this->addBehavior('OpenEmis.Autocomplete'); //POCOR-9523
        $this->addBehavior('User.AdvancedNameSearch'); //POCOR-9523
        $this->Users = TableRegistry::getTableLocator()->get('Security.Users');
        $this->CounsellingGuidanceTypes = TableRegistry::getTableLocator()->get('Student.CounsellingGuidanceTypes'); //POCOR-9771
    }

    public function implementedEvents(): array
    {
        $events = parent::implementedEvents();
        $events['ControllerAction.Model.ajaxUserAutocomplete'] = 'ajaxUserAutocomplete'; //POCOR-9523
        $events['ControllerAction.Model.ajaxCounselorAutocomplete'] = 'ajaxCounselorAutocomplete'; //POCOR-9771
        $events['Restful.Model.isAuthorized'] = ['callable' => 'isAuthorized', 'priority' => 1];
        return $events;
    }

    public function isAuthorized(EventInterface $event, $scope, $action, $extra)
    {
        if ($action == 'download' || $action == 'image') {
            // check for the user permission to download here
            $event->stopPropagation();
            return true;
        }
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator = parent::validationDefault($validator);

        return $validator
            ->allowEmpty('file_content')
            // date is NOT NULL in counsellings - validate here so a blank date shows a message instead of a DB error
            ->requirePresence('date', 'create')
            ->notEmptyDate('date', __('This field cannot be left empty'))
            // counselor_id is NOT NULL in counsellings - same reason as date
            ->requirePresence('counselor_id', 'create')
            ->notEmptyString('counselor_id', __('This field cannot be left empty'));
    }

    public function getDefaultConfig()
    {
        return $this->defaultConfig;
    }

    public function getGuidanceTypesOptions($institutionId)
    {
        // should be auto, if auto the reorder and visible not working
        $guidanceTypesOptions = $this->GuidanceTypes
            ->find('list')
            ->find('visible')
            ->find('order')
            ->toArray();

        return $guidanceTypesOptions;
    }

    // Still required by the Page-based Institution\Controller\CounsellingsController
    // (via Counselling\Controller\CounsellingsController::addEditCounselling()), which resolves
    // $this->Counsellings to this table. The ControllerAction screen uses ajaxCounselorAutocomplete instead.
    public function getCounselorOptions()
    {
        $counselorOptions = $this->Users
            ->find('list', [
                'keyField' => 'id',
                'valueField' => 'name_with_id'
            ])
            ->where([
                $this->Users->aliasField('status') . ' IN' => [1, 2] //POCOR-9973: Active + Locked
            ])
            ->order([
                $this->Users->aliasField('first_name'),
                $this->Users->aliasField('last_name')
            ])
            ->toArray();

        return $counselorOptions;
    }

    public function indexBeforeAction(EventInterface $event) {
        
        $this->field('date');
        $this->field('description');
        $this->field('intervention');
        $this->field('counselor_id');
        $this->field('guidance_types');
        $this->field('requester_id');
        $this->field('guidance_utilized',['visible' => false]);
        $this->field('file_name',['visible' => false]);
        $this->field('file_content',['visible' => false]);
        $this->field('comment',['visible' => false]);
    }

    //POCOR-9771
    public function viewBeforeAction(EventInterface $event, ArrayObject $extra)
    {
        $this->field('date');
        $this->field('description');
        $this->field('intervention');
        $this->field('counselor_id');
        $this->field('guidance_types');
        $this->field('requester_id');
        $this->field('guidance_utilized',['visible' => true]);
        $this->field('file_name',['visible' => true]);
        $this->field('file_content',['visible' => true]);
        $this->field('comment',['visible' => true]);
        $this->setFieldOrder(['date', 'counselor_id', 'guidance_types', 'requester_id', 'guidance_utilized', 'description', 'intervention', 'comment', 'file_name', 'file_content']);
    }

    public function indexBeforeQuery(EventInterface $event, Query $query, ArrayObject $extra)
    {
        $query
        ->contain(['GuidanceTypes'])
        ->orderDesc($this->aliasField('created'));
    }

    //POCOR-9771
    public function editBeforeQuery(EventInterface $event, Query $query, ArrayObject $extra)
    {
        $query->contain(['GuidanceTypes']);
    }
 
    //POCOR-9771
    public function onGetGuidanceTypes(EventInterface $event, Entity $entity)
    {
        $guidanceTypeIds = $this->CounsellingGuidanceTypes->find()
            ->select(['guidance_type_id'])
            ->where(['counselling_id' => $entity->id])
            ->extract('guidance_type_id')
            ->toArray();
        if (empty($guidanceTypeIds)) {
            return '&nbsp;';
        }

        $guidanceTypes = $this->GuidanceTypes->find()
            ->select(['name'])
            ->where([
                $this->GuidanceTypes->aliasField('id IN') => $guidanceTypeIds
            ])
            ->extract('name')
            ->toArray();

        $names = implode(', ', $guidanceTypes);
        return $names !== '' ? $names : '&nbsp;';
    }

    public function addEditBeforeAction(EventInterface $event, ArrayObject $extra)
    {
        /*$academicPeriodOptions = $this->AcademicPeriods->getYearList();
        
        $this->fields['academic_period_id']['type'] = 'select';
        $this->fields['academic_period_id']['options'] = $academicPeriodOptions;
        $this->field('academic_period_id', ['attr' => ['label' => __('Academic Period')]]);*/
        $queryString = $this->getQueryString();
        $institutionId = $queryString['institution_id'];
        $studentId = $queryString['student_id'];
       /* $counselorOptions = $this->getCounselorOptions();
        $this->fields['counselor_id']['type'] = 'select';
        $this->fields['counselor_id']['options'] = $counselorOptions;
        $this->fields['counselor_id']['onChangeReload'] = true;*/
        $this->field('counselor_id', ['attr' => ['label' => __('Counselor')]]);
        $this->field('counselor_id', ['visible' => true]);
        $this->field('guidance_types', ['visible' => true]);
        $this->field('guidance_type_id', ['visible' => false]);
        $this->field('requester_id', ['visible' => true]);
        $this->field('file_name', ['type' => 'hidden', 'visible' => ['add' => true, 'view' => true, 'edit' => true]]);
        $this->field('file_content', ['type' => 'binary', 'attr' => ['label' => __('Attachment'), 'required' => true], 'visible' => ['add' => true, 'view' => true, 'edit' => true]]);
        $this->field('student_id', ['type' => 'hidden', 'value'=> $studentId]);

        $this->setFieldOrder(['date', 'counselor_id', 'guidance_types', 'requester_id', 'guidance_utilized', 'description', 'intervention', 'comment', 'file_name', 'file_content']);
    }

     
   //POCOR-9523
    public function onUpdateFieldRequesterId(EventInterface $event,array $attr,$action,ServerRequest $request)
    {
        if (in_array($action, ['add', 'edit'])) {

            $attr['type'] = 'autocomplete';
            $attr['target'] = [
                'key'  => 'requester_id',
                'name' => $this->aliasField('requester_id')
            ];

            $attr['attr'] = [
                'placeholder' => __('OpenEMIS ID, Identity Number or Name')
            ];

            // POCOR-9873: resolve from the current request; this table is reached from more than one
            // controller (Students / Directories), so a hardcoded controller 404s on the others.
            $attr['url'] = [
                'controller' => $this->controller->getName(),
                'action'     => $this->getAlias(),
                'ajaxUserAutocomplete'
            ];

            /*EDIT mode */
            if ($action === 'edit') {
                $queryString = $this->getQueryString();

                if (!empty($queryString['id'])) {
                    $record = $this->find()
                        ->select(['requester_id'])
                        ->where(['id' => $queryString['id']])
                        ->first();

                    if (!empty($record->requester_id)) {
                        try {
                            $Users = TableRegistry::get('User.Users');
                            $user  = $Users->get($record->requester_id);
                            $attr['attr']['value'] =
                                $user->openemis_no . ' - ' . $user->name;

                        } catch (\Exception $e) {
                            // fail
                        }
                    }
                }
            }
        }

        return $attr;
    }

    //POCOR-9771: Counselor used to be a chosenSelect preloaded with every active user, which froze the page
    // on large databases. It is now an ajax autocomplete (same widget as Requester) that loads at most 100 matches.
    public function onUpdateFieldCounselorId(EventInterface $event,array $attr,$action,ServerRequest $request)
    {
        if (in_array($action, ['add', 'edit'])) {
            $attr['type'] = 'autocomplete';
            $attr['target'] = [
                'key'  => 'counselor_id',
                'name' => $this->aliasField('counselor_id')
            ];
            $attr['attr'] = array_merge($attr['attr'] ?? [], [
                'label' => __('Counselor'),
                'required' => true,
                'placeholder' => __('OpenEMIS ID, Identity Number or Name')
            ]);
            // POCOR-9873: see onUpdateFieldRequesterId - resolve controller/action from the request.
            $attr['url'] = [
                'controller' => $this->controller->getName(),
                'action'     => $this->getAlias(),
                'ajaxCounselorAutocomplete'
            ];

            // Show the selected counselor's name in the search box: the posted value (re-render after a
            // failed save) or, on edit, the stored value. The id itself is rendered from the entity.
            $counselorId = $request->getData($this->getAlias() . '.counselor_id');
            if (empty($counselorId) && $action === 'edit' && !$request->is(['post', 'put'])) {
                $queryString = $this->getQueryString();
                if (!empty($queryString['id'])) {
                    $record = $this->find()
                        ->select(['counselor_id'])
                        ->where(['id' => $queryString['id']])
                        ->first();
                    $counselorId = $record->counselor_id ?? null;
                }
            }
            if (!empty($counselorId)) {
                try {
                    $user = TableRegistry::get('User.Users')->get($counselorId);
                    $attr['attr']['value'] = $user->openemis_no . ' - ' . $user->name;
                } catch (\Exception $e) {
                    // user no longer exists; leave the field empty
                }
            }
        }

        return $attr;
    }

    //POCOR-9771: ajax search for the Counselor field (active users, max 100 results)
    public function ajaxCounselorAutocomplete()
    {
        $this->controller->autoRender = false;
        $this->ControllerAction->autoRender = false;

        if ($this->request->is(['ajax'])) {
            $term = trim((string)$this->request->getQuery('term'));
            $UserIdentitiesTable = TableRegistry::get('User.Identities');

            $query = $this->Users
                ->find()
                ->select([
                    $this->Users->aliasField('id'),
                    $this->Users->aliasField('openemis_no'),
                    $this->Users->aliasField('first_name'),
                    $this->Users->aliasField('middle_name'),
                    $this->Users->aliasField('third_name'),
                    $this->Users->aliasField('last_name'),
                    $this->Users->aliasField('preferred_name')
                ])
                ->leftJoin(
                    [$UserIdentitiesTable->getAlias() => $UserIdentitiesTable->getTable()],
                    [
                        $UserIdentitiesTable->aliasField('security_user_id') . ' = ' . $this->Users->aliasField('id')
                    ]
                )
                ->where([
                    $this->Users->aliasField('status IS') => 1
                ])
                ->group([$this->Users->aliasField('id')])
                ->order([
                    $this->Users->aliasField('first_name'),
                    $this->Users->aliasField('last_name')
                ])
                ->limit(100);

            if (!empty($term)) {
                $query = $this->addSearchConditions(
                    $query,
                    [
                        'alias' => 'Users',
                        'searchTerm' => $term,
                        'OR' => [
                            '`Identities`.number LIKE ' => $term . '%'
                        ]
                    ]
                );
            }

            $data = [];
            foreach ($query->all() as $obj) {
                $data[] = [
                    'label' => $obj->openemis_no . ' - ' . $obj->name,
                    'value' => $obj->id
                ];
            }
            echo json_encode($data);
            die;
        }
    }

    //POCOR-9523
    public function ajaxUserAutocomplete()
    {
        $this->controller->autoRender = false;
        $this->ControllerAction->autoRender = false;

        if ($this->request->is(['ajax'])) {

            $term = trim($this->request->getQuery('term'));

            $queryString = $this->getQueryString();
            $studentId   = $queryString['student_id'] ?? null;

            $UserIdentitiesTable = TableRegistry::get('User.Identities');

            $query = $this->Users
                ->find()
                ->select([
                    $this->Users->aliasField('openemis_no'),
                    $this->Users->aliasField('first_name'),
                    $this->Users->aliasField('middle_name'),
                    $this->Users->aliasField('third_name'),
                    $this->Users->aliasField('last_name'),
                    $this->Users->aliasField('preferred_name'),
                    $this->Users->aliasField('id')
                ])
                ->leftJoin(
                    [$UserIdentitiesTable->getAlias() => $UserIdentitiesTable->getTable()],
                    [
                        $UserIdentitiesTable->aliasField('security_user_id') . ' = ' . $this->Users->aliasField('id')
                    ]
                )
                ->where([
                    $this->Users->aliasField('status IS') => 1,
                ])
                ->andWhere([
                    'OR' => [
                        $this->Users->aliasField('is_student') => 1,
                        $this->Users->aliasField('is_staff') => 1,
                        $this->Users->aliasField('is_guardian') => 1
                    ]
                ])
                ->group([$this->Users->aliasField('id')])
                ->limit(100);
            if (!empty($studentId)) {
                $query->where([
                    $this->Users->aliasField('id !=') => $studentId
                ]);
            }
            if (!empty($term)) {
                $query = $this->addSearchConditions(
                    $query,
                    [
                        'alias' => 'Users',
                        'searchTerm' => $term,
                        'OR' => [
                            '`Identities`.number LIKE ' => $term . '%'
                        ]
                    ]
                );
            }
            $data = [];
            foreach ($query->all() as $obj) {
                $data[] = [
                    'label' => $obj->openemis_no . ' - ' . $obj->name,
                    'value' => $obj->id
                ];
            }
            echo json_encode($data);
            die;
        }
    }

    /**
     * Retrieve requester options for a given institution.
     * 
     * This function returns a combined list of Users as requesters in the system.It includes-
     *  - Students (linked to the institution_students)
     *  - Staff (assigned to the institution_staff)
     *  - Guardians (related to students. student_guardians)
     * @param int $institutionId  The institution ID used to filter students, staff, and guardians.
     * @return array List of requester options formatted for dropdowns.
     * 
     */
    /*public function getRequesterOptionsbkp($institutionId)
    {
        $UserData = TableRegistry::get('User.Users');
        $AcademicPeriods = TableRegistry::get('AcademicPeriod.AcademicPeriods');
        $academicPeriodId = (int) $AcademicPeriods->getCurrent();

        $subQuery = "
            SELECT ist.student_id AS user_id
            FROM institution_students ist
            INNER JOIN academic_periods ap
                ON ap.id = ist.academic_period_id
            WHERE ap.id = {$academicPeriodId}
              AND ist.institution_id = {$institutionId}
              AND (
                    (CURRENT_DATE BETWEEN ap.start_date AND ap.end_date
                     AND ist.student_status_id = 1)
                    OR
                    (NOT (CURRENT_DATE BETWEEN ap.start_date AND ap.end_date)
                     AND ist.student_status_id IN (1, 7, 6, 8))
                  )
            GROUP BY ist.student_id
            UNION ALL
            SELECT ins.staff_id AS user_id
            FROM institution_staff ins
            INNER JOIN academic_periods ap
                ON (
                        (ins.end_date IS NOT NULL AND ins.start_date <= ap.start_date AND ins.end_date >= ap.start_date)
                    OR  (ins.end_date IS NOT NULL AND ins.start_date <= ap.end_date AND ins.end_date >= ap.end_date)
                    OR  (ins.end_date IS NOT NULL AND ins.start_date >= ap.start_date AND ins.end_date <= ap.end_date)
                    OR  (ins.end_date IS NULL AND ins.start_date <= ap.end_date)
                   )
            WHERE ap.id = {$academicPeriodId}
              AND ins.institution_id = {$institutionId}
              AND ins.staff_status_id = 1
            GROUP BY ins.staff_id
            UNION ALL
            SELECT sg.guardian_id AS user_id
            FROM student_guardians sg
            INNER JOIN institution_students ist
                  ON ist.student_id = sg.student_id
                 AND ist.institution_id = {$institutionId}
                 AND ist.academic_period_id = {$academicPeriodId}
            INNER JOIN security_users su
                  ON su.id = sg.guardian_id
            WHERE su.is_guardian = 1
            GROUP BY sg.guardian_id
        ";

        $join = [
            [
                'table' => "({$subQuery})",
                'alias' => 'subq',
                'type' => 'INNER',
                'conditions' => "subq.user_id = Users.id"
            ]
        ];

        $rows = $UserData->find()
        ->select([
            'id' => 'Users.id',
            'openemis_no' => 'Users.openemis_no',
            'first_name' => 'Users.first_name',
            'middle_name' => 'Users.middle_name',
            'third_name' => 'Users.third_name',
            'last_name' => 'Users.last_name'
        ])
        ->join($join)
        ->enableHydration(false)
        ->toArray();

        $data = [];
        foreach ($rows as $r) {
            // Combine full name 
            $fullName = trim(
                $r['first_name'] . ' ' .
                ($r['middle_name'] ?? '') . ' ' .
                ($r['third_name'] ?? '') . ' ' .
                ($r['last_name'] ?? '')
            );

            $fullName = preg_replace('/\s+/', ' ', $fullName);
            $data[$r['id']] = $r['openemis_no'] . ' - ' . $fullName;
        }

        return $data;
    }*/
   
   //POCOR-9771
    public function onUpdateFieldGuidanceTypes(EventInterface $event, array $attr, $action, ServerRequest $request)
    {
        if ($action == 'add' || $action == 'edit') {
            $guidanceTypesOptions = $this->GuidanceTypes
                                    ->find('list')
                                    ->find('visible')
                                    ->find('order')
                                    ->toArray();

            $attr['type'] = 'chosenSelect';
            $attr['attr']['multiple'] = true;
            $attr['select'] = false;
            $attr['options'] = $guidanceTypesOptions;
        }
        return $attr;
    }

    //POCOR-9771
    public function afterSave(EventInterface $event, Entity $entity, ArrayObject $options)
    {
        $loginUserIdUser = $this->Session->read('Auth.User.id');
        $this->CounsellingGuidanceTypes->updateAll(
            ['created_user_id' => $loginUserIdUser],
            [
                'counselling_id' => $entity->id,
            ]
        );
    }
}

