<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class Reports
{
    /** Totals per day for the last 30 days, with the empty days filled in. */
    public static function daily($orders, string $column): array
    {
        $rows = (clone $orders)->where('status', 'completed')->where('completed_at', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw("date(completed_at) as day, sum($column) as amount, count(*) as n")->groupByRaw('date(completed_at)')->get()->keyBy('day');

        return collect(range(29, 0))->map(function ($ago) use ($rows) {
            $day = Carbon::today()->subDays($ago)->toDateString();

            return ['day' => $day, 'amount' => (float) ($rows[$day]->amount ?? 0), 'orders' => (int) ($rows[$day]->n ?? 0)];
        })->all();
    }
}
