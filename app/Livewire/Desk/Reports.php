<?php

namespace App\Livewire\Desk;

use App\Models\ServicePayment;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use Livewire\Attributes\Url;
use Livewire\Component;

class Reports extends Component
{
    #[Url(as: 'dari')]
    public string $from = '';

    #[Url(as: 'sampai')]
    public string $to = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('reports.view'), 403);
        $this->from = $this->from ?: now()->startOfMonth()->subMonths(2)->toDateString();
        $this->to = $this->to ?: today()->toDateString();
    }

    public function render()
    {
        $range = fn ($q) => $q->whereBetween('created_at', [$this->from.' 00:00:00', $this->to.' 23:59:59']);
        $user = auth()->user();
        $scope = fn ($q) => $q->when(! $user->can('service.process') && $user->study_program_id, fn ($w) => $w->whereHas('student', fn ($s) => $s->where('study_program_id', $user->study_program_id)));

        $rows = ServiceType::orderBy('name')->get()->map(function (ServiceType $t) use ($range, $scope) {
            $base = ServiceRequest::where('service_type_id', $t->id)->tap($range)->tap($scope);
            $done = (clone $base)->where('status', 'completed')->whereNotNull('submitted_at')->get(['submitted_at', 'completed_at', 'due_on']);

            return [
                'name' => $t->name,
                'total' => (clone $base)->count(),
                'completed' => $done->count(),
                'open' => (clone $base)->whereIn('status', ['awaiting_payment', 'submitted', 'in_process', 'awaiting_approval'])->count(),
                'rejected' => (clone $base)->where('status', 'rejected')->count(),
                'on_time' => $done->filter(fn ($r) => $r->completed_at->toDateString() <= $r->due_on->toDateString())->count(),
                'avg_days' => $done->isNotEmpty() ? round($done->avg(fn ($r) => $r->submitted_at->diffInHours($r->completed_at) / 24), 1) : null,
            ];
        });

        return view('livewire.desk.reports', [
            'rows' => $rows,
            'income' => ServicePayment::whereBetween('paid_at', [$this->from.' 00:00:00', $this->to.' 23:59:59'])->selectRaw('method, SUM(amount) as total, COUNT(*) as n')->groupBy('method')->get(),
        ])->layout('components.layouts.app')->title('Laporan layanan');
    }
}
