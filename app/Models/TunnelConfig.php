<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TunnelConfigFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class TunnelConfig extends Model
{
    /** @use HasFactory<TunnelConfigFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'label',
        'domain',
        'tunnel_uuid',
        'credentials_path',
        'active_project_id',
        'is_active',
        'pid',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_active' => 'boolean',
        'pid' => 'integer',
    ];

    /** @return BelongsTo<Project, $this> */
    public function activeProject(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'active_project_id');
    }
}
