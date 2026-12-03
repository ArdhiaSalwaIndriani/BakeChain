<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('place-orders') ?? false;
    }

    public function rules(): array
    {
        return [
            'tanggal_pengambilan' => ['required', 'date', 'after:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_pengambilan.after' => 'Tanggal pengambilan minimal besok.',
        ];
    }
}