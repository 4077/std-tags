<?php namespace std\tags\controllers\app;

class Cache extends \Controller
{
    public function dropCache()
    {
        redis('std/tags:*')->drop();
    }
}
