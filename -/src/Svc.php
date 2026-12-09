<?php namespace std\tags;

class Svc
{
    public static $instances = [];

    /**
     * @return \std\tags\Svc
     */
    public static function getInstance($instance)
    {
        if (!isset(static::$instances[$instance])) {
            $svc = new self($instance);

            static::$instances[$instance] = $svc;
        }

        return static::$instances[$instance];
    }

    private $instance;

    public function __construct($instance)
    {
        $this->instance = $instance;

        $this->load();
    }

    private $tagsById = [];

    private $tagsByName = [];

    private $idsByName = [];

    private function load()
    {
        $tags = \std\tags\models\Tag::where('instance', $this->instance)->get();

        $this->tagsById = table_cells_by($tags, 'id', 'name');
        $this->tagsByName = table_rows_by($tags, 'name');
        $this->idsByName = table_cells_by($tags, 'name', 'id');
    }

    public function create($name)
    {
        if (!isset($this->tagsByName[$name])) {
            $tag = \std\tags\models\Tag::create([
                                                    'instance' => $this->instance,
                                                    'name'     => $name
                                                ]);

            $this->tagsById[$tag->id] = $tag;
            $this->tagsByName[$name] = $tag;
            $this->idsByName[$name] = $tag->id;

            $this->dropCache();

            return true;
        }
    }

    public function delete(\std\tags\models\Tag $tag)
    {
        $tag->tagged()->delete();
        $tag->delete();

        if (isset($this->tagsByName[$tag->name])) {
            unset($this->tagsByName[$tag->name]);
        }

        if (isset($this->tagsById[$tag->id])) {
            unset($this->tagsById[$tag->id]);
        }

        if (isset($this->idsByName[$tag->name])) {
            unset($this->idsByName[$tag->name]);
        }

        redis('std/tags:*')->drop();
    }

    public function has(\Model $target, $tags)
    {
        $tags = l2a($tags);

        $tagged = $target->morphMany(\std\tags\models\Tagged::class, 'target')
            ->whereHas('tag', function ($query) use ($tags) {
                $query->where('instance', $this->instance)->whereIn('name', $tags);
            })
            ->get();

        return count($tagged);
    }

    public function toggle(\Model $target, \std\tags\models\Tag $tag)
    {
        $tagged = $target->morphMany(\std\tags\models\Tagged::class, 'target')->where('tag_id', $tag->id)->first();

        if ($tagged) {
            $tagged->delete();
        } else {
            $target->morphMany(\std\tags\models\Tagged::class, 'target')->create(['tag_id' => $tag->id]);
        }

        redis('std/tags:*')->drop();
    }

    private $tagsByTarget = [];

    public function get(\Model $target)
    {
        $cacheIndex = pack_model($target);

        if (!isset($this->tagsByTarget[$cacheIndex])) {
            $pivots = $target->morphMany(\std\tags\models\Tagged::class, 'target')->with('tag')->get();

            $tags = [];

            foreach ($pivots as $pivot) {
                if ($tag = $pivot->tag) {
                    $tags[$tag->name] = $tag;
                } else {
                    $pivot->delete();
                }
            }

            asort($tags);

            $this->tagsByTarget[$cacheIndex] = $tags;
        }

        return $this->tagsByTarget[$cacheIndex];
    }

    public function getList(\Model $target)
    {
        $tags = $this->get($target);

        return a2l(table_cells($tags, 'name'));
    }

    public function getAll()
    {
        return \std\tags\models\Tag::where('instance', $this->instance)->orderBy('name')->get();
    }

    private $targetsCache = [];

    public function getTargets($tags, $type = false)
    {
        $cacheIndex = jmd5([$tags, $type]);

        if (!isset($this->targetsCache[$cacheIndex])) {
            $tags = l2a($tags);

            $this->targetsCache[$cacheIndex] = redis('std/tags:targets')->get($cacheIndex, function () use ($tags, $type) {
                $tags = l2a($tags);

                $targets = [];

                foreach ($tags as $tagName) {
                    $tag = $this->tagsByName[$tagName] ?? false;

                    if ($tagged = $tag->tagged ?? false) {
                        $tagged->each(function ($tagged) use (&$targets, $type) {
                            if ($target = $tagged->target) {
                                if (!$type || $target instanceof $type) {
                                    $targets[] = $target;
                                }
                            } else {
                                $tagged->delete();
                            }
                        });
                    }
                }

                return $targets;
            });
        }

        return $this->targetsCache[$cacheIndex];


//        if (!isset($this->targetsCache[$cacheIndex])) {
//            $tags = l2a($tags);
//
//            $targets = [];
//
//            foreach ($tags as $tagName) {
//                $tag = $this->tagsByName[$tagName] ?? false;
//
//                if ($tagged = $tag->tagged ?? false) {
//                    $tagged->each(function ($tagged) use (&$targets, $type) {
//                        if ($target = $tagged->target) {
//                            if (!$type || $target instanceof $type) {
//                                $targets[] = $target;
//                            }
//                        } else {
//                            $tagged->delete();
//                        }
//                    });
//                }
//            }
//
//            $this->targetsCache[$cacheIndex] = $targets;
//        }

//        return $this->targetsCache[$cacheIndex];
    }

    private function getTagIds($tags)
    {
        return map($this->idsByName, a2l($tags));
    }

    private $colorSet;

    private function getColorSet()
    {
        if (null === $this->colorSet) {
            $this->colorSet = explode("\n", trim((string)read(appc('\std\tags -')->_nodeFilePath('colors.txt', 'data'))));
        }

        return $this->colorSet;
    }

    private $colors = [];

    public function getColor(\std\tags\models\Tag $tag)
    {
        if (!isset($this->colors[$tag->name])) {
            $colorSet = $this->getColorSet();

            $md5 = md5($tag->name);

            $hex = substr($md5, 0, 2);
            $dec = hexdec($hex);

            $number = $dec % count($colorSet);

            $this->colors[$tag->name] = $colorSet[$number];
        }

        return $this->colors[$tag->name];
    }

    public function with(\Illuminate\Database\Eloquent\Builder $builder, $tags)
    {
        $tags = l2a($tags);


    }

    public function dropCache()
    {
        redis('std/tags:*')->drop();
    }
}
