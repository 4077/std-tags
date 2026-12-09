<?php namespace std\tags\controllers\main;

class Attach extends \Controller
{
    private $target;

    private $viewInstance;

    /**
     * @var \std\tags\Svc
     */
    private $svc;

    public function __create()
    {
        if ($this->target = $this->unpackModel('target')) {
            $this->svc = \std\tags($this->_instance());

            $this->viewInstance = path($this->_instance(), underscore_model($this->target));
        } else {
            $this->lock();
        }
    }

    public function reload()
    {
        $this->jquery('|' . $this->viewInstance)->replace($this->view());
    }

    public function view()
    {
        $v = $this->v('|' . $this->viewInstance);

        $target = $this->target;
        $targetXPack = xpack_model($this->target);

        $tags = $this->svc->getAll();
        $targetTagsIds = table_ids($this->svc->get($target));

        foreach ($tags as $tag) {
            $color = $this->svc->getColor($tag);

            $tagged = in_array($tag->id, $targetTagsIds);

            $v->assign('tag', [
                'ID'           => $tag->id,
                'NAME'         => $tag->name,
                'XPACK'        => xpack_model($tag),
                'COLOR'        => $color,
                'TAGGED_CLASS' => $tagged ? 'tagged' : ''
            ]);
        }

        $v->assign([
                       'CREATE_BUTTON' => $this->c('\std\ui button:view', [
                           'path'  => '>xhr:create|',
                           'data'  => [
                               'target' => $targetXPack
                           ],
                           'class' => 'create_button',
                           'icon'  => 'fa fa-plus'
                       ])
                   ]);

        $this->css();

        $this->widget(':|' . $this->viewInstance, [
            '.payload' => [
                'target' => $targetXPack
            ],
            '.r'       => [
                'toggle' => $this->_p('>xhr:toggle|'),
                'create' => $this->_p('>xhr:create|'),
                'delete' => $this->_p('>xhr:delete|'),
            ]
        ]);

        return $v;
    }
}
