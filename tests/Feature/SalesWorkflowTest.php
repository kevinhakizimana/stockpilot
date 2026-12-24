<?php
namespace Tests\Feature;
use App\Models\Product;
use App\Models\StockLocation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class SalesWorkflowTest extends TestCase {
    use RefreshDatabase;
    public function test_checkout_payment_return_and_reporting(): void {
        $user = User::factory()->create(); $this->actingAs($user);
        $p = Product::create(['user_id'=>$user->id,'sku'=>'A1','name'=>'Rice','unit'=>'kg','reorder_point'=>1,'unit_cost'=>4,'selling_price'=>10,'tax_basis_points'=>1000]);
        $location = StockLocation::create(['user_id'=>$user->id,'name'=>'Warehouse','code'=>'WH']);
        $this->postJson('/api/stock/adjust',['product_id'=>$p->id,'location_id'=>$location->id,'type'=>'receive','quantity'=>10])->assertCreated();
        $sale = $this->postJson('/api/sales',['location_id'=>$location->id,'lines'=>[['product_id'=>$p->id,'quantity'=>2]],
            'payment_method'=>'cash','payment_cents'=>1000])->assertCreated()->json();
        $this->assertEquals(2200,$sale['total_cents']);
        $this->assertEquals(1200,$sale['balance_cents']);
        $this->postJson('/api/sales/'.$sale['id'].'/payments',['method'=>'cash','amount_cents'=>1200])->assertOk();
        $returned = $this->postJson('/api/sales/'.$sale['id'].'/returns',['line_id'=>$sale['lines'][0]['id'],'quantity'=>1])->assertOk()->json();
        $this->assertEquals(-1100,$returned['balance_cents']);
        $this->postJson('/api/sales/'.$sale['id'].'/refunds',['method'=>'cash','amount_cents'=>1100])->assertOk();
        $this->getJson('/api/sales-report')->assertOk()->assertJsonPath('net_revenue_cents',1000)->assertJsonPath('gross_profit_cents',600);
    }
}
