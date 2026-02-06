<?php

namespace iguazoft\sse\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use iguazoft\sse\components\NotificationDispatcher;

class NotificationController extends Controller
{
    public function beforeAction($action)
    {
        if ($action->id === 'create') {
            $this->enableCsrfValidation = false;
        }
        return parent::beforeAction($action);
    }

    /**
     * Create a notification via Dispatcher  
     * POST /sse/notification/create
     */
    public function actionCreate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $request = Yii::$app->request;

        $data = [
            'type' => $request->post('type', 'private'),
            'user_id' => (int) $request->post('user_id'),
            'message' => $request->post('message'),
        ];

        if (!$data['user_id']) {
            return ['status' => 'error', 'message' => 'user_id is required'];
        }

        try {
            /** @var NotificationDispatcher $dispatcher */
            $dispatcher = Yii::createObject(NotificationDispatcher::class);
            $dispatcher->send($data);

            return ['status' => 'success', 'message' => 'Notification dispatched'];
        } catch (\Throwable $e) {
            Yii::error('Notification dispatch error: ' . $e->getMessage(), 'sse');
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}
