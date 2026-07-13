<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSubscriptionPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('subscription.edit');
    }

    public function rules(): array
    {
        $planId = $this->route('plan')?->id ?? $this->route('plan');
        
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:subscription_plans,slug,' . $planId],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'integer', 'min:0'],
            'billing_cycle' => ['required', 'string', 'in:monthly,yearly'],
            'max_whatsapp_device' => ['required', 'integer', 'min:0'],
            'max_user' => ['required', 'integer', 'min:0'],
            'max_ai_request' => ['required', 'integer', 'min:0'],
            'max_knowledge_base' => ['required', 'integer', 'min:0'],
            'max_storage' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'string', 'in:active,inactive'],
        ];
    }
}
