<?php

namespace App\Support;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use App\Models\User;

class AppTasks
{
    public static function labels(): array
    {
        return [
            'queue' => ['permohonan menunggu diproses', 'desk.queue'],
            'overdue' => ['permohonan lewat tenggat', 'desk.queue'],
            'approvals' => ['permohonan menunggu persetujuan Anda', 'desk.approvals'],
            'my_unpaid' => ['permohonan menunggu pembayaran', 'student.requests'],
        ];
    }

    public static function counts(User $user): array
    {
        $counts = [];
        if ($user->can('service.process')) {
            $counts['queue'] = ServiceRequest::where('status', RequestStatus::Submitted->value)->count();
            $counts['overdue'] = ServiceRequest::whereIn('status', ['submitted', 'in_process', 'awaiting_approval'])->whereDate('due_on', '<', today())->count();
        }
        if ($user->can('service.approve') && $user->study_program_id) {
            $counts['approvals'] = ServiceRequest::where('status', RequestStatus::AwaitingApproval->value)
                ->whereHas('student', fn ($q) => $q->where('study_program_id', $user->study_program_id))->count();
        }
        if ($user->student) {
            $counts['my_unpaid'] = ServiceRequest::where('student_id', $user->student->id)->where('status', RequestStatus::AwaitingPayment->value)->count();
        }

        return $counts;
    }
}
