<?php

namespace Tests\Feature;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityLoggingTest extends TestCase
{
    use RefreshDatabase;

    private function intento(string $password)
    {
        return $this->postJson('/security-login', [
            'email' => 'admin@monitor.test',
            'password' => $password,
        ]);
    }

    public function test_login_valido_registra_success(): void
    {
        User::factory()->create(['email' => 'admin@monitor.test']);

        $this->intento('password')->assertOk();

        $this->assertDatabaseHas('login_attempts', ['status' => 'success']);
    }

    public function test_dos_fallos_registran_dos_failed(): void
    {
        User::factory()->create(['email' => 'admin@monitor.test']);

        $this->intento('mal')->assertStatus(401);
        $this->intento('mal')->assertStatus(401);

        $this->assertSame(2, LoginAttempt::where('status', 'failed')->count());
    }

    public function test_cinco_fallos_bloquean_la_ip(): void
    {
        User::factory()->create(['email' => 'admin@monitor.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->intento('mal')->assertStatus(401);
        }

        // 6.º intento: se detecta el umbral y se activa el bloqueo
        $this->intento('mal')->assertStatus(429);
        // 7.º intento: IP ya bloqueada -> evento blocked, incluso con clave correcta
        $this->intento('password')->assertStatus(429);

        $this->assertDatabaseHas('login_attempts', ['status' => 'blocked']);
    }

    public function test_panel_requiere_login_y_permiso(): void
    {
        $this->get('/security-dashboard')->assertRedirect('/security-login');

        $comun = User::factory()->create(['email' => 'otro@monitor.test']);
        $this->actingAs($comun)->get('/security-dashboard')->assertForbidden();

        $admin = User::factory()->create(['email' => 'admin@monitor.test']);
        $this->actingAs($admin)->get('/security-dashboard')->assertOk();
    }
}
