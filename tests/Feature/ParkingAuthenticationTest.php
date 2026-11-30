<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ParkingAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_uses_demo_design_and_csrf_form(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Una entrada.', false)
            ->assertSee('name="_token"', false)
            ->assertSee('assets/parqueo/css/styles.css');
    }

    public function test_guests_cannot_access_parking_modules(): void
    {
        foreach ($this->modules() as $module) {
            $this->get('/parqueo/'.$module)->assertRedirect('/login');
        }
    }

    public function test_demo_user_can_sign_in_using_alias_or_email(): void
    {
        $this->seed(DemoUserSeeder::class);
        $user = User::where('email', 'admin@parqueo.demo')->firstOrFail();

        foreach (['admin', 'admin@parqueo.demo'] as $username) {
            $this->post('/login', ['username' => $username, 'password' => 'demo123'])->assertRedirect('/home');
            $this->assertAuthenticatedAs($user);
            $this->post('/logout')->assertRedirect('/');
            $this->assertGuest();
        }
    }

    public function test_invalid_password_does_not_authenticate(): void
    {
        $this->seed(DemoUserSeeder::class);
        $this->from('/login')->post('/login', ['username' => 'admin', 'password' => 'incorrect'])
            ->assertRedirect('/login')->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_view_all_demo_modules(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Operador de prueba']));

        foreach ($this->modules() as $module) {
            $this->get('/parqueo/'.$module)->assertOk()
                ->assertViewIs($module.'.listado')->assertViewHas('module', $module)
                ->assertSee('Operador de prueba')->assertSee('Cerrar sesión')->assertSee('<h1>', false)->assertSee('data-demo', false);
        }

        $this->get('/parqueo/desconocido')->assertNotFound();
        $this->get('/home')->assertRedirect('/parqueo/recepcion');
    }

    public function test_logout_revokes_access_to_the_panel(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/parqueo/recepcion')->assertRedirect('/login');
    }

    public function test_demo_seeder_preserves_existing_passwords(): void
    {
        $user = User::factory()->create(['email' => 'admin@parqueo.demo']);
        $password = $user->password;
        $this->seed(DemoUserSeeder::class);
        $this->seed(DemoUserSeeder::class);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame($password, $user->fresh()->password);
    }

    public function test_new_views_inherit_shared_layout_without_module_configuration(): void
    {
        Route::middleware('web')->get('/layout-example', fn () => Blade::render(
            "@extends('layouts.app') @section('content') Vista nueva de prueba @endsection"
        ));

        $this->actingAs(User::factory()->create(['name' => 'Usuario de layout']))
            ->get('/layout-example')->assertOk()
            ->assertSee('Vista nueva de prueba')->assertDontSee('data-demo', false)
            ->assertSee('Usuario de layout')
            ->assertSee('Cerrar sesión')
            ->assertSee('Pisos y lugares')
            ->assertSee('assets/parqueo/css/styles.css');
    }

    public function test_ajax_login_and_logout_use_json_responses(): void
    {
        $this->seed(DemoUserSeeder::class);
        $this->postJson('/login', ['username' => 'admin', 'password' => 'demo123'])->assertNoContent();
        $this->assertAuthenticated();
        $this->postJson('/logout')->assertNoContent();
        $this->assertGuest();
        $this->postJson('/login', ['username' => 'admin', 'password' => 'incorrect'])
            ->assertUnprocessable()->assertJsonValidationErrors('username');
    }

    public function test_frontend_assets_are_local_and_loaded_once_in_dependency_order(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/parqueo/recepcion');
        $response->assertOk()->assertSeeInOrder([
            'assets/plugins/jquery/jquery.min.js',
            'assets/plugins/bootstrap/bootstrap.bundle.min.js',
            'assets/plugins/datatables/dataTables.min.js',
            'assets/plugins/select2/select2.full.min.js',
            'assets/parqueo/js/app.js',
            'assets/parqueo/js/demo.js',
        ]);

        $this->assertSame(1, substr_count($response->getContent(), 'assets/parqueo/js/app.js'));
        $this->assertSame(1, substr_count($response->getContent(), 'assets/plugins/jquery/jquery.min.js'));

        foreach ([
            'plugins/jquery/jquery.min.js',
            'plugins/bootstrap/bootstrap.bundle.min.js',
            'plugins/bootstrap/modal.min.css',
            'plugins/datatables/dataTables.min.js',
            'plugins/datatables/dataTables.dataTables.min.css',
            'plugins/select2/select2.full.min.js',
            'plugins/select2/select2.min.css',
            'plugins/select2/i18n/es.js',
            'parqueo/css/plugins.css',
            'plugins/sweetalert2/sweetalert2.min.js',
            'plugins/sweetalert2/sweetalert2.min.css',
            'plugins/fontawesome/css/all.min.css',
            'plugins/fontawesome/webfonts/fa-solid-900.woff2',
            'plugins/fontawesome/webfonts/fa-regular-400.woff2',
            'plugins/fontawesome/webfonts/fa-brands-400.woff2',
        ] as $asset) {
            $this->assertFileExists(public_path('assets/'.$asset));
        }
    }

    private function modules(): array
    {
        return ['recepcion', 'cobros', 'cajas', 'historial', 'facturas', 'pisos', 'barreras', 'tarifario', 'usuarios', 'roles', 'reportes', 'configuracion'];
    }
}
