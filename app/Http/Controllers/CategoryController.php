<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function create()
    {
        return view('categories.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|max:255|unique:categories,name',
            'monthly_limit' => 'nullable|integer|min:1',
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [], [
            'name' => 'Название',
            'monthly_limit' => 'Месячный лимит',
            'color' => 'Цвет',
        ]);

        // slug должен быть уникальным: если такой уже есть, добавляем номер
        $slug = Str::slug($data['name'], '-', 'ru');
        $base = $slug;
        $i = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i;
            $i++;
        }
        $data['slug'] = $slug;

        Category::create($data);

        return redirect()->route('dashboard')->with('success', 'Категория добавлена');
    }
}
