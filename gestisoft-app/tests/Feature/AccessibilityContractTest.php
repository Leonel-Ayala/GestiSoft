<?php

namespace Tests\Feature;

use App\Models\Negocio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessibilityContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_html_declara_idioma_espanol_y_viewport_en_rutas_criticas(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('<html lang="es">', false)
            ->assertSee('name="viewport"', false);

        $negocio = Negocio::create(['name' => 'Comercio Accesibilidad Test']);
        $admin = User::factory()->create([
            'negocio_id' => $negocio->id,
            'role' => 'admin',
        ]);

        foreach (['/pos', '/cajas', '/dashboard'] as $ruta) {
            $this->actingAs($admin)
                ->get($ruta)
                ->assertOk()
                ->assertSee('<html lang="es">', false)
                ->assertSee('name="viewport"', false);
        }
    }

    public function test_vistas_react_conservan_landmarks_aria_y_controladores_chartjs(): void
    {
        $authLayout = file_get_contents(resource_path('js/Layouts/AuthenticatedLayout.jsx'));
        $guestLayout = file_get_contents(resource_path('js/Layouts/GuestLayout.jsx'));
        $dashboard = file_get_contents(resource_path('js/Pages/Dashboard.jsx'));
        $pos = file_get_contents(resource_path('js/Pages/POS/Index.jsx'));
        $cajas = file_get_contents(resource_path('js/Pages/Caja/Index.jsx'));
        $boletaModal = file_get_contents(resource_path('js/Components/BoletaTermicaModal.jsx'));

        $this->assertStringContainsString('id="main-content"', $authLayout);
        $this->assertStringContainsString('aria-label="Navegación principal"', $authLayout);
        $this->assertStringContainsString('id="main-content"', $guestLayout);

        $this->assertStringContainsString('BarController', $dashboard);
        $this->assertStringContainsString('LineController', $dashboard);
        $this->assertStringContainsString('DoughnutController', $dashboard);
        $this->assertStringContainsString('role="img"', $dashboard);
        $this->assertStringContainsString('aria-label=', $dashboard);

        $this->assertStringContainsString('<kbd', $pos);
        $this->assertStringContainsString('role="alert"', $pos);
        $this->assertStringContainsString('aria-live=', $pos);
        $this->assertStringContainsString('htmlFor="caja-filtro-estado"', $cajas);
        $this->assertStringContainsString('htmlFor="caja-filtro-cajero"', $cajas);
        $this->assertStringContainsString('role="dialog"', $boletaModal);
        $this->assertStringContainsString('items-start justify-center', $boletaModal);
        $this->assertStringContainsString('h-fit', $boletaModal);
    }

    public function test_env_example_y_composer_mantienen_configuracion_segura_y_php_84(): void
    {
        $envExample = file_get_contents(base_path('.env.example'));
        $composer = json_decode(file_get_contents(base_path('composer.json')), true);

        $this->assertStringContainsString('APP_DEBUG=false', $envExample);
        $this->assertStringContainsString('APP_LOCALE=es', $envExample);
        $this->assertStringContainsString('APP_TIMEZONE=America/Santiago', $envExample);
        $this->assertSame('^8.4', $composer['require']['php'] ?? null);
    }
}
