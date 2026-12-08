<?php

namespace Tests\Feature;

use App\Models\Negocio;
use App\Models\Product;
use App\Models\TurnoCaja;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaDetalle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function createVentaConDetalles(
        Negocio $negocio,
        User $user,
        TurnoCaja $turno,
        array $items,
        string $paymentMethod = 'Efectivo',
        $fecha = null
    ): Venta {
        $fecha = $fecha ?? now();
        $total = 0;
        foreach ($items as $item) {
            $total += $item['product']->price * $item['quantity'];
        }
        $neto = (int) round($total / 1.19);
        $iva = $total - $neto;

        $venta = new Venta();
        $venta->forceFill([
            'negocio_id' => $negocio->id,
            'user_id' => $user->id,
            'turno_caja_id' => $turno->id,
            'total' => $total,
            'neto' => $neto,
            'iva' => $iva,
            'payment_method' => $paymentMethod,
            'amount_received' => $paymentMethod === 'Efectivo' ? $total : null,
            'change' => $paymentMethod === 'Efectivo' ? 0 : null,
            'created_at' => $fecha,
            'updated_at' => $fecha,
        ])->save();

        foreach ($items as $item) {
            $detalle = new VentaDetalle();
            $detalle->forceFill([
                'venta_id' => $venta->id,
                'product_id' => $item['product']->id,
                'product_name' => $item['product']->name,
                'quantity' => $item['quantity'],
                'price' => $item['product']->price,
                'subtotal' => $item['product']->price * $item['quantity'],
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ])->save();
        }

        return $venta;
    }

    public function test_admin_ve_estado_vacio_sin_ventas()
    {
        $negocio = Negocio::create(['name' => 'Heladería Nueva']);
        $admin = User::factory()->create([
            'negocio_id' => $negocio->id,
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('tiene_datos', false)
            ->has('top_productos', 0)
            ->where('kpis.ingresos_periodo', 0)
        );
    }

    public function test_admin_ve_top_5_productos_y_totales_consolidados()
    {
        $negocio = Negocio::create(['name' => 'Comercial Top']);
        $admin = User::factory()->create([
            'negocio_id' => $negocio->id,
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        $turno = TurnoCaja::create([
            'negocio_id' => $negocio->id,
            'user_id' => $admin->id,
            'monto_inicial' => 20000,
            'total_esperado' => 20000,
            'estado' => 'abierto',
            'fecha_apertura' => now(),
        ]);

        $cantidades = [10, 9, 8, 7, 6, 5];
        $productos = [];
        foreach ($cantidades as $idx => $qty) {
            $productos[$idx] = Product::create([
                'sku' => 'TOP-00' . ($idx + 1),
                'name' => 'Producto ' . ($idx + 1),
                'price' => 1000,
                'stock' => 50,
            ]);
            $this->createVentaConDetalles($negocio, $admin, $turno, [
                ['product' => $productos[$idx], 'quantity' => $qty],
            ]);
        }

        // Suma: (10+9+8+7+6+5) * 1000 = 45.000
        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('tiene_datos', true)
            ->where('kpis.ingresos_periodo', 45000)
            ->where('kpis.cantidad_ventas', 6)
            ->has('top_productos', 5)
            ->where('top_productos.0.nombre', 'Producto 1')
            ->where('top_productos.0.unidades_vendidas', 10)
            ->where('top_productos.4.nombre', 'Producto 5')
            ->where('top_productos.4.unidades_vendidas', 6)
        );
    }

    public function test_dashboard_filtra_por_ultimos_7_dias_y_fechas_especificas()
    {
        $negocio = Negocio::create(['name' => 'Comercial Fechas']);
        $admin = User::factory()->create([
            'negocio_id' => $negocio->id,
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        $turno = TurnoCaja::create([
            'negocio_id' => $negocio->id,
            'user_id' => $admin->id,
            'monto_inicial' => 10000,
            'total_esperado' => 10000,
            'estado' => 'cerrado',
            'fecha_apertura' => now()->subDays(25),
            'fecha_cierre' => now(),
        ]);

        $producto = Product::create([
            'sku' => 'FEC-01',
            'name' => 'Café Grano',
            'price' => 5000,
            'stock' => 50,
        ]);

        $fechaAntigua = now()->subDays(20)->setTime(12, 0);
        $fechaReciente = now()->subDays(2)->setTime(14, 0);

        $this->createVentaConDetalles($negocio, $admin, $turno, [
            ['product' => $producto, 'quantity' => 3], // $15.000 hace 20 días
        ], 'Débito', $fechaAntigua);

        $this->createVentaConDetalles($negocio, $admin, $turno, [
            ['product' => $producto, 'quantity' => 2], // $10.000 hace 2 días
        ], 'Efectivo', $fechaReciente);

        // Últimos 7 días: solo incluye la venta reciente ($10.000)
        $res7d = $this->get('/dashboard?periodo=7d');
        $res7d->assertStatus(200);
        $res7d->assertInertia(fn ($page) => $page
            ->where('filtros.periodo', '7d')
            ->where('kpis.ingresos_periodo', 10000)
            ->where('kpis.cantidad_ventas', 1)
            ->has('ventas_por_dia', 7)
        );

        // Rango personalizado alrededor de hace 20 días: solo incluye la venta antigua ($15.000)
        $inicio = $fechaAntigua->copy()->subDay()->toDateString();
        $fin = $fechaAntigua->copy()->addDay()->toDateString();
        $resCustom = $this->get("/dashboard?periodo=personalizado&fecha_inicio={$inicio}&fecha_fin={$fin}");
        $resCustom->assertStatus(200);
        $resCustom->assertInertia(fn ($page) => $page
            ->where('filtros.periodo', 'personalizado')
            ->where('kpis.ingresos_periodo', 15000)
            ->where('kpis.cantidad_ventas', 1)
        );
    }

    public function test_dashboard_rechaza_rango_de_fechas_invalido()
    {
        $negocio = Negocio::create(['name' => 'Comercial Validación']);
        $admin = User::factory()->create([
            'negocio_id' => $negocio->id,
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        $response = $this->from('/dashboard')->get('/dashboard?periodo=personalizado&fecha_inicio=2026-12-10&fecha_fin=2026-12-01');
        $response->assertRedirect('/dashboard');
        $response->assertSessionHasErrors('fecha_fin');
    }

    public function test_dashboard_calcula_analisis_abc_pronostico_stock_y_combos()
    {
        $negocio = Negocio::create(['name' => 'Comercial Analítica']);
        $admin = User::factory()->create([
            'negocio_id' => $negocio->id,
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        $turno = TurnoCaja::create([
            'negocio_id' => $negocio->id,
            'user_id' => $admin->id,
            'monto_inicial' => 10000,
            'total_esperado' => 10000,
            'estado' => 'cerrado',
            'fecha_apertura' => now()->subDays(2),
            'fecha_cierre' => now(),
        ]);

        $prodEstrella = Product::create(['sku' => 'ABC-A', 'name' => 'Producto Estrella', 'price' => 30000, 'stock' => 2]);
        $prodCombo = Product::create(['sku' => 'ABC-B', 'name' => 'Producto Acompañante', 'price' => 5000, 'stock' => 20]);
        $prodEstancado = Product::create(['sku' => 'ABC-C', 'name' => 'Producto Lento', 'price' => 4000, 'stock' => 10]);

        // Dos boletas con Estrella + Acompañante (combo frecuente)
        $this->createVentaConDetalles($negocio, $admin, $turno, [
            ['product' => $prodEstrella, 'quantity' => 2],
            ['product' => $prodCombo, 'quantity' => 1],
        ], 'Crédito', now()->subDay());

        $this->createVentaConDetalles($negocio, $admin, $turno, [
            ['product' => $prodEstrella, 'quantity' => 1],
            ['product' => $prodCombo, 'quantity' => 1],
        ], 'Transferencia', now());

        $response = $this->get('/dashboard?periodo=7d');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->where('tiene_datos', true)
            ->has('ventas_por_dia', 7)
            ->has('combos_frecuentes', 1)
            ->where('combos_frecuentes.0.frecuencia', 2)
            ->where('analisis_abc.productos.0.sku', 'ABC-A')
            ->where('analisis_abc.productos.0.clase', 'A')
            ->where('analisis_abc.productos.2.sku', 'ABC-C')
            ->where('analisis_abc.productos.2.clase', 'C')
            ->where('analisis_abc.productos.2.estado_stock', 'estancado')
        );
    }

    public function test_dashboard_aislamiento_multitenant_estricto()
    {
        $negocioA = Negocio::create(['name' => 'Tienda A']);
        $adminA = User::factory()->create(['negocio_id' => $negocioA->id, 'role' => 'admin']);

        $negocioB = Negocio::create(['name' => 'Tienda B']);
        $adminB = User::factory()->create(['negocio_id' => $negocioB->id, 'role' => 'admin']);

        // Ventas en Negocio B
        $this->actingAs($adminB);
        $turnoB = TurnoCaja::create([
            'negocio_id' => $negocioB->id,
            'user_id' => $adminB->id,
            'monto_inicial' => 10000,
            'total_esperado' => 10000,
            'estado' => 'abierto',
            'fecha_apertura' => now(),
        ]);
        $prodB = Product::create(['sku' => 'SEC-B1', 'name' => 'Secreto Tienda B', 'price' => 99000, 'stock' => 10]);
        $this->createVentaConDetalles($negocioB, $adminB, $turnoB, [['product' => $prodB, 'quantity' => 3]]);

        // Admin A consulta su Dashboard: no debe ver nada de Tienda B
        $this->actingAs($adminA);
        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->where('tiene_datos', false)
            ->where('kpis.ingresos_periodo', 0)
            ->has('top_productos', 0)
            ->has('analisis_abc.productos', 0)
        );
        $response->assertDontSee('Secreto Tienda B');
    }

    public function test_dashboard_conserva_ventas_de_productos_eliminados_con_soft_delete()
    {
        $negocio = Negocio::create(['name' => 'Comercial SoftDelete']);
        $admin = User::factory()->create(['negocio_id' => $negocio->id, 'role' => 'admin']);

        $this->actingAs($admin);

        $turno = TurnoCaja::create([
            'negocio_id' => $negocio->id,
            'user_id' => $admin->id,
            'monto_inicial' => 10000,
            'total_esperado' => 10000,
            'estado' => 'abierto',
            'fecha_apertura' => now(),
        ]);

        $producto = Product::create([
            'sku' => 'DEL-01',
            'name' => 'Producto Descontinuado',
            'price' => 12000,
            'stock' => 10,
        ]);

        $this->createVentaConDetalles($negocio, $admin, $turno, [['product' => $producto, 'quantity' => 4]]);
        $producto->delete(); // SoftDelete (ADR-05)

        $response = $this->get('/dashboard');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->where('tiene_datos', true)
            ->where('kpis.ingresos_periodo', 48000)
            ->where('top_productos.0.nombre', 'Producto Descontinuado')
            ->where('top_productos.0.unidades_vendidas', 4)
        );
    }

    public function test_cajero_es_redirigido_desde_dashboard_a_pos()
    {
        $negocio = Negocio::create(['name' => 'Comercial RBAC']);
        $cajero = User::factory()->cajero()->create(['negocio_id' => $negocio->id]);

        $this->actingAs($cajero);

        $response = $this->get('/dashboard');
        $response->assertRedirect(route('pos.index'));
    }

    public function test_healthcheck_up_responde_200()
    {
        $response = $this->get('/up');
        $response->assertStatus(200);
    }
}
