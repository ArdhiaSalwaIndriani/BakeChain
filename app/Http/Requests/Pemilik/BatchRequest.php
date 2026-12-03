<?php

namespace App\Http\Requests\Pemilik;

use App\Models\BatchBahan;
use App\Models\PenerimaanBahan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class BatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-operations') ?? false;
    }

    public function rules(): array
    {
        return [
            'receipt_id' => ['required', 'integer', 'exists:penerimaan_bahan,id'],
            'kode_batch' => ['required', 'string', 'max:100'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'tanggal_kedaluwarsa' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $receipt = PenerimaanBahan::with('pembelian')->find($this->integer('receipt_id'));

                if (! $receipt) {
                    return;
                }

                $tanggalTerima = $receipt->tanggal_terima->copy()->startOfDay();

                if ($this->date('tanggal_kedaluwarsa')->startOfDay()->lt($tanggalTerima)) {
                    $validator->errors()->add(
                        'tanggal_kedaluwarsa',
                        'Tanggal kedaluwarsa tidak boleh sebelum tanggal penerimaan ('.$tanggalTerima->format('d/m/Y').').'
                    );
                }

                $duplicate = BatchBahan::query()
                    ->where('supplier_id', $receipt->pembelian?->supplier_id)
                    ->where('kode_batch', $this->input('kode_batch'))
                    ->when($this->route('id'), fn ($query, $id) => $query->where('id', '<>', $id))
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add('kode_batch', 'Kode batch sudah digunakan oleh supplier tersebut.');
                }
            },
        ];
    }
}