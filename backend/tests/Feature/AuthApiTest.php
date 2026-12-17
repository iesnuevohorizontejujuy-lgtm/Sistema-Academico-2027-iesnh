<?php

use App\Models\Alumno;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed(BackendAccessSeeder::class);
});

it('permite login por userName (DNI) o email y rechaza credenciales inválidas', function (): void {
    $user = User::factory()->create([
        'userName' => '41750077',
        'email' => 'martin.perez@iesnh.edu.ar',
        'password' => Hash::make('ClaveSegura2027!'),
        'must_change_password' => false,
    ]);
    $user->assignRole(BackendRoleAssignments::ROLE_ALUMNO);

    $this->postJson('/api/login', [
        'identifier' => '41750077',
        'password' => 'ClaveSegura2027!',
    ])
        ->assertOk()
        ->assertJsonPath('user.userName', '41750077')
        ->assertJsonPath('must_change_password', false)
        ->assertJsonPath('roles.0', BackendRoleAssignments::ROLE_ALUMNO)
        ->assertJsonStructure(['token', 'token_type', 'must_change_password', 'roles', 'user']);

    $this->postJson('/api/login', [
        'email' => 'martin.perez@iesnh.edu.ar',
        'password' => 'ClaveSegura2027!',
    ])->assertOk();

    $this->postJson('/api/login', [
        'identifier' => '41750077',
        'password' => 'incorrecta',
    ])->assertUnauthorized();
});

it('bloquea rutas protegidas mientras must_change_password sea true y habilita tras el cambio', function (): void {
    $user = User::factory()->mustChangePassword()->create([
        'userName' => '46255825',
        'email' => 'maximo@iesnh.edu.ar',
        'password' => Hash::make('46255825'),
    ]);
    $user->assignRole(BackendRoleAssignments::ROLE_ALUMNO);
    Alumno::factory()->create([
        'user_id' => $user->id,
        'dni' => '46255825',
        'email' => 'maximo@iesnh.edu.ar',
    ]);

    Sanctum::actingAs($user);

    $this->getJson('/api/me')
        ->assertForbidden()
        ->assertJsonPath('code', 'PASSWORD_CHANGE_REQUIRED');

    $this->putJson('/api/auth/password', [
        'current_password' => '46255825',
        'password' => '46255825',
        'password_confirmation' => '46255825',
    ])->assertUnprocessable();

    $this->putJson('/api/auth/password', [
        'current_password' => '46255825',
        'password' => 'NuevaClave2027!',
        'password_confirmation' => 'NuevaClave2027!',
    ])
        ->assertOk()
        ->assertJsonPath('must_change_password', false);

    $user->refresh();
    expect($user->must_change_password)->toBeFalse();
    expect($user->password_changed_at)->not->toBeNull();

    $this->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('userName', '46255825')
        ->assertJsonPath('must_change_password', false);

    $this->postJson('/api/logout')->assertOk();
});

it('permite recuperar y restablecer contraseña limpiando must_change_password', function (): void {
    Notification::fake();

    $user = User::factory()->mustChangePassword()->create([
        'userName' => '37304881',
        'email' => 'elio@iesnh.edu.ar',
        'password' => Hash::make('37304881'),
    ]);
    $user->assignRole(BackendRoleAssignments::ROLE_ALUMNO);

    $this->postJson('/api/auth/forgot-password', [
        'email' => 'elio@iesnh.edu.ar',
    ])->assertOk();

    $capturedToken = null;
    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$capturedToken): bool {
        $capturedToken = $notification->token;

        return true;
    });

    expect($capturedToken)->not->toBeNull();

    $this->postJson('/api/auth/reset-password', [
        'token' => $capturedToken,
        'email' => 'elio@iesnh.edu.ar',
        'password' => 'ResetClave2027!',
        'password_confirmation' => 'ResetClave2027!',
    ])->assertOk();

    $user->refresh();
    expect($user->must_change_password)->toBeFalse();
    expect(Hash::check('ResetClave2027!', $user->password))->toBeTrue();
});
