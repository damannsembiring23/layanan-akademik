<?php

namespace App\Enums;

enum RequestStatus: string
{
    use HasLabel;

    case AwaitingPayment = 'awaiting_payment';
    case Submitted = 'submitted';
    case InProcess = 'in_process';
    case AwaitingApproval = 'awaiting_approval';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Menunggu pembayaran',
            self::Submitted => 'Diajukan',
            self::InProcess => 'Diproses',
            self::AwaitingApproval => 'Menunggu persetujuan kaprodi',
            self::Completed => 'Selesai',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'bg-amber-100 text-amber-800',
            self::Submitted => 'bg-sky-100 text-sky-800',
            self::InProcess => 'bg-indigo-100 text-indigo-800',
            self::AwaitingApproval => 'bg-violet-100 text-violet-800',
            self::Completed => 'bg-emerald-100 text-emerald-800',
            self::Rejected => 'bg-rose-100 text-rose-700',
            self::Cancelled => 'bg-slate-100 text-slate-600',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::AwaitingPayment, self::Submitted, self::InProcess, self::AwaitingApproval], true);
    }
}
