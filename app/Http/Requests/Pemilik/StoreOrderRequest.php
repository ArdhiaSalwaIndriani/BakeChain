<?php

namespace App\Http\Requests\Pemilik;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-operations') ?? false;
    }

    public function rules(): array
    {
        return [
            'pelanggan' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'produk' => ['required', 'string', 'exists:produk,nama_produk'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:99999'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal.after_or_equal' => 'Tanggal pengambilan tidak boleh sebelum hari ini.',
            'produk.exists' => 'Produk yang dipilih tidak terdaftar.',
        ];
    }
}