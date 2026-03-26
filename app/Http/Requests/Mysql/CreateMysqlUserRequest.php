<?php

declare(strict_types=1);

namespace App\Http\Requests\Mysql;

use Illuminate\Foundation\Http\FormRequest;

final class CreateMysqlUserRequest extends FormRequest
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
            'username' => ['required', 'string', 'max:32'],
            'host' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }
}
