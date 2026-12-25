<?php

use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Hash;

it('renders the registration page for guests', function () {
    $response = $this->get(route('register'));

    $response->assertOk()
        ->assertSeeText('Daftar Akun');
});

it('redirects authenticated users away from the registration page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('register'));

    $response->assertRedirect(route('dashboard'));
});

it('registers a new user, provisions one warehouse, and authenticates the session', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Fadlan Praditya',
        'email' => 'Fadlan@Example.com',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();

    $user = User::where('email', 'fadlan@example.com')->firstOrFail();

    expect($user->name)->toBe('Fadlan Praditya');
    expect(Hash::check('rahasia123', $user->password))->toBeTrue();

    $this->assertDatabaseHas('warehouses', [
        'user_id' => $user->id,
        'name' => 'Gudang Fadlan Praditya',
    ]);
    expect(Warehouse::whereBelongsTo($user)->count())->toBe(1);
});

it('rejects empty registration payloads with Indonesian required messages', function () {
    $response = $this->from(route('register'))->post(route('register.store'), []);

    $response->assertRedirect(route('register'))
        ->assertSessionHasErrors([
            'name' => 'Nama wajib diisi.',
            'email' => 'Email wajib diisi.',
            'password' => 'Password wajib diisi.',
        ]);
    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('warehouses', 0);
});

it('rejects duplicate email addresses during registration', function () {
    User::factory()->create(['email' => 'fadlan@example.com']);

    $response = $this->from(route('register'))->post(route('register.store'), [
        'name' => 'Fadlan Kedua',
        'email' => 'FADLAN@example.com',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ]);

    $response->assertRedirect(route('register'))
        ->assertSessionHasErrors([
            'email' => 'Email sudah terdaftar.',
        ]);
    $this->assertGuest();
    $this->assertDatabaseCount('users', 1);
});

it('rejects passwords shorter than 8 characters or mismatched confirmation', function (
    string $password,
    string $confirmation,
    string $expectedMessage,
) {
    $response = $this->from(route('register'))->post(route('register.store'), [
        'name' => 'Fadlan',
        'email' => 'fadlan@example.com',
        'password' => $password,
        'password_confirmation' => $confirmation,
    ]);

    $response->assertRedirect(route('register'))
        ->assertSessionHasErrors([
            'password' => $expectedMessage,
        ]);
    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
})->with([
    'password too short' => ['1234567', '1234567', 'Password minimal 8 karakter.'],
    'confirmation mismatch' => ['rahasia123', 'berbeda123', 'Konfirmasi password tidak cocok.'],
]);
