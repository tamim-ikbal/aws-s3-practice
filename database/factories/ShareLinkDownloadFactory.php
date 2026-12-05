<?php

namespace Database\Factories;

use App\Models\ShareLink;
use App\Models\ShareLinkDownload;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShareLinkDownload>
 */
class ShareLinkDownloadFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'share_link_id' => ShareLink::factory(),
            'created_at' => now(),
        ];
    }
}
