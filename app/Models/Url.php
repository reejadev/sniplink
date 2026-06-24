<?php

namespace App\Models;

use Database\Factories\UrlFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Url extends Model
{
    /** @use HasFactory<UrlFactory> */
    use HasFactory;
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'original_url',
        'short_code',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the user that owns the URL.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the clicks for the URL.
     */
    public function clicks(): HasMany
    {
        return $this->hasMany(UrlClick::class);
    }

    /**
     * Get the total number of clicks for the URL.
     */
    public function getClicksCount(): int
    {
        return $this->getTotalClicksCount();
    }

    /**
     * Get the total number of clicks for the URL.
     */
    public function getTotalClicksCount(): int
    {
        return $this->clicks()->count();
    }

    /**
     * Get the number of regular clicks for the URL.
     */
    public function getRegularClicksCount(): int
    {
        return $this->clicks()->where('is_qr_scan', false)->count();
    }

    /**
     * Get the number of QR scan clicks for the URL.
     */
    public function getQrScansCount(): int
    {
        return $this->clicks()->where('is_qr_scan', true)->count();
    }

    /**
     * Get regular click and QR scan percentages.
     *
     * @return array{regular: int, qr: int}
     */
    public function getClicksPercentage(): array
    {
        $totalClicks = $this->getTotalClicksCount();

        if ($totalClicks === 0) {
            return [
                'regular' => 0,
                'qr' => 0,
            ];
        }

        $regularPercentage = (int) round(($this->getRegularClicksCount() / $totalClicks) * 100);

        return [
            'regular' => $regularPercentage,
            'qr' => 100 - $regularPercentage,
        ];
    }
}
