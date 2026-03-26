<?php

declare(strict_types=1);

namespace App\Http\Requests\Mysql;

use Illuminate\Foundation\Http\FormRequest;

final class MysqlGrantRequest extends FormRequest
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
            'privileges' => ['required', 'array'],
            'privileges.*' => ['required', 'string'],
            'database' => ['required', 'string'],
            'table' => ['nullable', 'string'],
        ];
    }
}
