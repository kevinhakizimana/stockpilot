<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpenseWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_expenses_can_be_filtered_updated_and_deleted(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $expense = $this->postJson('/api/expenses', [
            'description' => 'Warehouse rent', 'category' => 'Rent',
            'amount_cents' => 120000, 'spent_on' => '2026-12-01',
        ])->assertCreated()->json();
        $this->getJson('/api/expenses?from=2026-12-01&to=2026-12-31')
            ->assertOk()->assertJsonPath('total_cents', 120000)->assertJsonCount(1, 'expenses.data');
        $this->getJson('/api/expenses?from=2027-01-01')->assertOk()->assertJsonPath('total_cents', 0);
        $this->patchJson('/api/expenses/'.$expense['id'], [
            'description' => 'Warehouse rent', 'category' => 'Rent',
            'amount_cents' => 125000, 'spent_on' => '2026-12-01',
        ])->assertOk()->assertJsonPath('amount_cents', 125000);
        $this->deleteJson('/api/expenses/'.$expense['id'])->assertNoContent();
        $this->getJson('/api/expenses')->assertOk()->assertJsonPath('total_cents', 0);
    }

}
