<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Services\CrmReminders;
use App\Support\CrmNotifications;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The CRM's own notifications. Every query goes through $request->user()->crmNotifications(): only their own. */
class CrmNotificationController extends Controller
{
    public function index(Request $request, CrmReminders $reminders): View
    {
        $reminders->sendDue($request->user());

        return view('crm.notifications.index', [
            'notifications' => $request->user()->crmNotifications()->latest()->latest('id')
                ->paginate(config('crc.per_page'))->withQueryString(),
        ]);
    }

    /** Polled by public/js/notifications.js on CRM pages; also sends this user's CRM reminders that came due. */
    public function feed(Request $request, CrmReminders $reminders): JsonResponse
    {
        $user = $request->user();
        $reminders->sendDue($user);

        $latest = $user->crmNotifications()->latest()->latest('id')->limit(8)->get();
        $newest = $latest->firstWhere('read_at', null) ?? $user->crmNotifications()->whereNull('read_at')->latest()->latest('id')->first();
        $present = $newest ? CrmNotifications::present($newest) : null;

        return response()->json([
            'unread' => $user->crmNotifications()->whereNull('read_at')->count(),
            'newest_unread_id' => $newest?->id,
            'newest_unread_text' => $present['text'] ?? null,
            'newest_unread_kind' => $present['kind'] ?? null,
            'newest_unread_url' => $newest ? route('crm.notifications.open', $newest->id) : null,
            'newest_unread_age' => $newest ? max(0, (int) $newest->created_at->diffInSeconds(now(), true)) : null,
            'html' => view('crm.notifications._items', ['items' => $latest])->render(),
        ])->header('Cache-Control', 'no-store');
    }

    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->crmNotifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect()->to(CrmNotifications::url($notification));
    }

    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->crmNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return $request->expectsJson() ? response()->json(['unread' => 0]) : back();
    }
}
