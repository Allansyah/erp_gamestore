<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Lonceng notifikasi (database) untuk semua user login. Staf memakai tampilan admin, customer tampilan toko.
 */
class NotificationController extends Controller
{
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
