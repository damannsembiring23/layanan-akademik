<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Data mahasiswa (diimpor dari SIAKAD atau diisi BAAK). */
class Student extends Model
{
    use Auditable;

    public const STATUSES = ['active' => 'Aktif', 'leave' => 'Cuti', 'graduated' => 'Lulus'];

    protected $fillable = ['user_id', 'study_program_id', 'nim', 'name', 'gender', 'birth_place', 'birth_date', 'address', 'entry_year', 'status', 'graduated_on', 'certificate_number'];

    protected function casts(): array
    {
        return ['birth_date' => 'date', 'graduated_on' => 'date', 'entry_year' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Semester berjalan (perkiraan dari tahun masuk dan bulan sekarang). */
    public function currentSemester(): int
    {
        $year = now()->month >= 8 ? now()->year : now()->year - 1;

        return max(1, ($year - $this->entry_year) * 2 + (now()->month >= 8 || now()->month === 1 ? 1 : 2));
    }
}
