<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificacionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $notificaciones = $user->notifications()
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (DatabaseNotification $notificacion): array => [
                'id' => $notificacion->id,
                'type' => class_basename($notificacion->type),
                'data' => $notificacion->data,
                'read_at' => $notificacion->read_at?->toIso8601String(),
                'created_at' => $notificacion->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'data' => $notificaciones,
        ]);
    }

    public function marcarLeida(Request $request, string $id): JsonResponse
    {
        /** @var DatabaseNotification|null $notificacion */
        $notificacion = $request->user()
            ->notifications()
            ->whereKey($id)
            ->first();

        abort_if($notificacion === null, 404);

        if ($notificacion->read_at === null) {
            $notificacion->markAsRead();
        }

        return response()->json([
            'data' => [
                'id' => $notificacion->id,
                'read_at' => $notificacion->read_at?->toIso8601String(),
            ],
        ]);
    }

    public function marcarTodasLeidas(Request $request): JsonResponse
    {
        $request->user()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return response()->json([
            'ok' => true,
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        /** @var DatabaseNotification|null $notificacion */
        $notificacion = $request->user()
            ->notifications()
            ->whereKey($id)
            ->first();

        abort_if($notificacion === null, 404);

        $notificacion->delete();

        return response()->json([
            'ok' => true,
        ]);
    }
}
