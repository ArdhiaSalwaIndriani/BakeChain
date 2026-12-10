<?php

namespace App\Http\Requests\Pemilik;

use App\Models\Produk;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-operations') ?? false;
    }

    public function rules(): array
    {
        return [
            'nama' => [
                'required', 'string', 'max:100',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $duplicate = Produk::query()
                        ->whereRaw('LOWER(nama_produk) = ?', [Str::lower((string) $value)])
                        ->when($this->route('id'), fn ($query, $id) => $query->where('id', '<>', $id))
                        ->exists();

                    if ($duplicate) {
                        $fail('Nama produk sudah terdaftar.');
                    }
                },
            ],
            'kategori' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'satuan' => ['required', Rule::in(['pcs', 'loyang', 'box', 'pack'])],
            'is_active' => ['sometimes', 'boolean'],
            'bahan' => ['required', 'array', 'min:1'],
            'bahan.*.material_id' => ['required', 'integer', 'distinct', 'exists:bahan_baku,id'],
            'bahan.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'bahan.required' => 'Tambahkan minimal satu bahan pada resep.',
            'bahan.min' => 'Tambahkan minimal satu bahan pada resep.',
            'bahan.*.material_id.distinct' => 'Bahan baku pada resep tidak boleh dipilih dua kali.',
        ];
    }
}