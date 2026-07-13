<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('invoice.create');
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'subscription_id' => ['nullable', 'exists:subscriptions,id'],
            'subtotal' => ['required', 'integer', 'min:0'],
            'discount' => ['nullable', 'integer', 'min:0'],
            'tax' => ['nullable', 'integer', 'min:0'],
            'total' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'string', 'in:Draft,Unpaid,Paid,Overdue,Cancelled'],
            'due_date' => ['required', 'date'],
        ];
    }
}
