<?php

namespace App\Services;

use App\Models\Notification;
use App\Events\NotificationCreated;

class NotificationService
{
    public function create(array $data)
    {
        $notification = Notification::create([
            'title' => $data['title'],
            'message' => $data['message'],
            'type' => $data['type'] ?? 'info',
            'is_read' => false
        ]);

        // Broadcast real-time event
        broadcast(new NotificationCreated($notification))->toOthers();

        return $notification;
    }

    public function getAll()
    {
        return Notification::orderBy('created_at', 'desc')->get();
    }

    public function getUnread()
    {
        return Notification::where('is_read', false)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function markAsRead($id)
    {
        $notification = Notification::findOrFail($id);
        $notification->update(['is_read' => true]);
        return $notification;
    }

    public function markAllAsRead()
    {
        return Notification::where('is_read', false)->update(['is_read' => true]);
    }

    public function delete($id)
    {
        $notification = Notification::findOrFail($id);
        return $notification->delete();
    }
}