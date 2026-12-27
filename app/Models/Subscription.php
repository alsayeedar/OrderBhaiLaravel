<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'billing_terms',
        'tenant_id',
        'scheduled_plan_id',
        'plan_id',
        'starts_on',
        'ends_on',
        'status',
        'payment_reference',
    ];

    protected function casts(): array
    {
        return [
            'billing_terms' => 'array',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function scheduledPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'scheduled_plan_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
