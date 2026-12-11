<?php

namespace App\Support;

use App\Models\ServiceRequest;
use App\Models\User;

class AppDashboard
{
    public static function data(User $user): array
    {
        $data = [];
        if ($user->student) {
            $data['mine'] = ServiceRequest::with('type')->where('student_id', $user->student->id)->latest('id')->take(5)->get();
        }
        if ($user->can('service.process') || $user->can('reports.view')) {
            $data['stats'] = [
                'open' => ServiceRequest::whereIn('status', ['submitted', 'in_process', 'awaiting_approval'])->count(),
                'overdue' => ServiceRequest::whereIn('status', ['submitted', 'in_process', 'awaiting_approval'])->whereDate('due_on', '<', today())->count(),
                'completed_month' => ServiceRequest::where('status', 'completed')->where('completed_at', '>=', now()->startOfMonth())->count(),
                'by_type' => ServiceRequest::join('service_types', 'service_types.id', '=', 'service_requests.service_type_id')
                    ->where('service_requests.created_at', '>=', now()->subDays(30))
                    ->selectRaw('service_types.name, COUNT(*) as n')->groupBy('service_types.name')->orderByDesc('n')->get(),
            ];
        }

        return $data;
    }
}
