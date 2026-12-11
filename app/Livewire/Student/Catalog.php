<?php

namespace App\Livewire\Student;

use App\Livewire\Concerns\ActsAsStudent;
use App\Models\ServiceType;
use Livewire\Component;

class Catalog extends Component
{
    use ActsAsStudent;

    public function render()
    {
        $student = $this->student();

        return view('livewire.student.catalog', [
            'student' => $student,
            'types' => ServiceType::where('is_active', true)->orderBy('name')->get(),
        ])->layout('components.layouts.app')->title('Ajukan layanan');
    }
}
