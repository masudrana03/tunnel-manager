<?php

namespace App\Http\Requests\POS;

use Illuminate\Foundation\Http\FormRequest;

class AdjustStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => 'required|in:adjustment,purchase,return',
            'quantity_change' => 'required|integer|not_in:0',
            'note' => 'nullable|string|max:500',
        ];
    }
}
