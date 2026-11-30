<?php

namespace App\Http\Controllers;

use App\Models\RefundRequest;
use App\Services\RefundService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Sisi customer: ajukan pembatalan & refund (joki / pembelian akun), lengkapi rekening, pantau status.
 */
class RefundController extends Controller
{
    public const BANK_RULES = [
        'bank_name' => ['required', 'string', 'max:100'],
        'account_number' => ['required', 'regex:/^[0-9]{5,30}$/'],
        'account_holder' => ['required', 'string', 'max:150'],
    ];

    public const BANK_MESSAGES = ['account_number.regex' => 'Nomor rekening hanya angka (5–30 digit).'];

    public function index(Request $request)
    {
        $refunds = RefundRequest::with('refundable')->where('user_id', $request->user()->id)->latest('id')->paginate(10);

        return view('refunds.index', compact('refunds'));
    }

    public function create(Request $request, string $kind, int $id)
    {
        $item = RefundService::resolve($kind, $id);
        abort_unless((int) $item->user_id === $request->user()->id, 403);

        $error = RefundService::eligibilityError($item, $request->user());
        $amount = RefundService::paidAmount($item);

        $reasonCodes = $kind === 'akun' ? RefundRequest::REASONS : [];
        $refundAmount = RefundService::refundAmount($item);
        $refundPercent = RefundService::refundPercent($item);

        return view('refunds.create', compact('item', 'kind', 'error', 'amount', 'reasonCodes', 'refundAmount', 'refundPercent'));
    }

    public function store(Request $request, string $kind, int $id)
    {
        $item = RefundService::resolve($kind, $id);
        abort_unless((int) $item->user_id === $request->user()->id, 403);

        $required = $kind === 'akun' ? 'required' : 'nullable';
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
            'reason_code' => [$required, 'string', Rule::in(array_keys(RefundRequest::REASONS))],
            'evidence' => [$required, 'array', 'list', 'min:1', 'max:3'],
            'evidence.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'agree' => ['accepted'],
        ] + self::BANK_RULES, self::BANK_MESSAGES);

        try {
            RefundService::request($item, $request->user(), $data);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('refunds.index')->with('success', 'Pengajuan refund terkirim. Anda akan mendapat notifikasi setelah ditinjau admin.');
    }

    public function updateBank(Request $request, RefundRequest $refund)
    {
        abort_unless($refund->user_id === $request->user()->id, 403);
        $data = $request->validate(self::BANK_RULES, self::BANK_MESSAGES);

        try {
            RefundService::updateBank($refund, $data, $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Data rekening disimpan.');
    }

    public function evidence(Request $request, RefundRequest $refund, string $index)
    {
        abort_unless($refund->user_id === $request->user()->id || $request->user()->can('read finance/refunds'), 403);
        $path = $refund->evidence_paths[$index] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    // Bukti transfer refund: hanya pemilik pengajuan dan pengelola refund
    public function proof(Request $request, RefundRequest $refund)
    {
        abort_unless($refund->user_id === $request->user()->id || $request->user()->can('read finance/refunds'), 403);
        abort_unless($refund->transfer_proof_path && Storage::disk('local')->exists($refund->transfer_proof_path), 404);

        return Storage::disk('local')->response($refund->transfer_proof_path);
    }
}
