<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiPlan extends Model
{
    protected $table = 'ai_plans';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'duration_days',
        'has_ai_chat',
        'has_ai_auto_reply',
        'has_faq',
        'has_knowledge_base',
        'has_basic_prompt',
        'has_ai_reply_suggestions',
        'has_ai_memory',
        'has_conversation_context',
        'has_translation',
        'has_summary',
        'has_vision_ai',
        'has_ocr',
        'has_document_reader',
        'has_invoice_reader',
        'has_screenshot_reader',
        'has_product_image_analysis',
        'has_identity_card_reader',
        'has_ai_lead_scoring',
        'has_ai_sentiment_analysis',
        'has_ai_business_insight',
        'has_ai_recommendation_engine',
        'has_dedicated_ai_resource',
        'has_priority_processing',
        'has_dedicated_ai_model',
        'has_topup_credits',
        'vision_limit',
        'text_limit',
        'token_limit',
        'fair_use_monthly_requests',
        'status',
        'is_popular',
        'is_enterprise',
        'sort_order',
    ];

    protected $casts = [
        'price' => 'integer',
        'duration_days' => 'integer',
        'has_ai_chat' => 'boolean',
        'has_ai_auto_reply' => 'boolean',
        'has_faq' => 'boolean',
        'has_knowledge_base' => 'boolean',
        'has_basic_prompt' => 'boolean',
        'has_ai_reply_suggestions' => 'boolean',
        'has_ai_memory' => 'boolean',
        'has_conversation_context' => 'boolean',
        'has_translation' => 'boolean',
        'has_summary' => 'boolean',
        'has_vision_ai' => 'boolean',
        'has_ocr' => 'boolean',
        'has_document_reader' => 'boolean',
        'has_invoice_reader' => 'boolean',
        'has_screenshot_reader' => 'boolean',
        'has_product_image_analysis' => 'boolean',
        'has_identity_card_reader' => 'boolean',
        'has_ai_lead_scoring' => 'boolean',
        'has_ai_sentiment_analysis' => 'boolean',
        'has_ai_business_insight' => 'boolean',
        'has_ai_recommendation_engine' => 'boolean',
        'has_dedicated_ai_resource' => 'boolean',
        'has_priority_processing' => 'boolean',
        'has_dedicated_ai_model' => 'boolean',
        'has_topup_credits' => 'boolean',
        'vision_limit' => 'integer',
        'text_limit' => 'integer',
        'token_limit' => 'integer',
        'fair_use_monthly_requests' => 'integer',
        'is_popular' => 'boolean',
        'is_enterprise' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get all subscriptions for this plan.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(AiSubscription::class, 'ai_plan_id');
    }

    /**
     * Get all transactions for this plan.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(AiTransaction::class, 'ai_plan_id');
    }

    /**
     * Scope: only active/purchasable plans.
     */
    public function scopeAvailable($query)
    {
        return $query->whereIn('status', ['active', 'coming_soon'])->orderBy('sort_order');
    }

    /**
     * Scope: only purchasable plans (not coming soon).
     */
    public function scopePurchasable($query)
    {
        return $query->where('status', 'active')->orderBy('sort_order');
    }

    /**
     * Check if plan is purchasable.
     */
    public function isPurchasable(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if plan is coming soon.
     */
    public function isComingSoon(): bool
    {
        return $this->status === 'coming_soon';
    }

    /**
     * Check if vision limit is unlimited/flexible.
     */
    public function hasUnlimitedVision(): bool
    {
        return $this->vision_limit === -1;
    }

    /**
     * Get formatted price string.
     */
    public function getFormattedPriceAttribute(): string
    {
        if ($this->is_enterprise) {
            return 'Mulai Rp ' . number_format($this->price, 0, ',', '.');
        }
        return 'Rp ' . number_format($this->price, 0, ',', '.');
    }

    /**
     * Get all enabled features as array.
     */
    public function getEnabledFeaturesAttribute(): array
    {
        $features = [];
        $featureMap = [
            'has_ai_chat' => 'AI Chat',
            'has_ai_auto_reply' => 'AI Auto Reply',
            'has_faq' => 'FAQ',
            'has_knowledge_base' => 'Knowledge Base',
            'has_basic_prompt' => 'Basic Prompt',
            'has_ai_reply_suggestions' => 'AI Reply Suggestions',
            'has_ai_memory' => 'AI Memory',
            'has_conversation_context' => 'Conversation Context',
            'has_translation' => 'Translation',
            'has_summary' => 'Summary',
            'has_vision_ai' => 'Vision AI',
            'has_ocr' => 'OCR',
            'has_document_reader' => 'Document Reader',
            'has_invoice_reader' => 'Invoice Reader',
            'has_screenshot_reader' => 'Screenshot Reader',
            'has_product_image_analysis' => 'Product Image Analysis',
            'has_identity_card_reader' => 'Identity Card Reader',
            'has_ai_lead_scoring' => 'AI Lead Scoring',
            'has_ai_sentiment_analysis' => 'AI Sentiment Analysis',
            'has_ai_business_insight' => 'AI Business Insight',
            'has_ai_recommendation_engine' => 'AI Recommendation Engine',
            'has_dedicated_ai_resource' => 'Dedicated AI Resource',
            'has_priority_processing' => 'Priority Processing',
            'has_dedicated_ai_model' => 'Dedicated AI Model',
            'has_topup_credits' => 'Top Up AI Credits',
        ];

        foreach ($featureMap as $key => $label) {
            if ($this->$key) {
                $features[] = $label;
            }
        }

        return $features;
    }
}
