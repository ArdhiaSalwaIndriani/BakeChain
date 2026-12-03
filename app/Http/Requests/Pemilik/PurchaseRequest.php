<?php

namespace App\Http\Requests\Pemilik;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-operations') ?? false;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'material_id' => ['required', 'integer', 'exists:bahan_baku,id'],
            'tanggal' => ['required', 'date'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'harga_per_unit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function toModelData(): array
    {
        $data = $this->validated();
        $harga = (float) ($data['harga_per_unit'] ?? 0);

        return [
            'supplier_id' => $data['supplier_id'],
            'bahan_baku_id' => $data['material_id'],
            'tanggal_pesan' => $data['tanggal'],
            'jumlah' => $data['jumlah'],
            'harga_per_unit' => $harga,
            'total_estimasi' => $harga > 0 ? (float) $data['jumlah'] * $harga : null,
            'catatan' => $data['catatan'] ?? null,
        ];
    }
}