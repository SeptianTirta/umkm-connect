<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRecommendation extends Model
{
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'business_id',
        'product_id',
        'recommendation_type',
        'title',
        'summary',
        'metrics_json',
        'is_dismissed',
        'generated_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metrics_json' => 'array',
            'is_dismissed' => 'boolean',
            'generated_at' => 'datetime',
        ];
    }

    /**
     * Get the business associated with this AI recommendation.
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * Get the product targeted by this AI recommendation, if applicable.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
