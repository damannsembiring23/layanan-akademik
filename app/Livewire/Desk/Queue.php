<?php

namespace App\Livewire\Desk;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use App\Models\ServiceType;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Queue extends Component
{
    use WithPagination;

    #[Url]
    public string $status = 'submitted';

    #[Url(as: 'jenis')]
    public string $typeId = '';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'telat')]
    public bool $overdue = false;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('service.process'), 403);
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $counts = ServiceRequest::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $term = mb_strtolower(trim($this->search));

        $requests = ServiceRequest::with(['student.studyProgram', 'type', 'handler'])
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->typeId, fn ($q) => $q->where('service_type_id', $this->typeId))
            ->when($this->overdue, fn ($q) => $q->whereIn('status', ['submitted', 'in_process', 'awaiting_approval'])->whereDate('due_on', '<', today()))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->whereRaw('LOWER(request_number) LIKE ?', ["%{$term}%"])
                ->orWhereHas('student', fn ($s) => $s->whereRaw('LOWER(name) LIKE ?', ["%{$term}%"])->orWhere('nim', 'like', "{$term}%"))))
            ->orderByRaw('due_on IS NULL')->orderBy('due_on')->orderBy('id')
            ->paginate(20);

        return view('livewire.desk.queue', [
            'requests' => $requests,
            'counts' => $counts,
            'statuses' => RequestStatus::cases(),
            'types' => ServiceType::orderBy('name')->get(),
        ])->layout('components.layouts.app')->title('Antrean permohonan');
    }
}
