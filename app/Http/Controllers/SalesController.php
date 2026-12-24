<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockLocation;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SalesController extends Controller
{
    private function cents($value): int { return (int) round((float) $value * 100); }
    private function present(int $id, int $sale) {
        $row = DB::table('sales')->where('user_id',$id)->where('id',$sale)->first();
        abort_unless($row,404);
        $row->lines = DB::table('sale_lines as l')->join('products as p','p.id','=','l.product_id')
            ->where('l.sale_id',$sale)->select('l.*','p.name','p.sku')->get();
        $row->payments = DB::table('sale_payments')->where('sale_id',$sale)->get();
        $row->refunds = DB::table('sale_refunds')->where('sale_id',$sale)->get();
        $row->credit_cents = DB::table('sale_returns as r')->join('sale_lines as l','l.id','=','r.sale_line_id')->where('l.sale_id',$sale)->sum('r.credit_cents');
        $row->paid_cents = $row->payments->sum('amount_cents');
        $row->balance_cents = $row->total_cents - $row->credit_cents - $row->paid_cents + $row->refunds->sum('amount_cents');
        return $row;
    }
    public function index(Request $r) {
        $id = $r->user()->id;
        return response()->json([
            'customers'=>DB::table('customers')->where('user_id',$id)->orderBy('name')->get(),
            'sales'=>DB::table('sales')->where('user_id',$id)->orderByDesc('id')->limit(100)->pluck('id')->map(fn ($sale) => $this->present($id,$sale)),
        ]);
    }
    public function customer(Request $r) {
        $data = $r->validate(['name'=>'required|string|max:160','email'=>'nullable|email|max:255','address'=>'nullable|string|max:255']);
        $key = DB::table('customers')->insertGetId($data + ['user_id'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);
        return response()->json(DB::table('customers')->find($key),201);
    }
    public function report(Request $r) {
        $id = $r->user()->id;
        $lines = DB::table('sale_lines as l')->join('sales as s','s.id','=','l.sale_id')->where('s.user_id',$id)->get(['l.*']);
        $revenue = 0; $cost = 0;
        foreach ($lines as $l) {
            $remaining = (float)$l->quantity - (float)$l->returned_quantity;
            $revenue += (int)round($l->net_cents * $remaining / (float)$l->quantity);
            $cost += (int)round($l->unit_cost_cents * $remaining);
        }
        return response()->json(['net_revenue_cents'=>$revenue,'cost_of_goods_cents'=>$cost,'gross_profit_cents'=>$revenue-$cost]);
    }
    public function create(Request $r) {
        $id = $r->user()->id;
        $d = $r->validate([
            'location_id'=>['required','integer',Rule::exists('stock_locations','id')->where('user_id',$id)->where('active',true)],
            'customer_id'=>['nullable','integer',Rule::exists('customers','id')->where('user_id',$id)],
            'lines'=>'required|array|min:1|max:100','lines.*.product_id'=>'required|integer|distinct',
            'lines.*.quantity'=>'required|numeric|min:0.001|max:1000000',
            'lines.*.discount_cents'=>'nullable|integer|min:0|max:1000000000',
            'payment_method'=>['nullable',Rule::in(['cash','card','bank','other'])],
            'payment_cents'=>'nullable|integer|min:0|max:1000000000000',
        ]);
        $sale = DB::transaction(function () use ($id,$d) {
            $lines = []; $net = 0; $tax = 0;
            foreach (collect($d['lines'])->sortBy('product_id') as $line) {
                $p = Product::ownedBy($id)->whereKey($line['product_id'])->where('active',true)->lockForUpdate()->firstOrFail();
                $qty = round((float)$line['quantity'],3);
                $balance = StockBalance::where('product_id',$p->id)->where('location_id',$d['location_id'])->lockForUpdate()->first();
                if (!$balance || (float)$balance->quantity < $qty) throw ValidationException::withMessages(['lines'=>"Insufficient stock for {$p->name}."]);
                $price = $this->cents($p->selling_price);
                $lineNet = (int)round($price * $qty) - (int)($line['discount_cents'] ?? 0);
                if ($lineNet < 0) throw ValidationException::withMessages(['lines'=>'Discount exceeds line value.']);
                $lineTax = (int)round($lineNet * (int)$p->tax_basis_points / 10000);
                $net += $lineNet; $tax += $lineTax;
                $balance->update(['quantity'=>round((float)$balance->quantity-$qty,3)]);
                $lines[] = ['product_id'=>$p->id,'quantity'=>$qty,'unit_price_cents'=>$price,'unit_cost_cents'=>$this->cents($p->unit_cost),
                    'tax_basis_points'=>(int)$p->tax_basis_points,'net_cents'=>$lineNet,'tax_cents'=>$lineTax];
            }
            $paid = (int)($d['payment_cents'] ?? 0);
            if ($paid > $net+$tax || ($paid > 0 && empty($d['payment_method']))) throw ValidationException::withMessages(['payment_cents'=>'Payment must have a method and cannot exceed the total.']);
            $key = DB::table('sales')->insertGetId(['user_id'=>$id,'location_id'=>$d['location_id'],'customer_id'=>$d['customer_id'] ?? null,
                'invoice_number'=>'SP-'.Str::upper(Str::random(16)),'subtotal_cents'=>$net,'tax_cents'=>$tax,'total_cents'=>$net+$tax,'created_at'=>now(),'updated_at'=>now()]);
            foreach ($lines as $line) {
                DB::table('sale_lines')->insert($line + ['sale_id'=>$key,'created_at'=>now(),'updated_at'=>now()]);
                StockMovement::create(['user_id'=>$id,'product_id'=>$line['product_id'],'location_id'=>$d['location_id'],'type'=>'issue','quantity'=>$line['quantity'],'reference'=>'SALE-'.$key]);
            }
            if ($paid) DB::table('sale_payments')->insert(['sale_id'=>$key,'method'=>$d['payment_method'],'amount_cents'=>$paid,'created_at'=>now(),'updated_at'=>now()]);
            return $key;
        });
        return response()->json($this->present($id,$sale),201);
    }
    public function payment(Request $r, int $sale) {
        $d = $r->validate(['method'=>['required',Rule::in(['cash','card','bank','other'])],'amount_cents'=>'required|integer|min:1|max:1000000000000']);
        $id = $r->user()->id;
        DB::transaction(function () use ($id,$sale,$d) {
            $row = DB::table('sales')->where('user_id',$id)->where('id',$sale)->lockForUpdate()->first(); abort_unless($row,404);
            $balance = $this->present($id,$sale)->balance_cents;
            abort_if($d['amount_cents']>$balance,409,'Payment exceeds balance.');
            DB::table('sale_payments')->insert($d + ['sale_id'=>$sale,'created_at'=>now(),'updated_at'=>now()]);
        });
        return response()->json($this->present($id,$sale));
    }
    public function refund(Request $r, int $sale) {
        $d = $r->validate(['method'=>['required',Rule::in(['cash','card','bank','other'])],'amount_cents'=>'required|integer|min:1|max:1000000000000']);
        $id = $r->user()->id;
        DB::transaction(function () use ($id,$sale,$d) {
            $row = DB::table('sales')->where('user_id',$id)->where('id',$sale)->lockForUpdate()->first(); abort_unless($row,404);
            $balance = $this->present($id,$sale)->balance_cents;
            abort_if($d['amount_cents'] > -$balance,409,'Refund exceeds credit balance.');
            DB::table('sale_refunds')->insert($d + ['sale_id'=>$sale,'created_at'=>now(),'updated_at'=>now()]);
        });
        return response()->json($this->present($id,$sale));
    }
    public function returnLine(Request $r, int $sale) {
        $d = $r->validate(['line_id'=>'required|integer','quantity'=>'required|numeric|min:0.001|max:1000000']);
        $id = $r->user()->id;
        DB::transaction(function () use ($id,$sale,$d) {
            $s = DB::table('sales')->where('user_id',$id)->where('id',$sale)->lockForUpdate()->first(); abort_unless($s,404);
            $line = DB::table('sale_lines')->where('sale_id',$sale)->where('id',$d['line_id'])->lockForUpdate()->first(); abort_unless($line,404);
            $qty = round((float)$d['quantity'],3); $next = round((float)$line->returned_quantity+$qty,3);
            abort_if($next>(float)$line->quantity,409,'Return exceeds sold quantity.');
            $total = $line->net_cents+$line->tax_cents;
            $credit = (int)round($total*$next/$line->quantity) - (int)round($total*$line->returned_quantity/$line->quantity);
            $balance = StockBalance::where('product_id',$line->product_id)->where('location_id',$s->location_id)->lockForUpdate()->firstOrFail();
            $balance->update(['quantity'=>round((float)$balance->quantity+$qty,3)]);
            DB::table('sale_lines')->where('id',$line->id)->update(['returned_quantity'=>$next,'updated_at'=>now()]);
            DB::table('sale_returns')->insert(['sale_line_id'=>$line->id,'quantity'=>$qty,'credit_cents'=>$credit,'created_at'=>now(),'updated_at'=>now()]);
            StockMovement::create(['user_id'=>$id,'product_id'=>$line->product_id,'location_id'=>$s->location_id,'type'=>'receive','quantity'=>$qty,'reference'=>'RETURN-'.$sale]);
        });
        return response()->json($this->present($id,$sale));
    }
}
