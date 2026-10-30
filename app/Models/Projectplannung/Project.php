<?php

namespace App\Models\Projectplannung;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use BelongsToTenant;

    public const STATUSES = [
        'planned' => 'Geplant',
        'active' => 'Aktiv',
        'completed' => 'Abgeschlossen',
        'on_hold' => 'Pausiert',
    ];

    public const PRIORITIES = [
        'low' => 'Niedrig',
        'medium' => 'Normal',
        'high' => 'Hoch',
    ];

    protected $fillable = [
        'tenant_id',
        'name',
        'description',
        'status',
        'priority',
        'due_date',
        'images',
        'files',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'images' => 'array',
            'files' => 'array',
        ];
    }
}
