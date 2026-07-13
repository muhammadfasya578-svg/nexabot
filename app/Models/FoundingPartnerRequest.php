<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoundingPartnerRequest extends Model
{
    protected $table = 'founding_partner_requests';

    protected $fillable = [
        'company_name',
        'logo',
        'pic_name',
        'pic_position',
        'email',
        'whatsapp',
        'website',
        'cs_count',
        'leads_per_day',
        'current_ai_obstacles',
        'joining_reason',
        'status',
        'meeting_date',
        'meeting_time',
        'meeting_location',
        'meeting_notes',
        'meeting_status',
    ];

    protected $casts = [
        'meeting_date' => 'date',
        'cs_count' => 'integer',
        'leads_per_day' => 'integer',
    ];

    /**
     * Get notes associated with this request.
     */
    public function notes(): HasMany
    {
        return $this->hasMany(FoundingPartnerNote::class, 'founding_partner_request_id')->latest();
    }
}
