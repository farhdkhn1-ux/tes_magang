<?php

namespace App\Services;

use App\Models\CoaCategory;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ProfitLossService
{
    public function generate(?string $startMonth = null, ?string $endMonth = null, ?int $userId = null): array
    {
        [$start, $end] = $this->resolvePeriod($startMonth, $endMonth, $userId);
        $months = $this->buildMonthList($start, $end);

        $startDate = $start->copy()->startOfMonth()->toDateString();
        $endDate = $end->copy()->endOfMonth()->toDateString();

        $driver = DB::connection()->getDriverName();
        $periodExpr = match ($driver) {
            'sqlite' => "strftime('%Y-%m', transactions.transaction_date)",
            'pgsql' => "TO_CHAR(transactions.transaction_date, 'YYYY-MM')",
            default => "DATE_FORMAT(transactions.transaction_date, '%Y-%m')",
        };

        // Income categories sum credit; expense categories sum debit.
        $aggregated = DB::table('transactions')
            ->join('coas', 'transactions.coa_id', '=', 'coas.id')
            ->join('coa_categories', 'coas.coa_category_id', '=', 'coa_categories.id')
            ->when($userId !== null, fn ($q) => $q->where('transactions.user_id', $userId))
            ->whereBetween('transactions.transaction_date', [$startDate, $endDate])
            ->selectRaw("{$periodExpr} as period")
            ->selectRaw('coa_categories.id as category_id')
            ->selectRaw("SUM(CASE WHEN coa_categories.type = 'income' THEN transactions.credit ELSE transactions.debit END) as total_amount")
            ->groupByRaw("{$periodExpr}, coa_categories.id")
            ->get();

        $matrix = [];
        foreach ($aggregated as $row) {
            $matrix[$row->category_id][$row->period] = (float) $row->total_amount;
        }

        $categories = CoaCategory::query()
            ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
            ->orderByRaw("CASE WHEN type = 'income' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        $incomeCategories = [];
        $expenseCategories = [];
        $incomeTotals = array_fill_keys($months, 0.0);
        $expenseTotals = array_fill_keys($months, 0.0);

        foreach ($categories as $category) {
            $amounts = [];
            $rowTotal = 0.0;

            foreach ($months as $month) {
                $amount = $matrix[$category->id][$month] ?? 0.0;
                $amounts[$month] = $amount;
                $rowTotal += $amount;

                if ($category->type === CoaCategory::TYPE_INCOME) {
                    $incomeTotals[$month] += $amount;
                } else {
                    $expenseTotals[$month] += $amount;
                }
            }

            $entry = [
                'id' => $category->id,
                'name' => $category->name,
                'type' => $category->type,
                'amounts' => $amounts,
                'total' => $rowTotal,
            ];

            if ($category->type === CoaCategory::TYPE_INCOME) {
                $incomeCategories[] = $entry;
            } else {
                $expenseCategories[] = $entry;
            }
        }

        $netIncomeAmounts = [];
        foreach ($months as $month) {
            $netIncomeAmounts[$month] = $incomeTotals[$month] - $expenseTotals[$month];
        }

        $incomeGrandTotal = array_sum($incomeTotals);
        $expenseGrandTotal = array_sum($expenseTotals);

        return [
            'period' => [
                'start' => $start->format('Y-m'),
                'end' => $end->format('Y-m'),
            ],
            'months' => $months,
            'income' => [
                'categories' => $incomeCategories,
                'totals' => $incomeTotals,
                'grand_total' => $incomeGrandTotal,
            ],
            'expense' => [
                'categories' => $expenseCategories,
                'totals' => $expenseTotals,
                'grand_total' => $expenseGrandTotal,
            ],
            'net_income' => [
                'amounts' => $netIncomeAmounts,
                'grand_total' => $incomeGrandTotal - $expenseGrandTotal,
            ],
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolvePeriod(?string $startMonth, ?string $endMonth, ?int $userId): array
    {
        if (! $startMonth && ! $endMonth) {
            $bounds = Transaction::query()
                ->when($userId !== null, fn ($q) => $q->where('user_id', $userId))
                ->selectRaw('MIN(transaction_date) as min_date, MAX(transaction_date) as max_date')
                ->first();

            if ($bounds?->min_date && $bounds?->max_date) {
                return [
                    Carbon::parse($bounds->min_date)->startOfMonth(),
                    Carbon::parse($bounds->max_date)->startOfMonth(),
                ];
            }

            $now = Carbon::now()->startOfMonth();

            return [$now, $now->copy()];
        }

        $start = Carbon::createFromFormat('Y-m', $startMonth ?? $endMonth)->startOfMonth();
        $end = Carbon::createFromFormat('Y-m', $endMonth ?? $startMonth)->startOfMonth();

        return [$start, $end];
    }

    /**
     * @return list<string>
     */
    private function buildMonthList(Carbon $start, Carbon $end): array
    {
        $months = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $months[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        return $months;
    }
}
