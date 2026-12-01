<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    /**
     * Marca todas las notificaciones no leídas del usuario autenticado como vistas.
     */
    public function markAllAsRead(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if ($user && Schema::hasTable('notifications')) {
            $user->unreadNotifications()->update(['read_at' => now()]);
        }

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => 0,
            ]);
        }

        return back();
    }

    /**
     * Marca una notificación individual del usuario autenticado como vista.
     */
    public function markAsRead(Request $request, string $notification): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $unreadCount = 0;

        if ($user && Schema::hasTable('notifications')) {
            $item = $user->unreadNotifications()
                ->whereKey($notification)
                ->first();

            if ($item) {
                $item->markAsRead();
            }

            $unreadCount = $user->unreadNotifications()->count();
        }

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'unread_count' => $unreadCount,
            ]);
        }

        return back();
    }
}
