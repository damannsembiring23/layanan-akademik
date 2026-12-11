<?php

namespace App\Livewire\Student;

use App\Livewire\Concerns\ActsAsStudent;
use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\ServiceType;
use App\Models\StudyProgram;
use App\Services\RequestService;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Formulir pengajuan; isiannya mengikuti definisi `fields` jenis layanan. */
class RequestForm extends Component
{
    use ActsAsStudent, HandlesBusinessRules, WithFileUploads;

    public ServiceType $type;

    public array $data = [];

    public $attachment = null;

    public function mount(string $code): void
    {
        $this->student();
        $this->type = ServiceType::where('code', $code)->where('is_active', true)->firstOrFail();
        foreach ($this->type->fields as $field) {
            $this->data[$field['key']] = $field['default'] ?? '';
        }
    }

    public function submit(RequestService $service)
    {
        $rules = [];
        $names = [];
        foreach ($this->type->fields as $f) {
            $rule = [($f['required'] ?? true) ? 'required' : 'nullable'];
            $rule[] = match ($f['type']) {
                'number' => 'integer',
                'date' => 'date',
                'program' => 'exists:study_programs,id',
                'select' => 'in:'.implode(',', array_keys($f['options'])),
                default => 'string',
            };
            if (in_array($f['type'], ['text', 'textarea'], true)) {
                $rule[] = 'max:'.($f['type'] === 'text' ? 200 : 1000);
            }
            if (isset($f['min'])) {
                $rule[] = 'min:'.$f['min'];
            }
            if (isset($f['max'])) {
                $rule[] = 'max:'.$f['max'];
            }
            $rules['data.'.$f['key']] = $rule;
            $names['data.'.$f['key']] = mb_strtolower($f['label']);
        }
        $rules['attachment'] = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'];
        $this->validate($rules, [], $names + ['attachment' => 'lampiran']);

        $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $this->data);
        $request = $this->attempt(fn () => $service->create($this->student(), $this->type, $data, $this->attachment));
        if (! $request) {
            return null;
        }

        session()->flash('success', 'Permohonan '.$request->request_number.' '.($request->fee > 0 ? 'dibuat. Selesaikan pembayaran agar diproses.' : 'diajukan.'));

        return $this->redirectRoute('student.request', ['serviceRequest' => $request], navigate: true);
    }

    public function render()
    {
        $student = $this->student();

        return view('livewire.student.request-form', [
            'student' => $student,
            'programs' => StudyProgram::where('is_active', true)->where('id', '!=', $student->study_program_id)->orderBy('name')->get(),
            'fee' => $this->type->feeFor($this->data),
        ])->layout('components.layouts.app')->title($this->type->name);
    }
}
