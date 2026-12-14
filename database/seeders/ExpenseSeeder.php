<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Seeder;

class ExpenseSeeder extends Seeder
{
    public function run()
    {
        // Если траты уже есть, второй раз ничего не добавляем
        if (Expense::count() > 0) {
            return;
        }

        $users = User::all();
        $categories = Category::all();
        $chat = Category::where('slug', 'chat')->first();
        $homework = Category::where('slug', 'domashnee-zadanie')->first();

        foreach ($users as $user) {
            // «Чат»: лимит 3000, тратим 3450 (перерасход)
            foreach ([1200, 1100, 1150] as $amount) {
                Expense::factory()->create([
                    'user_id' => $user->id,
                    'category_id' => $chat->id,
                    'amount' => $amount,
                    'spent_at' => now()->startOfMonth()->addDays(rand(0, now()->day - 1)),
                ]);
            }

            // «Домашнее задание»: лимит 30000, тратим 25500 (это 85%)
            foreach ([5000, 5000, 5000, 5000, 5500] as $amount) {
                Expense::factory()->create([
                    'user_id' => $user->id,
                    'category_id' => $homework->id,
                    'amount' => $amount,
                    'spent_at' => now()->startOfMonth()->addDays(rand(0, now()->day - 1)),
                ]);
            }
        }

        // Остальные траты: случайные, всего должно стать 150
        $from = now()->startOfMonth()->subMonths(2);
        $endOfLastMonth = now()->startOfMonth()->subDay();
        $left = 150 - Expense::count();

        for ($i = 0; $i < $left; $i++) {
            $category = $categories->random();

            if ($category->id == $chat->id || $category->id == $homework->id) {
                // в этих двух категориях текущий месяц уже заполнен, берём прошлые месяцы
                $date = fake()->dateTimeBetween($from, $endOfLastMonth);
            } else {
                $date = fake()->dateTimeBetween($from, 'now');
            }

            Expense::factory()->create([
                'user_id' => $users->random()->id,
                'category_id' => $category->id,
                'spent_at' => $date,
            ]);
        }
    }
}
