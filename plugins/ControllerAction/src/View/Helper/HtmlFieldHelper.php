<?php
namespace ControllerAction\View\Helper;

use ArrayObject;
use Cake\View\UrlHelper;
use Cake\Event\Event;
use Cake\View\Helper;
use Cake\ORM\Entity;
use Cake\ORM\TableRegistry;
use Cake\Utility\Inflector;
use Cake\I18n\Time;
use Cake\I18n\Date;
use Cake\I18n\I18n;
use Cake\View\Helper\IdGeneratorTrait;
use Cake\View\NumberHelper;
use Cake\Http\Session;
use Cake\Http\ServerRequest;
use Cake\Utility\Hash;
use Laminas\Diactoros\UploadedFile;

use Cake\Log\Log;

class HtmlFieldHelper extends Helper
{
    use IdGeneratorTrait;


    public $table = null;

    public $helpers = ['ControllerAction', 'Html', 'Form', 'Url', 'Number'];

    public $includes = [
        'datepicker' => [
            'include' => false,
            'css' => 'ControllerAction.../plugins/datepicker/css/bootstrap-datepicker.min',
            'js' => 'ControllerAction.../plugins/datepicker/js/bootstrap-datepicker.min',
            'element' => 'ControllerAction.bootstrap-datepicker/datepicker'
        ],
        'timepicker' => [
            'include' => false,
            'css' => 'ControllerAction.../plugins/timepicker/css/bootstrap-timepicker.min',
            'js' => 'ControllerAction.../plugins/timepicker/js/bootstrap-timepicker.min',
            'element' => 'ControllerAction.bootstrap-timepicker/timepicker'
        ],
        'chosen' => [
            'include' => false,
            'css' => 'ControllerAction.../plugins/chosen/css/chosen.min',
            'js' => 'ControllerAction.../plugins/chosen/js/chosen.jquery.min'
        ],
        'jasny' => [
            'include' => false,
            'css' => 'ControllerAction.../plugins/jasny/css/jasny-bootstrap.min',
            'js' => 'ControllerAction.../plugins/jasny/js/jasny-bootstrap.min'
        ]
    ];

    public function renderElement($element, $attr)
    {
        return $this->_View->element($element, $attr);
    }

    public function viewSet($element, $attr)
    {
        if (!is_null($this->_View->get($element))) {
            $options = $this->_View->get($element);
            $options[] = $attr;
            $this->_View->set($element, $options);
        } else {
            $this->_View->set($element, [$attr]);
        }
    }

    private function patchInvalidFields($data, $field, $options)
    {
        if (!is_null($data)) {

            $invalid = $data->getInvalid();
            if (!empty($invalid) && array_key_exists($field, $invalid)) {
                $options['value'] = $invalid[$field];
            }
        }
        if (isset($options['label'])) {
            if (!is_array($options['label'])) {
                $options['label'] = ['escape' => false, 'text' => $options['label']];
            }
        }
        return $options;
    }

    public function dispatchEvent($subject, $eventKey, $method = null, $params = [])
    {
        $eventMap = $subject->implementedEvents();
        $event = new Event($eventKey, $this, $params);

        if (!array_key_exists($eventKey, $eventMap) && !is_null($method)) {
            if (method_exists($subject, $method) || $subject->behaviors()->hasMethod($method)) {
                $subject->getEventManager()->on($eventKey, [], [$subject, $method]);
            }
        }
        return $subject->getEventManager()->dispatch($event);
    }

    public function render($type, $action, Entity $data, array $attr, array $options = [])
    {
        $html = '';

        if (is_null($this->table) && isset($attr['className'])) { // POCOR-9227
            $this->table = TableRegistry::getTableLocator()->get($attr['className']);
        }

        // trigger event for custom field types
        $method = 'onGet' . Inflector::camelize($type) . 'Element';
        $html = $this->$type($action, $data, $attr, $options); // POCOR-9227
        if ($this->table) { // POCOR-9227
            $eventKey = 'ControllerAction.Model.' . $method;
            $event = $this->dispatchEvent($this->table, $eventKey, $method, ['action' => $action, 'entity' => $data, 'attr' => $attr, 'options' => $options]);
            //echo "<pre>";print_r($attr);die;
            if ($event->getResult()) {
                $html = $event->getResult();
            } else {
                if (method_exists($this, $type)) {
                    $html = $this->$type($action, $data, $attr, $options);
                }
            }
        } // POCOR-9227
        return $html;
    }

    public function includes($action, $table = null)
    {
        $includes = new ArrayObject($this->includes);

        if (!is_null($table)) {
            // trigger event to update inclusion of css/js files
            $eventKey = 'ControllerAction.Model.onUpdateIncludes';
            $event = $this->dispatchEvent($table, $eventKey, null, [$includes, $action]);
        }

        foreach ($includes as $include) {
            if ($include['include']) {
                if (isset($include['css'])) {
                    if (is_array($include['css'])) {
                        foreach ($include['css'] as $css) {
                            echo $this->Html->css($css, ['block' => true]);
                        }
                    } else {
                        echo $this->Html->css($include['css'], ['block' => true]);
                    }
                }
                if (isset($include['js'])) {
                    if (is_array($include['js'])) {
                        foreach ($include['js'] as $js) {
                            echo $this->Html->script($js, ['block' => true]);
                        }
                    } else {
                        echo $this->Html->script($include['js'], ['block' => true]);
                    }
                }
                if (isset($include['element'])) {
                    echo $this->_View->element($include['element']);
                }
            }
        }
    }

    // Elements definition starts here

    public function string($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
            $fieldName = isset($attr['fieldName']) ? $attr['fieldName'] : $attr['field'];
            $value = Hash::get($data, $fieldName, '');
        } elseif ($action == 'edit') {
            $options['type'] = 'string';
            if (isset($attr['length'])) {
                $options['maxlength'] = $attr['length'];
            }
            $fieldName = $attr['model'] . '.' . $attr['field'];
            if (isset($attr['fieldName'])) {
                $fieldName = $attr['fieldName'];
            }
            $options = $this->patchInvalidFields($data, $attr['field'], $options);
            if ($attr['field'] && $options) { // POCOR-9227
                $value = $this->Form->input($fieldName, $options);
            }
        } // POCOR-9227
        return $value;
    }

    public function decimal($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
            $value = $data->{$attr['field']};
        } elseif ($action == 'edit') {
            $value = $this->string($action, $data, $attr, $options);
        }
        return $value;
    }

    public function float($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
            $value = $data->{$attr['field']};
            //check whether value is float
            if (is_float($value)) {
                $value = sprintf('%0.2f', $value);
            }
        } elseif ($action == 'edit') {
            $options['type'] = 'number';
            $fieldName = $attr['model'] . '.' . $attr['field'];
            if (isset($attr['fieldName'])) {
                $fieldName = $attr['fieldName'];
            }
            $options = $this->patchInvalidFields($data, $attr['field'], $options);
            $value = $this->Form->input($fieldName, $options);
        }
        return $value;
    }

    public function integer($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
            $fieldName = isset($attr['fieldName']) ? $attr['fieldName'] : $attr['field'];
            $value = Hash::get($data, $fieldName, '');
        } elseif ($action == 'edit') {
            $options['type'] = 'number';
            $fieldName = $attr['model'] . '.' . $attr['field'];
            if (isset($attr['fieldName'])) {
                $fieldName = $attr['fieldName'];
            }
            $options = $this->patchInvalidFields($data, $attr['field'], $options);
            $value = $this->Form->input($fieldName, $options);
        }
        return $value;
    }

    public function password($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
            if (!empty($data->{$attr['field']})) {
                $value = '***************';
            }
        } elseif ($action == 'edit') {
            $options['type'] = 'password';
            $fieldName = $attr['model'] . '.' . $attr['field'];
            if (isset($attr['fieldName'])) {
                $fieldName = $attr['fieldName'];
            }
            $options = $this->patchInvalidFields($data, $attr['field'], $options);
            $value = $this->Form->input($fieldName, $options);
        }
        return $value;
    }

    public function select($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
            $fieldName = isset($attr['fieldName']) ? $attr['fieldName'] : $attr['field'];
            $selectedOption = Hash::get($data, $fieldName, '');

            if (!empty($attr['options'])) {
                if ($selectedOption === '') {
                    return '';
                } else {
                    if (array_key_exists($selectedOption, $attr['options'])) {
                        $value = $attr['options'][$selectedOption];

                        if (is_array($value)) {
                            $value = $value['text'];
                        } else {
                            $value = $value;
                        }
                    }
                }
            }

            if (empty($value)) {
                $value = $selectedOption;
            }

            if (!isset($attr['translate']) || (isset($attr['translate']) && $attr['translate'])) {
                $value = __((string)$value);
            }
        } elseif ($action == 'edit') {
            if (isset($attr['empty'])) {
                if ($attr['empty'] === true) {
                    $options['empty'] = '-- ' . __('Select') . ' --';
                } else {
                    $options['empty'] = '-- ' . __($attr['empty']) . ' --';
                }
            }
            if (isset($attr['options'])) {
                if (!empty($attr['options'])) {
                    if (isset($attr['default'])) {
                        $options['default'] = $attr['default'];
                    }
                }
                $options['options'] = $attr['options'];
            }
            if (isset($attr['attr'])) {
                $options = array_merge($options, $attr['attr']);
            }

            $fieldName = $attr['model'] . '.' . $attr['field'];
            if (isset($attr['fieldName'])) {
                $fieldName = $attr['fieldName'];
            }
            $value = $this->secureSelect($fieldName, $options, $attr);
        }
        return $value;
    }

    public function secureSelect($fieldName, $options, $attr = [])
    {
        $arrayKeys = [];
        $list = [];
        foreach ($options['options'] as $key => $opt) {
            if (is_array($opt) && isset($opt['text'])) {
                if (!isset($attr['translate']) || (isset($attr['translate']) && $attr['translate'])) {
                    $opt['text'] = __($opt['text']);
                } else {
                    $opt['text'] = $opt['text'];
                }
                $list[$key] = $opt;
                if (!in_array('disabled', $opt, true)) {
                    if (isset($opt['value'])) {
                        $arrayKeys[] = $opt['value'];
                    } else {
                        $arrayKeys[] = $key;
                    }
                }
            } elseif (is_array($opt)) {
                $subList = [];
                foreach ($opt as $k => $subOption) {
                    if (is_array($subOption) && isset($subOption['text'])) {
                        if (!isset($attr['translate']) || (isset($attr['translate']) && $attr['translate'])) {
                            $subOption['text'] = __($subOption['text']);
                        } else {
                            $subOption['text'] = $subOption['text'];
                        }
                        $subList[$k] = $subOption;
                    } else {
                        if (!isset($attr['translate']) || (isset($attr['translate']) && $attr['translate'])) {
                            $subList[$k] = __($subOption);
                        } else {
                            $subList[$k] = $subOption;
                        }
                    }
                }

                if (!isset($attr['translate']) || (isset($attr['translate']) && $attr['translate'])) {
                    $list[__($key)] = $subList;
                } else {
                    $list[$key] = $subList;
                }

                $arrayKeys = array_merge($arrayKeys, array_keys($subList));
            } else {
                if (!isset($attr['translate']) || (isset($attr['translate']) && $attr['translate'])) {
                    $list[$key] = __((string) $opt);
                } else {
                    $list[$key] = $opt;
                }
                $arrayKeys[] = $key;
            }
        }
        $options['options'] = $list;
        if (isset($options['empty'])) {
            $arrayKeys[] = '';
        }

        $session = $this->_View->getRequest()->getSession();
        $session->write('FormTampering.'.$fieldName, $arrayKeys);
        $options['type'] = 'select';
        $value = $this->Form->input($fieldName, $options);
        return $value;
    }

    public function slider($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
            $fieldName = isset($attr['fieldName']) ? $attr['fieldName'] : $attr['field'];
            $value = Hash::get($data, $fieldName, 0);
            // Text-type slider: show the matching label instead of the raw stored value
            if (!empty($attr['ticks']) && !empty($attr['ticksLabels']) && $value !== '' && $value !== null) {
                foreach ($attr['ticks'] as $tickIndex => $tickValue) {
                    if ((float)$tickValue === (float)$value && isset($attr['ticksLabels'][$tickIndex])) {
                        $value = $attr['ticksLabels'][$tickIndex];
                        break;
                    }
                }
            }
        } else {
            if (!isset($attr['min'])) {
                $attr['min'] = 0;
            }
            if (!isset($attr['max'])) {
                $attr['max'] = 10;
            }
            if (!isset($attr['step'])) {
                $attr['step'] = 0.5;
            }
            $attr['rating'] = Hash::get($data, $attr['field'], $attr['min']);

            $fieldName = $attr['model'] . '.' . $attr['field'];
            if (isset($attr['fieldName'])) {
                $fieldName = $attr['fieldName'];
            }
            $attr['fieldName'] = $fieldName;
            $value = $this->_View->element('ControllerAction.slider_input', ['attr' => $attr]);
        }
        return $value;
    }

    public function text($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
            $fieldName = isset($attr['fieldName']) ? $attr['fieldName'] : $attr['field'];
            $value = nl2br(Hash::get($data, $fieldName, ''));
        } elseif ($action == 'edit') {
            $options['type'] = 'textarea';
            $fieldName = $attr['model'] . '.' . $attr['field'];
            if (isset($attr['fieldName'])) {
                $fieldName = $attr['fieldName'];
            }
            $options = $this->patchInvalidFields($data, $attr['field'], $options);
            $value = $this->Form->input($fieldName, $options);
        }
        return $value;
    }

    public function hidden($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'view') {
            // no logic required
        } elseif ($action == 'edit') {
            $options['type'] = 'hidden';
            if (isset($attr['value'])) {
                $options['value'] = $attr['value'];
            }
            $fieldName = $attr['model'] . '.' . $attr['field'];
            if (isset($attr['fieldName'])) {
                $fieldName = $attr['fieldName'];
            }
            $options = $this->patchInvalidFields($data, $attr['field'], $options);
            $value = $this->Form->input($fieldName, $options);
        }
        return $value;
    }

    public function readonly($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'view' || $action == 'index') {
            if (isset($attr['value'])) {
                $value = $attr['value'];
            } else {
                $value = $data->{$attr['field']};
            }
        } elseif ($action == 'edit') {
            $value = $this->disabled($action, $data, $attr, $options);
            unset($options['disabled']);
            unset($options['value']);
            $value .= $this->hidden($action, $data, $attr, $options);
        }
        return $value;
    }

    public function disabled($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
            if (isset($attr['value'])) {
                $value = $attr['value'];
            } else {
                $value = $data->{$attr['field']};
            }
        } elseif ($action == 'edit') {
            $options['type'] = 'text';
            $options['disabled'] = 'disabled';
            $field = $attr['field'];

            $invalid = $data->getInvalid();

            if (isset($attr['options']) && !isset($attr['attr']['value'])) {
                if (!empty($invalid) && array_key_exists($field, $invalid)) {
                    $options['value'] = $attr['options'][$invalid[$field]];
                } else {
                    $options['value'] = $attr['options'][$data->{$field}];
                }
            } elseif (isset($attr['attr']['value'])) {
                $options['value'] = $attr['attr']['value'];
            } else {
                if (!empty($invalid) && array_key_exists($field, $invalid)) {
                    $options['value'] = $invalid[$field];
                } else {
                    $options['value'] = $data->{$field};
                }
            }
            $fieldName = $attr['model'] . '.' . $field;
            if (isset($attr['fieldName'])) {
                $fieldName = $attr['fieldName'];
            }
            $value = $this->Form->input($fieldName, $options);
        }
        return $value;
    }

    public function image($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        $defaultWidth = 90;
        $defaultHeight = 115;

        $maxImageWidth = 60;

        if ($action == 'index' || $action == 'view') {
            $src = '';

            if ($data->has($attr['field'])) {
                $src = $data[$attr['field']];
            }

            if (isset($attr['ajaxLoad']) && $attr['ajaxLoad']) {
                $imageUrl = '';
                if (isset($attr['imageUrl']) && $attr['imageUrl']) {
                    $imageUrl = $this->Url->build($attr['imageUrl'], []);
                    //$imageUrl = $this->Url->build($attr['imageUrl'], true);
                    $imageUrl = str_replace('http','https',$imageUrl); //POCOR-7041 change http request to https..

                }
                $imageDefault = (isset($attr['imageDefault']) && $attr['imageDefault'])? '<i class='.$attr['imageDefault'].'></i>': '';
                    // $value= '<div class="table-thumb"
					// data-load-image=true
					// data-image-width='.$maxImageWidth.'
					// data-image-url='.$imageUrl.'
					// >
					// <div class="profile-image-thumbnail">
					// '.$imageDefault.'
					// </div>
					// </div>';
                if (is_resource($src)) { // POCOR-9488
                    $src = base64_encode(stream_get_contents($src));
                }
                $src = is_string($src) ? $src : ""; // POCOR-9488
                // POCOR-9963: photos are rendered inline from the list query (POCOR-9488). The per-row AJAX
                // image request never returns an image on CakePHP 5 (empty reply or error), so it is disabled.
                $loadImage = 'false';
                $value = (base64_decode($src, true)) ? '<div class="table-thumb"
                    data-load-image=' . $loadImage . '
                    data-image-width=' . $maxImageWidth . '
                    data-image-url=' . $imageUrl . '>
                    <img src="data:image/jpeg;base64,' . $src . '" style="max-width:' . $maxImageWidth . 'px;" />
                    </div>' : '<div class="table-thumb"
                    data-load-image=' . $loadImage . '
                    data-image-width=' . $maxImageWidth . '
                    data-image-url=' . $imageUrl . '>
                    <div class="profile-image-thumbnail">
                    '.$imageDefault.'
                    </div>
                    </div>';
            } else {
                if (!empty($src)) {
                    if (is_resource($src)) {
                        $src = base64_encode(stream_get_contents($src));
                    }
                    $src = is_string($src) ? $src : "";
                    $value = (base64_decode($src, true)) ? '<div class="table-thumb"><img src="data:image/jpeg;base64,'.$src.'" style="max-width:'.$maxImageWidth.'px;" /></div>' : $src;
                }
            }
        } elseif ($action == 'edit') {
            $defaultImgViewClass = $this->table->getDefaultImgViewClass();
            $defaultImgMsg = $this->table->getDefaultImgMsg();
            $defaultImgView = $this->table->getDefaultImgView();

            $showRemoveButton = false;
            $tmp_file_read = null; // POCOR-9227
            // if (isset($data[$attr['field']]['tmp_name'])) {
            //     $tmp_file = ((is_array($data[$attr['field']])) && (file_exists($data[$attr['field']]['tmp_name']))) ? $data[$attr['field']]['tmp_name'] : "";
            //     $tmp_file_read = (!empty($tmp_file)) ? file_get_contents($tmp_file) : "";
            // } else {
            //     $tmp_file = true;
            //     $tmp_file_read = $data[$attr['field']];
            // }

            if (!is_resource($tmp_file_read)) {
                $src = (!empty($tmp_file_read)) ? '<img id="existingImage" class="'.$defaultImgViewClass.'" src="data:image/jpeg;base64,'.base64_encode($tmp_file_read).'"/>' : $defaultImgView;
                $showRemoveButton = (!empty($tmp_file)) ? true : false;
            } else {
                $tmp_file_read = stream_get_contents($tmp_file_read);
                $src = (!empty($tmp_file_read)) ? '<img id="existingImage" class="'.$defaultImgViewClass.'" src="data:image/jpeg;base64,'.base64_encode($tmp_file_read).'"/>' : $defaultImgView;
                $showRemoveButton = true;
            }
            header('Content-Type: image/jpeg');

            if (isset($attr['defaultWidth'])) {
                $defaultWidth = $attr['defaultWidth'];
            }
            if (isset($attr['defaultHeight'])) {
                $defaultWidth = $attr['defaultHeight'];
            }

            $this->includes['jasny']['include'] = true;
            $value = $this->_View->element('ControllerAction.bootstrap-jasny/image_uploader', ['attr' => $attr,
                'src' => $src,
                'defaultWidth' => $defaultWidth,
                'defaultHeight' => $defaultHeight,
                'showRemoveButton' => $showRemoveButton,
                'defaultImgMsg' => $defaultImgMsg,
                'defaultImgView' => $defaultImgView]);
        }

        return $value;
    }

    public function download($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
            $value = $this->Html->link($data->{$attr['field']}, $attr['attr']['url']);
        } elseif ($action == 'edit') {
        }
        return $value;
    }

    public function element($action, Entity $data, $attr, $options = [])
    {
        $value = '';

        $element = $attr['element'];

        $attr['id'] = $attr['model'] . '_' . $attr['field'];
        $attr['label'] = isset($options['label']) ? $options['label'] : Inflector::humanize($attr['field']);
        $value = $this->_View->element($element, ['entity' => $data, 'attr' => $attr]);
        return $value;
    }

    public function dateTime($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        $_options = [
            'format' => 'dd-mm-yyyy H:i:s',
            'todayBtn' => 'linked',
            'orientation' => 'auto'
        ];

        if (!isset($attr['date_options'])) {
            $attr['date_options'] = [];
        }

        $field = $attr['field'];
        if (!is_null($data)) {

            $invalid = $data->getInvalid();
            if (!empty($invalid) && array_key_exists($field, $invalid)) {
                $value = $invalid[$field];
            } else {
                $value = $data->{$field};
            }
        }

        if ($action == 'index' || $action == 'view') {
            if (!is_null($value)) {
                $table = TableRegistry::getTableLocator()->get($attr['className']);
                $event = new Event('ControllerAction.Model.onFormatDateTime', $this, compact('value'));
                $event = $table->getEventManager()->dispatch($event);
                if (strlen($event->getResult()) > 0) {
                    $value = $event->getResult();
                }
            }
        }
        return $value;
    }

    public function date($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        //POCOR-9765[START]
        $ConfigItems = TableRegistry::getTableLocator()->get('Configuration.ConfigItems');
        $systemDateFormat = $ConfigItems->value('date_format') ?: 'd-m-Y';
        // bootstrap-datepicker has no ordinal token; PHP "S" (st/nd/rd/th) must be stripped
        // otherwise format "dS F Y" becomes "ddS MM yyyy" and shows "31S August 2017"
        $phpToDatepickerFormat = [
            'd' => 'dd',
            'j' => 'd',
            'D' => 'D',
            'l' => 'DD',
            'm' => 'mm',
            'n' => 'm',
            'M' => 'M',
            'F' => 'MM',
            'y' => 'yy',
            'Y' => 'yyyy',
            'S' => '',
        ];
        $datepickerFormat = preg_replace_callback('/[a-zA-Z]/', function ($matches) use ($phpToDatepickerFormat) {
            return $phpToDatepickerFormat[$matches[0]] ?? $matches[0];
        }, $systemDateFormat);
        $datepickerFormat = preg_replace('/\s+/', ' ', trim($datepickerFormat));
        // Value/endDate must match what datepicker writes (no ordinals)
        $editableDateFormat = preg_replace('/\s+/', ' ', trim(str_replace('S', '', $systemDateFormat))) ?: 'd-m-Y';
        //POCOR-9765[END]
        $_options = [
            'format' => $datepickerFormat, //POCOR-9765
            'todayBtn' => 'linked',
            'orientation' => 'auto',
            'autoclose' => true,
        ];

        $field = $attr['field'];
        $defaultDate = true;

        if (isset($attr['className'])) {
            $table = TableRegistry::getTableLocator()->get($attr['className']);
            $schema = $table->getSchema();
            $columnAttr = $schema->getColumn($field);
            if ($columnAttr['null'] == true) {
                $defaultDate = date($editableDateFormat); //POCOR-9765
            }
        }

        if (!isset($attr['date_options'])) {
            $attr['date_options'] = [];
        }

        if (!isset($attr['default_date'])) {
            $attr['default_date'] = $defaultDate;
        }

        if (!is_null($data)) {
            $invalid = $data->getInvalid();
            if (!empty($invalid) && array_key_exists($field, $invalid)) {
                $value = $invalid[$field];
            } else {
                $value = $data->{$field};
            }
        }

        if ($action == 'index' || $action == 'view') {
            if (!is_null($value)) {
                $event = new Event('ControllerAction.Model.onFormatDate', $this, compact('value'));
                $event = $table->getEventManager()->dispatch($event);
                if (strlen($event->getResult()) > 0) {
                    $value = $event->getResult();
                }
            }
        } elseif ($action == 'edit') {
            if (!isset($attr['id'])) {
                $attr['id'] = $attr['model'] . '_' . $field;
                if (isset($attr['fieldName'])) {
                    $attr['id'] = $this->_domId($attr['fieldName']);
                }
            }

            $attr['date_options'] = array_merge($_options, $attr['date_options']);
            // Keep displayed value in the same format as datepicker output (no PHP ordinals)
            if (!isset($attr['value'])) {
                if (!empty($value)) {
                    if (is_object($value)) {
                        $attr['value'] = $value->format($editableDateFormat); //POCOR-9765
                    } else {
                        $attr['value'] = date($editableDateFormat, strtotime($value)); //POCOR-9765
                    }
                } elseif ($attr['default_date']) {
                    // $attr['value'] = date($editableDateFormat);
                }
            } else {
                if (is_object($attr['value'])) {
                    $attr['value'] = $attr['value']->format($editableDateFormat); //POCOR-9765
                } elseif (!isset($attr['special_value'])) {
                    $attr['value'] = date($editableDateFormat, strtotime($attr['value'])); //POCOR-9765
                }
                // else $attr['value'] will be what was set before calling this function when $attr['special_value'] was set to true.
                // this is added when datepicker input is being used with angularJs scope
            }

            if (!is_null($this->_View->get('datepicker'))) {
                $datepickers = $this->_View->get('datepicker');
                $datepickers[] = $attr;
                $this->_View->set('datepicker', $datepickers);
            } else {
                $this->_View->set('datepicker', [$attr]);
            }
            $value = $this->_View->element('ControllerAction.bootstrap-datepicker/datepicker_input', ['attr' => $attr]);
            $this->includes['datepicker']['include'] = true;
        }
        return $value;
    }

    public function time($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        $_options = [
            'defaultTime' => false
        ];

        if (!isset($attr['time_options'])) {
            $attr['time_options'] = [];
        }
        if (!isset($attr['default_time'])) {
            $attr['default_time'] = true;
        }

        $field = $attr['field'];

        if (!is_null($data)) {

            $invalid = $data->getInvalid();
            if (!empty($invalid) && array_key_exists($field, $invalid)) {
                $value = $invalid[$field];
            } else {
                $value = $data->{$field};
            }
        }

        if ($action == 'index' || $action == 'view') {
            if (!is_null($value)) {
                $table = TableRegistry::getTableLocator()->get($attr['className']);
                $event = new Event('ControllerAction.Model.onFormatTime', $this, compact('value'));
                $event = $table->getEventManager()->dispatch($event);

                if (strlen($event->getResult()) > 0) {
                    $value = $event->getResult();
                }
            }
        } elseif ($action == 'edit') {
            if (!isset($attr['id'])) {
                $attr['id'] = $attr['model'] . '_' . $field;
            }

            if (isset($attr['fieldName'])) {
                $attr['id'] = $this->_domId($attr['fieldName']);
            }
            $attr['time_options'] = array_merge($_options, $attr['time_options']);

            if (!isset($attr['value'])) {
                if (!is_null($value)) {
                    $attr['value'] = date('h:i A', strtotime($value));
                    $attr['time_options']['defaultTime'] = $attr['value'];
                } elseif ($attr['default_time']) {
                    $attr['time_options']['defaultTime'] = date('h:i A');
                }
            } else {
                if ($attr['value'] instanceof Time) {
                    $attr['value'] = $attr['value']->format('h:i A');
                    $attr['time_options']['defaultTime'] = $attr['value'];
                } else {
                    $attr['value'] = date('h:i A', strtotime($attr['value']));
                    $attr['time_options']['defaultTime'] = $attr['value'];
                }
            }

            if (!is_null($this->_View->get('timepicker'))) {
                $timepickers = $this->_View->get('timepicker');
                $timepickers[] = $attr;
                $this->_View->set('timepicker', $timepickers);
            } else {
                $this->_View->set('timepicker', [$attr]);
            }
            $value = $this->_View->element('ControllerAction.bootstrap-timepicker/timepicker_input', ['attr' => $attr]);
            $this->includes['timepicker']['include'] = true;
        }

        return $value;
    }

    public function chosenSelect($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
            $value = $data->{$attr['field']};
            $chosenSelectList = [];
            if (!empty($value)) {
                if (is_array($value)) {
                    foreach ($value as $obj) {
                        $chosenSelectList[] = $obj->name;
                    }
                    $value = implode(', ', $chosenSelectList);
                }
            } else {
                $value = isset($attr['valueWhenEmpty']) ? $attr['valueWhenEmpty'] : '';
            }
        } elseif ($action == 'edit') {
            $value = $this->chosenSelectInput($attr, $options);
        }
        return $value;
    }

    public function chosenSelectInput($attr, $options = [])
    {
        $_options = [
            'class' => 'chosen-select',
            'multiple' => 'true',
            'type' => 'select'
        ];

        $Locales = TableRegistry::getTableLocator()->get('Locales');
        $langDir = $Locales->getLangDir(I18n::getLocale());

        if ($langDir == 'rtl') {
            $_options['class'] = 'chosen-select chosen-rtl';
        }

        $_options['options'] = isset($attr['options']) ? $attr['options'] : [];
        $_options['data-placeholder'] = isset($attr['placeholder']) ? $attr['placeholder'] : '';
        $options = array_merge($_options, $options);
        if (!empty($attr['attr']) && is_array($attr['attr'])) {
            $options = array_merge($options, $attr['attr']);
        }

        $this->includes['chosen']['include'] = true;

        $fieldName = $attr['model'] . '.' . $attr['field'];
        if (isset($attr['fieldName'])) {
            $fieldName = $attr['fieldName'];
        } else {
            if ($options['multiple']) {
                $fieldName = $attr['model'] . '.' . $attr['field'] . '._ids';
            } else {
                $fieldName = $attr['model'] . '.' . $attr['field'];
            }
        }

        if ($options['multiple']) {
            //logic when there is no option on multiple chosen select which unselectable
            if (isset($options['empty'])) {
                unset($options['empty']);

                $options['options'][] = [
                    'text' => __('No options'),
                    'value' => '',
                    'disabled' => 'disabled'
                ];
            }
        }
        return $this->Form->input($fieldName, $options);
    }

    public function binary($action, Entity $entity, $attr, $options = [])
    {
        $value = '';
        $table = TableRegistry::get($attr['className']);
        //this is comment becuase of facing error in Personal > General > Account edit by superrole.POCOR-7485 Starts cakephp-4
        /*$fileUpload = $table->behaviors()->get('FileUpload');
        $name = '&nbsp;';
        if (!empty($fileUpload)) {
            $name = $fileUpload->getConfig('name');
        }*/
        //POCOR-7485 Ends
        if ($action == 'index' || $action == 'view') {
            // Modified logic
            // $buttons = $this->_View->get('_buttons');
            $buttons = $this->_View->get('ControllerAction');
            if (isset($buttons['buttons'])) { // for CAv3
                $action = $buttons['buttons']['download']['url'];
            } else { // for CAv4
                $action = $buttons['table']->url('download', false);
            }

            // POCOR-8074-6 start: fixed file upload
            $request = $this->_View->getRequest();
            $ids = $this->ControllerAction->getIdKeys($table, $entity, false);
            $params = $request->getAttribute('params');
            $action = $params['action'];
            if($request->getParam('controller') == 'Directories'){
                if (isset($entity['security_user_id']) && ! empty($entity['security_user_id'])) {
                    $ids['security_user_id'] = $entity['security_user_id'];
                }
                if(empty($ids['security_user_id']) && isset($params['pass'][1]) && isset($this->ControllerAction->paramsDecode($params['pass'][1])['security_user_id'])) {
                    $ids['security_user_id'] =  $this->ControllerAction->paramsDecode($params['pass'][1])['security_user_id'];
                }
                if(empty($ids['security_user_id']) && isset($params['pass'][1]) && isset($this->ControllerAction->paramsDecode($params['pass'][1])['user_id'])) {
                    $ids['security_user_id'] =  $this->ControllerAction->paramsDecode($params['pass'][1])['user_id'];
                }
            }
            $action = ['action' => $action, 'download', $this->ControllerAction->paramsEncode($ids)];
            $value = $this->link($entity->file_name, $action);

        } elseif ($action == 'edit' || $action == 'add' ) {
            $this->includes['jasny']['include'] = true;
            $attr['value'] = $entity->file_name;
            $value = $this->_View->element('ControllerAction.file_input', ['attr' => $attr]);
            $fieldName = $attr['model'] . '.' . $attr['field'];
            //POCOR-8074-6 Ends
            //POCOR-7485 Ends
        }
        //die('<pre>'.print_r($value,true));
        return $value;
    }

    public function color($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
            $value = '<div style="background-color:'.$data->{$attr['field']}.'">&nbsp;</div>';
        } elseif ($action == 'edit') {
            $options['type'] = 'color';
            $options['onchange'] = 'clickColor(0, -1, -1, 5);';
            $fieldName = $attr['model'] . '.' . $attr['field'];
            if (isset($attr['fieldName'])) {
                $fieldName = $attr['fieldName'];
            }
            $value = $this->Form->input($fieldName, $options);
        }
        return $value;
    }

    public function autocomplete($action, Entity $data, $attr, &$options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
            $value = $data->{$attr['field']};
        } elseif ($action == 'edit') {
            $options['type'] = 'string';
            $options['class'] = "form-control autocomplete form-error ui-autocomplete-input";
            if (isset($attr['length'])) {
                $options['maxlength'] = $attr['length'];
            }
            if (isset($attr['placeholder'])) {
                $options['placeholder'] = $attr['placeholder'];
            }
            // POCOR-8128 start

                // Attempt to use the old version
            if (isset($attr['url'])) {
                try {
                    $options['url'] = $this->Url->build($attr['url'], true);
                } catch (\TypeError $e) {
                    // Fallback to the new version if an error occurs
                    $options['url'] = $this->Url->build($attr['url']);
                }
            }

            // POCOR-8128 end
            $fieldName = $attr['model'] . '.' . $attr['field'];
            if (isset($attr['fieldName'])) {
                $fieldName = $attr['fieldName'];
            }

            // POCOR-9771: pass the entity so the element can render the stored value on edit
            $value = $this->_View->element('ControllerAction.autocomplete', ['attr' => $attr, 'options' => $options, 'entity' => $data]);
            $fieldName = $attr['model'] . '.' . $attr['field'];
            $this->Form->unlockField($fieldName);
        }
        return $value;
    }

    public function table($action, Entity $data, $attr, $options = [])
    {
        $html = '
			<div class="input clearfix">
				<label>%s</label>
				<div class="table-wrapper">
					<div class="table-in-view">
						<table class="table">
							<thead>%s</thead>
							<tbody>%s</tbody>
						</table>
					</div>
				</div>
			</div>
		';

        $headers = $this->Html->tableHeaders($attr['headers']);
        $cellRows = isset($attr['cells']) && is_array($attr['cells']) ? array_values($attr['cells']) : [];
        $cells = $this->Html->tableCells($cellRows);

        $html = sprintf($html, $attr['label'], $headers, $cells);
        return $html;
    }

    public function escapeHtmlEntity($text)
    {
        $htmlInfo = htmlentities($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $htmlInfo = str_replace('/', '&#x2F;', $htmlInfo);
        return $htmlInfo;
    }

    public function decodeEscapeHtmlEntity($encodedText)
    {
        $htmlInfo = str_replace('&#x2F;', '/', $encodedText);
        $htmlInfo = html_entity_decode($htmlInfo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return $htmlInfo;
    }

    public function link($title, $url = null, array $options = [])
    {
        $title = $this->decodeEscapeHtmlEntity($title);
        return $this->Html->link($title, $url, $options);
    }

    // a template function for creating new elements
    public function test($action, Entity $data, $attr, $options = [])
    {
        $value = '';
        if ($action == 'index' || $action == 'view') {
        } elseif ($action == 'edit') {
        }
        return $value;
    }

    // Elements definition ends here
}
