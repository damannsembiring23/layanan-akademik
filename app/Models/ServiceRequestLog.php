<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceRequestLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['service_request_id', 'user_id', 'status', 'note', 'created_at'];

    protected function casts(): array
    {
        return ['status' => RequestStatus::class, 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
