<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['user_id', 'sku', 'name', 'category', 'unit', 'reorder_point', 'unit_cost', 'description', 'selling_price', 'tax_basis_points', 'barcode', 'active'];

    protected function casts(): array
    {
        return ['reorder_point' => 'decimal:3', 'unit_cost' => 'decimal:2'];
    }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function balances(): HasMany { return $this->hasMany(StockBalance::class); }
    public function movements(): HasMany { return $this->hasMany(StockMovement::class); }

    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}
