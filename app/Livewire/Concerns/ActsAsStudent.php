<?php

namespace App\Livewire\Concerns;

use App\Models\Student;

trait ActsAsStudent
{
    protected function student(): Student
    {
        $user = auth()->user();
        abort_unless($user?->can('service.request') && $user->student, 403, 'Akun ini tidak terhubung ke data mahasiswa.');

        return $user->student->loadMissing('studyProgram');
    }
}
