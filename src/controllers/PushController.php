<?php

namespace iguazoft\sse\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use iguazoft\sse\models\PushSubscription;
use yii\filters\VerbFilter;

class PushController extends Controller
{
    public $enableCsrfValidation = false; // Simplified for POC API

    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'subscribe' => ['POST'],
                ],
            ],
            'cors' => [
                'class' => \yii\filters\Cors::class,
            ],
        ];
    }

    public function actionSubscribe()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $request = Yii::$app->request;
        $rawBody = $request->getRawBody();
        $data = json_decode($rawBody, true);

        if (!$data) {
            return ['status' => 'error', 'message' => 'Invalid JSON'];
        }

        $userId = Yii::$app->user->id;

        // Basic Validation
        if (empty($data['endpoint'])) {
            return ['status' => 'error', 'message' => 'Endpoint is required'];
        }

        // Check if subscription exists
        $subscription = PushSubscription::findOne(['endpoint' => $data['endpoint']]);

        if (!$subscription) {
            $subscription = new PushSubscription();
            $subscription->endpoint = $data['endpoint'];
        }

        $subscription->user_id = $userId; // Can be null for guests if allowed, but usually strict
        // $subscription->keys = json_encode($data['keys'] ?? []); // Removed (not in schema)
        // $subscription->content_encoding = $data['contentEncoding'] ?? 'aes128gcm'; // Removed (not in schema)

        $subscription->keys_auth = $data['keys']['auth'] ?? null;
        $subscription->keys_p256dh = $data['keys']['p256dh'] ?? null;

        // Fallback for timestamp if using default behaviors or manual
        // $subscription->created_at = time(); 

        if ($subscription->save()) {
            return ['status' => 'success', 'id' => $subscription->id];
        }

        return ['status' => 'error', 'errors' => $subscription->errors];
    }
}
