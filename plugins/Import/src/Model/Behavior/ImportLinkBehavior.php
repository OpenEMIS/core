<?php
namespace Import\Model\Behavior;

use ArrayObject;
use Cake\Event\EventInterface;
use Cake\ORM\Entity;
use Cake\ORM\Query;
use Cake\ORM\Behavior;
use Cake\ORM\ResultSet;
use Cake\I18n\Time;
use Cake\Utility\Inflector;
use ControllerAction\Model\Traits\EventTrait;
use Cake\I18n\I18n;

class ImportLinkBehavior extends Behavior
{
    protected $_defaultgetConfig = [
    ];

    public function initialize(array $getConfig): void
    {
        $importModel = $this->getConfig('import_model');
        if (empty($importModel)) {
            $this->setConfig('import_model', 'Import'.$this->_table->getAlias());
        };
    }

    public function implementedEvents(): array
    {
        $events = parent::implementedEvents();
        $events['Model.custom.onUpdateToolbarButtons'] = ['callable' => 'onUpdateToolbarButtons', 'priority' => 1];

        if ($this->isCAv4()) {
            $events['ControllerAction.Model.index.afterAction'] = ['callable' => 'indexAfterActionImportv4'];
            $events['ControllerAction.Model.view.afterAction'] = ['callable' => 'viewAfterActionImportv4'];
        }

        return $events;
    }

    //using after action for ordering of toolbar buttons (because export also using afteraction)
    public function indexAfterActionImportv4(EventInterface $event, Query $query, $data, ArrayObject $extra)
    {
        $model = $this->_table;//POCOR-9349 
        $request = $model->request;//POCOR-9349 
        if ($request->getParam('action') != 'Surveys') { 
            $attr = $this->_table->getButtonAttr();
            $customButton = [];
            $customButton['url'] = $this->_table->url('index');
            $customButton['url']['action'] = $this->getConfig('import_model');
            $customButton['url'][0] = 'add';
            if($request->getParam('action') == 'LocaleContents'){ //POCOR-3673
                $customButton['url'][1] = 'add';
            }
            $this->generateImportButton($extra['toolbarButtons'], $attr, $customButton);
        }
    }

    // POCOR-9970: ViewBehavior dispatches `false` when the record does not exist; a strict
    // `Entity` hint threw a TypeError (shown as a 404) instead of letting it redirect to index.
    public function viewAfterActionImportv4(EventInterface $event, Entity|bool|null $entity, ArrayObject $extra)
    {
        if (!$entity) {
            return;
        }
        $model = $this->_table;//POCOR-9349
        $request = $model->request;//POCOR-9349 
        if ($request->getParam('action') == 'Surveys') {
            $attr = $this->_table->getButtonAttr();
            $customButton = [];
            $customButton['url'] = $this->_table->url('view');
            $customButton['url']['action'] = 'Import'.$this->_table->getAlias();
            $this->generateImportButton($extra['toolbarButtons'], $attr, $customButton);
        }
    }

    public function onUpdateToolbarButtons(EventInterface $event, ArrayObject $buttons, ArrayObject $toolbarButtons, array $attr, $action, $isFromModel)
    {
        $customButton = [];
        switch ($action) {
            case 'index':
                if ($buttons['index']['url']['action']=='Surveys') {
                    break;
                }
                $customButton['url'] = $this->_table->ControllerAction->url('add');
                $customButton['url']['action'] = $this->getConfig('import_model');

                $this->generateImportButton($toolbarButtons, $attr, $customButton);
                break;

            case 'view':
                if ($buttons['view']['url']['action']!='Surveys') {
                    break;
                }
                $customButton['url'] = $buttons['view']['url'];
                $customButton['url']['action'] = 'Import'.$this->_table->getAlias();

                $this->generateImportButton($toolbarButtons, $attr, $customButton);
                break;
        }
    }

    private function generateImportButton(ArrayObject $toolbarButtons, array $attr, array $customButton)
    {
        if (array_key_exists('_ext', $customButton['url'])) {
            unset($customButton['url']['_ext']);
        }
        if (array_key_exists('pass', $customButton['url'])) {
            unset($customButton['url']['pass']);
        }
        if (array_key_exists('paging', $customButton['url'])) {
            unset($customButton['url']['paging']);
        }
        if (array_key_exists('filter', $customButton['url'])) {
            unset($customButton['url']['filter']);
        }
        $customButton['url'][0] = 'add';

        $AccessControl = $this->_table->controller->AccessControl;
        $permission = $AccessControl->check($customButton['url']);
        if ($permission) {
            $customButton['type'] = 'button';
            $customButton['label'] = '<i class="fa kd-import"></i>';
            $customButton['attr'] = $attr;
            $customButton['attr']['title'] = __('Import');

            $toolbarButtons['import'] = $customButton;
        }
    }

    private function isCAv4()
    {
        return isset($this->_table->CAVersion) && $this->_table->CAVersion=='4.0';
    }
}
