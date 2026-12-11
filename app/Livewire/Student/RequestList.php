<?php

namespace App\Livewire\Student;

use App\Livewire\Concerns\ActsAsStudent;
use App\Models\ServiceRequest;
use Livewire\Component;

class RequestList extends Component
{
    use ActsAsStudent;

    public function render()
    {
        return view('livewire.student.request-list', [
            'requests' => ServiceRequest::with('type')->where('student_id', $this->student()->id)->latest('id')->get(),
        ])->layout('components.layouts.app')->title('Permohonan saya');
    }
}
