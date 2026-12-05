<?php

use App\Models\File;
use App\Models\ShareLink;
use App\Models\ShareLinkDownload;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('filesystems.default'));
});

test('a user can create a share link that expires after the chosen duration', function () {
    $this->freezeSecond();
    $file = File::factory()->create();

    $this->actingAs($file->user)
        ->post(route('share-links.store', $file), ['duration' => '7d'])
        ->assertRedirect(route('share-links.index'));

    $shareLink = $file->shareLinks()->sole();
    expect($shareLink->expires_at->equalTo(now()->addDays(7)))->toBeTrue()
        ->and(strlen($shareLink->token))->toBe(40);
});

test('share links require a valid duration and an uploaded file', function () {
    $file = File::factory()->create();
    $pending = File::factory()->for($file->user)->pending()->create();

    $this->actingAs($file->user)
        ->post(route('share-links.store', $file), ['duration' => '1y'])
        ->assertSessionHasErrors('duration');

    $this->actingAs($file->user)
        ->post(route('share-links.store', $pending), ['duration' => '1d'])
        ->assertSessionHasErrors('duration');

    expect(ShareLink::count())->toBe(0);
});

test('users cannot share, extend or delete links for another user\'s file', function () {
    $shareLink = ShareLink::factory()->create();
    $intruder = User::factory()->create();

    $this->actingAs($intruder)->post(route('share-links.store', $shareLink->file), ['duration' => '1d'])->assertForbidden();
    $this->actingAs($intruder)->patch(route('share-links.update', $shareLink), ['duration' => '1d'])->assertForbidden();
    $this->actingAs($intruder)->delete(route('share-links.destroy', $shareLink))->assertForbidden();
});

test('extending an active link adds time to its current expiry', function () {
    $this->freezeSecond();
    $shareLink = ShareLink::factory()->create(['expires_at' => now()->addHours(5)]);

    $this->actingAs($shareLink->file->user)
        ->patch(route('share-links.update', $shareLink), ['duration' => '1d'])
        ->assertSessionHasNoErrors();

    expect($shareLink->refresh()->expires_at->equalTo(now()->addHours(29)))->toBeTrue();
});

test('extending an expired link counts from now', function () {
    $this->freezeSecond();
    $shareLink = ShareLink::factory()->create(['expires_at' => now()->subDays(3)]);

    $this->actingAs($shareLink->file->user)
        ->patch(route('share-links.update', $shareLink), ['duration' => '1h'])
        ->assertSessionHasNoErrors();

    expect($shareLink->refresh()->expires_at->equalTo(now()->addHour()))->toBeTrue();
});

test('a user can delete a share link without deleting the file', function () {
    $shareLink = ShareLink::factory()->create();

    $this->actingAs($shareLink->file->user)
        ->delete(route('share-links.destroy', $shareLink))
        ->assertRedirect();

    expect($shareLink->fresh())->toBeNull()
        ->and($shareLink->file->fresh())->not->toBeNull();
});

test('share links page lists only the user\'s links', function () {
    $shareLink = ShareLink::factory()->create();
    ShareLink::factory()->create();

    $this->actingAs($shareLink->file->user)
        ->get(route('share-links.index'))
        ->assertInertia(fn ($page) => $page
            ->component('share-links/Index')
            ->has('shareLinks', 1)
            ->where('shareLinks.0.url', route('shared.show', $shareLink->token)));
});

test('anyone can open an active link and download the file', function () {
    $shareLink = ShareLink::factory()->create();
    Storage::disk($shareLink->file->disk)->put($shareLink->file->path, 'contents');

    $this->get(route('shared.show', $shareLink->token))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('shared/Show')
            ->where('isExpired', false)
            ->where('file.name', $shareLink->file->name));

    $this->get(route('shared.download', $shareLink->token))->assertRedirect();

    expect($shareLink->refresh()->download_count)->toBe(1)
        ->and($shareLink->last_downloaded_at)->not->toBeNull()
        ->and($shareLink->downloads()->count())->toBe(1);
});

test('previewable files open inline without counting as a download', function () {
    $shareLink = ShareLink::factory()->create();
    $shareLink->file->update(['mime_type' => 'image/png']);
    Storage::disk($shareLink->file->disk)->put($shareLink->file->path, 'contents');

    $this->get(route('shared.show', $shareLink->token))
        ->assertInertia(fn ($page) => $page->where('file.preview_kind', 'image'));

    $this->get(route('shared.preview', $shareLink->token))->assertRedirect();

    expect($shareLink->refresh()->download_count)->toBe(0)
        ->and($shareLink->downloads()->count())->toBe(0);
});

test('files that could run scripts are never previewed', function (string $mimeType) {
    $shareLink = ShareLink::factory()->create();
    $shareLink->file->update(['mime_type' => $mimeType]);

    $this->get(route('shared.show', $shareLink->token))
        ->assertInertia(fn ($page) => $page->where('file.preview_kind', null));

    $this->get(route('shared.preview', $shareLink->token))->assertNotFound();
})->with(['image/svg+xml', 'text/html', 'application/zip']);

test('expired links cannot be previewed', function () {
    $shareLink = ShareLink::factory()->expired()->create();

    $this->get(route('shared.preview', $shareLink->token))->assertStatus(410);
});

test('share links page includes seven days of download activity per link', function () {
    $this->freezeSecond();
    $shareLink = ShareLink::factory()->create();
    ShareLinkDownload::factory()->for($shareLink)->count(2)->create();
    ShareLinkDownload::factory()->for($shareLink)->create(['created_at' => now()->subDays(2)]);
    ShareLinkDownload::factory()->for($shareLink)->create(['created_at' => now()->subDays(8)]);

    $this->actingAs($shareLink->file->user)
        ->get(route('share-links.index'))
        ->assertInertia(fn ($page) => $page
            ->where('shareLinks.0.activity', [0, 0, 0, 0, 1, 0, 2]));
});

test('expired links do not reveal or serve the file', function () {
    $shareLink = ShareLink::factory()->expired()->create();

    $this->get(route('shared.show', $shareLink->token))
        ->assertInertia(fn ($page) => $page->where('isExpired', true)->where('file', null));

    $this->get(route('shared.download', $shareLink->token))->assertStatus(410);

    expect($shareLink->refresh()->download_count)->toBe(0);
});

test('unknown tokens return not found', function () {
    $this->get(route('shared.show', 'does-not-exist'))->assertNotFound();
    $this->get(route('shared.download', 'does-not-exist'))->assertNotFound();
});
