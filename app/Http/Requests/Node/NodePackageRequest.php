<?php

declare(strict_types=1);

namespace App\Http\Requests\Node;

use Illuminate\Foundation\Http\FormRequest;

final class NodePackageRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'package' => ['required', 'string', 'max:100'],
            'manager' => ['required', 'string', 'in:npm,yarn'],
        ];
    }
}
