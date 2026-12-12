<?php

namespace App\Repositories;

use App\Models\Slip;

class StatsRepository
{
    public function all(): array
    {
        try {
            $wonPlayedCount = Slip::where('status', 'won')->where('played', true)->count();
            $totalPlayedCount = Slip::where('status', '!=', 'pending')->where('played', true)->count();

            $accuracy = $totalPlayedCount > 0 ? \Number::percentage(($wonPlayedCount / $totalPlayedCount) * 100) : 0;

            $totalWonCount = Slip::where('status', 'won')->count();
            $totalSlipCount = Slip::where('status', '!=', 'pending')->count();

            $totalAccuracy = $totalSlipCount > 0 ? \Number::percentage(($totalWonCount / $totalSlipCount) * 100) : 0;

            $profitData = Slip::query()
                ->where('played', true)
                ->where('status', '!=', 'pending')
                ->selectRaw("
                    SUM(
                        CASE
                            WHEN status = 'won' THEN (stake * odds) - stake
                            WHEN status = 'lost' THEN -stake
                            ELSE 0
                        END
                    ) as profit
                ")
                ->first();

            $totalProfitData = Slip::query()
                ->where('status', '!=', 'pending')
                ->selectRaw("
                    SUM(
                        CASE
                            WHEN status = 'won' THEN (stake * odds) - stake
                            WHEN status = 'lost' THEN -stake
                            ELSE 0
                        END
                    ) as profit
                ")
                ->first();

            $profit = number_format((float) $profitData->profit, 2, '.', '');
            $totalProfit = number_format((float) $totalProfitData->profit, 2, '.', '');

            return [
                'profit' => $profit,
                'total_profit' => $totalProfit,
                'accuracy' => $accuracy,
                'total_accuracy' => $totalAccuracy,
                'expert_pay' => $profit ? round($profit * 0.15, 2) : 0,
            ];
        } catch (\Throwable $exception) {
            \Log::error('Error while getting stats:');
            \Log::error($exception);

            return [];
        }
    }
}
