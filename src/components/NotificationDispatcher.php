<?php

namespace iguazoft\sse\components;

use Yii;
use yii\base\Component;
use iguazoft\sse\interfaces\NotificationSourceInterface;

class NotificationDispatcher extends Component
{
    /** @var NotificationSourceInterface */
    public $driver;

    /** @var ConnectionManager */
    public $connectionManager;

    /** @var PushService */
    public $pushService;

    public function init()
    {
        parent::init();
        $this->driver = Yii::$container->get(NotificationSourceInterface::class);
        $this->connectionManager = Yii::createObject(ConnectionManager::class);
        $this->pushService = Yii::createObject(PushService::class);
    }

    public function send(array $data)
    {
        try {
            // 1. Persist (Always)
            $persisted = $this->driver->createNotification($data);
            Yii::error("Persist Result: " . ($persisted ? 'TRUE' : 'FALSE'), 'sse');

            $userId = $data['user_id'] ?? null;
            if (!$userId)
                return; // Broadcast handled differently?

            // 2. Check Online
            // Force verify connection manager
            $isOnline = $this->connectionManager->isOnline($userId);
            Yii::error("User $userId Online Check Result: " . ($isOnline ? 'ONLINE' : 'OFFLINE'), 'sse');

            if ($isOnline) {
                // User is Online: SSE will pick it up via Driver fetch or PubSub
                // If using RedisDriver with PubSub, we might need to publish here.
                // But for now, Driver handles "create" which in RedisDriver v1 pushes to List.
                // StreamController reads from List.
                // So: Do Nothing specific for delivery if Driver handles persistence/queue.
                Yii::error("User $userId is ONLINE. Delivered via SSE.", 'sse');
            } else {
                // 3. User is Offline: Send Web Push
                Yii::error("User $userId is OFFLINE. Sending Web Push.", 'sse');
                $this->pushService->sendToUser($userId, [
                    'title' => 'New Notification',
                    'body' => $data['message']['body'] ?? 'You have a new message',
                    'data' => $data['message']
                ]);
            }
        } catch (\Exception $e) {
            Yii::error("Dispatcher Error: " . $e->getMessage() . "\n" . $e->getTraceAsString(), 'sse');
            throw $e;
        }
    }
}
