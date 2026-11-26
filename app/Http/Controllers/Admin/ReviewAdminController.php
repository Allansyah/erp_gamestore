<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JokiOrder;
use App\Models\Review;
use App\Models\Transaction;
use App\Notifications\SystemNotification;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * REV-02: moderasi (sembunyikan/tampilkan beralasan, tercatat) dan balasan admin. Rating tidak bisa diubah admin.
 */
class ReviewAdminController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('read cx/reviews');
        $title = 'Ulasan';

        $reviews = Review::with(['user', 'reviewable', 'replier', 'service', 'game'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('rating'), fn ($q) => $q->where('rating', $request->integer('rating')))
            ->when($request->query('jenis') === 'joki', fn ($q) => $q->where('reviewable_type', JokiOrder::class))
            ->when($request->query('jenis') === 'akun', fn ($q) => $q->where('reviewable_type', Transaction::class))
            ->when($request->boolean('unreplied'), fn ($q) => $q->whereNull('reply'))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('comment', 'like', '%' . $request->q . '%')
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%' . $request->q . '%')->orWhere('email', 'like', '%' . $request->q . '%'))))
            ->latest('id')->paginate(20)->withQueryString();

        $summary = Review::summary([], null, 0);

        return view('admin.reviews.index', compact('reviews', 'title', 'summary'));
    }

    public function moderate(Request $request, Review $review)
    {
        Gate::authorize('update cx/reviews');
        $data = $request->validate([
            'status' => ['required', 'in:published,hidden'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $review->forceFill([
            'status' => $data['status'], 'moderation_reason' => $data['reason'],
            'moderated_by' => $request->user()->id, 'moderated_at' => now(),
        ])->save();

        activity('ulasan')->performedOn($review)->causedBy($request->user())
            ->withProperties(['status' => $data['status'], 'reason' => $data['reason']])
            ->log($data['status'] === 'hidden' ? 'ulasan disembunyikan' : 'ulasan ditampilkan');

        return back()->with('success', $data['status'] === 'hidden' ? 'Ulasan disembunyikan.' : 'Ulasan ditampilkan kembali.');
    }

    public function reply(Request $request, Review $review)
    {
        Gate::authorize('update cx/reviews');
        $data = $request->validate(['reply' => ['required', 'string', 'max:1000']]);

        $review->forceFill(['reply' => $data['reply'], 'replied_by' => $request->user()->id, 'replied_at' => now()])->save();
        Notify::user($review->user, new SystemNotification('review_reply', 'Admin membalas ulasan Anda',
            \Illuminate\Support\Str::limit($data['reply'], 120), route('reviews.mine')));

        return back()->with('success', 'Balasan disimpan.');
    }
}
