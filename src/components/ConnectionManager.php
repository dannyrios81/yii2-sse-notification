<?php

namespace iguazoft\sse\components;

use Yii;
use yii\base\Component;

class ConnectionManager extends Component
{
    public $cache = 'redis';
    public $keyPrefix = 'sse:online:';
    public $ttl = 30; // Seconds heartbeats are expected

    public function init()
    {
        parent::init();
    }

    public function setOnline(int $userId)
    {
        Yii::$app->{$this->cache}->setex($this->keyPrefix . $userId, $this->ttl, 1);
    }

    public function setOffline(int $userId)
    {
        Yii::$app->{$this->cache}->del($this->keyPrefix . $userId);
    }

    public function isOnline(int $userId): bool
    {
        return (bool) Yii::$app->{$this->cache}->get($this->keyPrefix . $userId);
    }
}
