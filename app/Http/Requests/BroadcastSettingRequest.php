<?php

namespace App\Http\Requests;

use App\Services\EntitlementService;
use Illuminate\Foundation\Http\FormRequest;

class BroadcastSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user) {
            return false;
        }

        return app(EntitlementService::class)->can($user, 'broadcast_enabled');
    }

    public function rules(): array
    {
        return [
            'send_delay_seconds' => ['required', 'integer', 'min:5', 'max:300'],
            'jitter_enabled' => ['nullable', 'boolean'],
            'daily_limit_per_device' => ['required', 'integer', 'min:1', 'max:1000'],
            'messages_per_recipient' => ['nullable', 'integer', 'min:1', 'max:3'],
            'intra_message_delay_seconds' => ['nullable', 'integer', 'min:5', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'send_delay_seconds.min' => 'Jeda pengiriman minimal 5 detik untuk mencegah pemblokiran WhatsApp.',
            'send_delay_seconds.max' => 'Jeda pengiriman maksimal 300 detik.',
        ];
    }
}
