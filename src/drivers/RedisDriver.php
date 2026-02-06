<?php

namespace iguazoft\sse\drivers;

use yii\base\Component;
use yii\base\InvalidConfigException;
use yii\di\Instance;
use yii\redis\Connection;
use iguazoft\sse\interfaces\NotificationSourceInterface;

class RedisDriver extends Component implements NotificationSourceInterface
{
    /**
     * @var Connection|string|array the Redis connection object or the application component ID of the Redis connection.
     */
    public $redis = 'redis';

    /**
     * @var string Prefix for redis keys
     */
    public $keyPrefix = 'sse:notifications:';

    public function init()
    {
        parent::init();
        $this->redis = Instance::ensure($this->redis, Connection::class);
    }

    public function fetchForUser(int $userId): array
    {
        $key = $this->keyPrefix . "user:{$userId}";
        $notifications = [];

        // Atomically pop items from the list
        // Limit to 10 to avoid blocking too long
        for ($i = 0; $i < 10; $i++) {
            $json = $this->redis->lpop($key);
            if (!$json)
                break;

            $data = json_decode($json, true);
            // Add ID if not present
            if (!isset($data['id'])) {
                $data['id'] = uniqid();
            }
            $notifications[] = $data;
        }

        return $notifications;
    }

    public function fetchPublic(): array
    {
        // For public broadcast, using Lists is tricky because multiple users consume same list.
        // Ideally we use Pub/Sub or Streams. 
        // For this Driver v1, we will implement a "Recent Broadcast Cache" pattern.
        // We assume 'public_broadcast' key holds recent messages, but we don't pop them?
        // Actually, without Pub/Sub, efficient broadcast is hard in Redis driver.
        // We will return empty for now or implement a 'peek' mechanism if needed.
        // Better implementation: Use Redis Streams (XREAD). 
        // For now, simpler approach:
        return [];
    }

    public function fetchAuthBroadcast(): array
    {
        return [];
    }

    public function createNotification(array $data): bool
    {
        $userId = $data['user_id'] ?? null;
        $type = $data['type'];

        // If private
        if ($userId && $type === 'private') {
            $key = $this->keyPrefix . "user:{$userId}";
            return (bool) $this->redis->rpush($key, json_encode($data));
        }

        // If broadcast, we might push to a pub/sub channel in future
        // $this->redis->publish($this->keyPrefix . 'broadcast', json_encode($data));

        return false;
    }
}
