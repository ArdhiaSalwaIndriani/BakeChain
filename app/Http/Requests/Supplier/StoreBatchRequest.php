<?php

namespace App\Http\Requests\Supplier;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StoreBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('supply-materials') ?? false;
    }

    public function rules(): array
    {
        $supplierId = DB::table('suppliers')
            ->where('user_id', $this->user()->id)
            ->value('id');

        return [
            'kode_batch' => [
                'required', 'string', 'max:100',
                Rule::unique('batch_bahan', 'kode_batch')->where('supplier_id', $supplierId),
            ],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'tanggal_kadaluarsa' => ['required', 'date', 'after:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_kadaluarsa.after' => 'Tanggal kedaluwarsa harus setelah hari ini.',
        ];
    }
}