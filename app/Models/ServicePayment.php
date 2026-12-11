<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicePayment extends Model
{
    protected $fillable = ['service_request_id', 'payment_number', 'method', 'amount', 'reference', 'received_by', 'paid_at'];

    protected function casts(): array
    {
        return ['method' => PaymentMethod::class, 'amount' => 'integer', 'paid_at' => 'datetime'];
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
