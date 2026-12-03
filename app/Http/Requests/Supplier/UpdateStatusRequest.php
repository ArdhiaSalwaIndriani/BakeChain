<?php

namespace App\Http\Requests\Supplier;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('supply-materials') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['diproses', 'dikirim'])],
            'catatan_pengiriman' => ['nullable', 'string', 'max:255'],
        ];
    }
}