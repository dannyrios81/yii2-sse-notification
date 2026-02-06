<?php

namespace iguazoft\sse\drivers;

use yii\base\Component;
use yii\base\InvalidConfigException;
use yii\di\Instance;
use yii\mongodb\Connection;
use yii\mongodb\Query;
use MongoDB\BSON\ObjectId;
use iguazoft\sse\interfaces\NotificationSourceInterface;

class MongoDriver extends Component implements NotificationSourceInterface
{
    /**
     * @var Connection|string|array
     */
    public $db = 'mongodb';

    /**
     * @var string Collection name
     */
    public $collectionName = 'notifications';

    public function init()
    {
        parent::init();
        $this->db = Instance::ensure($this->db, Connection::class);
    }

    public function fetchForUser(int $userId): array
    {
        $query = new Query();
        $notifications = $query->from($this->collectionName)
            ->where(['user_id' => (int) $userId, 'type' => 'private', 'is_read' => false])
            ->all($this->db);

        $data = [];
        foreach ($notifications as $notification) {
            $data[] = [
                'id' => (string) $notification['_id'],
                'type' => $notification['type'],
                'message' => $notification['message'], // MongoDB stores JSON/Array natively
                'created_at' => $notification['created_at'],
            ];

            // Mark as read
            $this->db->getCollection($this->collectionName)->updateOne(
                ['_id' => $notification['_id']],
                ['$set' => ['is_read' => true]]
            );
        }

        return $data;
    }

    public function fetchPublic(): array
    {
        // Polling recent public
        // In Mongo we can query by created_at > (now - 2s)
        // Note: MongoDB dates are BSON UTCDateTime. simpler to use timestamp ints if needed, 
        // or compare with MongoDate

        // For POC simplicity, returning empty. 
        // Ideally:
        // $start = new \MongoDB\BSON\UTCDateTime((time() - 2) * 1000);
        return [];
    }

    public function fetchAuthBroadcast(): array
    {
        return [];
    }

    public function createNotification(array $data): bool
    {
        $collection = $this->db->getCollection($this->collectionName);
        $result = $collection->insertOne([
            'user_id' => isset($data['user_id']) ? (int) $data['user_id'] : null,
            'type' => $data['type'],
            'message' => $data['message'],
            'is_read' => false,
            'created_at' => new \MongoDB\BSON\UTCDateTime(time() * 1000)
        ]);

        return $result->getInsertedCount() > 0;
    }
}
