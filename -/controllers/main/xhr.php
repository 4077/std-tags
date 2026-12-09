<?php namespace std\tags\controllers\main;

class Xhr extends \Controller
{
    public $allow = self::XHR;

    public function openAttachPanel()
    {
        if ($target = $this->unxpackModel('target')) {
            $viewInstance = path($this->_instance(), underscore_model($target));

            $selector = $this->_selector('~:|' . $viewInstance) . '__ .attach_panel';

            $selector = "." . $this->_nodeId('~') . "__attach_panel[instance='" . $viewInstance . "']";

            $this->jquery($selector)->html(
                $this->c('@attach:view|', [
                    'target' => $target
                ])
            );
        }
    }
}
