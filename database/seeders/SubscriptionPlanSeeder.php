<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Basic Free',
                'slug' => 'basic-free',
                'description' => 'Paket basic gratis untuk uji coba fitur WhatsApp bot dan integrasi AI terbatas.',
                'price' => 0,
                'billing_cycle' => 'monthly',
                'max_whatsapp_device' => 1,
                'max_user' => 1,
                'max_ai_request' => 100,
                'max_knowledge_base' => 1,
                'max_storage' => 50,
                'status' => 'active',
            ],
            [
                'name' => 'Pro Monthly',
                'slug' => 'pro-monthly',
                'description' => 'Paket Pro bulanan untuk UMKM dengan fitur bot canggih dan integrasi AI penuh.',
                'price' => 149000,
                'billing_cycle' => 'monthly',
                'max_whatsapp_device' => 3,
                'max_user' => 5,
                'max_ai_request' => 5000,
                'max_knowledge_base' => 5,
                'max_storage' => 500,
                'status' => 'active',
            ],
            [
                'name' => 'Business Yearly',
                'slug' => 'business-yearly',
                'description' => 'Paket Business tahunan untuk skala enterprise dengan performa maksimal dan bantuan prioritas.',
                'price' => 1490000,
                'billing_cycle' => 'yearly',
                'max_whatsapp_device' => 10,
                'max_user' => 20,
                'max_ai_request' => 50000,
                'max_knowledge_base' => 20,
                'max_storage' => 2000,
                'status' => 'active',
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }
    }
}
