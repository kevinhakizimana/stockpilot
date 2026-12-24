<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockLocation;
use App\Models\StockMovement;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $products = Product::ownedBy($userId)->with(['balances.location'])->orderBy('name')->get()->map(fn (Product $product) => $this->presentProduct($product));
        $locations = StockLocation::where('user_id', $userId)->where('active', true)->orderBy('name')->get();
        $movements = StockMovement::where('user_id', $userId)->with(['product:id,name,sku', 'location:id,name,code', 'destination:id,name,code'])->latest()->limit(12)->get();

        return response()->json([
            'products' => $products,
            'locations' => $locations,
            'movements' => $movements,
            'summary' => [
                'skuCount' => $products->count(),
                'lowStockCount' => $products->filter(fn ($product) => $product['low_stock'])->count(),
                'onHandUnits' => $products->sum('on_hand'),
                'inventoryValue' => $products->sum(fn ($product) => $product['on_hand'] * (float) $product['unit_cost']),
            ],
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $data = $request->validate(['sku' => ['required', 'string', 'max:80'], 'name' => ['required', 'string', 'max:180'], 'category' => ['nullable', 'string', 'max:100'], 'unit' => ['required', 'string', 'max:24'], 'reorder_point' => ['required', 'numeric', 'min:0', 'max:999999999.999'], 'unit_cost' => ['required', 'numeric', 'min:0', 'max:999999999.99'], 'description' => ['nullable', 'string', 'max:4000']]);
        $data += $request->validate(['selling_price'=>['sometimes','numeric','min:0','max:999999.99'],
            'tax_basis_points'=>['sometimes','integer','min:0','max:10000'],
            'barcode'=>['nullable','string','max:80',Rule::unique('products','barcode')->where('user_id',$request->user()->id)],
            'active'=>['sometimes','boolean']]);
        $product = Product::create([...$data, 'user_id' => $request->user()->id, 'category' => $data['category'] ?? 'General']);
        return response()->json($this->presentProduct($product->load('balances.location')), 201);
    }

    public function updateProduct(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->user_id === $request->user()->id, 404);
        $data = $request->validate(['sku' => ['sometimes', 'required', 'string', 'max:80', Rule::unique('products', 'sku')->where('user_id', $request->user()->id)->ignore($product->id)], 'name' => ['sometimes', 'required', 'string', 'max:180'], 'category' => ['sometimes', 'string', 'max:100'], 'unit' => ['sometimes', 'required', 'string', 'max:24'], 'reorder_point' => ['sometimes', 'numeric', 'min:0'], 'unit_cost' => ['sometimes', 'numeric', 'min:0'], 'description' => ['nullable', 'string', 'max:4000']]);
        $data += $request->validate(['selling_price'=>['sometimes','numeric','min:0','max:999999.99'],
            'tax_basis_points'=>['sometimes','integer','min:0','max:10000'],
            'barcode'=>['nullable','string','max:80',Rule::unique('products','barcode')->where('user_id',$request->user()->id)->ignore($product->id)],
            'active'=>['sometimes','boolean']]);
        $product->update($data);
        return response()->json($this->presentProduct($product->fresh('balances.location')));
    }

    public function locations(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:140'], 'code' => ['required', 'string', 'max:40', Rule::unique('stock_locations', 'code')->where('user_id', $request->user()->id)], 'address' => ['nullable', 'string', 'max:255']]);
        return response()->json(StockLocation::create([...$data, 'user_id' => $request->user()->id]), 201);
    }

    public function adjust(Request $request): JsonResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer'], 'location_id' => ['required', 'integer'], 'type' => ['required', Rule::in(['receive', 'issue'])], 'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999'], 'reference' => ['nullable', 'string', 'max:120'], 'note' => ['nullable', 'string', 'max:2000']]);
        $quantity = round((float) $data['quantity'], 3);
        if ($quantity <= 0) throw ValidationException::withMessages(['quantity' => 'Enter a quantity of at least 0.001.']);

        $movement = DB::transaction(function () use ($request, $data, $quantity) {
            $product = Product::ownedBy($request->user()->id)->whereKey($data['product_id'])->lockForUpdate()->firstOrFail();
            $location = StockLocation::where('user_id', $request->user()->id)->whereKey($data['location_id'])->where('active', true)->firstOrFail();
            $balance = StockBalance::firstOrCreate(['product_id' => $product->id, 'location_id' => $location->id], ['quantity' => 0]);
            $balance = StockBalance::whereKey($balance->id)->lockForUpdate()->firstOrFail();
            $next = round((float) $balance->quantity + ($data['type'] === 'receive' ? $quantity : -$quantity), 3);
            if ($next < 0) throw ValidationException::withMessages(['quantity' => 'This issue would make on-hand stock negative.']);
            $balance->update(['quantity' => $next]);
            return StockMovement::create(['user_id' => $request->user()->id, 'product_id' => $product->id, 'location_id' => $location->id, 'type' => $data['type'], 'quantity' => $quantity, 'reference' => $data['reference'] ?? null, 'note' => $data['note'] ?? null]);
        });
        return response()->json($movement->load(['product:id,name,sku', 'location:id,name,code']), 201);
    }

    public function transfer(Request $request): JsonResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer'], 'source_location_id' => ['required', 'integer', 'different:destination_location_id'], 'destination_location_id' => ['required', 'integer', 'different:source_location_id'], 'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999'], 'reference' => ['nullable', 'string', 'max:120'], 'note' => ['nullable', 'string', 'max:2000']]);
        $quantity = round((float) $data['quantity'], 3);
        if ($quantity <= 0) throw ValidationException::withMessages(['quantity' => 'Enter a quantity of at least 0.001.']);
        $movement = DB::transaction(function () use ($request, $data, $quantity) {
            $product = Product::ownedBy($request->user()->id)->whereKey($data['product_id'])->lockForUpdate()->firstOrFail();
            $locations = StockLocation::where('user_id', $request->user()->id)->whereIn('id', [$data['source_location_id'], $data['destination_location_id']])->where('active', true)->orderBy('id')->get()->keyBy('id');
            if ($locations->count() !== 2) throw ValidationException::withMessages(['destination_location_id' => 'Both locations must be active and belong to your account.']);
            $balances = collect([$data['source_location_id'], $data['destination_location_id']])->map(function ($locationId) use ($product) {
                $row = StockBalance::firstOrCreate(['product_id' => $product->id, 'location_id' => $locationId], ['quantity' => 0]);
                return StockBalance::whereKey($row->id)->lockForUpdate()->firstOrFail();
            });
            $source = $balances->firstWhere('location_id', (int) $data['source_location_id']);
            $destination = $balances->firstWhere('location_id', (int) $data['destination_location_id']);
            if ((float) $source->quantity < $quantity) throw ValidationException::withMessages(['quantity' => 'Transfer quantity exceeds stock at the source location.']);
            $source->update(['quantity' => round((float) $source->quantity - $quantity, 3)]);
            $destination->update(['quantity' => round((float) $destination->quantity + $quantity, 3)]);
            return StockMovement::create(['user_id' => $request->user()->id, 'product_id' => $product->id, 'location_id' => $data['source_location_id'], 'destination_location_id' => $data['destination_location_id'], 'type' => 'transfer', 'quantity' => $quantity, 'reference' => $data['reference'] ?? null, 'note' => $data['note'] ?? null, 'transfer_id' => (string) Str::uuid()]);
        });
        return response()->json($movement->load(['product:id,name,sku', 'location:id,name,code', 'destination:id,name,code']), 201);
    }

    private function presentProduct(Product $product): array
    {
        $onHand = (float) ($product->balances?->sum(fn (StockBalance $balance) => (float) $balance->quantity) ?? 0);
        return [...$product->toArray(), 'on_hand' => $onHand, 'low_stock' => $onHand <= (float) $product->reorder_point, 'stock_by_location' => $product->balances?->map(fn (StockBalance $balance) => ['location' => $balance->location?->name, 'code' => $balance->location?->code, 'quantity' => (float) $balance->quantity])->values()->all() ?? []];
    }
}
