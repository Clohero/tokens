<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    private function validData(Category $category, array $override = []): array
    {
        return array_merge([
            'category_id' => $category->id,
            'amount' => 1500,
            'description' => 'Проверка кода',
            'spent_at' => now()->toDateString(),
        ], $override);
    }

    public function test_user_can_create_expense_with_valid_data(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($user)->post(route('expenses.store'), $this->validData($category));

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success', 'Трата добавлена');
        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseHas('expenses', [
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 1500,
            'description' => 'Проверка кода',
        ]);
    }

    public function test_zero_amount_is_rejected(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('expenses.store'), $this->validData($category, ['amount' => 0]));

        $response->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_future_date_is_rejected_with_russian_message(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($user)->post(
            route('expenses.store'),
            $this->validData($category, ['spent_at' => now()->addDay()->toDateString()])
        );

        $response->assertSessionHasErrors(['spent_at' => 'Дата траты не может быть в будущем.']);
        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_date_before_start_of_year_is_rejected(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($user)->post(
            route('expenses.store'),
            $this->validData($category, ['spent_at' => now()->startOfYear()->subDay()->toDateString()])
        );

        $response->assertSessionHasErrors(['spent_at' => 'Дата траты не может быть раньше начала текущего года.']);
    }

    public function test_user_can_update_own_expense(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $expense = Expense::factory()->create(['user_id' => $user->id, 'category_id' => $category->id, 'amount' => 100]);

        $response = $this->actingAs($user)
            ->put(route('expenses.update', $expense), $this->validData($category, ['amount' => 777]));

        $response->assertRedirect(route('expenses.index'));
        $response->assertSessionHas('success', 'Трата обновлена');
        $this->assertSame(777, $expense->fresh()->amount);
    }

    public function test_user_can_delete_own_expense(): void
    {
        $user = User::factory()->create();
        $expense = Expense::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->delete(route('expenses.destroy', $expense));

        $response->assertRedirect(route('expenses.index'));
        $response->assertSessionHas('success', 'Трата удалена');
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    public function test_user_cannot_delete_foreign_expense(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $expense = Expense::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($stranger)
            ->delete(route('expenses.destroy', $expense))
            ->assertForbidden();

        $this->assertDatabaseHas('expenses', ['id' => $expense->id]);
    }

    public function test_user_cannot_edit_or_update_foreign_expense(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $category = Category::factory()->create();
        $expense = Expense::factory()->create(['user_id' => $owner->id, 'category_id' => $category->id, 'amount' => 100]);

        $this->actingAs($stranger)->get(route('expenses.edit', $expense))->assertForbidden();
        $this->actingAs($stranger)
            ->put(route('expenses.update', $expense), $this->validData($category, ['amount' => 999]))
            ->assertForbidden();

        $this->assertSame(100, $expense->fresh()->amount);
    }

    public function test_index_shows_only_own_expenses_with_pagination_by_20(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::factory()->create();

        Expense::factory()->count(25)->create(['user_id' => $user->id, 'category_id' => $category->id]);
        Expense::factory()->count(3)->create(['user_id' => $other->id, 'category_id' => $category->id]);

        $response = $this->actingAs($user)->get(route('expenses.index'));

        $response->assertOk();
        $this->assertSame(25, $response->viewData('expenses')->total());
        $this->assertCount(20, $response->viewData('expenses'));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('expenses.index'))->assertRedirect(route('login'));
    }
}
