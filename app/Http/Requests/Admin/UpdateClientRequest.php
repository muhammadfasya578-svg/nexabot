<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('client.edit');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'company_name' => 'required|string|max:255',
            'company_logo' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:2048',
            'owner_name' => 'required|string|max:255',
            'email' => 'required|email|unique:clients,email,' . $this->route('client')->id,
            'phone' => 'required|string|max:20',
            'website' => 'nullable|url|max:255',
            'industry' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'province' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'timezone' => 'nullable|string|max:100',
            'language' => 'nullable|string|max:10',
            'subscription_id' => 'nullable|exists:subscriptions,id',
            'status' => 'required|in:active,inactive,trial,suspended,expired',
        ];
    }
}
