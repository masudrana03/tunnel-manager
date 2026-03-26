<?php

declare(strict_types=1);

namespace App\Http\Requests\Mysql;

use Illuminate\Foundation\Http\FormRequest;

final class MysqlQueryRequest extends FormRequest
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
            'database' => ['nullable', 'string', 'max:64'],
            'sql' => ['required', 'string', 'max:65535'],
        ];
    }
}
