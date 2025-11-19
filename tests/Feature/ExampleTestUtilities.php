<?php

use App\Models\User;

describe('Example Test Utilities Usage', function () {
    test('demonstrates helper functions for authentication testing', function () {
        // Using our custom helper to create a test user
        $user = createTestUser('demo@example.com', 'demo123');

        // Test login with helper
        $response = $this->post('/login', [
            'email' => 'demo@example.com',
            'password' => 'demo123',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
    });

    test('demonstrates registration data helpers', function () {
        // Using our helper for valid registration data
        $data = validRegistrationData([
            'email' => 'unique@example.com',
        ]);

        $response = $this->post('/register', $data);

        $response->assertRedirect(route('dashboard', absolute: false));
        expect(User::where('email', 'unique@example.com')->exists())->toBeTrue();
    });

    test('demonstrates fake data generation', function () {
        // Generate fake user data
        $fakeData = fakeUserData();

        $response = $this->post('/register', $fakeData);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
    });

    test('demonstrates password update helpers', function () {
        $user = createTestUser('password@example.com', 'oldpassword');

        // Using password update helper
        $updateData = passwordUpdateData('oldpassword', 'NewSecurePass123!');

        $response = $this
            ->actingAs($user)
            ->put('/password', $updateData);

        $response->assertRedirect('/profile');

        // Using our assertion helper
        assertPasswordChanged($user, 'NewSecurePass123!');
    });

    test('demonstrates email validation with custom expectation', function () {
        $validEmail = 'test@example.com';
        $invalidEmail = 'not-an-email';

        expect($validEmail)->toBeValidEmail();
        expect($invalidEmail)->not->toBeValidEmail();
    });

    test('demonstrates secure password validation', function () {
        $securePassword = 'SecurePass123!';
        $weakPassword = 'weak';

        expect($securePassword)->toBeSecurePassword();
        expect($weakPassword)->not->toBeSecurePassword();
    });
});
