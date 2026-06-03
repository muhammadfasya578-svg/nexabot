<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserTemplateUsage extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'template_id',
        'applied_at',
    ];

    protected $casts = [
        'applied_at' => 'datetime',
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'user_template_usage';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function template()
    {
        return $this->belongsTo(AITemplate::class, 'template_id');
    }
}
