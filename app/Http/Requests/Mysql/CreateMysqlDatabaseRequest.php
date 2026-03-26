<?php

declare(strict_types=1);

namespace App\Http\Requests\Mysql;

use Illuminate\Foundation\Http\FormRequest;

final class CreateMysqlDatabaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_\-]+$/'],
            'charset' => ['nullable', 'string', 'max:64'],
            'collation' => ['nullable', 'string', 'max:64'],
        ];
    }
}
