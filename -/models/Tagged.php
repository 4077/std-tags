<?php namespace std\tags\models;

class Tagged extends \Model
{
    public $table = 'std_tags_tagged';

    public function target()
    {
        return $this->morphTo();
    }

    public function tag()
    {
        return $this->belongsTo(Tag::class);
    }
}
