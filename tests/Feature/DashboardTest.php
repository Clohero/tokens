<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    /** Достаёт строку дашборда по категории из данных, переданных в шаблон. */
    private function rowFor($response, Category $category): array
    {
        $rows = $response->viewData('withLimit')->concat($response->viewData('noLimit'));

        return $rows->first(fn ($row) => $row['category']->id === $category->id);
    }

    private function spend(User $user, Category $category, int $amount, $date = null): void
    {
        Expense::factory()->create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => $amount,
            'spent_at' => ($date ?? now())->toDateString(),
        ]);
    }

    public function test_aggregation_sums_only_current_month_of_current_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::factory()->create(['monthly_limit' => 10000]);

        foreach ([1000, 2000, 3000] as $amount) {
            $this->spend($user, $category, $amount);
        }
        // Не должны попасть в сумму: чужая трата и трата прошлого месяца
        $this->spend($other, $category, 5000);
        $this->spend($user, $category, 7000, now()->subMonthNoOverflow());

        $response = $this->actingAs($user)->get(route('dashboard'));
        $row = $this->rowFor($response, $category);

        $response->assertOk();
        $this->assertSame(6000, $row['spent']);
        $this->assertSame(4000, $row['remaining']);
        $this->assertSame(60, $row['percent']);
        $this->assertSame('ok', $row['status']);
    }

    public function test_overrun_gives_danger_status_and_negative_remaining(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['monthly_limit' => 3000]);
        $this->spend($user, $category, 3450);

        $row = $this->rowFor($this->actingAs($user)->get(route('dashboard')), $category);

        $this->assertSame('danger', $row['status']);
        $this->assertSame(-450, $row['remaining']);
        $this->assertSame(115, $row['percent']);
    }

    public function test_status_boundaries(): void
    {
        $category = Category::factory()->create(['monthly_limit' => 1000]);

        // потрачено => ожидаемый статус
        $cases = [799 => 'ok', 800 => 'warning', 1000 => 'warning', 1001 => 'danger'];

        foreach ($cases as $spent => $expected) {
            $user = User::factory()->create();
            $this->spend($user, $category, $spent);

            $row = $this->rowFor($this->actingAs($user)->get(route('dashboard')), $category);

            $this->assertSame($expected, $row['status'], "При {$spent} из 1000 ожидался статус {$expected}");
        }
    }

    public function test_category_without_limit_is_shown_in_separate_block(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['monthly_limit' => null]);
        $this->spend($user, $category, 500);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $row = $this->rowFor($response, $category);

        $this->assertSame('no_limit', $row['status']);
        $this->assertNull($row['percent']);
        $this->assertSame(500, $row['spent']);
        $this->assertCount(1, $response->viewData('noLimit'));
        $this->assertCount(0, $response->viewData('withLimit'));
    }

    public function test_no_expenses_gives_zero_and_ok(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['monthly_limit' => 10000]);

        $row = $this->rowFor($this->actingAs($user)->get(route('dashboard')), $category);

        $this->assertSame(0, $row['spent']);
        $this->assertSame(0, $row['percent']);
        $this->assertSame('ok', $row['status']);
    }
}
