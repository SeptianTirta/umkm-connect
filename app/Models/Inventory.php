<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventory extends Model
{
    public const CREATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'business_id',
        'current_stock',
        'min_stock',
        'lead_time_days',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'current_stock' => 'integer',
            'min_stock' => 'integer',
            'lead_time_days' => 'integer',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the physical product associated with this inventory record.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the business that owns this inventory record.
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
