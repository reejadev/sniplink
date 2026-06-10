<?php

namespace App\Models;

use Database\Factories\UrlClickFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UrlClick extends Model
{
    /** @use HasFactory<UrlClickFactory> */
    use HasFactory;
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'url_clicks';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = true;

    /**
     * The name of the "updated at" column.
     *
     * @var string|null
     */
    const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'url_id',
        'ip_address',
        'user_agent',
        'is_qr_scan',
        'clicked_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_qr_scan' => 'boolean',
            'clicked_at' => 'datetime',
        ];
    }

    /**
     * Get the URL that was clicked.
     */
    public function url(): BelongsTo
    {
        return $this->belongsTo(Url::class);
    }
}
