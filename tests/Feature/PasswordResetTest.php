<?php

use App\Models\User;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

test('a user can request a password reset link', function () {
    $user = User::factory()->create(['email' => 'resetme@example.com']);

    $response = $this->postJson('/api/auth/forgot-password', [
        'email' => 'resetme@example.com',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'message',
        ]);
});

test('a user can reset their password with a valid token', function () {
    $user = User::factory()->create([
        'email' => 'resetvalid@example.com',
        'password' => Hash::make('old-password'),
    ]);

    /** @var PasswordBroker $broker */
    $broker = Password::broker();
    $token = $broker->createToken($user);

    $response = $this->postJson('/api/auth/reset-password', [
        'token' => $token,
        'email' => 'resetvalid@example.com',
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ]);

    $response->assertOk()
        ->assertJson([
            'message' => trans(Password::PASSWORD_RESET),
        ]);

    $user->refresh();
    expect(Hash::check('new-secret-password', $user->password))->toBeTrue();
});

test('password reset fails with invalid token', function () {
    User::factory()->create(['email' => 'badtoken@example.com']);

    $response = $this->postJson('/api/auth/reset-password', [
        'token' => 'invalid-token-string',
        'email' => 'badtoken@example.com',
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});
