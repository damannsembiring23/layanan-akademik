<?php

namespace App\Support;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Collection;

class AppSearch
{
    public static function label(): string
    {
        return 'Permohonan';
    }

    public static function placeholder(): string
    {
        return auth()->user()?->can('service.process') ? 'Cari permohonan, NIM, atau menu…' : 'Cari menu…';
    }

    public static function search(User $user, string $term): Collection
    {
        if (! $user->can('service.process')) {
            return collect();
        }
        $like = '%'.mb_strtolower($term).'%';

        return ServiceRequest::with(['student', 'type'])
            ->where(fn ($q) => $q->whereRaw('LOWER(request_number) LIKE ?', [$like])
                ->orWhereHas('student', fn ($s) => $s->whereRaw('LOWER(name) LIKE ?', [$like])->orWhere('nim', 'like', $term.'%')))
            ->latest('id')->limit(6)->get()
            ->map(fn ($r) => ['label' => $r->request_number.' · '.$r->type->name, 'sub' => $r->student->name.' · '.$r->status->label(), 'url' => route('desk.request', $r)]);
    }
}
