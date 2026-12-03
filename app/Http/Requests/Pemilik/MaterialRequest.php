<?php

namespace App\Http\Requests\Pemilik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-operations') ?? false;
    }

    public function rules(): array
    {
        return [
            'nama' => [
                'required', 'string', 'max:255',
                Rule::unique('bahan_baku', 'nama_bahan')->ignore($this->route('id')),
            ],
            'kategori' => ['required', 'string', 'max:100'],
            'satuan' => ['required', 'string', 'max:50'],
            'stok_minimum' => ['required', 'numeric', 'min:0', 'max:999999'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function toModelData(): array
    {
        $data = $this->validated();

        return [
            'nama_bahan' => $data['nama'],
            'kategori' => $data['kategori'],
            'satuan' => $data['satuan'],
            'stok_minimum' => $data['stok_minimum'],
            'catatan' => $data['catatan'] ?? null,
        ];
    }
}