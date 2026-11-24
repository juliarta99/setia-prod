<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'new_customer' => ['nullable', 'boolean'],
            'customer_id' => ['required_unless:new_customer,1', 'nullable', 'integer', 'exists:customers,id'],
            'country' => ['nullable', 'string', 'max:80'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.stock_code' => ['required', 'string', 'max:20'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0.01', 'max:100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required_unless' => 'Pilih pelanggan, atau centang "Pelanggan baru".',
            'customer_id.exists' => 'Pelanggan tidak ditemukan.',
            'items.required' => 'Tambahkan minimal satu produk.',
            'items.*.quantity.min' => 'Jumlah minimal 1.',
        ];
    }
}
