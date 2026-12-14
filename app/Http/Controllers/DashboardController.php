<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;

class DashboardController extends Controller
{
    public function index()
    {
        $withLimit = [];
        $noLimit = [];

        foreach (Category::orderBy('name')->get() as $category) {
            $spent = (int) Expense::where('user_id', auth()->id())
                ->where('category_id', $category->id)
                ->whereYear('spent_at', now()->year)
                ->whereMonth('spent_at', now()->month)
                ->sum('amount');

            $limit = $category->monthly_limit;

            if ($limit === null) {
                $noLimit[] = [
                    'category' => $category,
                    'spent' => $spent,
                    'limit' => null,
                    'remaining' => null,
                    'percent' => null,
                    'status' => 'no_limit',
                ];
                continue;
            }

            $percent = $spent * 100 / $limit;

            if ($percent > 100) {
                $status = 'danger';
            } elseif ($percent >= 80) {
                $status = 'warning';
            } else {
                $status = 'ok';
            }

            $withLimit[] = [
                'category' => $category,
                'spent' => $spent,
                'limit' => $limit,
                'remaining' => $limit - $spent,
                'percent' => (int) $percent,
                'status' => $status,
            ];
        }

        return view('dashboard', [
            'withLimit' => collect($withLimit),
            'noLimit' => collect($noLimit),
            'month' => now()->format('m.Y'),
        ]);
    }
}
