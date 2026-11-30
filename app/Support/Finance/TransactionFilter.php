<?php

namespace App\Support\Finance;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class TransactionFilter
{
    public static function validateDates(Request $request): void
    {
        $request->validate(['date_from' => ['nullable', 'date'], 'date_to' => ['nullable', 'date', 'after_or_equal:date_from']]);
    }

    public static function date(Request $request, string $key): ?Carbon
    {
        $timezone = config('app.timezone');

        return $request->filled($key) ? Carbon::parse($request->input($key), $timezone)->setTimezone($timezone)->startOfDay() : null;
    }

    /** @param Builder<Transaction> $query */
    public static function apply(Builder $query, Request $request): Builder
    {
        if ($from = self::date($request, 'date_from')) {
            $query->where('transactions.created_at', '>=', $from);
        }
        if ($to = self::date($request, 'date_to')) {
            $query->where('transactions.created_at', '<', $to->addDay());
        }
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('transactions.status', $request->status);
        }
        if ($request->filled('payment_method') && $request->payment_method !== 'all') {
            $query->where('transactions.payment_method', $request->payment_method);
        }
        if ($request->filled('search_query')) {
            $search = '%' . $request->search_query . '%';
            $query->where(function (Builder $query) use ($search) {
                $query->where('transactions.transaction_id', 'like', $search)
                    ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $search)->orWhere('email', 'like', $search));
            });
        }

        return $query;
    }
}
