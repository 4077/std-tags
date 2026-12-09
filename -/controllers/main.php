<?php namespace std\tags\controllers;

class Main extends \Controller
{
    private $target;

    private $targetUnderscore;

    private $viewInstance;

    /**
     * @var \std\tags\Svc
     */
    private $svc;

    public function __create()
    {
        if ($this->target = $this->unpackModel('target')) {
            $this->svc = \std\tags($this->_instance());

            $this->targetUnderscore = underscore_model($this->target);

            $this->viewInstance = path($this->_instance(), $this->targetUnderscore);
        } else {
            $this->lock();
        }
    }

    public function reload()
    {
        $this->jquery('|' . $this->viewInstance)->replace($this->view());
    }

    public function reloadTags()
    {
        $this->jquery($this->_selector('|' . $this->viewInstance) . ' > .tags')->html($this->tagsView());
    }

    public function view()
    {
        $v = $this->v('|' . $this->viewInstance);

        $target = $this->target;

        $v->assign([
            'TAGS' => $this->tagsView()
        ]);

        $this->c('\std\ui\dialogs~:addContainer:std/tags');

        $this->css();

        $this->widget(':|' . $this->viewInstance, [
            '.payload'     => [
                'target' => xpack_model($target)
            ],
            '.r'           => [
                'openAttachPanel' => $this->isSuperuser() ? $this->_p('>xhr:openAttachPanel|') : false,
            ],
            'viewInstance' => $this->viewInstance
        ]);

        return $v;
    }

    public function tagsView()
    {
        $v = $this->v('>tags|' . $this->viewInstance);

        $target = $this->target;

        $tags = $this->svc->get($target);

        if (count($tags)) {
            foreach ($tags as $tag) {
                $color = $this->svc->getColor($tag);

                $v->assign('tag', [
                    'NAME'  => $tag->name,
                    'COLOR' => $color
                ]);

                $v->assign('tag/icon', [
                    'COLOR' => $color
                ]);
            }
        } else {
            $v->assign('tag', [
                'NAME'  => '',
                'COLOR' => '#a0a0a0'
            ]);

            $v->assign('tag/icon', [
                'COLOR' => '#a0a0a0'
            ]);
        }

        $this->css('>tags');

        return $v;
    }
}
