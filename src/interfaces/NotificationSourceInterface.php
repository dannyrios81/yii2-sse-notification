<?php

namespace iguazoft\sse\interfaces;

interface NotificationSourceInterface
{
    /**
     * Fetch unread private notifications for a specific user.
     * @param int $userId
     * @return array
     */
    public function fetchForUser(int $userId): array;

    /**
     * Fetch public broadcast notifications.
     * @return array
     */
    public function fetchPublic(): array;

    /**
     * Fetch authenticated broadcast notifications.
     * @return array
     */
    public function fetchAuthBroadcast(): array;

    /**
     * Create a notification (Driver agnostic).
     * @param array $data
     * @return bool
     */
    public function createNotification(array $data): bool;
}
