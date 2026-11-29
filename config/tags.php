<?php

use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Spatie\Tags\Tag;

return [

    'slugger' => null,

    'tag_model' => Tag::class,

    'taggable' => [
        'table_name' => 'taggables',
        'morph_name' => 'taggable',

        'class_name' => MorphPivot::class,
    ],
];
