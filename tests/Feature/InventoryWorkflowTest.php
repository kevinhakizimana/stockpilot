<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Product $product;
    private StockLocation $north;
    private StockLocation $south;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->actingAs($this->owner);
        $this->product = Product::create(['user_id' => $this->owner->id, 'sku' => 'OAT-001', 'name' => 'Rolled oats', 'category' => 'Grains', 'unit' => 'kg', 'reorder_point' => 10, 'unit_cost' => 3.50]);
        $this->north = StockLocation::create(['user_id' => $this->owner->id, 'name' => 'North warehouse', 'code' => 'NORTH']);
        $this->south = StockLocation::create(['user_id' => $this->owner->id, 'name' => 'South shop', 'code' => 'SOUTH']);
    }

    public function test_receipt_and_issue_update_balance_and_write_history(): void
    {
        $this->postJson('/api/stock/adjust', ['product_id' => $this->product->id, 'location_id' => $this->north->id, 'type' => 'receive', 'quantity' => 25.5, 'reference' => 'PO-104'])
            ->assertCreated()->assertJsonPath('type', 'receive');

        $this->postJson('/api/stock/adjust', ['product_id' => $this->product->id, 'location_id' => $this->north->id, 'type' => 'issue', 'quantity' => 4.25, 'reference' => 'JOB-18'])
            ->assertCreated()->assertJsonPath('type', 'issue');

        $this->assertSame('21.250', StockBalance::where('product_id', $this->product->id)->where('location_id', $this->north->id)->value('quantity'));
        $this->assertSame(2, StockMovement::where('product_id', $this->product->id)->count());
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('summary.skuCount', 1)->assertJsonPath('summary.lowStockCount', 0);
    }

    public function test_issue_cannot_make_stock_negative(): void
    {
        $this->postJson('/api/stock/adjust', ['product_id' => $this->product->id, 'location_id' => $this->north->id, 'type' => 'issue', 'quantity' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertDatabaseMissing('stock_balances', ['product_id' => $this->product->id, 'location_id' => $this->north->id]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_transfer_is_atomic_and_preserves_total_stock(): void
    {
        $this->postJson('/api/stock/adjust', ['product_id' => $this->product->id, 'location_id' => $this->north->id, 'type' => 'receive', 'quantity' => 30])->assertCreated();
        $this->postJson('/api/stock/transfer', ['product_id' => $this->product->id, 'source_location_id' => $this->north->id, 'destination_location_id' => $this->south->id, 'quantity' => 12.5])->assertCreated()->assertJsonPath('type', 'transfer');

        $this->assertSame('17.500', StockBalance::where('product_id', $this->product->id)->where('location_id', $this->north->id)->value('quantity'));
        $this->assertSame('12.500', StockBalance::where('product_id', $this->product->id)->where('location_id', $this->south->id)->value('quantity'));
        $this->assertSame('30.000', number_format((float) StockBalance::where('product_id', $this->product->id)->sum('quantity'), 3, '.', ''));
    }

    public function test_transfer_rejects_foreign_products_and_insufficient_source_stock(): void
    {
        $other = User::factory()->create();
        $foreign = Product::create(['user_id' => $other->id, 'sku' => 'OTHER-1', 'name' => 'Foreign item', 'unit' => 'unit', 'reorder_point' => 0, 'unit_cost' => 0]);
        $payload = ['product_id' => $foreign->id, 'source_location_id' => $this->north->id, 'destination_location_id' => $this->south->id, 'quantity' => 1];
        $this->postJson('/api/stock/transfer', $payload)->assertNotFound();

        $payload['product_id'] = $this->product->id;
        $this->postJson('/api/stock/transfer', $payload)->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame('0.000', number_format((float) StockBalance::sum('quantity'), 3, '.', ''));
    }

    public function test_products_and_locations_are_scoped_to_the_signed_in_user(): void
    {
        $other = User::factory()->create();
        $this->actingAs($other)->getJson('/api/dashboard')->assertOk()->assertJsonPath('summary.skuCount', 0);
        $this->actingAs($other)->patchJson('/api/products/'.$this->product->id, ['name' => 'Hijacked item'])->assertNotFound();
    }
}
