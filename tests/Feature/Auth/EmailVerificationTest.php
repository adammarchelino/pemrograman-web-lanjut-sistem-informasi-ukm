<?php

use App\Models\User;
use App\Notifications\KodeVerifikasiEmail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::emailVerification());
});

function kodeVerifikasiTerakhir(User $user): string
{
    $kode = null;

    Notification::assertSentTo(
        $user,
        KodeVerifikasiEmail::class,
        function (KodeVerifikasiEmail $notification) use (&$kode): bool {
            $kode = $notification->kode;

            return true;
        },
    );

    return (string) $kode;
}

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get(route('verification.notice'));

    $response->assertOk()->assertSee('Kode verifikasi');
});

test('unverified users are redirected to the verification notice', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('appearance.edit'))
        ->assertRedirect(route('verification.notice'));

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('verification.notice'));
});

test('sending the verification notification generates a six digit code', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();
    $user->sendEmailVerificationNotification();

    $kode = kodeVerifikasiTerakhir($user);

    expect($kode)->toMatch('/^\d{6}$/')
        ->and($user->fresh()->email_verification_code)->not->toBeNull()
        ->and($user->fresh()->email_verification_code)->not->toBe($kode)
        ->and($user->fresh()->email_verification_code_expires_at)->not->toBeNull();
});

test('email can be verified with the code sent to the user', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();
    $user->sendEmailVerificationNotification();
    $kode = kodeVerifikasiTerakhir($user);

    Event::fake();

    $response = $this->actingAs($user)->post(route('verification.code.verify'), ['kode' => $kode]);

    $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
    Event::assertDispatched(Verified::class);

    $user->refresh();

    expect($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->email_verification_code)->toBeNull()
        ->and($user->email_verification_code_expires_at)->toBeNull();
});

test('a wrong verification code does not verify the email', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();
    $kode = $user->buatKodeVerifikasi();
    $salah = $kode === '000000' ? '111111' : '000000';

    $this->actingAs($user)
        ->post(route('verification.code.verify'), ['kode' => $salah])
        ->assertSessionHasErrors('kode');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('an expired verification code is rejected', function () {
    $user = User::factory()->unverified()->create();
    $user->forceFill([
        'email_verification_code' => Hash::make('123456'),
        'email_verification_code_expires_at' => now()->subMinute(),
    ])->save();

    $this->actingAs($user)
        ->post(route('verification.code.verify'), ['kode' => '123456'])
        ->assertSessionHasErrors('kode');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('a code is rejected after five wrong attempts', function () {
    $user = User::factory()->unverified()->create();
    $kode = $user->buatKodeVerifikasi();
    $salah = $kode === '000000' ? '111111' : '000000';

    for ($i = 0; $i < 5; $i++) {
        $this->actingAs($user)->post(route('verification.code.verify'), ['kode' => $salah]);
    }

    $this->actingAs($user)
        ->post(route('verification.code.verify'), ['kode' => $kode])
        ->assertSessionHasErrors('kode');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('a verification code can only be used once', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();
    $kode = $user->buatKodeVerifikasi();

    $this->actingAs($user)
        ->post(route('verification.code.verify'), ['kode' => $kode])
        ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

    $this->actingAs($user)
        ->post(route('verification.code.verify'), ['kode' => $kode])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('email can be verified through the signed link', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')],
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('already verified user visiting verification link is redirected without firing event again', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $this->actingAs($user)->get($verificationUrl)
        ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertNotDispatched(Verified::class);
});
