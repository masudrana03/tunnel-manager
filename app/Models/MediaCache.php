<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $path
 * @property string $filename
 * @property string $directory
 * @property string $type
 * @property string $extension
 * @property int $size
 * @property int|null $width
 * @property int|null $height
 * @property \Illuminate\Support\Carbon|null $taken_at
 * @property array<string, mixed>|null $exif
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
final class MediaCache extends Model
{
    /** @phpstan-ignore missingType.generics */
    use HasFactory;

    protected $table = 'media_cache';

    protected $fillable = [
        'path',
        'filename',
        'directory',
        'type',
        'extension',
        'size',
        'width',
        'height',
        'taken_at',
        'exif',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'taken_at' => 'datetime',
        'exif' => 'array',
    ];
}
