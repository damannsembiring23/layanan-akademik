<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\ServiceRequest;
use Illuminate\Support\Facades\DB;

/** Pembayaran biaya layanan yang dicatat petugas (tunai di loket / konfirmasi transfer). */
class PaymentService
{
    public function pay(ServiceRequest $request, PaymentMethod $method, ?string $reference, ?int $userId): ServiceRequest
    {
        if ($method === PaymentMethod::Transfer && blank($reference)) {
            throw new BusinessRuleException('Isi nomor referensi dari bukti transfer.');
        }

        return DB::transaction(function () use ($request, $method, $reference, $userId) {
            $locked = ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $locked->recordPayment($locked->amountDue(), $method->value, $reference, $userId);

            return $locked;
        });
    }
}
