<?php

namespace iguazoft\sse;

use yii\base\Module as BaseModule;

class Module extends BaseModule
{
    /**
     * @var array VAPID configuration
     * [
     *     'subject' => 'mailto:admin@example.com',
     *     'publicKey' => '...',
     *     'privateKey' => '...',
     * ]
     */
    public $vapid = [];

    public function init()
    {
        parent::init();
    }
}
