<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Notifikasi panel admin/owner (ikon lonceng), disimpan di tabel notifications.
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->paginate(20);

        return view('notifications.index', [
            'notifications' => $notifications,
            'notificationsByDay' => $notifications->getCollection()
                ->toBase()
                ->groupBy(fn (DatabaseNotification $notification): string => self::dayLabel($notification->created_at)),
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    private static function dayLabel(Carbon $date): string
    {
        return match (true) {
            $date->isToday() => 'Hari ini',
            $date->isYesterday() => 'Kemarin',
            default => $date->translatedFormat('l, j F Y'),
        };
    }

    /**
     * Tandai sudah dibaca, lalu buka halaman yang dituju notifikasi (bila ada).
     */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($notification);
        $notification->markAsRead();

        $routeName = $notification->data['route'] ?? null;

        if (is_string($routeName) && Route::has($routeName)) {
            return redirect()->route($routeName, $notification->data['route_params'] ?? []);
        }

        return redirect()->route('notifications.index');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
