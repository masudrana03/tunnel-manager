<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class SelectTunnelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'tunnel_uuid' => ['required', 'string'],
            'tunnel_name' => ['required', 'string'],
            'domain' => ['required', 'string', 'max:255'],
            'label' => ['required', 'string', 'max:255'],
        ];
    }
}
