<?php

namespace Workflow\Controller;

use App\Controller\AppController;
use ArrayObject;
use Cake\Core\Configure;
use Cake\Event\EventInterface;
use Cake\Log\Log;
use Cake\ORM\Table;
use Cake\ORM\TableRegistry;

class WorkflowsController extends AppController
{
    public function initialize(): void
    {
        parent::initialize();

        $this->ControllerAction->models = [
            'Workflows' => ['className' => 'Workflow.Workflows', 'options' => ['deleteStrategy' => 'transfer']],
            'Steps' => ['className' => 'Workflow.WorkflowSteps', 'options' => ['deleteStrategy' => 'restrict']],
            'Actions' => ['className' => 'Workflow.WorkflowActions'],
            'Statuses' => ['className' => 'Workflow.WorkflowStatuses'],
            'WorkflowSteps' => ['className' => 'Workflow.WorkflowSteps', 'options' => ['deleteStrategy' => 'restrict']],
            'WorkflowStatuses' => ['className' => 'Workflow.WorkflowStatuses', 'options' => ['deleteStrategy' => 'restrict']],
            'WorkflowActions' => ['className' => 'Workflow.WorkflowActions', 'options' => ['deleteStrategy' => 'restrict']],
        ];
        $this->loadComponent('Paginator');
    }

    // CAv4
    public function Rules()
    {
        $this->ControllerAction->process(['alias' => __FUNCTION__, 'className' => 'Workflow.WorkflowRules']);
    }

    // End


    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);

        $hasWorkflowsAccess = $this->AccessControl->check([$this->getName(), 'Workflows', 'view']);
        $hasStepsAccess = $this->AccessControl->check([$this->getName(), 'Steps', 'view']);
        $hasActionsAccess = $this->AccessControl->check([$this->getName(), 'Actions', 'view']);
        $hasRulesAccess = $this->AccessControl->check([$this->getName(), 'Rules', 'view']);
        $hasStatusesAccess = $this->AccessControl->check([$this->getName(), 'Statuses', 'view']);

        $tabElements = [];
        if ($hasWorkflowsAccess) {
            $url = ['plugin' => $this->getPlugin(), 'controller' => $this->getName(), 'action' => 'Workflows'];
            $paramsQuery = $this->paramsQuery(['model']);
            $url = array_merge($url, $paramsQuery);

            $tabElements['Workflows'] = [
                'url' => $url,
                'text' => __('Workflows')
            ];
        }

        if ($hasStepsAccess) {
            $url = ['plugin' => $this->getPlugin(), 'controller' => $this->getName(), 'action' => 'Steps'];
            $paramsQuery = $this->paramsQuery(['model', 'workflow']);
            $url = array_merge($url, $paramsQuery);

            $tabElements['Steps'] = [
                'url' => $url,
                'text' => __('Steps')
            ];
        }

        if ($hasActionsAccess) {
            $url = ['plugin' => $this->getPlugin(), 'controller' => $this->getName(), 'action' => 'Actions'];
            $paramsQuery = $this->paramsQuery();
            $url = array_merge($url, $paramsQuery);

            $tabElements['Actions'] = [
                'url' => $url,
                'text' => __('Actions')
            ];
        }

        if ($hasRulesAccess) {
            $url = ['plugin' => $this->getPlugin(), 'controller' => $this->getName(), 'action' => 'Rules'];
            $paramsQuery = $this->paramsQuery();
            $url = array_merge($url, $paramsQuery);

            $tabElements['Rules'] = [
                'url' => $url,
                'text' => __('Rules')
            ];
        }

        if ($hasStatusesAccess) {
            $url = ['plugin' => $this->getPlugin(), 'controller' => $this->getName(), 'action' => 'Statuses'];
            $paramsQuery = $this->paramsQuery(['model']);
            $url = array_merge($url, $paramsQuery);

            $tabElements['Statuses'] = [
                'url' => $url,
                'text' => __('Statuses')
            ];
        }

        $selectedAction = $this->request->getParam('action');
        // add this logic to highlight the tab correctly
        if (!$hasWorkflowsAccess && !$hasStepsAccess && !$hasActionsAccess) {
            $selectedAction = 'Statuses';
        } else if (!$hasWorkflowsAccess && !$hasStepsAccess) {
            $selectedAction = 'Actions';
        } else if (!$hasWorkflowsAccess) {
            $selectedAction = 'Steps';
        }

        if (in_array('Cases', (array)Configure::read('School.excludedPlugins'))) {
            if (isset($tabElements['Rules'])) {
                unset($tabElements['Rules']);
            }
        }

        $tabElements = $this->TabPermission->checkTabPermission($tabElements);
        $this->set('tabElements', $tabElements);
        $this->set('selectedAction', $this->request->getParam('action'));
    }

    private function paramsQuery($keys = [])
    {
        $requestQuery = $this->request->getQuery();

        if (!empty($keys)) {
            $params = [];
            foreach ($keys as $value) {
                if (array_key_exists($value, $requestQuery)) {
                    $params[$value] = $requestQuery[$value];
                }
            }

            if (!empty($params)) {
                return $params;
            }
        }

        return $requestQuery;
    }

    public function onInitialize(EventInterface $event, Table $model, ArrayObject $extra)
    {
        $header = __('Workflow');

        $header .= ' - ' . $model->getHeader($model->getAlias());
        $this->Navigation->addCrumb('Workflow', ['plugin' => $this->getPlugin(), 'controller' => $this->getName(), 'action' => $model->alias]);
        $this->Navigation->addCrumb($model->getHeader($model->getAlias()));

        $this->set('contentHeader', $header);
    }

    public function ajaxGetCases()
    {
        $this->viewBuilder()->setLayout('ajax');
        /*
         - missing institution_id is profile->staff->carrer
         -Start POCOR-6619
        */

        $url = $_SERVER['HTTP_REFERER'];
        $queryString = parse_url($url);
        $urlInstitutionId = $queryString['query'];
        $getInstitutionId = explode("=", $urlInstitutionId);
        //End POCOR-6619

        $isSchoolBased = $this->request->getQuery('is_school_based');
        $nextStepId = $this->request->getQuery('next_step_id');
        $autoAssignAssignee = $this->request->getQuery('auto_assign_assignee');
        $case_id = $this->request->getQuery('case_id');


        $SecurityGroupUsers = TableRegistry::getTableLocator()->get('Security.SecurityGroupUsers');
        $params = [
            'is_school_based' => $isSchoolBased,
            'workflow_step_id' => $nextStepId,
            'url_institution_id' => $getInstitutionId[1]  //POCOR-6619
        ];
        if ($isSchoolBased) {
            $session = $this->request->getSession();
            if ($session->check('Institution.Institutions.id')) {
                $institutionId = $session->read('Institution.Institutions.id');
                $params['institution_id'] = $institutionId;
            }
        }
        $institutionCasesT = TableRegistry::getTableLocator()->get('Cases.InstitutionCases');
        $caseOptions = $institutionCasesT->find('list', ['keyField' => 'id', 'valueField' => 'case_number'])->where(['id !=' => $case_id])->toArray();


        // $assigneeOptions = $SecurityGroupUsers->getAssigneeList($params);
        // echo "<pre>"; print_r($caseOptions);die;
//        Log::write('debug', 'CaseLink:');
//        Log::write('debug', print_r($caseOptions, true));

        $defaultKey = empty($caseOptions) ? __('No options') : '-- ' . __('Select') . ' --';
        $options = $caseOptions;

        // } else {
        //     Log::write('debug', 'Auto Assign Assignee');

        //     $defaultKey = '';
        //     $options = [$this->Auth->user('id') => __('Auto Assign')]; //POCOR-7080
        // }

        $responseData = [
            'default_key' => $defaultKey,
            'cases' => $options
        ];

        $this->response = $this->response->withStringBody(json_encode($responseData, JSON_UNESCAPED_UNICODE));
        $this->response = $this->response->withType('json');

        return $this->response;
    }

    public function ajaxGetAssignees()
    {
        $this->viewBuilder()->setLayout('ajax');

        $url = $_SERVER['HTTP_REFERER'];
        $queryString = parse_url($url);
        $urlInstitutionId = $queryString['query'] ?? '';
        $getInstitutionId = explode("=", $urlInstitutionId);

        // POCOR-9940: the record's own institution/id, passed explicitly by the page that
        // rendered the action button (see WorkflowBehavior::setToolbarButtons()) - this is
        // what the record actually belongs to, known with certainty. Preferred over the
        // Referer-header/URL guessing below, which was the root cause of the wrong
        // institution (and therefore wrong assignee list) being used depending on which
        // page the user navigated from.
        $institutionID = $this->request->getQuery('institution_id');
        $recordID = $this->request->getQuery('record_id');

        Log::write('debug', '@POCOR9940 ajaxGetAssignees: referer=' . $url
            . ' query_institution_id=' . ($institutionID ?? 'null')
            . ' query_record_id=' . ($recordID ?? 'null'));

        if (empty($institutionID)) {
            /*
            - missing institution_id is profile->staff->carrer
            -Start POCOR-6619
            */
            try {
                $institutionID = $this->paramsDecode($getInstitutionId[1])['institution_id'];
            } catch (\Exception $exception) {
                $institutionID = $this->getInstitutionIDFromUrl($url);
            }
            //End POCOR-6619

            Log::write('debug', '@POCOR9940 ajaxGetAssignees: query_institution_id was empty, fell back to referer/session guessing, resolved_institution_id=' . ($institutionID ?? 'null'));
        }

        $isSchoolBased = $this->request->getQuery('is_school_based');
        $nextStepId = $this->request->getQuery('next_step_id');
        $autoAssignAssignee = $this->request->getQuery('auto_assign_assignee');

        // POCOR-9935: on Student Transfer pages take the institution from the transfer record
        // and the owner of the next step, instead of parsing it out of the referer URL
        // (which fails for several URL shapes, e.g. after creating a transfer or from the list)
        $studentTransferInstitutionId = $isSchoolBased
            ? $this->getStudentTransferAssigneeInstitutionId($queryString['path'] ?? '', $nextStepId)
            : null;

        if (!$autoAssignAssignee) {
            $SecurityGroupUsers = TableRegistry::getTableLocator()->get('Security.SecurityGroupUsers');

            $params = [
                'is_school_based' => $isSchoolBased,
                'workflow_step_id' => $nextStepId,
                'url_institution_id' => $getInstitutionId[1] ?? null  //POCOR-6619
            ];

            if ($isSchoolBased) {
                //$institutionId = $this->paramsDecode($getInstitutionId[1])['institution_id'];
                if (!empty($institutionID)) {
                    $params['institution_id'] = $institutionID;
                }
                /*$session = $this->request->getSession();
                if ($session->check('Institution.Institutions.id')) {
                    $institutionId = $session->read('Institution.Institutions.id');
                    $params['institution_id'] = $institutionId;
                }*/
            }

            if (!empty($studentTransferInstitutionId)) { // POCOR-9935
                $params['institution_id'] = $studentTransferInstitutionId;
            }

            $assigneeOptions = $SecurityGroupUsers->getAssigneeList($params);

    //            Log::write('debug', 'Assignee:');
    //            Log::write('debug', print_r($assigneeOptions, true));

            $defaultKey = empty($assigneeOptions) ? __('No options') : '-- ' . __('Select') . ' --';
            $options = $assigneeOptions;

        } else {
            //POCOR-8642 --START
            $SecurityGroupUsers = TableRegistry::getTableLocator()->get('Security.SecurityGroupUsers');

            if (!empty($studentTransferInstitutionId)) {
                // POCOR-9935: institution of the next step's owner (sending or receiving),
                // resolved from the transfer record - see getStudentTransferAssigneeInstitutionId()
                $params = [
                    'is_school_based' => $isSchoolBased,
                    'workflow_step_id' => $nextStepId,
                    'institution_id' => $studentTransferInstitutionId
                ];
            } else {
                $path = $queryString['path'] ?? '';
                $segments = explode('/', $path);
                //echo "<pre>";print_r($_SESSION);exit;

                if (count($segments) > 0) {
                    $institutionIndex = array_search('Institutions', $segments);
                    if ($institutionIndex !== false && isset($segments[$institutionIndex + 1])) {
                        $transferType = $segments[$institutionIndex + 1];
                    } else {
                        $transferType = '';
                    }
                } else {
                    $transferType = '';
                }

                if ($transferType === 'StudentTransferOut' || $transferType === 'StudentTransferIn') {
                    $tableName = 'Institution.StudentTransferOut';
                    $primaryKey = $_SESSION['Institution'][$transferType]['primaryKey'] ?? [];
                } elseif ($transferType === 'StaffTransferOut' || $transferType === 'StaffTransferIn') {
                    $tableName = 'Institution.StaffTransferOut';
                    $primaryKey = $_SESSION['Institution'][$transferType]['primaryKey'] ?? [];
                }

                // POCOR-9940: prefer the record explicitly passed by the page (recordID, read
                // above) over $_SESSION[...]['primaryKey'] - that session value has no guaranteed
                // relationship to the record actually being acted on (it's whatever transfer of
                // this type was last opened, possibly a completely different one), which was the
                // root cause of the wrong receiving institution being looked up here.
                $id = !empty($recordID) ? $recordID : (isset($primaryKey['id']) ? $primaryKey['id'] : null);

                $receivingInsttutionId = (!empty($id) && isset($tableName))
                    ? TableRegistry::getTableLocator()->get($tableName)->getReceivingInstList($id)
                    : null;

                Log::write('debug', '@POCOR9940 ajaxGetAssignees(auto_assign): transferType=' . ($transferType ?? 'null')
                    . ' id_used_for_lookup=' . ($id ?? 'null')
                    . ' session_primaryKey_id=' . ($primaryKey['id'] ?? 'null')
                    . ' receivingInsttutionId(legacy,always-new)=' . ($receivingInsttutionId ?? 'null')
                    . ' institutionID(button,step-aware)=' . ($institutionID ?? 'null'));

                $params = [
                    'is_school_based' => $isSchoolBased,
                    'workflow_step_id' => $nextStepId,
                    'url_institution_id' => $getInstitutionId[1] ?? null  //POCOR-6619
                ];

                if ($isSchoolBased) {
                    // POCOR-9940: $institutionID now comes from the button's own
                    // onSetCustomAssigneeParams resolution (see WorkflowBehavior::setToolbarButtons()),
                    // which picks previous_institution_id vs new_institution_id based on the CURRENT
                    // step's institution_owner - correct regardless of whether it's the sending or
                    // receiving institution's turn to act. $receivingInsttutionId, by contrast, comes
                    // from getReceivingInstList(), which always returns new_institution_id no matter
                    // the step - wrong whenever the outgoing/sending institution is the one that
                    // should act. So the reliable, step-aware value must win; the old lookup is kept
                    // only as a last-resort fallback for requests that don't carry institution_id at all.
                    if (!empty($institutionID)) {
                        $params['institution_id'] = $institutionID;
                    } elseif (!empty($receivingInsttutionId)) {
                        $params['institution_id'] = $receivingInsttutionId;
                    }
                }
            } // POCOR-9935: end of the non-Student-Transfer path

            Log::write('debug', '@POCOR9940 ajaxGetAssignees(auto_assign): final params.institution_id=' . ($params['institution_id'] ?? 'null')
                . ' workflow_step_id=' . ($params['workflow_step_id'] ?? 'null'));

            $assigneeOptions = $SecurityGroupUsers->getAssigneeList($params);

    //            Log::write('debug', 'Assignee:');
    //            Log::write('debug', print_r($assigneeOptions, true));

            $defaultKey = empty($assigneeOptions) ? __('No options') : '-- ' . __('Select') . ' --';
            $options = $assigneeOptions;

            if (empty($options)) {
    //                Log::write('debug', 'Auto Assign Assignee');

                $defaultKey = '';
                $options = [$this->Auth->user('id') => __('Auto Assign')]; //POCOR-7080
            }
            //POCOR-8642 --END
        }

        $responseData = [
            'default_key' => $defaultKey,
            'assignees' => $options
        ];

        $this->response = $this->response->withStringBody(json_encode($responseData, JSON_UNESCAPED_UNICODE));
        $this->response = $this->response->withType('json');

        return $this->response;
    }

    /**
     * POCOR-9935: institution whose staff should be offered as assignees for the next step of a
     * Student Transfer (Transfer Out / Transfer In view page).
     * The next step's 'institution_owner' param decides: OUTGOING -> sending institution
     * (previous_institution_id), INCOMING -> receiving institution (institution_id).
     * The record id comes from the session primary key the view page writes, so it works
     * whatever shape the page URL has.
     * Returns null when not on a Student Transfer page or anything can't be resolved -
     * the caller then keeps its original behaviour.
     * @param string $path referer URL path
     * @param int|string $nextStepId
     * @return int|null
     */
    private function getStudentTransferAssigneeInstitutionId($path, $nextStepId)
    {
        if (empty($nextStepId)) {
            return null;
        }

        $segments = explode('/', (string) $path);
        $transferType = null;
        foreach (['StudentTransferOut', 'StudentTransferIn'] as $transferAction) {
            if (in_array($transferAction, $segments, true)) {
                $transferType = $transferAction;
                break;
            }
        }
        if (is_null($transferType)) {
            return null;
        }

        $primaryKey = $this->request->getSession()->read('Institution.' . $transferType . '.primaryKey');
        $transferId = is_array($primaryKey) && !empty($primaryKey['id']) ? $primaryKey['id'] : null;
        if (empty($transferId)) {
            return null;
        }

        $StudentTransfers = TableRegistry::getTableLocator()->get('Institution.InstitutionStudentTransfers');
        $transfer = $StudentTransfers->find()
            ->select([
                $StudentTransfers->aliasField('previous_institution_id'),
                $StudentTransfers->aliasField('institution_id')
            ])
            ->where([$StudentTransfers->aliasField('id') => $transferId])
            ->first();
        if (empty($transfer)) {
            return null;
        }

        $WorkflowStepsParams = TableRegistry::getTableLocator()->get('Workflow.WorkflowStepsParams');
        $nextStepOwner = $WorkflowStepsParams->find()
            ->where([
                $WorkflowStepsParams->aliasField('workflow_step_id') => $nextStepId,
                $WorkflowStepsParams->aliasField('name') => 'institution_owner'
            ])
            ->extract('value')
            ->first();

        if ($nextStepOwner == $StudentTransfers::INCOMING) {
            return $transfer->institution_id;
        }
        if ($nextStepOwner == $StudentTransfers::OUTGOING) {
            return $transfer->previous_institution_id;
        }
        return null;
    }

    private function getInstitutionIDFromUrl($url)
    {
        $viewIndex = strpos($url, '/view/');
        if ($viewIndex !== false) {
            // Find the position of the next /
            $nextSlashIndex = strpos($url, '?', $viewIndex + 6); // Adding 6 to skip /view/

            if ($nextSlashIndex !== false) {
                // Extract the substring between /view/ and the next /
                $viewParamValue = substr($url, $viewIndex + 6, $nextSlashIndex - ($viewIndex + 6));
                // Now $viewParamValue contains the value of the 'view' parameter
            } else {
               $viewParamValue = substr($url, $viewIndex + 6);
            }
        } else {
            // 'view' parameter is not present in the URL
            $viewParamValue = "";
        }

        $institutionID = -1;
        if ($viewParamValue) {
            $params = $this->paramsDecode($viewParamValue);
            $institutionID = $params['institution_id'] ?? -1;
        }
        return $institutionID;
    }

    public function ajaxUpdateComment()
    {
        $this->viewBuilder()->setLayout('ajax');

        $url = $_SERVER['HTTP_REFERER'];
        $queryString = parse_url($url);

        $comment = $this->request->getQuery('name');
        $case_id = $this->request->getQuery('caseId');

        $workflow_transitions_table = TableRegistry::getTableLocator()->get('Workflow.WorkflowTransitions');

        $dataRecord = $workflow_transitions_table->get($case_id);
        $dataRecord->comment = $comment;
        $workflow_transitions_table->save($dataRecord);

//        Log::write('debug', 'Update case comment:');

        $responseData = [
            'default_key' => 'success'
        ];

        $this->response = $this->response->withStringBody(json_encode($responseData, JSON_UNESCAPED_UNICODE));
        $this->response = $this->response->withType('json');

        return $this->response;
    }

    public function ajaxGetComment()
    {
        //$this->viewBuilder()->layout('ajax');

        $this->viewBuilder()->setLayout('ajax');

        $url = $_SERVER['HTTP_REFERER'];
        $queryString = parse_url($url);

        $case_id = $this->request->getQuery('caseId');
        $workflow_transitions_table = TableRegistry::getTableLocator()->get('Workflow.WorkflowTransitions');
        $data = $workflow_transitions_table->find()->where(['id' => $case_id])->first();
        $comment = $data->comment;

//        Log::write('debug', 'CaseLink:');
//        Log::write('debug', print_r($comment, true));

        $responseData = [
            'default_key' => 'Success',
            'comment' => $comment
        ];

        $this->response = $this->response->withStringBody(json_encode($responseData, JSON_UNESCAPED_UNICODE));
        $this->response = $this->response->withType('json');

        return $this->response;
    }

    public function ajaxDelCase()
    {
        //$this->viewBuilder()->layout('ajax');
        $this->viewBuilder()->setLayout('ajax');
        $url = $_SERVER['HTTP_REFERER'];
        $queryString = parse_url($url);

        $case_id = $this->request->getQuery('caseId');
        $workflow_transitions_table = TableRegistry::getTableLocator()->get('Workflow.WorkflowTransitions');
        $params = [
            'caseId' => $case_id
        ];
        if ($case_id) {
            $entity = $workflow_transitions_table->get($case_id);
            $success = $workflow_transitions_table->delete($entity);
        }

//        Log::write('debug', 'Delete case comment:');


        $responseData = [
            'default_key' => 'success'
        ];

        $this->response = $this->response->withStringBody(json_encode($responseData, JSON_UNESCAPED_UNICODE));
        $this->response = $this->response->withType('json');

        return $this->response;
    }

    public
    function getInstitutionID($debugString = "")
    {
        // POCOR-8115;
        // institution_id should always be in query string, if not, die as an error
        $institution_id =  $this->getQueryString('institution_id');
        if (!$institution_id) {
            if ($debugString != "") {
                die($debugString . 'For Developer: You should put institution_id into query string first');
            }
        }
        return $institution_id;
    }
}
