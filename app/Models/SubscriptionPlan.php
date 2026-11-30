<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'monthly_price',
        'cashier_limit',
        'mechanic_limit',
        'benefits',
        'is_active',
        'is_recommended',
    ];

    protected function casts(): array
    {
        return [
            'monthly_price' => 'integer',
            'cashier_limit' => 'integer',
            'mechanic_limit' => 'integer',
            'benefits' => 'array',
            'is_active' => 'boolean',
            'is_recommended' => 'boolean',
        ];
    }
}
