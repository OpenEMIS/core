<?php
namespace OpenEmis\Model\Behavior;

use ArrayObject;
use Cake\ORM\Behavior;
use Cake\ORM\Entity;
use Cake\ORM\Query;
use Cake\ORM\ResultSet;
use Cake\Event\EventInterface;
use Cake\Log\Log;

class OpenEmisBehavior extends Behavior
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
    }

    public function implementedEvents(): array
    {
        $events = parent::implementedEvents();
        $events['ControllerAction.Model.beforeAction'] = ['callable' => 'beforeAction', 'priority' => 4];
        $events['ControllerAction.Model.afterAction'] = ['callable' => 'afterAction', 'priority' => 100];
        $events['ControllerAction.Model.index.afterAction'] = ['callable' => 'indexAfterAction', 'priority' => 4];
        $events['ControllerAction.Model.view.afterAction'] = ['callable' => 'viewAfterAction', 'priority' => 4];
        $events['ControllerAction.Model.add.afterSave'] = ['callable' => 'addAfterSave', 'priority' => 4];
        $events['ControllerAction.Model.edit.afterSave'] = ['callable' => 'editAfterSave', 'priority' => 4];
        $events['ControllerAction.Model.edit.afterAction'] = ['callable' => 'editAfterAction', 'priority' => 4];
        $events['ControllerAction.Model.delete.afterAction'] = ['callable' => 'deleteAfterAction', 'priority' => 4];
        $events['ControllerAction.Model.transfer.afterAction'] = ['callable' => 'transferAfterAction', 'priority' => 4];
        return $events;
    }

    public function beforeAction(EventInterface $event, ArrayObject $extra = null)
    {
        $extra = $extra ?? new ArrayObject(); //POCOR-8486
        $action = $this->_table->action;
        switch ($action) {
            case 'index':
                $extra['elements']['table'] = ['name' => 'OpenEmis.ControllerAction/index', 'order' => 5];
                $extra['elements']['pagination'] = ['name' => 'OpenEmis.pagination', 'order' => 8];
                break;
            case 'view':
                $extra['elements']['view'] = ['name' => 'OpenEmis.ControllerAction/view', 'order' => 5];
                break;
            case 'edit':
            case 'add':
            case 'remove':
            case 'transfer':
                $extra['config']['form'] = true;
                $extra['elements']['edit'] = ['name' => 'OpenEmis.ControllerAction/edit', 'order' => 5];
                break;
            default:
                break;
        }
        $form = false; // deprecated
        if ($action == 'index') {
            $form = true;
        } // deprecated
        $this->_table->controller->set('form', $form); // deprecated

        $this->initializeButtons($extra);
    }

    public function afterAction(EventInterface $event, ArrayObject $extra)
    {
        $model = $this->_table;
        if ($model->action == 'index' || $model->action == 'view') {
            $modal = [];
            if($model->getHeader($model->getAlias()) == 'Immunizations') {
                $title = 'Vaccinations';
            }else {
                $title = $model->getHeader($model->getAlias());
            }
            $modal['title'] = $title; //$modal['title'] = $model->alias();
            $modal['content'] = __('All associated information related to this record will also be removed.');
            $modal['content'] .= '<br><br>';
            $modal['content'] .= __('Are you sure you want to delete this record?');

            $modal['form'] = [
                'model' => $model,
                'formOptions' => ['type' => 'delete', 'url' => $model->url('remove')],
                'fields' => ['primaryKey' => ['type' => 'hidden', 'id' => 'recordId', 'unlockField' => true]]
            ];

            $modal['buttons'] = [
                '<button type="submit" class="btn btn-default">' . __('Delete') . '</button>'
            ];
            $modal['cancelButton'] = true;
            $modelViewVar = $model->controller->viewBuilder()->getVars()['modals'];
            if (!isset($modelViewVar)) {
                $model->controller->set('modals', ['delete-modal' => $modal]);
            } else {
                $modals = array_merge($modelViewVar, ['delete-modal' => $modal]);
                $model->controller->set('modals', $modals);
            }
        }
        // deprecated
        $model->controller->set('action', $this->_table->action);
        $model->controller->set('indexElements', []);
        // end deprecated
        $this->attachEntityInfoToToolBar($extra);

        $access = $model->AccessControl;
        $toolbarButtons = $extra['toolbarButtons'];
        if(!empty($toolbarButtons)) { //POCOR-8486
            foreach ($toolbarButtons->getArrayCopy() as $key => $buttons) {
                if (isset($buttons['url'])) {
                    if ($buttons['url'] != '#' && !$access->check($buttons['url'])) {
                        $toolbarButtons->offsetUnset($key);
                    }
                }
            }
        }
        $indexButtons = $extra['indexButtons'];
        if(!empty($indexButtons))  { //POCOR-8486
            foreach ($indexButtons->getArrayCopy() as $key => $buttons) {
                if ($buttons['url'] != '#' && isset($buttons['url'])) {
                    if (!$access->check($buttons['url'])) {
                        $indexButtons->offsetUnset($key);
                    }
                }
            }
        }

        $extra['toolbarButtons'] = $toolbarButtons;
        $extra['indexButtons'] = $indexButtons;

        if ($model->actions('reorder') && $indexButtons->offsetExists('edit')) {
            $model->controller->set('reorder', true);
        }

        if ($extra->offsetExists('indexButtons')) {
            //Log::debug('[TEMP-LOG] OpenEmisBehavior indexAfterAction: setting indexButtons with count = ' . $extra['indexButtons']->count() . ', keys: ' . implode(', ', array_keys($extra['indexButtons']->getArrayCopy())));
            $model->controller->set('indexButtons', $extra['indexButtons']);
        }
        if (isset($extra['toolbarButtons']['back'])) {
            $model->controller->set('backButton', $extra['toolbarButtons']['back']);
        }
    }

    private function attachEntityInfoToToolBar($extra)
    {
        $model = $this->_table;
        // further modification on toolbar buttons attributes where entity information will be available
        if ($extra->offsetExists('toolbarButtons')) {
            $toolbarButtons = $extra['toolbarButtons'];
            $entity = $extra['entity'];
            $isViewPage = $model->action == 'view';

            if ($isViewPage) {
                $isDeleteButtonEnabled = $toolbarButtons->offsetExists('remove');
                $isNotTransferOperation = $model->actions('remove') != 'transfer';
                $isNotRestrictOperation = $model->actions('remove') != 'restrict';
                $primaryKey = $model->getPrimaryKey();

                $ids = [];
                if (is_array($primaryKey)) {
                    foreach ($primaryKey as $key) {
                        $ids[$key] = $entity->getOriginal($key);
                    }
                } else {
                    $ids[$primaryKey] = $entity->getOriginal($primaryKey);
                }

                $encodedIds = $model->paramsEncode($ids);

                if ($isDeleteButtonEnabled && $isNotTransferOperation && $isNotRestrictOperation) {
                    // not checking existence of entity in $extra so that errors will be shown if entity is removed unexpectedly
                    // to attach primary key to the button attributes for delete operation

                    if ( $toolbarButtons->offsetExists('remove')) {
                        $toolbarButtons['remove']['attr']['field-value'] = $encodedIds;
                    }
                }

                $isDownloadButtonEnabled = $toolbarButtons->offsetExists('download');
                if ($isDownloadButtonEnabled) {
                    $model = $this->_table;
                    if ($download = $model->actions('download')) {
                        $determineShow = $download['show'];
                        if (is_callable($download['show'])) {
                            $determineShow = $determineShow();
                        }
                    }
                    if ($determineShow) {
                        $toolbarButtons['download']['url'][] = $encodedIds;
                    } else {
                        $toolbarButtons->offsetUnset('download'); // removes download button
                    }
                }
            }

            $actions = ['index', 'add', 'edit', 'remove'];
            $disabledActions = [];
            foreach ($toolbarButtons as $action => $attr) {
                if (in_array($action, $actions) && !$model->actions($action)) {
                    $disabledActions[] = $action;
                }
            }
            foreach ($disabledActions as $action) {
                $toolbarButtons->offsetUnset($action);
            }
            $model->controller->set('toolbarButtons', $toolbarButtons);
        }
    }

    public function indexAfterAction(EventInterface $event, Query|ResultSet $query = null, $resultSet = null, ArrayObject $extra =null)
    {
        //Log::debug('[TEMP-LOG] OpenEmisBehavior indexAfterAction START');
        if (isset($extra['indexButtons'])) {
            //Log::debug('[TEMP-LOG] OpenEmisBehavior indexAfterAction: indexButtons count = ' . $extra['indexButtons']->count() . ', keys: ' . implode(', ', array_keys($extra['indexButtons']->getArrayCopy())));
        }
        if ($resultSet == null || count($resultSet) == 0) {
            //$this->_table->Alert->info('general.noData'); //POCOR-8486
        }
        $extra['config']['form'] = ['class' => ''];

        //Log::debug('[TEMP-LOG] OpenEmisBehavior indexAfterAction END');
    }

    //POCOR-9863: null added to the union - ViewBehavior initialises $entity to false when the record
    //does not exist, but leaves it null when a viewBeforeQuery listener legitimately filters the row
    //out. Same class of fix as editAfterAction (POCOR-4477) and deleteAfterAction (POCOR-9257).
    public function viewAfterAction(EventInterface $event, Entity|bool|null $entity, ArrayObject $extra)
    {
        if (!$entity) {
            $this->_table->Alert->warning('general.notExists');
        }
    }

    public function addAfterSave(EventInterface $event, Entity $entity, ArrayObject $data, ArrayObject $extra)
    {
        $model = $this->_table;
        $errors = $entity->getErrors();
        if (empty($errors)) {
            $model->Alert->success('general.add.success');
        } else {
            $model->Alert->error('general.add.failed');
        }
    }

    public function editAfterSave(EventInterface $event, Entity $entity, ArrayObject $data, ArrayObject $options, ArrayObject $extra)
    {
        $model = $this->_table;
        $errors = $entity->getErrors();
        if (empty($errors)) {
            $model->Alert->success('general.edit.success');
        } else {
            $model->Alert->error('general.edit.failed');
        }
    }

    //POCOR-4477: nullable entity, same fix as deleteAfterAction (POCOR-9257) - editBeforeQuery can legitimately filter the row out
    //POCOR-9970: bool added - EditBehavior initialises $entity to false when the record does not exist
    //(e.g. deleted in another tab); `?Entity` rejected false with a TypeError, rendered as a 404.
    public function editAfterAction(EventInterface $event, Entity|bool|null $entity, ArrayObject $extra)
    {
        if (!$entity) {
            $this->_table->Alert->warning('general.notExists');
        }
    }

    public function deleteAfterAction(EventInterface $event, ?Entity $entity, ArrayObject $extra) //POCOR-9257: nullable entity for cascade delete with no ID
    {
        $model = $this->_table;
        if ($model->request->is('delete') || $extra['forceDeleteRecord']) {
            if ($extra['result']) {
                if (isset($extra['Alert']['message'])) {
                    $model->Alert->success($extra['Alert']['message']);
                } else {
                    $model->Alert->success('general.delete.success');
                }
            } else {
                if (isset($extra['Alert']['message'])) {
                    $model->Alert->error($extra['Alert']['message']);
                } else {
                    $model->Alert->error('general.delete.failed');
                }
            }
        }
    }

    public function transferAfterAction(EventInterface $event, Entity $entity, ArrayObject $extra)
    {
        $model = $this->_table;
        if ($model->request->is('delete')) {
            if ($extra['result']) {
                $model->Alert->success('general.delete.success');
            } else {
                if (empty($entity->convert_to)) {
                    $model->Alert->error('general.deleteTransfer.restrictDelete');
                    return $model->controller->redirect($model->url('transfer'));
                } else {
                    $model->Alert->error('general.delete.failed');
                }
            }
        }
    }

    /**
     * POCOR-9872: on a view page the encoded pass param is the record's own primary key; carrying it
     * to the index page made every row's View/Edit link reuse that stale id. Keep only the remaining
     */
    private function stripRecordKeysFromUrl(array $url)
    {
        if (!isset($url[1]) || !is_string($url[1])) {
            return $url;
        }
        $model = $this->table();
        try {
            $params = $model->paramsDecode($url[1]);
        } catch (\Exception $e) {
            return $url;
        }
        if (!is_array($params)) {
            return $url;
        }
        foreach ((array)$model->getPrimaryKey() as $key) {
            unset($params[$key]);
        }
        if (empty($params)) {
            unset($url[1]);
        } else {
            $url[1] = $model->paramsEncode($params);
        }
        return $url;
    }

    private function initializeButtons(ArrayObject $extra)
    {
        $model = $this->table();
        $controller = $model->controller;

        $toolbarButtons = new ArrayObject([]);
        $indexButtons = new ArrayObject([]);

        $backActions = ['add' => 'index', 'view' => 'index', 'edit' => 'view'];

        $toolbarAttr = [
            'class' => 'btn btn-xs btn-default',
            'data-toggle' => 'tooltip',
            'data-placement' => 'bottom',
            'escape' => false
        ];

        $indexAttr = ['role' => 'menuitem', 'tabindex' => '-1', 'escape' => false];

        $action = $model->action;

        $backAction = array_key_exists($action, $backActions) ? $backActions[$action] : $action;

        if ($action != 'index' && $model->actions($action)) {
            $toolbarButtons['back']['type'] = 'button';
            $toolbarButtons['back']['label'] = '<i class="fa kd-back"></i>';
            $toolbarButtons['back']['attr'] = $toolbarAttr;
            $toolbarButtons['back']['attr']['title'] = __('Back');

            if ($action == 'remove' && ($model->actions('remove') == 'transfer' || $model->actions('remove') == 'restrict')) {
                $toolbarButtons['list']['url'] = $model->url('index', 'QUERY');
                $toolbarButtons['list']['type'] = 'button';
                $toolbarButtons['list']['label'] = '<i class="fa kd-lists"></i>';
                $toolbarButtons['list']['attr'] = $toolbarAttr;
                $toolbarButtons['list']['attr']['title'] = __('List');
            }
        }

        if ($action == 'index') {
            if ($model->actions('add')) {
                $toolbarButtons['add']['url'] = $model->url('add');
                $toolbarButtons['add']['type'] = 'button';
                $toolbarButtons['add']['label'] = "<i class='fa kd-add'></i>";
                $toolbarButtons['add']['attr'] = $toolbarAttr;
                $toolbarButtons['add']['attr']['title'] = __('Add');
            }
            if ($model->actions('search')) {
                $toolbarButtons['search'] = [
                    'type' => 'element',
                    'element' => 'OpenEmis.search',
                    'data' => ['url' => $model->url('index')],
                    'options' => []
                ];
            }
        } elseif ($action == 'add' || $action == 'edit') {
            $toolbarButtons['back']['url'] = $model->url($backAction, 'QUERY');
            if ($model->actions('index')) {
                // POCOR-9819: carry pass parameters back to the index page too, not
                // just ?query=string ones - 'edit' already did this below; 'add'
                // pages reached via a pass-parameter id (eg Directory > Student >
                // Languages > Add, where security_user_id is encoded into the URL
                // path, not passed as a query string) silently dropped that id on
                // Cancel, since 'QUERY' mode only carries real query-string params.
                $toolbarButtons['back']['url'] = $model->url($backAction);
            }
            if ($action == 'edit' && $model->actions('index')) {
                $toolbarButtons['list']['url'] = $model->url('index', 'QUERY');
                $toolbarButtons['list']['type'] = 'button';
                $toolbarButtons['list']['label'] = '<i class="fa kd-lists"></i>';
                $toolbarButtons['list']['attr'] = $toolbarAttr;
                $toolbarButtons['list']['attr']['title'] = __('List');
            }
        } elseif ($action == 'view') {
            // edit button
            $toolbarButtons['back']['url'] = $model->url($backAction, 'QUERY');
            if ($model->actions('index')) {
                // POCOR-9819: same fix as add/edit above - back-from-view (eg
                // reached after an edit-save redirect lands on view first) must
                // carry pass parameters forward too, not just query-string ones.
                $toolbarButtons['back']['url'] = $this->stripRecordKeysFromUrl($model->url($backAction));
            }
            if ($model->actions('edit')) {
                // echo "<pre>";print_r($model->url($backAction, 'QUERY')['action']);die;
                //POCOR-8549 start
                $toolbarButtons['edit']['url'] = $model->url('index');
                if($model->url($backAction, 'QUERY')['action'] == 'InstitutionStatus' ){
                    $toolbarButtons['edit']['url']['action'] = 'Institutions';
                }else{
                    $toolbarButtons['edit']['url']['action'] = $model->url($backAction, 'QUERY')['action'];
                }
                // $toolbarButtons['edit']['url']['action'] = $model->url($backAction, 'QUERY')['action'];

                $toolbarButtons['edit']['url'][0] = 'edit';
                //POCOR-8549 end
                $toolbarButtons['edit']['type'] = 'button';
                $toolbarButtons['edit']['label'] = '<i class="fa kd-edit"></i>';
                $toolbarButtons['edit']['attr'] = $toolbarAttr;
                $toolbarButtons['edit']['attr']['title'] = __('Edit');
            }

            if ($model->actions('remove') && $model->actions('remove') != 'transfer') {
                $toolbarButtons['remove']['url'] = $model->url('remove');
                $toolbarButtons['remove']['type'] = 'button';
                $toolbarButtons['remove']['label'] = '<i class="fa fa-trash"></i>';
                $toolbarButtons['remove']['attr'] = $toolbarAttr;
                $toolbarButtons['remove']['attr']['title'] = __('Delete');
                if ($model->actions('remove') != 'restrict') {
                    $toolbarButtons['remove']['attr']['data-toggle'] = 'modal';
                    $toolbarButtons['remove']['attr']['data-target'] = '#delete-modal';
                    $toolbarButtons['remove']['attr']['field-target'] = '#recordId';
                    $toolbarButtons['remove']['attr']['onclick'] = 'ControllerAction.fieldMapping(this)';
                }
            }

            if ($download = $model->actions('download')) {
                if ($download['show']) {
                    $toolbarButtons['download']['url'] = $model->url('download', false);
                    $toolbarButtons['download']['type'] = 'button';
                    $toolbarButtons['download']['label'] = '<i class="fa kd-download"></i>';
                    $toolbarButtons['download']['attr'] = $toolbarAttr;
                    $toolbarButtons['download']['attr']['title'] = __('Download');
                }
            }
        } elseif ($action == 'transfer' || ($action == 'remove' && $model->actions('remove') == 'restrict')) {
            $toolbarButtons['back']['url'] = $model->url('index', 'QUERY');
            $toolbarButtons['back']['type'] = 'button';
            $toolbarButtons['back']['label'] = '<i class="fa kd-back"></i>';
            $toolbarButtons['back']['attr'] = $toolbarAttr;
            $toolbarButtons['back']['attr']['title'] = __('Back');
        }

        if ($model->actions('view')) {
            $indexButtons['view']['url'] = $model->url('view');
            $indexButtons['view']['label'] = '<i class="fa fa-eye"></i>' . __('View');
            $indexButtons['view']['attr'] = $indexAttr;
        }

        if ($model->actions('edit')) {
            $indexButtons['edit']['url'] = $model->url('edit');
            $indexButtons['edit']['label'] = '<i class="fa fa-pencil"></i>' . __('Edit');
            $indexButtons['edit']['attr'] = $indexAttr;
        }

        if ($model->actions('remove')) {
            //$model->actions('remove')
            $indexButtons['remove']['strategy'] = $model->actions('remove');
            $removeUrl = 'remove';
            if ($model->actions('remove') == 'transfer') {
                $removeUrl = 'transfer';
            }
            $indexButtons['remove']['url'] = $model->url($removeUrl);
            $indexButtons['remove']['label'] = '<i class="fa fa-trash"></i>' . __('Delete');
            $indexButtons['remove']['attr'] = $indexAttr;
        }

        $backButton = $extra->offsetExists('back') ? $extra['back'] : false;
        if ($backButton) {
            $toolbarButtons['back']['url'] = $backButton;
            $toolbarButtons['back']['type'] = 'button';
            $toolbarButtons['back']['label'] = '<i class="fa kd-back"></i>';
            $toolbarButtons['back']['attr'] = $toolbarAttr;
            $toolbarButtons['back']['attr']['title'] = __('Back');
        }

        $extra['toolbarButtons'] = $toolbarButtons;
        $extra['indexButtons'] = $indexButtons;

        // entity information will be attached to toolbar in afterAction()
        // refer to attachEntityInfoToToolBar() in afterAction()
    }

    public function getButtonTemplate()
    {
        $btnAttr = [
            'type' => 'button',
            'attr' => [
                'class' => 'btn btn-xs btn-default',
                'data-toggle' => 'tooltip',
                'data-placement' => 'bottom',
                'escape' => false
            ]
        ];
        return $btnAttr;
    }

    private function isCAv4()
    {
        return isset($this->_table->CAVersion) && $this->_table->CAVersion=='4.0';
    }
}
