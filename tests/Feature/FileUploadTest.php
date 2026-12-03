<?php

use App\Enums\FileStatus;
use App\Jobs\DeleteStoredObject;
use App\Models\File;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake(config('filesystems.default'));
});

test('guests and unverified users cannot reach the files page', function () {
    $this->get(route('files.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('files.index'))
        ->assertRedirect(route('verification.notice'));
});

test('files page only lists the user\'s uploaded files', function () {
    $user = User::factory()->create();
    File::factory()->for($user)->create(['name' => 'mine.pdf']);
    File::factory()->for($user)->pending()->create(['name' => 'half-done.pdf']);
    File::factory()->create(['name' => 'someone-else.pdf']);

    $this->actingAs($user)
        ->get(route('files.index'))
        ->assertInertia(fn ($page) => $page
            ->component('files/Index')
            ->has('files', 1)
            ->where('files.0.name', 'mine.pdf'));
});

test('requesting an upload creates a pending file and a signed upload url', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson(route('files.uploads.store'), [
        'name' => 'report.pdf',
        'size' => 2048,
        'mime_type' => 'application/pdf',
    ]);

    $response->assertCreated()->assertJsonStructure(['file_id', 'upload_url', 'upload_headers']);

    $file = File::findOrFail($response->json('file_id'));
    expect($file->user_id)->toBe($user->id)
        ->and($file->status)->toBe(FileStatus::Pending)
        ->and($file->path)->toStartWith("uploads/{$user->id}/")
        ->and($file->path)->toEndWith('.pdf');
});

test('upload requests larger than the limit are rejected', function () {
    config(['filesystems.uploads.max_size_mb' => 1]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('files.uploads.store'), ['name' => 'big.zip', 'size' => 2 * 1024 * 1024])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('size');

    expect(File::count())->toBe(0);
});

test('completing an upload marks the file as uploaded with the stored size', function () {
    $file = File::factory()->pending()->create();
    Storage::disk($file->disk)->put($file->path, str_repeat('a', 1234));

    $this->actingAs($file->user)
        ->post(route('files.uploads.complete', $file))
        ->assertSessionHasNoErrors();

    $file->refresh();
    expect($file->status)->toBe(FileStatus::Uploaded)
        ->and($file->size)->toBe(1234)
        ->and($file->uploaded_at)->not->toBeNull();
});

test('completing an upload fails when the object never reached storage', function () {
    $file = File::factory()->pending()->create();

    $this->actingAs($file->user)
        ->post(route('files.uploads.complete', $file))
        ->assertSessionHasErrors('file');

    expect($file->refresh()->status)->toBe(FileStatus::Pending);
});

test('users cannot complete or delete another user\'s file', function () {
    $file = File::factory()->pending()->create();
    $intruder = User::factory()->create();

    $this->actingAs($intruder)->post(route('files.uploads.complete', $file))->assertForbidden();
    $this->actingAs($intruder)->delete(route('files.destroy', $file))->assertForbidden();

    expect($file->fresh())->not->toBeNull();
});

test('deleting a file removes its links and queues the object deletion', function () {
    Queue::fake();
    $file = File::factory()->hasShareLinks(2)->create();

    $this->actingAs($file->user)
        ->delete(route('files.destroy', $file))
        ->assertRedirect();

    expect(File::count())->toBe(0)
        ->and($file->shareLinks()->count())->toBe(0);

    Queue::assertPushed(DeleteStoredObject::class, fn ($job) => $job->path === $file->path && $job->disk === $file->disk);
});

test('the delete job removes the object from storage', function () {
    $disk = config('filesystems.default');
    Storage::disk($disk)->put('uploads/1/file.txt', 'hello');

    (new DeleteStoredObject($disk, 'uploads/1/file.txt'))->handle();

    Storage::disk($disk)->assertMissing('uploads/1/file.txt');
});

test('abandoned pending uploads are pruned', function () {
    Queue::fake();
    $abandoned = File::factory()->pending()->create(['created_at' => now()->subDays(2)]);
    $recent = File::factory()->pending()->create();
    $uploaded = File::factory()->create(['created_at' => now()->subDays(2)]);

    $this->artisan('model:prune', ['--model' => File::class])->assertSuccessful();

    expect($abandoned->fresh())->toBeNull()
        ->and($recent->fresh())->not->toBeNull()
        ->and($uploaded->fresh())->not->toBeNull();
    Queue::assertPushed(DeleteStoredObject::class, 1);
});
