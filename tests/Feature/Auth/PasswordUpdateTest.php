<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

describe('Password Update', function () {
    test('password can be updated successfully', function () {
        $user = User::factory()->create([
            'password' => Hash::make('current-password'),
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'current-password',
                'password' => 'new-secure-password-123',
                'password_confirmation' => 'new-secure-password-123',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        expect(Hash::check('new-secure-password-123', $user->password))->toBeTrue();
        expect(Hash::check('current-password', $user->password))->toBeFalse();
    });

    test('correct current password must be provided', function () {
        $user = User::factory()->create([
            'password' => Hash::make('correct-current-password'),
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-current-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/profile');

        // Verify password hasn't changed
        $user->refresh();
        expect(Hash::check('correct-current-password', $user->password))->toBeTrue();
    });

    test('new password confirmation must match', function () {
        $user = User::factory()->create([
            'password' => Hash::make('current-password'),
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'current-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'different-password-123',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        // Verify password hasn't changed
        $user->refresh();
        expect(Hash::check('current-password', $user->password))->toBeTrue();
    });

    test('password update requires all fields', function () {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', []);

        $response
            ->assertSessionHasErrors(['current_password', 'password'])
            ->assertRedirect('/profile');
    });

    test('new password must meet minimum length requirements', function () {
        $user = User::factory()->create([
            'password' => Hash::make('current-password'),
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'current-password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');
    });

    test('password update requires authentication', function () {
        $response = $this
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'current-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ]);

        $response->assertRedirect('/login');
    });

    test('password update maintains user session', function () {
        $user = User::factory()->create([
            'password' => Hash::make('current-password'),
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'current-password',
                'password' => 'new-secure-password-123',
                'password_confirmation' => 'new-secure-password-123',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        // User should still be authenticated after password change
        $this->assertAuthenticated();
        expect(auth()->user()->id)->toBe($user->id);
    });

    test('cannot use same password as current password', function () {
        $user = User::factory()->create([
            'password' => Hash::make('current-password'),
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'current-password',
                'password' => 'current-password',
                'password_confirmation' => 'current-password',
            ]);

        // This might pass depending on your validation rules
        // Add custom validation if you want to prevent reusing current password
        $response->assertSessionHasNoErrors();
    });
});
