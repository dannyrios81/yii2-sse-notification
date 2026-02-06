<?php

namespace iguazoft\sse\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use iguazoft\sse\interfaces\NotificationSourceInterface;
use iguazoft\sse\components\ConnectionManager;

class StreamController extends Controller
{
    private $notificationSource;

    /**
     * Gets the notification source from DI container
     */
    protected function getNotificationSource()
    {
        if ($this->notificationSource === null) {
            $this->notificationSource = \Yii::createObject(NotificationSourceInterface::class);
        }
        return $this->notificationSource;
    }

    /**
     * SSE Stream Action
     */
    public function actionIndex()
    {
        // Prevent PHP timeout
        set_time_limit(0);

        $this->configureServerHeaders();

        // Clear any previous output buffers completely
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        // Send Native Headers
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');

        // Explicitly set status code
        http_response_code(200);

        // Start Loop
        $i = 0;

        // Initial padding
        echo ":" . str_repeat(" ", 2048) . "\n";
        echo "retry: 2000\n\n";
        flush();

        $userId = Yii::$app->user->id;

        // Close session
        if (Yii::$app->session->isActive) {
            Yii::$app->session->close();
        }

        /** @var ConnectionManager $connectionManager */
        $connectionManager = Yii::createObject('iguazoft\sse\components\ConnectionManager');
        if ($userId) {
            $connectionManager->setOnline($userId);
        }

        while (true) {
            // Heartbeat sets online again to refresh TTL
            if ($userId) {
                $connectionManager->setOnline($userId);
            }

            // 1. Fetch Private (if logged in)
            if ($userId) {
                try {
                    $private = $this->getNotificationSource()->fetchForUser($userId);

                    foreach ($private as $notif) {
                        $this->sendEvent($notif);
                    }

                    // 2. Fetch Auth Broadcast
                    $auth = $this->getNotificationSource()->fetchAuthBroadcast();
                    foreach ($auth as $notif) {
                        $this->sendEvent($notif);
                    }
                } catch (\Exception $e) {
                    // Log error but try to continue
                    Yii::error('SSE Stream error: ' . $e->getMessage(), 'sse');
                }
            }

            // 3. Fetch Public
            try {
                $public = $this->getNotificationSource()->fetchPublic();
                foreach ($public as $notif) {
                    $this->sendEvent($notif);
                }
            } catch (\Exception $e) {
                // Log error
            }

            // Heartbeat
            if ($i % 3 == 0) {
                echo ": heartbeat\n\n";
                flush();
            }

            if (connection_aborted()) {
                if ($userId) {
                    $connectionManager->setOffline($userId);
                }
                break;
            }

            sleep(2);
            $i++;

            // Safety break (approx 20 mins)
            if ($i > 600) {
                if ($userId) {
                    $connectionManager->setOffline($userId);
                }
                break;
            }
        }

        exit();
    }

    private function configureServerHeaders()
    {
        // Apache
        if (function_exists('apache_setenv')) {
            apache_setenv('no-gzip', 1);
        }

        // Nginx
        header('X-Accel-Buffering: no');

        // General PHP
        ini_set('output_buffering', 'off');
        ini_set('zlib.output_compression', false);
    }

    private function sendEvent($data)
    {
        echo "id: " . ($data['id'] ?? uniqid()) . "\n";
        echo "event: message\n";
        echo "data: " . json_encode($data) . "\n\n";
        flush();
    }
}
