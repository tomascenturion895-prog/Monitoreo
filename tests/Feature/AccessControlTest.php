<?php

namespace Tests\Feature;

use App\Models\BlockedIp;
use App\Models\User;
use App\Services\ServerMetrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Métricas falsas: no se ejecuta PowerShell en las pruebas
        $this->app->instance(ServerMetrics::class, new class extends ServerMetrics {
            public function snapshot(): array
            {
                return [
                    'hostname' => 'PC', 'os' => 'Windows NT 10.0', 'php' => PHP_VERSION,
                    'disk' => ['total_gb' => 100.0, 'free_gb' => 40.0, 'used_pct' => 60.0],
                    'memory' => ['total_mb' => 8000, 'available_mb' => 4000, 'used_pct' => 50.0],
                    'cpu_pct' => 10, 'uptime_s' => 3600, 'cpu_temp_c' => null,
                    'at' => now()->toIso8601String(),
                ];
            }
        });
    }

    private function admin(): User
    {
        return User::factory()->create(['email' => 'admin@monitor.test']);
    }

    public function test_el_monitoreo_requiere_sesion(): void
    {
        $this->get('/monitoreo')->assertRedirect('/security-login');
        $this->get('/servidor')->assertRedirect('/security-login');
    }

    public function test_usuario_con_sesion_ve_el_monitoreo(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/monitoreo')->assertOk();
    }

    public function test_api_remota_sin_sesion_da_401_y_local_es_publica(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
            ->getJson('/api/metrics')->assertStatus(401);

        $this->getJson('/api/metrics')->assertOk()->assertJsonStructure(['hostname', 'disk']);
    }

    public function test_api_remota_con_sesion_responde(): void
    {
        $this->actingAs(User::factory()->create())
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])
            ->getJson('/api/metrics')->assertOk();
    }

    public function test_un_usuario_comun_no_entra_a_la_administracion(): void
    {
        $this->actingAs(User::factory()->create(['email' => 'otro@monitor.test']));
        $this->get('/admin/usuarios')->assertForbidden();
        $this->get('/admin/ips')->assertForbidden();
    }

    public function test_el_admin_crea_un_usuario_que_puede_ingresar(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/usuarios', ['name' => 'Ana', 'email' => 'ana@monitor.test', 'password' => 'ClaveSegura123'])
            ->assertSessionHasNoErrors();

        auth()->logout();

        $this->postJson('/security-login', ['email' => 'ana@monitor.test', 'password' => 'ClaveSegura123'])
            ->assertOk();
    }

    public function test_usuario_bloqueado_no_puede_ingresar(): void
    {
        $ana = User::factory()->create(['email' => 'ana@monitor.test']);
        $this->actingAs($this->admin())->post("/admin/usuarios/{$ana->id}/bloquear");
        auth()->logout();

        $this->postJson('/security-login', ['email' => 'ana@monitor.test', 'password' => 'password'])
            ->assertStatus(403);
        $this->assertDatabaseHas('login_attempts', ['status' => 'blocked']);

        // Con clave incorrecta no se revela que la cuenta está bloqueada
        $this->postJson('/security-login', ['email' => 'ana@monitor.test', 'password' => 'mal'])
            ->assertStatus(401);
    }

    public function test_sesion_abierta_se_cierra_al_bloquear_la_cuenta(): void
    {
        $ana = User::factory()->create();
        $ana->forceFill(['blocked_at' => now()])->save();

        $this->actingAs($ana)->get('/monitoreo')->assertRedirect('/security-login');
        $this->assertGuest();
    }

    public function test_el_admin_no_puede_bloquearse_a_si_mismo(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post("/admin/usuarios/{$admin->id}/bloquear")->assertSessionHasErrors('user');
        $this->assertNull($admin->fresh()->blocked_at);
    }

    public function test_ip_bloqueada_no_puede_abrir_el_sitio(): void
    {
        BlockedIp::create(['ip_address' => '127.0.0.1']);

        $this->get('/security-login')->assertForbidden();
    }

    public function test_el_admin_no_puede_bloquear_su_propia_ip(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/ips', ['ip' => '127.0.0.1'])
            ->assertSessionHasErrors('ip');
        $this->assertDatabaseCount('blocked_ips', 0);
    }

    public function test_el_admin_bloquea_otra_ip(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/ips', ['ip' => '203.0.113.9', 'minutes' => 30, 'reason' => 'prueba'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('blocked_ips', ['ip_address' => '203.0.113.9']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->get('/security-login')->assertForbidden();
    }
}
