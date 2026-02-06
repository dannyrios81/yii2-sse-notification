<?php

namespace iguazoft\sse\components;

use Yii;
use yii\base\Component;
use yii\base\InvalidConfigException;
use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;
use iguazoft\sse\models\PushSubscription;
use iguazoft\sse\Module;

class PushService extends Component
{
    private $webPush;

    public function init()
    {
        parent::init();
        /** @var Module $module */
        $module = Module::getInstance();

        if (!$module) {
            $module = Yii::$app->getModule('sse');
        }

        if (!$module || empty($module->vapid)) {
            // Alternatively look in Yii::$app->params if module instance not found directly 
            // (common in some advanced template setups)
            throw new InvalidConfigException("VAPID keys are not configured in iguazoft\\sse\\Module. Make sure 'sse' module is loaded.");
        }

        $auth = [
            'VAPID' => [
                'subject' => $module->vapid['subject'],
                'publicKey' => $module->vapid['publicKey'],
                'privateKey' => $module->vapid['privateKey'],
            ],
        ];

        $this->webPush = new WebPush($auth);
    }

    /**
     * Send Web Push to a user's subscriptions
     * @param int $userId
     * @param array $payload
     * @return array Report of success/failures
     */
    public function sendToUser(int $userId, array $payload): array
    {
        $subscriptions = PushSubscription::findAll(['user_id' => $userId]);
        $report = [];

        foreach ($subscriptions as $sub) {
            $notification = [
                'subscription' => Subscription::create([
                    'endpoint' => $sub->endpoint,
                    'keys' => [
                        'p256dh' => $sub->keys_p256dh,
                        'auth' => $sub->keys_auth,
                    ],
                ]),
                'payload' => json_encode($payload),
            ];

            $result = $this->webPush->sendOneNotification(
                $notification['subscription'],
                $notification['payload']
            );

            // Check for 410 Gone (subscription expired)
            if (!$result->isSuccess() && $result->isSubscriptionExpired()) {
                $sub->delete();
                $report[] = "Subscription {$sub->id} expired and deleted.";
            } else {
                $report[] = "Sent to {$sub->id}: " . ($result->isSuccess() ? 'OK' : 'Error: ' . $result->getReason());
            }
        }

        return $report;
    }
}
