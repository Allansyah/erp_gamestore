<?php

namespace App\Http\Controllers;

use App\Models\JokiOrder;
use App\Models\Review;
use App\Models\Transaction;
use Illuminate\Http\Request;

/**
 * CX-01: "Pesanan Saya" — gabungan tampilan pembelian akun & jasa joki milik customer (query terkontrol, tanpa tabel baru).
 */
class CustomerOrderController extends Controller
{
    public const FILTERS = [
        'aktif' => 'Sedang berjalan',
        'selesai' => 'Selesai',
        'bermasalah' => 'Dibatalkan / refund',
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $tab = in_array($request->query('jenis'), ['akun', 'joki'], true) ? $request->query('jenis') : 'akun';
        $filter = array_key_exists((string) $request->query('status'), self::FILTERS) ? $request->query('status') : null;

        if ($tab === 'akun') {
            $orders = Transaction::with('akunGame.game')->where('user_id', $user->id)
                ->when($filter === 'aktif', fn ($q) => $q->where('status', 'pending'))
                ->when($filter === 'selesai', fn ($q) => $q->where('status', 'paid'))
                ->when($filter === 'bermasalah', fn ($q) => $q->whereIn('status', ['expired', 'failed', 'cancelled', 'exception', 'refund_pending', 'refunded']))
                ->latest('id')->paginate(10)->withQueryString();
        } else {
            $orders = JokiOrder::where('user_id', $user->id)
                ->when($filter === 'aktif', fn ($q) => $q->whereIn('status', ['waiting_payment', 'queued', 'assigned', 'in_progress', 'awaiting_confirmation', 'disputed']))
                ->when($filter === 'selesai', fn ($q) => $q->where('status', 'completed'))
                ->when($filter === 'bermasalah', fn ($q) => $q->where('status', 'cancelled'))
                ->latest('id')->paginate(10)->withQueryString();
        }

        $reviewed = Review::where('user_id', $user->id)
            ->where('reviewable_type', $tab === 'akun' ? Transaction::class : JokiOrder::class)
            ->whereIn('reviewable_id', $orders->pluck('id'))->pluck('reviewable_id')->all();

        return view('customer.orders', compact('orders', 'tab', 'filter', 'reviewed'));
    }
}
