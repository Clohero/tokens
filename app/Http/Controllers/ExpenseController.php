<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'category_id' => 'nullable|integer',
            'month' => 'nullable|date_format:Y-m',
        ]);

        $expenses = Expense::with('category')->where('user_id', auth()->id());

        if ($request->filled('category_id')) {
            $expenses->where('category_id', $request->category_id);
        }

        if ($request->filled('month')) {
            $expenses->whereYear('spent_at', substr($request->month, 0, 4))
                ->whereMonth('spent_at', substr($request->month, 5, 2));
        }

        $expenses = $expenses->orderBy('spent_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('expenses.index', [
            'expenses' => $expenses,
            'categories' => Category::orderBy('name')->get(),
            'filters' => $request->only(['category_id', 'month']),
        ]);
    }

    public function create()
    {
        return view('expenses.create', [
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'amount' => 'required|integer|min:1',
            'description' => 'nullable|max:255',
            'spent_at' => 'required|date|before_or_equal:today|after_or_equal:' . now()->startOfYear()->toDateString(),
        ]);

        $data['user_id'] = auth()->id();
        Expense::create($data);

        return redirect()->route('dashboard')->with('success', 'Трата добавлена');
    }

    public function show(Expense $expense)
    {
        abort_if($expense->user_id != auth()->id(), 403);

        return view('expenses.show', ['expense' => $expense]);
    }

    public function edit(Expense $expense)
    {
        abort_if($expense->user_id != auth()->id(), 403);

        return view('expenses.edit', [
            'expense' => $expense,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Expense $expense)
    {
        abort_if($expense->user_id != auth()->id(), 403);

        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'amount' => 'required|integer|min:1',
            'description' => 'nullable|max:255',
            'spent_at' => 'required|date|before_or_equal:today|after_or_equal:' . now()->startOfYear()->toDateString(),
        ]);

        $expense->update($data);

        return redirect()->route('expenses.index')->with('success', 'Трата обновлена');
    }

    public function destroy(Expense $expense)
    {
        abort_if($expense->user_id != auth()->id(), 403);

        $expense->delete();

        return redirect()->route('expenses.index')->with('success', 'Трата удалена');
    }
}
