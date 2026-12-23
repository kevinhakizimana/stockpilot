<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchasingTest extends TestCase
{
    use RefreshDatabase;
    public function test_order_receipt_updates_stock_once(): void {
        $user = User::factory()->create();
        $this->actingAs($user);
        $product = Product::create(['user_id' => $user->id, 'sku' => 'P1', 'name' => 'Paper', 'unit' => 'box', 'reorder_point' => 2, 'unit_cost' => 10]);
        $location = StockLocation::create(['user_id' => $user->id, 'name' => 'Warehouse', 'code' => 'WH']);
        $supplier = $this->postJson('/api/suppliers', ['name' => 'Paper Co'])->assertCreated()->json('id');
        $order = $this->postJson('/api/purchase-orders', ['supplier_id' => $supplier, 'product_id' => $product->id, 'quantity' => 12.5, 'unit_cost' => 10])->assertCreated()->json('id');
        $this->patchJson("/api/purchase-orders/{$order}", ['status' => 'ordered'])->assertOk();
        $this->patchJson("/api/purchase-orders/{$order}", ['status' => 'received', 'location_id' => $location->id])->assertOk();
        $this->patchJson("/api/purchase-orders/{$order}", ['status' => 'received', 'location_id' => $location->id])->assertConflict();
        $this->assertSame('12.500', StockBalance::where('product_id', $product->id)->value('quantity'));
        $this->assertDatabaseCount('stock_movements', 1);
    }
}
