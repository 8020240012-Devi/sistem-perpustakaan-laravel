<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReturnLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'return_date' => ['required', 'date'],
            'conditions' => ['required', 'array'],
            'conditions.*' => ['required', 'in:baik,rusak_ringan,rusak_berat,hilang'],
        ];
    }

    public function messages(): array
    {
        return [
            'return_date.required' => 'Tanggal pengembalian wajib diisi.',
            'conditions.*.in' => 'Kondisi pengembalian buku tidak valid.',
        ];
    }
}
