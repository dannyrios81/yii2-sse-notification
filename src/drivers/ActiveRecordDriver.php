<?php

namespace iguazoft\sse\drivers;

use yii\base\Component;
use yii\base\InvalidConfigException;
use yii\db\ActiveRecord;
use iguazoft\sse\interfaces\NotificationSourceInterface;

class ActiveRecordDriver extends Component implements NotificationSourceInterface
{
    /**
     * @var string Class name of the ActiveRecord model used for notifications.
     */
    public $notificationClass;

    public function init()
    {
        parent::init();
        if (empty($this->notificationClass)) {
            throw new InvalidConfigException("The 'notificationClass' property must be set.");
        }
    }

    public function fetchForUser(int $userId): array
    {
        /** @var ActiveRecord $class */
        $class = $this->notificationClass;

        $notifications = $class::find()
            ->where(['user_id' => $userId, 'type' => 'private', 'is_read' => 0])
            ->all();

        $data = [];
        foreach ($notifications as $notification) {
            $data[] = [
                'id' => $notification->id,
                'type' => $notification->type,
                'message' => json_decode($notification->message),
                'created_at' => $notification->created_at,
            ];

            $notification->is_read = 1;
            $notification->save(false);
        }
        return $data;
    }

    public function fetchPublic(): array
    {
        /** @var ActiveRecord $class */
        $class = $this->notificationClass;

        $timeLimit = date('Y-m-d H:i:s', time() - 2); // Last 2 seconds loop

        $notifications = $class::find()
            ->where(['type' => 'public_broadcast'])
            ->andWhere(['>=', 'created_at', $timeLimit])
            ->all();

        $data = [];
        foreach ($notifications as $notification) {
            $data[] = [
                'id' => $notification->id,
                'type' => $notification->type,
                'message' => json_decode($notification->message),
            ];
        }
        return $data;
    }

    public function fetchAuthBroadcast(): array
    {
        /** @var ActiveRecord $class */
        $class = $this->notificationClass;

        $timeLimit = date('Y-m-d H:i:s', time() - 2);

        $notifications = $class::find()
            ->where(['type' => 'auth_broadcast'])
            ->andWhere(['>=', 'created_at', $timeLimit])
            ->all();

        $data = [];
        foreach ($notifications as $notification) {
            $data[] = [
                'id' => $notification->id,
                'type' => $notification->type,
                'message' => json_decode($notification->message),
            ];
        }
        return $data;
    }

    public function createNotification(array $data): bool
    {
        /** @var ActiveRecord $model */
        $class = $this->notificationClass;
        $model = new $class();

        $model->user_id = $data['user_id'] ?? null;
        $model->type = $data['type'];
        $model->message = json_encode($data['message']);
        $model->is_read = 0;

        return $model->save();
    }
}
