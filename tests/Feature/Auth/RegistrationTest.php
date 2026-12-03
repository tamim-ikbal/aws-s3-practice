<?php

use App\Actions\Fortify\CreateNewUser;
use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('production only allows the company email domain', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['app.registration_email_domain' => 'orviko.com']);
    Password::defaults(fn () => Password::min(8));

    $input = ['name' => 'Someone', 'password' => 'secret-password', 'password_confirmation' => 'secret-password'];

    expect(fn () => app(CreateNewUser::class)->create([...$input, 'email' => 'someone@gmail.com']))
        ->toThrow(ValidationException::class, 'Only @orviko.com email addresses can register.');

    expect(app(CreateNewUser::class)->create([...$input, 'email' => 'member@orviko.com'])->exists)->toBeTrue();
});

test('any email domain can register outside production', function () {
    $user = app(CreateNewUser::class)->create([
        'name' => 'Local Dev',
        'email' => 'dev@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect($user->exists)->toBeTrue();
});

test('registration sends a queued verification email', function () {
    Notification::fake();

    $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    Notification::assertSentTo(User::where('email', 'test@example.com')->first(), QueuedVerifyEmail::class);
});
