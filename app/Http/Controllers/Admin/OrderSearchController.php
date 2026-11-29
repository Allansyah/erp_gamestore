<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JokiOrder;
use App\Models\RefundRequest;
use App\Models\Transaction;
use Illuminate\Http\Request;

/**
 * Pencarian pesanan lintas bagian (pembelian akun, order joki, refund) untuk staf.
 * Hak akses per bagian dicek dengan permission Spatie; penjoki tidak memakai fitur ini.
 */
class OrderSearchController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $canAkun = $user->can('read finance');
        $canJoki = $user->can('update joki/orders');
        $canRefund = $user->can('read finance/refunds');

        if (! $canAkun && ! $canJoki && ! $canRefund) {
            abort(403);
        }

        // Pencarian: trim, maks. 60 karakter, wildcard LIKE di-escape, minimal 2 karakter.
        $raw = $request->query('q', '');
        $q = mb_substr(trim(is_scalar($raw) ? (string) $raw : ''), 0, 60);
        $valid = mb_strlen($q) >= 2;
        $like = $valid ? '%' . addcslashes($q, '%_\\') . '%' : null;

        $akun = collect();
        $joki = collect();
        $refunds = collect();

        if ($valid) {
            if ($canAkun) {
                $akun = Transaction::with('user', 'akunGame')
                    ->where(fn ($w) => $w->where('transaction_id', 'like', $like)
                        ->orWhere('xendit_invoice_id', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like)))
                    ->latest('id')->limit(20)->get();
            }

            if ($canJoki) {
                $joki = JokiOrder::with('user')
                    ->where(fn ($w) => $w->where('order_number', 'like', $like)
                        ->orWhere('xendit_invoice_id', 'like', $like)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like)))
                    ->latest('id')->limit(20)->get();
            }

            if ($canRefund) {
                $refunds = RefundRequest::with('user', 'refundable')
                    ->where(fn ($w) => $w->whereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like))
                        ->orWhereHasMorph('refundable', [Transaction::class], fn ($t) => $t->where('transaction_id', 'like', $like))
                        ->orWhereHasMorph('refundable', [JokiOrder::class], fn ($o) => $o->where('order_number', 'like', $like)))
                    ->latest('id')->limit(20)->get();
            }
        }

        $title = 'Cari Pesanan';

        return view('admin.order-search', compact('q', 'akun', 'joki', 'refunds', 'canAkun', 'canJoki', 'canRefund', 'title'));
    }
}
