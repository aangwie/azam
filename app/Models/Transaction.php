<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    public const JENIS_DEBET = 'debet';

    public const JENIS_KREDIT = 'kredit';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'tanggal',
        'jenis',
        'nominal',
        'keterangan',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nominal' => 'decimal:2',
        ];
    }

    /**
     * Get the user that recorded the transaction.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include money coming in.
     */
    public function scopeDebet($query)
    {
        return $query->where('jenis', self::JENIS_DEBET);
    }

    /**
     * Scope a query to only include money going out.
     */
    public function scopeKredit($query)
    {
        return $query->where('jenis', self::JENIS_KREDIT);
    }

    /**
     * Determine if the transaction is money coming in.
     */
    public function isDebet(): bool
    {
        return $this->jenis === self::JENIS_DEBET;
    }

    /**
     * Get the signed amount (positive for debet, negative for kredit).
     */
    public function signedNominal(): float
    {
        return $this->isDebet() ? (float) $this->nominal : -1 * (float) $this->nominal;
    }
}
