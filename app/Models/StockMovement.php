<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = ['user_id', 'product_id', 'location_id', 'destination_location_id', 'type', 'quantity', 'reference', 'note', 'transfer_id'];
    protected function casts(): array { return ['quantity' => 'decimal:3']; }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function location(): BelongsTo { return $this->belongsTo(StockLocation::class, 'location_id'); }
    public function destination(): BelongsTo { return $this->belongsTo(StockLocation::class, 'destination_location_id'); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
}
