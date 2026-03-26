<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class MysqlConnection extends Model
{
    /** @var list<string> */
    protected $fillable = ['host', 'port', 'username', 'password'];

    public static function getDefault(): ?self
    {
        /** @var self|null */
        $result = self::query()->latest()->first();

        return $result;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'port' => 'integer',
        ];
    }
}
