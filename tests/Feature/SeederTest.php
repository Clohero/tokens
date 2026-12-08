<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_twice_does_not_create_duplicates(): void
    {
        $this->seed();
        $first = [Category::count(), User::count(), Expense::count()];

        $this->seed();
        $second = [Category::count(), User::count(), Expense::count()];

        $this->assertSame([6, 3, 150], $first);
        $this->assertSame($first, $second);
    }

    public function test_seeded_data_demonstrates_overrun_and_warning(): void
    {
        $this->seed();

        $response = $this->actingAs(User::first())->get(route('dashboard'));
        $rows = $response->viewData('withLimit')->keyBy(fn ($row) => $row['category']->slug);

        $this->assertSame('danger', $rows['chat']['status']);
        $this->assertSame('warning', $rows['domashnee-zadanie']['status']);
        $this->assertSame('lichnye-interesy', $response->viewData('noLimit')->first()['category']->slug);
    }
}
