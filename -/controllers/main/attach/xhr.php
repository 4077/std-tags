<?php namespace std\tags\controllers\main\attach;

class Xhr extends \Controller
{
    public $allow = self::XHR;

    public function toggle()
    {
        $target = $this->unxpackModel('target');
        $tag = $this->unxpackModel('tag');

        if ($target && $tag) {
            \std\tags($this->_instance())->toggle($target, $tag);

            $this->c('~:reloadTags|', [
                'target' => $target
            ]);

            $this->c('<:reload|', [
                'target' => $target
            ]);
        }
    }

    public function create()
    {
        $name = $this->data('name');

        if ($name && $target = $this->unxpackModel('target')) {
            \std\tags($this->_instance())->create($name);

            $this->c('<:reload|', [
                'target' => $target
            ]);
        }
    }

    public function delete()
    {
        $target = $this->unxpackModel('target');
        $tag = $this->unxpackModel('tag');

        if ($target && $tag) {
            if ($this->data('discarded')) {
                $this->c('\std\ui\dialogs~:close:deleteConfirm|std/tags');
            } else {
                if ($this->data('confirmed')) {
                    \std\tags($this->_instance())->delete($tag);

                    $this->c('\std\ui\dialogs~:close:deleteConfirm|std/tags');

                    $this->c('~:reloadTags|', [
                        'target' => $target
                    ]);

                    $this->c('<:reload|', [
                        'target' => $target
                    ]);
                } else {
                    $this->c('\std\ui\dialogs~:open:deleteConfirm|std/tags', [
                        'path'            => '\std dialogs/confirm~:view',
                        'data'            => [
                            'confirm_call' => $this->_abs([':delete|', $this->data]),
                            'discard_call' => $this->_abs([':delete|', $this->data]),
                            'message'      => 'Удалить тег <b>' . $tag->name . '</b>?'
                        ],
                        'forgot_on_close' => true,
                        'pluginOptions'   => [
                            'resizable' => false
                        ]
                    ]);
                }
            }
        }
    }
}
