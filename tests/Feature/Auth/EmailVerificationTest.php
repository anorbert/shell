<?php

use App\Mail\AccountVerifiedWelcome;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Mail;

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get('/verify-email');

    $response->assertStatus(200);
});

test('email can be verified without an authenticated browser session', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
        absolute: false
    );

    $response = $this->get($verificationUrl);

    Event::assertDispatched(Verified::class);
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('login'));
    $response->assertSessionHas('status', 'Your email address has been verified. You can now sign in.');
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')],
        absolute: false
    );

    $this->get($verificationUrl)->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('email verification link can be opened using a different host alias', function () {
    $user = User::factory()->unverified()->create();

    $relativeUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
        absolute: false
    );

    $response = $this->get('http://127.0.0.1'.$relativeUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('login'));
});


test('a welcome email is sent to a client after successful email verification', function () {
    $user = User::factory()->unverified()->create();

    $user->markEmailAsVerified();
    Mail::fake();

    event(new Verified($user));

    Mail::assertSent(AccountVerifiedWelcome::class, function (AccountVerifiedWelcome $mail) use ($user) {
        return $mail->hasTo($user->email)
            && $mail->user->is($user);
    });
});

test('a welcome email is not sent for admin accounts', function () {
    $user = User::factory()->unverified()->create();
    $user->forceFill(['role' => 'admin'])->save();

    Mail::fake();
    $user->markEmailAsVerified();

    event(new Verified($user));

    Mail::assertNothingSent();
});
