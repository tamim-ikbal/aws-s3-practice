<?php

namespace App\Models;

use Database\Factories\ShareLinkDownloadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * One download made through a share link, used for the activity charts.
 *
 * @property int $id
 * @property int $share_link_id
 * @property Carbon $created_at
 */
class ShareLinkDownload extends Model
{
    /** @use HasFactory<ShareLinkDownloadFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<ShareLink, $this>
     */
    public function shareLink(): BelongsTo
    {
        return $this->belongsTo(ShareLink::class);
    }

    /**
     * Downloads per day for the user's links, oldest day first, with empty days included.
     *
     * @return list<array{date: string, count: int}>
     */
    public static function dailyCountsForUser(User $user, int $days): array
    {
        $counts = static::query()
            ->whereIn('share_link_id', $user->shareLinks()->select('share_links.id'))
            ->tap(fn (Builder $query) => self::withinLastDays($query, $days))
            ->selectRaw('date(created_at) as day, count(*) as downloads')
            ->groupBy('day')
            ->pluck('downloads', 'day');

        return self::fillDays($counts, $days);
    }

    /**
     * Downloads per day for each of the given links, keyed by link id.
     *
     * @param  array<int, int>  $shareLinkIds
     * @return array<int, list<int>>
     */
    public static function dailyCountsByLink(array $shareLinkIds, int $days): array
    {
        $rows = static::query()
            ->whereIn('share_link_id', $shareLinkIds)
            ->tap(fn (Builder $query) => self::withinLastDays($query, $days))
            ->selectRaw('share_link_id, date(created_at) as day, count(*) as downloads')
            ->groupBy('share_link_id', 'day')
            ->get()
            ->groupBy('share_link_id');

        return collect($shareLinkIds)
            ->mapWithKeys(fn (int $id) => [$id => array_column(
                self::fillDays(collect($rows->get($id))->pluck('downloads', 'day'), $days),
                'count',
            )])
            ->all();
    }

    /**
     * @param  Builder<static>  $query
     */
    private static function withinLastDays(Builder $query, int $days): void
    {
        $query->where('created_at', '>=', now()->startOfDay()->subDays($days - 1));
    }

    /**
     * @param  Collection<array-key, mixed>  $counts
     * @return list<array{date: string, count: int}>
     */
    private static function fillDays(Collection $counts, int $days): array
    {
        return array_map(function (int $daysAgo) use ($counts) {
            $date = now()->subDays($daysAgo)->toDateString();

            return ['date' => $date, 'count' => (int) $counts->get($date, 0)];
        }, range($days - 1, 0));
    }
}
