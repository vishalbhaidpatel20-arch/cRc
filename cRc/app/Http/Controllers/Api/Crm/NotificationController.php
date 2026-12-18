<?php

namespace App\Http\Controllers\Api\Crm;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use App\Support\CrmNotifications;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The caller's own CRM notifications (never the support desk's, never anyone else's). */
class NotificationController extends Controller
{
    use ApiResponse;

    /** GET /api/crm/notifications?unread=1 */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = $user->crmNotifications()->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->latest()->latest('id')->limit(50)->get();

        return $this->success([
            'unread' => $user->crmNotifications()->whereNull('read_at')->count(),
            'items' => $items->map(fn ($n) => ['id' => $n->id, 'read' => $n->read_at !== null,
                'created_at' => $n->created_at->toIso8601String(), 'data' => $n->data] + CrmNotifications::present($n))->values(),
        ], 'Notifications retrieved.');
    }

    /** POST /api/crm/notifications/read */
    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->crmNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return $this->success(['unread' => 0], 'All CRM notifications marked as read.');
    }
}
