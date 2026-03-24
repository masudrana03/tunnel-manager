<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TunnelStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class TunnelSession extends Model
{
    /** @use HasFactory<\Database\Factories\TunnelSessionFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'project_id',
        'pid',
        'status',
        'started_at',
        'stopped_at',
        'log_output',
    ];

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return array<string, string|class-string> */
    protected function casts(): array
    {
        return [
            'status' => TunnelStatus::class,
            'started_at' => 'datetime',
            'stopped_at' => 'datetime',
            'pid' => 'integer',
        ];
    }
}
