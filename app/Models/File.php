<?php

namespace App\Models;

use App\Enums\FileStatus;
use App\Jobs\DeleteStoredObject;
use Database\Factories\FileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $disk
 * @property string $path
 * @property string|null $mime_type
 * @property int $size
 * @property FileStatus $status
 * @property Carbon|null $uploaded_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $active_links_count
 */
#[Fillable(['name', 'disk', 'path', 'mime_type', 'size', 'status', 'uploaded_at'])]
class File extends Model
{
    /** @use HasFactory<FileFactory> */
    use HasFactory, Prunable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => FileStatus::class,
            'size' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ShareLink, $this>
     */
    public function shareLinks(): HasMany
    {
        return $this->hasMany(ShareLink::class);
    }

    /**
     * Uploads that were started but never confirmed within a day are abandoned.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->where('status', FileStatus::Pending)
            ->where('created_at', '<=', now()->subDay());
    }

    /**
     * Remove any partially uploaded object before the row is pruned.
     */
    protected function pruning(): void
    {
        DeleteStoredObject::dispatch($this->disk, $this->path);
    }
}
