<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockLocation;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PurchasingController extends Controller
{
    public function index(Request $request) {
        $id = $request->user()->id;
        return response()->json([
            'suppliers' => DB::table('suppliers')->where('user_id', $id)->orderBy('name')->get(),
            'orders' => DB::table('purchase_orders as o')->join('suppliers as s', 's.id', '=', 'o.supplier_id')
                ->join('products as p', 'p.id', '=', 'o.product_id')->where('o.user_id', $id)
                ->select('o.*', 's.name as supplier_name', 'p.name as product_name', 'p.sku')->orderByDesc('o.id')->get(),
        ]);
    }
    public function supplier(Request $request) {
        $id = $request->user()->id;
        $data = $request->validate(['name' => ['required','string','max:160',Rule::unique('suppliers')->where('user_id', $id)], 'email' => ['nullable','email','max:255']]);
        $key = DB::table('suppliers')->insertGetId($data + ['user_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(DB::table('suppliers')->find($key), 201);
    }
    public function order(Request $request) {
        $id = $request->user()->id;
        $data = $request->validate([
            'supplier_id' => ['required','integer',Rule::exists('suppliers','id')->where('user_id', $id)],
            'product_id' => ['required','integer',Rule::exists('products','id')->where('user_id', $id)],
            'quantity' => ['required','numeric','min:0.001','max:999999999.999'],
            'unit_cost' => ['required','numeric','min:0','max:999999999.99'],
            'expected_on' => ['nullable','date_format:Y-m-d'],
        ]);
        $key = DB::table('purchase_orders')->insertGetId($data + ['user_id' => $id, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(DB::table('purchase_orders')->find($key), 201);
    }
    public function transition(Request $request, int $order) {
        $data = $request->validate(['status' => ['required', Rule::in(['ordered','cancelled','received'])], 'location_id' => ['required_if:status,received','nullable','integer']]);
        $id = $request->user()->id;
        return DB::transaction(function () use ($id, $order, $data) {
            $row = DB::table('purchase_orders')->where('user_id', $id)->where('id', $order)->lockForUpdate()->first();
            abort_unless($row, 404);
            $allowed = ['draft' => ['ordered','cancelled'], 'ordered' => ['received','cancelled'], 'received' => [], 'cancelled' => []];
            abort_unless(in_array($data['status'], $allowed[$row->status], true), 409, 'This status change is not permitted.');
            if ($data['status'] === 'received') {
                $product = Product::ownedBy($id)->whereKey($row->product_id)->lockForUpdate()->firstOrFail();
                $location = StockLocation::where('user_id', $id)->where('active', true)->whereKey($data['location_id'])->firstOrFail();
                $balance = StockBalance::firstOrCreate(['product_id' => $product->id, 'location_id' => $location->id], ['quantity' => 0]);
                $balance = StockBalance::whereKey($balance->id)->lockForUpdate()->firstOrFail();
                $balance->update(['quantity' => round((float) $balance->quantity + (float) $row->quantity, 3)]);
                StockMovement::create(['user_id' => $id, 'product_id' => $product->id, 'location_id' => $location->id,
                    'type' => 'receive', 'quantity' => $row->quantity, 'reference' => 'PO-'.$order]);
            }
            DB::table('purchase_orders')->where('id', $order)->update(['status' => $data['status'], 'updated_at' => now()]);
            return response()->json(DB::table('purchase_orders')->find($order));
        });
    }
}
