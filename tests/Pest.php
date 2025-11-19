<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

expect()->extend('toBeValidEmail', function () {
    return $this->toMatch('/^[^\s@]+@[^\s@]+\.[^\s@]+$/');
});

expect()->extend('toBeSecurePassword', function () {
    return $this->toMatch('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d@$!%*?&]{8,}$/');
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Create an authenticated user for testing
 */
function createAuthenticatedUser(array $attributes = []): \App\Models\User
{
    return \App\Models\User::factory()->create($attributes);
}

/**
 * Create a test user with specific credentials
 */
function createTestUser(string $email = 'test@example.com', string $password = 'password123'): \App\Models\User
{
    return \App\Models\User::factory()->create([
        'email' => $email,
        'password' => \Illuminate\Support\Facades\Hash::make($password),
    ]);
}

/**
 * Generate valid registration data
 */
function validRegistrationData(array $overrides = []): array
{
    return array_merge([
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'SecurePassword123!',
        'password_confirmation' => 'SecurePassword123!',
    ], $overrides);
}

/**
 * Generate password update data
 */
function passwordUpdateData(string $currentPassword = 'password123', string $newPassword = 'NewPassword123!', array $overrides = []): array
{
    return array_merge([
        'current_password' => $currentPassword,
        'password' => $newPassword,
        'password_confirmation' => $newPassword,
    ], $overrides);
}

/**
 * Assert password was changed
 */
function assertPasswordChanged(\App\Models\User $user, string $newPassword): void
{
    $user->refresh();
    expect(\Illuminate\Support\Facades\Hash::check($newPassword, $user->password))
        ->toBeTrue('Password should have been changed to the new password');
}

/**
 * Generate fake user data
 */
function fakeUserData(array $overrides = []): array
{
    $faker = \Faker\Factory::create();

    return array_merge([
        'name' => $faker->name,
        'email' => $faker->unique()->safeEmail,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ], $overrides);
}
