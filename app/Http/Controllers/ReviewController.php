<?php

namespace App\Http\Controllers;

use App\Models\JokiOrder;
use App\Models\Review;
use App\Models\Transaction;
use App\Notifications\SystemNotification;
use App\Support\Notify;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

/**
 * REV-01: pembeli sah menulis/mengubah ulasan pesanan selesai. Halaman publik semua ulasan + filter bintang.
 */
class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $stars = $request->integer('bintang') ?: null;
        $type = $request->query('jenis');
        $where = match ($type) {
            'joki' => [['reviewable_type', '=', JokiOrder::class]],
            'akun' => [['reviewable_type', '=', Transaction::class]],
            default => [],
        };
        $summary = Review::summary($where, $stars, 0);
        $reviews = Review::published()->where($where)->when($stars, fn ($q) => $q->where('rating', $stars))
            ->with(['user:id,name', 'service', 'game'])->latest('id')->paginate(15)->withQueryString();

        return view('reviews.index', compact('summary', 'reviews', 'stars', 'type'));
    }

    // Ulasan saya + pesanan selesai yang belum diulas
    public function mine(Request $request)
    {
        $user = $request->user();
        $reviews = Review::with('reviewable')->where('user_id', $user->id)->latest('id')->get();
        $reviewedJoki = $reviews->where('reviewable_type', JokiOrder::class)->pluck('reviewable_id');
        $reviewedAkun = $reviews->where('reviewable_type', Transaction::class)->pluck('reviewable_id');

        $pendingJoki = JokiOrder::where('user_id', $user->id)->where('status', 'completed')->where('payment_status', 'paid')
            ->whereNotIn('id', $reviewedJoki)->latest('id')->get();
        $pendingAkun = Transaction::with('akunGame')->where('user_id', $user->id)->where('status', 'paid')
            ->whereNotIn('id', $reviewedAkun)->latest('id')->get();

        return view('reviews.mine', compact('reviews', 'pendingJoki', 'pendingAkun'));
    }

    public function create(Request $request, string $kind, int $id)
    {
        $item = $this->resolve($kind, $id);
        abort_unless((int) $item->user_id === $request->user()->id, 403);

        $error = Review::eligibilityError($item, $request->user());
        $review = Review::where('reviewable_type', $item::class)->where('reviewable_id', $item->id)->first();

        return view('reviews.create', compact('item', 'kind', 'error', 'review'));
    }

    public function store(Request $request, string $kind, int $id)
    {
        $item = $this->resolve($kind, $id);
        $user = $request->user();
        abort_unless((int) $item->user_id === $user->id, 403);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($error = Review::eligibilityError($item, $user)) {
            return back()->with('error', $error);
        }

        $existing = Review::where('reviewable_type', $item::class)->where('reviewable_id', $item->id)->first();
        if ($existing) {
            // Pemilik boleh mengubah ulasannya; status moderasi & balasan admin tetap
            $existing->update(['rating' => $data['rating'], 'comment' => $data['comment'] ?? null]);
            $message = 'Ulasan diperbarui.';
        } else {
            try {
                $review = Review::create([
                    'user_id' => $user->id, 'reviewable_type' => $item::class, 'reviewable_id' => $item->id,
                    'list_joki_id' => $item instanceof JokiOrder ? $item->list_joki_id : null,
                    'game_id' => $item instanceof JokiOrder ? $item->service?->game_id : $item->akunGame?->game_id,
                    'rating' => $data['rating'], 'comment' => $data['comment'] ?? null,
                ]);
            } catch (QueryException) {
                // Unique constraint: kiriman ganda bersamaan
                return redirect()->route('reviews.mine')->with('error', 'Pesanan ini sudah diulas.');
            }

            Notify::managers(new SystemNotification('review', "Ulasan baru {$review->rating}★",
                "{$user->name} mengulas {$review->kindLabel()}.", route('admin.reviews.index'), false, 'review-new'));
            $message = 'Terima kasih atas ulasan Anda!';
        }

        return redirect()->route('reviews.mine')->with('success', $message);
    }

    private function resolve(string $kind, int $id): JokiOrder|Transaction
    {
        return $kind === 'joki' ? JokiOrder::with('service')->findOrFail($id) : Transaction::with('akunGame')->findOrFail($id);
    }
}
