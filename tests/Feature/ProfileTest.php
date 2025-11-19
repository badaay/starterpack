<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

describe('User Profile Management', function () {
    test('profile page is displayed for authenticated users', function () {
        $user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
        ]);

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    });

    test('profile page requires authentication', function () {
        $response = $this->get('/profile');

        $response->assertRedirect('/login');
    });

    describe('Profile Information Updates', function () {
        test('profile information can be updated successfully', function () {
            $user = User::factory()->create([
                'name' => 'Original Name',
                'email' => 'original@example.com',
            ]);

            $response = $this
                ->actingAs($user)
                ->patch('/profile', [
                    'name' => 'Updated Name',
                    'email' => 'updated@example.com',
                ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect('/profile');

            $user->refresh();

            expect($user->name)->toBe('Updated Name');
            expect($user->email)->toBe('updated@example.com');
            expect($user->email_verified_at)->toBeNull();
        });

        test('email verification status is unchanged when email remains the same', function () {
            $user = User::factory()->create([
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'email_verified_at' => now(),
            ]);

            $response = $this
                ->actingAs($user)
                ->patch('/profile', [
                    'name' => 'Updated Name',
                    'email' => 'john@example.com', // Same email
                ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect('/profile');

            $user->refresh();

            expect($user->name)->toBe('Updated Name');
            expect($user->email_verified_at)->not->toBeNull();
        });

        test('profile update requires valid email format', function () {
            $user = User::factory()->create();

            $response = $this
                ->actingAs($user)
                ->patch('/profile', [
                    'name' => 'Test User',
                    'email' => 'invalid-email-format',
                ]);

            $response->assertSessionHasErrors(['email']);
        });

        test('profile update requires unique email', function () {
            $existingUser = User::factory()->create(['email' => 'existing@example.com']);
            $user = User::factory()->create(['email' => 'user@example.com']);

            $response = $this
                ->actingAs($user)
                ->patch('/profile', [
                    'name' => 'Test User',
                    'email' => 'existing@example.com',
                ]);

            $response->assertSessionHasErrors(['email']);
        });

        test('profile update requires name field', function () {
            $user = User::factory()->create();

            $response = $this
                ->actingAs($user)
                ->patch('/profile', [
                    'name' => '',
                    'email' => 'test@example.com',
                ]);

            $response->assertSessionHasErrors(['name']);
        });
    });

    describe('Account Deletion', function () {
        test('user can delete their account with correct password', function () {
            $user = User::factory()->create([
                'password' => Hash::make('password123'),
            ]);

            $response = $this
                ->actingAs($user)
                ->delete('/profile', [
                    'password' => 'password123',
                ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect('/');

            $this->assertGuest();
            expect(User::find($user->id))->toBeNull();
        });

        test('correct password must be provided to delete account', function () {
            $user = User::factory()->create([
                'password' => Hash::make('correct-password'),
            ]);

            $response = $this
                ->actingAs($user)
                ->from('/profile')
                ->delete('/profile', [
                    'password' => 'wrong-password',
                ]);

            $response
                ->assertSessionHasErrors('password')
                ->assertRedirect('/profile');

            expect(User::find($user->id))->not->toBeNull();
            $this->assertAuthenticated();
        });

        test('account deletion requires password field', function () {
            $user = User::factory()->create();

            $response = $this
                ->actingAs($user)
                ->from('/profile')
                ->delete('/profile', []);

            $response
                ->assertSessionHasErrors(['password'])
                ->assertRedirect('/profile');

            expect(User::find($user->id))->not->toBeNull();
        });

        test('account deletion requires authentication', function () {
            $response = $this->delete('/profile', [
                'password' => 'password123',
            ]);

            $response->assertRedirect('/login');
        });
    });

    describe('Profile Data Validation', function () {
        test('name cannot exceed maximum length', function () {
            $user = User::factory()->create();
            $longName = str_repeat('a', 256); // Assuming max length is 255

            $response = $this
                ->actingAs($user)
                ->patch('/profile', [
                    'name' => $longName,
                    'email' => 'test@example.com',
                ]);

            $response->assertSessionHasErrors(['name']);
        });

        test('email cannot exceed maximum length', function () {
            $user = User::factory()->create();
            $longEmail = str_repeat('a', 250).'@example.com'; // Very long email

            $response = $this
                ->actingAs($user)
                ->patch('/profile', [
                    'name' => 'Test User',
                    'email' => $longEmail,
                ]);

            $response->assertSessionHasErrors(['email']);
        });
    });
});
