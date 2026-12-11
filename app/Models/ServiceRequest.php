<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Enums\RequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasQrisPayments;
use App\Support\NumberGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceRequest extends Model implements Payable
{
    use Auditable, HasQrisPayments;

    protected $fillable = [
        'request_number', 'student_id', 'service_type_id', 'data', 'status', 'fee', 'paid_amount', 'paid_at', 'attachment_path',
        'attachment_name', 'handled_by', 'approved_by', 'approved_at', 'submitted_at', 'due_on', 'completed_at', 'letter_number',
        'verification_code', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array', 'status' => RequestStatus::class, 'fee' => 'integer', 'paid_amount' => 'integer',
            'paid_at' => 'datetime', 'approved_at' => 'datetime', 'submitted_at' => 'datetime', 'due_on' => 'date', 'completed_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class, 'service_type_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ServiceRequestLog::class)->orderBy('created_at')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ServicePayment::class);
    }

    public function isOverdue(): bool
    {
        return $this->status->isOpen() && $this->due_on && today()->gt($this->due_on);
    }

    public function paymentReference(): string
    {
        return $this->request_number;
    }

    public function amountDue(): int
    {
        return max(0, $this->fee - $this->paid_amount);
    }

    public function recordPayment(int $amount, string $method, ?string $reference, ?int $userId): void
    {
        if ($this->status !== RequestStatus::AwaitingPayment) {
            throw new BusinessRuleException('Permohonan ini tidak sedang menunggu pembayaran.');
        }
        if ($amount !== $this->amountDue()) {
            throw new BusinessRuleException('Biaya layanan dibayar penuh sekaligus.');
        }

        $this->payments()->create([
            'payment_number' => NumberGenerator::paymentNumber(), 'method' => $method, 'amount' => $amount,
            'reference' => $reference, 'received_by' => $userId, 'paid_at' => now(),
        ]);
        $this->paid_amount += $amount;
        $this->paid_at = now();
        $this->save();

        app(\App\Services\RequestService::class)->markSubmitted($this, $userId, 'Pembayaran '.number_format($amount, 0, ',', '.').' diterima ('.$method.').');
    }
}
