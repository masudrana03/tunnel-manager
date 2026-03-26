<?php

declare(strict_types=1);

namespace App\Http\Requests\Mysql;

use Illuminate\Foundation\Http\FormRequest;

final class StoreMysqlConnectionRequest extends FormRequest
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
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'min:1', 'max:65535'],
            'username' => ['required', 'string', 'max:64'],
            'password' => ['nullable', 'string'],
        ];
    }
}
