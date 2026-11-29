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

        // Pencarian: trim, maks. 60 karakter, wildcard LIKE di-escape, minimal 2 karakter.
        $raw = $request->query('q', '');
        $q = mb_substr(trim(is_scalar($raw) ? (string) $raw : ''), 0, 60);
        $hasSearch = $q !== '';
        $canSearch = $hasSearch && mb_strlen($q) >= 2;
        $like = $canSearch ? '%' . addcslashes($q, '%_\\') . '%' : null;

        if ($tab === 'akun') {
            $orders = Transaction::with('akunGame.game')->where('user_id', $user->id)
                ->when($filter === 'aktif', fn ($query) => $query->where('status', 'pending'))
                ->when($filter === 'selesai', fn ($query) => $query->where('status', 'paid'))
                ->when($filter === 'bermasalah', fn ($query) => $query->whereIn('status', ['expired', 'failed', 'cancelled', 'exception', 'refund_pending', 'refunded']))
                ->when($hasSearch && ! $canSearch, fn ($query) => $query->whereKey(0))
                ->when($canSearch, fn ($query) => $query->where(fn ($w) => $w->where('transaction_id', 'like', $like)
                    ->orWhereHas('akunGame', fn ($a) => $a->where('judul', 'like', $like))))
                ->latest('id')->paginate(10)->withQueryString();
        } else {
            $orders = JokiOrder::where('user_id', $user->id)
                ->when($filter === 'aktif', fn ($query) => $query->whereIn('status', ['waiting_payment', 'queued', 'assigned', 'in_progress', 'awaiting_confirmation', 'disputed']))
                ->when($filter === 'selesai', fn ($query) => $query->where('status', 'completed'))
                ->when($filter === 'bermasalah', fn ($query) => $query->where('status', 'cancelled'))
                ->when($hasSearch && ! $canSearch, fn ($query) => $query->whereKey(0))
                ->when($canSearch, fn ($query) => $query->where(fn ($w) => $w->where('order_number', 'like', $like)
                    ->orWhere('service_snapshot->judul', 'like', $like)))
                ->latest('id')->paginate(10)->withQueryString();
        }

        $reviewed = Review::where('user_id', $user->id)
            ->where('reviewable_type', $tab === 'akun' ? Transaction::class : JokiOrder::class)
            ->whereIn('reviewable_id', $orders->pluck('id'))->pluck('reviewable_id')->all();

        return view('customer.orders', compact('orders', 'tab', 'filter', 'reviewed', 'q'));
    }
}
