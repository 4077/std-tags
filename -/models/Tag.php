<?php namespace std\tags\models;

class Tag extends \Model
{
    public $table = 'std_tags';

    public function tagged()
    {
        return $this->hasMany(Tagged::class);
    }
}