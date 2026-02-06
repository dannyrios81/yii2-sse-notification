<?php

namespace iguazoft\sse\assets;

use yii\web\AssetBundle;

class SseAsset extends AssetBundle
{
    public $sourcePath = '@iguazoft/sse/assets';

    public $js = [
        'js/sse.js',
        'js/push.js',
    ];

    public $depends = [
        'yii\web\YiiAsset', // Depends on Yii (jQuery)
    ];
}
