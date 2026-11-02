<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $notifications = $request->user()->notifications()
            ->latest()
            ->limit(10)
            ->get();

        return response()->json([
            'unread_count' => $request->user()->unreadNotifications()->count(),
            'notifications' => $notifications->map(fn ($notification) => $this->serialize($notification)),
        ]);
    }

    public function read(Request $request, DatabaseNotification $notification): JsonResponse
    {
        abort_unless($notification->notifiable_type === $request->user()::class && $notification->notifiable_id === $request->user()->id, 403);

        $notification->markAsRead();

        return response()->json(['status' => 'ok']);
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['status' => 'ok']);
    }

    private function serialize(DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'type' => $notification->data['type'] ?? null,
            'event' => $notification->data['event'] ?? null,
            'title' => $notification->data['title'] ?? 'Notifikasi',
            'message' => $notification->data['message'] ?? '',
            'has_proof_image' => (bool) ($notification->data['has_proof_image'] ?? false),
            'url' => $notification->data['url'] ?? route('withdrawals.index'),
            'read_url' => route('notifications.read', $notification->id),
            'read' => $notification->read_at !== null,
            'time' => $notification->created_at->format('d M Y H:i'),
        ];
    }
}
