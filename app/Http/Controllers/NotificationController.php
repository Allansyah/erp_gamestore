<?php

namespace App\Http\Controllers;

use App\Notifications\SystemNotification;
use App\Support\ChatUnread;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Lonceng notifikasi (database) untuk semua user login. Staf memakai tampilan admin, customer tampilan toko.
 */
class NotificationController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'chat_unread_total' => ChatUnread::total($user),
            'items' => $user->notifications()->limit(5)->get()->map(SystemNotification::summaryItem(...)),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()->paginate(20);
        $title = 'Notifikasi';

        return view($user->isStaff() ? 'notifications.admin' : 'notifications.front', compact('notifications', 'title'));
    }

    // Tandai dibaca lalu buka tautan (hanya tautan internal aplikasi)
    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        // Hanya path yang dipakai → selalu ke host aplikasi ini (tidak bisa open-redirect)
        $path = parse_url((string) ($notification->data['url'] ?? ''), PHP_URL_PATH);

        return $path ? redirect(url($path)) : redirect()->route('notifications.index');
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    // Jumlah belum dibaca (dipakai polling lonceng)
    public function unreadCount(Request $request)
    {
        return response()->json(['unread' => $request->user()->unreadNotifications()->count()]);
    }
}
