<?php

namespace App\Http\Requests\Pemilik;

use App\Http\Controllers\Pemilik\OperasionalController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-operations') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(OperasionalController::ORDER_STATUSES)],
        ];
    }
}