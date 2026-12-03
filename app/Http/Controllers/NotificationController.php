<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    /**
     * Descarta de forma persistente las alertas fijas de solicitudes de préstamo no aceptadas
     * del usuario autenticado para que no vuelvan a mostrarse al recargar.
     */
    public function dismissRejectedLoanAlerts(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $dismissedCount = 0;

        if ($user && Schema::hasColumn('loans', 'rejection_alert_dismissed_at')) {
            $loanIds = collect((array) $request->input('loan_ids', []))
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            $query = Loan::query()
                ->where('user_id', $user->id)
                ->where('status', 'rechazado')
                ->whereNull('rejection_alert_dismissed_at');

            if ($loanIds !== []) {
                $query->whereIn('id', $loanIds);
            }

            $dismissedCount = $query->update(['rejection_alert_dismissed_at' => now()]);
        }

        if ($request->wantsJson() || $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'dismissed_count' => $dismissedCount,
            ]);
        }

        return back();
    }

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
