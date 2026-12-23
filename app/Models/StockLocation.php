<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockLocation extends Model
{
    protected $fillable = ['user_id', 'name', 'code', 'address', 'active'];
    protected function casts(): array { return ['active' => 'boolean']; }
    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function balances(): HasMany { return $this->hasMany(StockBalance::class, 'location_id'); }
}
