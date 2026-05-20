<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Str;

class NotificationService
{
    public function send(int $userId, string $type, string $title, string $body, array $data = []): Notification
    {
        return Notification::create([
            'id'      => Str::uuid(),
            'user_id' => $userId,
            'type'    => $type,
            'title'   => $title,
            'body'    => $body,
            'data'    => $data,
        ]);
    }

    public function notifyLike(int $postOwnerId, string $likerName, string $postTitle): void
    {
        $this->send(
            $postOwnerId,
            'like',
            'Someone liked your post',
            "{$likerName} liked your post \"{$postTitle}\"",
            ['type' => 'like']
        );
    }

    public function notifyComment(int $postOwnerId, string $commenterName, string $postTitle): void
    {
        $this->send(
            $postOwnerId,
            'comment',
            'New comment on your post',
            "{$commenterName} commented on your post \"{$postTitle}\"",
            ['type' => 'comment']
        );
    }

    public function notifyMessage(int $receiverId, string $senderName): void
    {
        $this->send(
            $receiverId,
            'message',
            'New message',
            "{$senderName} sent you a message",
            ['type' => 'message']
        );
    }
}