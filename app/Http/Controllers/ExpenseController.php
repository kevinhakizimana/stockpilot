<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d|after_or_equal:from',
        ]);
        $query = DB::table('expenses')->where('user_id', $request->user()->id);
        if (!empty($filters['from'])) $query->whereDate('spent_on', '>=', $filters['from']);
        if (!empty($filters['to'])) $query->whereDate('spent_on', '<=', $filters['to']);
        $total = (clone $query)->sum('amount_cents');
        $categories = (clone $query)->selectRaw('category, SUM(amount_cents) as amount_cents')
            ->groupBy('category')->orderByDesc('amount_cents')->get();
        return response()->json([
            'expenses' => $query->orderByDesc('spent_on')->orderByDesc('id')->paginate(50),
            'total_cents' => $total,
            'categories' => $categories,
        ]);
    }

    private function values(Request $request): array
    {
        return $request->validate([
            'description' => 'required|string|max:160',
            'category' => 'required|string|max:80',
            'amount_cents' => 'required|integer|min:1|max:1000000000000',
            'spent_on' => 'required|date_format:Y-m-d',
            'reference' => 'nullable|string|max:120',
        ]);
    }

    public function store(Request $request)
    {
        $id = DB::table('expenses')->insertGetId($this->values($request) + [
            'user_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        return response()->json(DB::table('expenses')->find($id), 201);
    }

    public function update(Request $request, int $expense)
    {
        $query = DB::table('expenses')->where('user_id', $request->user()->id)->where('id', $expense);
        abort_unless($query->exists(), 404);
        $query->update($this->values($request) + ['updated_at' => now()]);
        return response()->json($query->first());
    }

    public function destroy(Request $request, int $expense)
    {
        $deleted = DB::table('expenses')->where('user_id', $request->user()->id)->where('id', $expense)->delete();
        abort_unless($deleted, 404);
        return response()->noContent();
    }
}
