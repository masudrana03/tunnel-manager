<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TunnelStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class Project extends Model
{
    /** @use HasFactory<\Database\Factories\ProjectFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'name',
        'local_port',
        'hostname',
        'tunnel_name',
        'auto_start',
        'pinned',
        'notes',
    ];

    /** @return HasMany<TunnelSession, $this> */
    public function tunnelSessions(): HasMany
    {
        return $this->hasMany(TunnelSession::class);
    }

    /** @return HasOne<TunnelSession, $this> */
    public function activeSession(): HasOne
    {
        return $this->hasOne(TunnelSession::class)
            ->where('status', TunnelStatus::Running->value)
            ->latestOfMany();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'auto_start' => 'boolean',
            'pinned' => 'boolean',
            'local_port' => 'integer',
        ];
    }
}
