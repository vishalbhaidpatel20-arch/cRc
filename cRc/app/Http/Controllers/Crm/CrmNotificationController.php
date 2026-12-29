<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Services\CrmReminders;
use App\Services\EventReminders;
use App\Support\Bell;
use App\Support\CrmNotifications;
use App\Support\DeskPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/** The CRM's own notifications. Every query goes through $request->user()->crmNotifications(): only their own. */
class CrmNotificationController extends Controller
{
    public function index(Request $request, CrmReminders $reminders): Response
    {
        $reminders->sendDue($request->user());

        return DeskPage::render('crm.notifications.index', [
            'notifications' => $request->user()->crmNotifications()->latest()->latest('id')
                ->paginate(config('crc.per_page'))->withQueryString(),
        ]);
    }

    /** Polled by NotificationBell.vue on CRM pages: the same bell as on the support pages (both desks, App\Support\Bell). */
    public function feed(Request $request, CrmReminders $crm, EventReminders $plans): JsonResponse
    {
        $user = $request->user();
        $crm->sendDue($user);
        $plans->sendDue($user);   // personal plans tagged CRM: their reminder arrives in this bell

        return response()->json(Bell::payload($user))->header('Cache-Control', 'no-store');
    }

    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->crmNotifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect()->to(CrmNotifications::url($notification));
    }

    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        // The bell asks for everything (?all=1: both desks); the CRM list's own button only its own.
        $request->boolean('all') ? $request->user()->unreadNotifications()->update(['read_at' => now()])
            : $request->user()->crmNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return $request->expectsJson() ? response()->json(['unread' => 0]) : back();
    }
}
