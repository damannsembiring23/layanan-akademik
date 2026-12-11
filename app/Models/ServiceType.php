<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Jenis layanan. `fields` = isian tambahan formulir:
 * [{key, label, type: text|textarea|number|date|select|program, required, options?, hint?}]
 */
class ServiceType extends Model
{
    use Auditable;

    protected $fillable = ['code', 'name', 'description', 'requirements', 'fee', 'fee_per_copy', 'fields', 'allowed_statuses', 'requires_head_approval', 'sla_days', 'produces_letter', 'is_active'];

    protected function casts(): array
    {
        return [
            'fee' => 'integer', 'fee_per_copy' => 'boolean', 'fields' => 'array', 'allowed_statuses' => 'array',
            'requires_head_approval' => 'boolean', 'sla_days' => 'integer', 'produces_letter' => 'boolean', 'is_active' => 'boolean',
        ];
    }

    public function feeFor(array $data): int
    {
        return $this->fee_per_copy ? $this->fee * max(1, (int) ($data['copies'] ?? 1)) : $this->fee;
    }
}
