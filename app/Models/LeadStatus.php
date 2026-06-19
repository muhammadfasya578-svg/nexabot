<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeadStatus extends Model
{
    protected $table = 'lead_statuses';

    protected static function booted()
    {
        static::creating(function ($leadStatus) {
            if (\Schema::hasColumn('lead_statuses', 'order')) {
                if (empty($leadStatus->order)) {
                    $maxOrder = static::where('user_id', $leadStatus->user_id)->max('order') ?? 0;
                    $leadStatus->order = $maxOrder + 1;
                }
            } else {
                if (empty($leadStatus->sort_order)) {
                    $maxOrder = static::where('user_id', $leadStatus->user_id)->max('sort_order') ?? 0;
                    $leadStatus->sort_order = $maxOrder + 1;
                }
            }
        });
    }

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'conditions',
        'color',
        'sort_order',
    ];

    /**
     * Get the user that owns the status.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the contacts in this status.
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class, 'lead_status_id');
    }

    /**
     * Initialize the default pipeline (Toko Online) for a user.
     */
    public static function initializeDefaultPipeline($userId): void
    {
        $defaultStatuses = [
            ['name' => 'Lead Baru', 'color' => '#3b82f6', 'description' => 'Prospek baru masuk dari chat', 'conditions' => "Baru pertama kali menyapa\nBertanya umum"],
            ['name' => 'Prospek', 'color' => '#6366f1', 'description' => 'Calon pembeli menunjukkan ketertarikan', 'conditions' => "Tanya harga produk\nTanya ongkir"],
            ['name' => 'Negosiasi', 'color' => '#f59e0b', 'description' => 'Tawar menawar harga atau metode pembayaran', 'conditions' => "Minta diskon\nTanya cicilan"],
            ['name' => 'Closing', 'color' => '#10b981', 'description' => 'Pembayaran lunas dan transaksi selesai', 'conditions' => "Sudah transfer\nKirim bukti bayar"],
            ['name' => 'Tidak Jadi', 'color' => '#ef4444', 'description' => 'Transaksi dibatalkan', 'conditions' => "Batal beli\nTidak merespon"],
        ];

        $order = 1;
        foreach ($defaultStatuses as $t) {
            self::create([
                'user_id' => $userId,
                'name' => $t['name'],
                'color' => $t['color'],
                'description' => $t['description'],
                'conditions' => $t['conditions'],
                'sort_order' => $order++,
            ]);
        }
    }
}
