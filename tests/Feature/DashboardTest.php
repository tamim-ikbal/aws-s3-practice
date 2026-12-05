<?php

use App\Models\ShareLink;
use App\Models\ShareLinkDownload;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the dashboard charts the last fourteen days of downloads for the user\'s links', function () {
    $this->freezeSecond();
    $shareLink = ShareLink::factory()->create();
    ShareLinkDownload::factory()->for($shareLink)->count(3)->create();
    ShareLinkDownload::factory()->for($shareLink)->create(['created_at' => now()->subDays(13)]);
    ShareLinkDownload::factory()->create();

    $this->actingAs($shareLink->file->user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->has('activity', 14)
            ->where('activity.0', ['date' => now()->subDays(13)->toDateString(), 'count' => 1])
            ->where('activity.13', ['date' => now()->toDateString(), 'count' => 3]));
});
