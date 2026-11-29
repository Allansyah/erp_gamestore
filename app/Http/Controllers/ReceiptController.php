<?php

namespace App\Http\Controllers;

use App\Models\JokiOrder;
use App\Models\Transaction;
use Illuminate\Http\Request;

/**
 * Bukti pembelian mandiri (bisa dicetak) untuk pembelian akun & jasa joki.
 * Tidak pernah menampilkan kredensial akun game maupun nomor rekening refund.
 */
class ReceiptController extends Controller
{
    private const ACCOUNT_STATUSES = ['paid', 'refund_pending', 'refunded', 'exception'];
    private const JOKI_STATUSES = ['paid', 'refund_pending', 'refunded'];

    public function show(Request $request, string $kind, int $id)
    {
        if (! in_array($kind, ['akun', 'joki'], true)) {
            abort(404);
        }

        $user = $request->user();

        if ($kind === 'akun') {
            $order = Transaction::with('akunGame.game', 'user')->findOrFail($id);
            $canStaff = $user->can('read finance');
            $status = $order->status;
            $allowedStatuses = self::ACCOUNT_STATUSES;
        } else {
            $order = JokiOrder::with('user')->findOrFail($id);
            $canStaff = $user->can('update joki/orders');
            $status = $order->payment_status;
            $allowedStatuses = self::JOKI_STATUSES;
        }

        $isOwner = $order->user_id === $user->id;
        if (! $isOwner && ! $canStaff) {
            abort(403);
        }

        if (! in_array($status, $allowedStatuses, true)) {
            abort(404);
        }

        $receipt = [
            'number' => $kind === 'akun' ? $order->transaction_id : $order->order_number,
            'ref' => $order->xendit_invoice_id ?? '-',
            'item' => $kind === 'akun'
                ? ($order->akunGame->judul ?? '-')
                : ($order->service_snapshot['judul'] ?? '-'),
            'game' => $kind === 'akun'
                ? ($order->akunGame->game->name ?? null)
                : ($order->service_snapshot['game'] ?? null),
            'amount' => $order->paid_amount ?: $order->amount,
            'method' => $order->payment_method ?? '-',
            'created_at' => $order->created_at,
            'paid_at' => $order->paid_at,
            'status_label' => match ($status) {
                'paid' => 'LUNAS',
                'refund_pending' => 'PROSES REFUND',
                'refunded' => 'DIREFUND',
                'exception' => 'PERLU DITINJAU',
                default => 'LUNAS',
            },
            'refund_amount' => $order->refund_amount,
            'refunded_at' => $order->refunded_at,
            'buyer_name' => $order->user->name ?? '-',
            'buyer_email' => $order->user->email ?? '-',
            'kind_label' => $kind === 'akun' ? 'Pembelian Akun Game' : 'Jasa Joki',
            'back_url' => $isOwner
                ? ($kind === 'akun' ? route('payment.success', $id) : route('joki-orders.show', $id))
                : url()->previous(),
        ];

        return view('receipts.show', compact('receipt'));
    }
}
