<?php

namespace App\Models;

use Database\Factories\ShareLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $file_id
 * @property string $token
 * @property Carbon $expires_at
 * @property int $download_count
 * @property Carbon|null $last_downloaded_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['token', 'expires_at'])]
class ShareLink extends Model
{
    /** @use HasFactory<ShareLinkFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_downloaded_at' => 'datetime',
            'download_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<File, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    /**
     * @return HasMany<ShareLinkDownload, $this>
     */
    public function downloads(): HasMany
    {
        return $this->hasMany(ShareLinkDownload::class);
    }

    /**
     * Determine whether the link can no longer be used.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * The public URL anyone can open to download the file.
     */
    public function publicUrl(): string
    {
        return route('shared.show', $this->token);
    }
}
