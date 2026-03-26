<?php

declare(strict_types=1);

namespace App\Http\Requests\Node;

use Illuminate\Foundation\Http\FormRequest;

final class SetNodeVersionRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'string', 'regex:/^(lts\/[a-z]+|\d+(\.\d+)*)$/'],
        ];
    }
}
