<?php

use App\Filament\Resources\Alumnos\Pages\CreateAlumno;
use App\Filament\Resources\Alumnos\Pages\EditAlumno;
use App\Filament\Resources\Alumnos\Pages\ListAlumnos;
use App\Filament\Resources\Docentes\Pages\CreateDocente;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Alumno;
use App\Models\Docente;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Database\Seeders\BackendAccessSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(BackendAccessSeeder::class);
});

it('crea automáticamente cuenta SGA al dar de alta un alumno en Filament y permite loguearse por DNI formateado o email', function (): void {
    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    $this->actingAs($preceptor);

    Livewire::test(CreateAlumno::class)
        ->fillForm([
            'dni' => '43.698.145',
            'apellido' => 'Velazquez',
            'nombre' => 'Edgar Jesus',
            'email' => 'Edgar.Velazquez@Example.com',
            'estado' => 'activo',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var Alumno $alumno */
    $alumno = Alumno::query()->where('dni', '43.698.145')->firstOrFail();
    $user = $alumno->user()->firstOrFail();

    expect($user->userName)->toBe('43698145')
        ->and($user->email)->toBe('edgar.velazquez@example.com')
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->hasRole(BackendRoleAssignments::ROLE_ALUMNO))->toBeTrue()
        ->and(Hash::check('43698145', $user->password))->toBeTrue();

    auth()->guard('web')->logout();

    // Login con DNI formateado (con puntos)
    $loginFormatted = $this->postJson('/api/login', [
        'identifier' => '43.698.145',
        'password' => '43698145',
    ])
        ->assertOk()
        ->assertJsonPath('must_change_password', true)
        ->assertJsonPath('roles.0', BackendRoleAssignments::ROLE_ALUMNO);

    $token = $loginFormatted->json('token');

    // Login con email en mayúsculas
    $this->postJson('/api/login', [
        'identifier' => 'EDGAR.VELAZQUEZ@EXAMPLE.COM',
        'password' => '43698145',
    ])->assertOk();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->putJson('/api/auth/password', [
            'current_password' => '43698145',
            'password' => 'ClaveSegura2027!',
            'password_confirmation' => 'ClaveSegura2027!',
        ])
        ->assertOk()
        ->assertJsonPath('must_change_password', false);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/alumno/perfil')
        ->assertOk()
        ->assertJsonPath('data.dni', '43.698.145');
});

it('crea automáticamente cuenta SGA al dar de alta un docente en Filament y habilita su portal', function (): void {
    $superadmin = User::factory()->create();
    $superadmin->assignRole(BackendRoleAssignments::ROLE_SUPERADMIN);
    $this->actingAs($superadmin);

    Livewire::test(CreateDocente::class)
        ->fillForm([
            'dni' => '29888777',
            'apellido' => 'Gómez',
            'nombre' => 'Laura',
            'email' => 'laura.gomez@iesnh.edu.ar',
            'estado' => 'activo',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    /** @var Docente $docente */
    $docente = Docente::query()->where('dni', '29888777')->firstOrFail();
    $user = $docente->user()->firstOrFail();

    expect($user->userName)->toBe('29888777')
        ->and($user->must_change_password)->toBeTrue()
        ->and($user->hasRole(BackendRoleAssignments::ROLE_DOCENTE))->toBeTrue();

    auth()->guard('web')->logout();

    $token = $this->postJson('/api/login', [
        'identifier' => '29888777',
        'password' => '29888777',
    ])
        ->assertOk()
        ->assertJsonPath('must_change_password', true)
        ->assertJsonPath('roles.0', BackendRoleAssignments::ROLE_DOCENTE)
        ->json('token');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->putJson('/api/auth/password', [
            'current_password' => '29888777',
            'password' => 'DocenteClave2027!',
            'password_confirmation' => 'DocenteClave2027!',
        ])
        ->assertOk();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/docente/perfil')
        ->assertOk();
});

it('genera la cuenta SGA desde Alumnos y blanquea la clave al DNI desde Usuarios revocando tokens previos', function (): void {
    $preceptor = User::factory()->create();
    $preceptor->assignRole(BackendRoleAssignments::ROLE_PRECEPTOR);
    $this->actingAs($preceptor);

    $alumno = Alumno::factory()->create([
        'user_id' => null,
        'dni' => '40111222',
        'apellido' => 'Sosa',
        'nombre' => 'Camila',
        'email' => null,
    ]);

    Livewire::test(EditAlumno::class, ['record' => $alumno->getRouteKey()])
        ->callAction('generarCuentaSga')
        ->assertHasNoActionErrors();

    $alumno->refresh();
    $user = $alumno->user()->firstOrFail();

    expect($user->userName)->toBe('40111222')
        ->and($user->email)->toBe('40111222@alumnos.iesnh.local')
        ->and($user->must_change_password)->toBeTrue();

    // Cambiamos la contraseña y dejamos un token activo
    $user->forceFill([
        'password' => 'OtraClave2027!',
        'must_change_password' => false,
    ])->save();
    $user->createToken('sga-portal');
    expect($user->tokens()->count())->toBe(1);

    Livewire::test(EditAlumno::class, ['record' => $alumno->getRouteKey()])
        ->assertActionDoesNotExist('blanquearClaveSga');

    Livewire::test(ListAlumnos::class)
        ->assertActionDoesNotExist(TestAction::make('blanquearClaveSga')->table($alumno));

    $superadmin = User::factory()->create();
    $superadmin->assignRole(BackendRoleAssignments::ROLE_SUPERADMIN);
    $this->actingAs($superadmin);

    Livewire::test(ListUsers::class)
        ->assertActionHidden(TestAction::make('blanquearClaveSga')->table($superadmin))
        ->callAction(TestAction::make('blanquearClaveSga')->table($user))
        ->assertHasNoActionErrors();

    $user->refresh();
    expect($user->must_change_password)->toBeTrue()
        ->and(Hash::check('40111222', $user->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(0);
});

it('comando sga:aprovisionar-cuentas genera cuentas faltantes sin duplicar usuarios existentes', function (): void {
    $userExistente = User::factory()->create([
        'userName' => '39000111',
        'email' => 'existente@iesnh.edu.ar',
        'password' => 'ClavePrevia2027!',
        'must_change_password' => false,
    ]);
    $userExistente->assignRole(BackendRoleAssignments::ROLE_ALUMNO);

    $alumnoConCuenta = Alumno::factory()->create([
        'user_id' => $userExistente->id,
        'dni' => '39000111',
    ]);

    $alumnoSinCuenta = Alumno::factory()->create([
        'user_id' => null,
        'dni' => '45123456',
        'email' => 'sin.cuenta@iesnh.edu.ar',
    ]);

    $docenteSinCuenta = Docente::factory()->create([
        'user_id' => null,
        'dni' => '27654321',
        'email' => null,
    ]);

    $this->artisan('sga:aprovisionar-cuentas')
        ->expectsOutputToContain('Alumnos: 1, Docentes: 1')
        ->assertSuccessful();

    $alumnoSinCuenta->refresh();
    $docenteSinCuenta->refresh();

    expect($alumnoConCuenta->fresh()->user_id)->toBe($userExistente->id)
        ->and($alumnoSinCuenta->user_id)->not->toBeNull()
        ->and($alumnoSinCuenta->user->userName)->toBe('45123456')
        ->and($alumnoSinCuenta->user->hasRole(BackendRoleAssignments::ROLE_ALUMNO))->toBeTrue()
        ->and($docenteSinCuenta->user_id)->not->toBeNull()
        ->and($docenteSinCuenta->user->userName)->toBe('27654321')
        ->and($docenteSinCuenta->user->email)->toBe('27654321@docentes.iesnh.local')
        ->and($docenteSinCuenta->user->hasRole(BackendRoleAssignments::ROLE_DOCENTE))->toBeTrue()
        ->and(User::query()->where('userName', '39000111')->count())->toBe(1);
});
