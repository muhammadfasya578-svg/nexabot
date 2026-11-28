<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('subscription.create');
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'string', 'in:trial,active,expired,cancelled,suspended'],
            'auto_renew' => ['nullable', 'boolean'],
        ];
    }
}
