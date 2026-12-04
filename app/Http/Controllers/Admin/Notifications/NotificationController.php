<?php

namespace App\Http\Controllers\Admin\Notifications;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use App\Services\Notifications\AdminNotificationService;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function __construct(private readonly AdminNotificationService $notifications)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json($this->notifications->latestPayload());
    }

    public function markAllAsRead(): JsonResponse
    {
        $this->notifications->markAllAsRead();

        return response()->json($this->notifications->latestPayload());
    }

    public function markAsRead(AdminNotification $notification): JsonResponse
    {
        $this->notifications->markAsRead($notification);

        return response()->json($this->notifications->latestPayload());
    }
}
