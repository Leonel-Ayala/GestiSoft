<?php

namespace Tests\Feature;

use App\Models\Negocio;
use App\Models\Product;
use App\Models\RetiroCaja;
use App\Models\TurnoCaja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RetiroCajaAndLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_cajero_puede_registrar_retiro_parcial_con_motivo_y_descuenta_total_esperado()
    {
        $negocio = Negocio::create(['name' => 'Comercial Retiros']);
        $cajero = User::factory()->cajero()->create(['negocio_id' => $negocio->id]);

        $this->actingAs($cajero);

        $this->post('/caja/abrir', ['monto_inicial' => 50000])->assertRedirect(route('pos.index'));
        $turno = TurnoCaja::abierto()->first();

        $res = $this->post('/caja/retirar', [
            'monto' => 15000,
            'motivo' => 'Pago proveedor insumos menores',
            'lock_version' => $turno->lock_version,
        ]);

        $res->assertRedirect(route('pos.index'));
        $res->assertSessionHasNoErrors();

        $turno->refresh();
        $this->assertSame(15000, $turno->monto_retiros);
        $this->assertSame(35000, $turno->total_esperado);
        $this->assertSame(2, $turno->lock_version);

        $this->assertDatabaseHas('retiros_caja', [
            'negocio_id' => $negocio->id,
            'turno_caja_id' => $turno->id,
            'user_id' => $cajero->id,
            'monto' => 15000,
            'motivo' => 'Pago proveedor insumos menores',
        ]);
    }

    public function test_retiro_parcial_sin_motivo_o_monto_invalido_es_rechazado()
    {
        $negocio = Negocio::create(['name' => 'Comercial Validación Retiro']);
        $cajero = User::factory()->cajero()->create(['negocio_id' => $negocio->id]);

        $this->actingAs($cajero);
        $this->post('/caja/abrir', ['monto_inicial' => 30000]);

        $resSinMotivo = $this->post('/caja/retirar', [
            'monto' => 5000,
            'motivo' => '',
        ]);
        $resSinMotivo->assertSessionHasErrors('motivo');

        $resMontoCero = $this->post('/caja/retirar', [
            'monto' => 0,
            'motivo' => 'Motivo válido',
        ]);
        $resMontoCero->assertSessionHasErrors('monto');
        $this->assertDatabaseCount('retiros_caja', 0);
    }

    public function test_retiro_parcial_mayor_al_efectivo_en_gaveta_es_rechazado_sin_filtrar_saldo()
    {
        $negocio = Negocio::create(['name' => 'Comercial Saldo Secreto']);
        $cajero = User::factory()->cajero()->create(['negocio_id' => $negocio->id]);

        $this->actingAs($cajero);
        $turno = TurnoCaja::create([
            'negocio_id' => $negocio->id,
            'user_id' => $cajero->id,
            'monto_inicial' => 20000,
            'total_esperado' => 20000,
            'lock_version' => 1,
            'estado' => 'abierto',
            'fecha_apertura' => now(),
        ]);

        // Intenta retirar $25.000 cuando solo hay $20.000 en gaveta
        $res = $this->postJson('/caja/retirar', [
            'monto' => 25000,
            'motivo' => 'Intento retiro excesivo',
            'lock_version' => 1,
        ]);

        $res->assertStatus(422);
        $mensaje = $res->json('error');
        $this->assertStringContainsString('Fondos en efectivo insuficientes', $mensaje);
        // ADR-04: Nunca filtrar el saldo teórico en el error
        $this->assertStringNotContainsString('20000', $mensaje);
        $this->assertStringNotContainsString('20.000', $mensaje);
        $this->assertDatabaseCount('retiros_caja', 0);
    }

    public function test_cierre_de_caja_con_retiros_calcula_arqueo_ciego_exacto()
    {
        $negocio = Negocio::create(['name' => 'Comercial Arqueo Retiros']);
        $cajero = User::factory()->cajero()->create(['negocio_id' => $negocio->id]);

        $this->actingAs($cajero);
        $this->post('/caja/abrir', ['monto_inicial' => 40000]);

        $prod = Product::create([
            'sku' => 'RET-01',
            'name' => 'Producto Test',
            'price' => 10000,
            'stock' => 10,
        ]);

        // Venta en efectivo de $20.000 -> gaveta $60.000
        $this->post('/pos/checkout', [
            'items' => [['product_id' => $prod->id, 'quantity' => 2]],
            'payment_method' => 'Efectivo',
            'amount_received' => 20000,
        ])->assertSessionHasNoErrors();

        $turno = TurnoCaja::abierto()->first();
        // lock_version debe haber avanzado a 2 tras el checkout
        $this->assertSame(2, $turno->lock_version);

        // Retiro de $15.000 -> esperado en gaveta $45.000
        $this->post('/caja/retirar', [
            'monto' => 15000,
            'motivo' => 'Drop de seguridad',
            'lock_version' => $turno->lock_version,
        ])->assertSessionHasNoErrors();

        $turno->refresh();
        $this->assertSame(3, $turno->lock_version);

        // Cierre declarando $45.000 exactos -> diferencia = 0
        $resCierre = $this->post('/caja/cerrar', [
            'monto_declarado' => 45000,
            'lock_version' => $turno->lock_version,
        ]);

        $resCierre->assertRedirect(route('pos.index'));
        $turno->refresh();
        $this->assertSame('cerrado', $turno->estado);
        $this->assertSame(15000, $turno->monto_retiros);
        $this->assertSame(45000, $turno->total_esperado);
        $this->assertSame(0, $turno->diferencia);
    }

    public function test_lock_optimista_rechaza_cierre_o_retiro_con_version_desactualizada()
    {
        $negocio = Negocio::create(['name' => 'Comercial Concurrencia']);
        $cajero = User::factory()->cajero()->create(['negocio_id' => $negocio->id]);

        $this->actingAs($cajero);
        $this->post('/caja/abrir', ['monto_inicial' => 30000]);

        $prod = Product::create([
            'sku' => 'LCK-01',
            'name' => 'Producto Lock',
            'price' => 5000,
            'stock' => 10,
        ]);

        // Pantalla cargada tenía lock_version = 1, pero ocurre una venta que sube lock_version a 2
        $this->post('/pos/checkout', [
            'items' => [['product_id' => $prod->id, 'quantity' => 1]],
            'payment_method' => 'Efectivo',
            'amount_received' => 5000,
        ]);

        // Intento de retiro con versión obsoleta (lock_version = 1) -> 409 Conflict
        $resRetiro = $this->postJson('/caja/retirar', [
            'monto' => 5000,
            'motivo' => 'Retiro concurrente obsoleto',
            'lock_version' => 1,
        ]);
        $resRetiro->assertStatus(409);

        // Intento de cierre con versión obsoleta (lock_version = 1) -> 409 Conflict
        $resCierre = $this->postJson('/caja/cerrar', [
            'monto_declarado' => 30000,
            'lock_version' => 1,
        ]);
        $resCierre->assertStatus(409);

        $turno = TurnoCaja::abierto()->first();
        $this->assertNotNull($turno);
        $this->assertSame('abierto', $turno->estado);
        $this->assertSame(2, $turno->lock_version);
    }

    public function test_aislamiento_multitenant_en_retiros_de_caja()
    {
        $negocioA = Negocio::create(['name' => 'Tienda Retiros A']);
        $adminA = User::factory()->create(['negocio_id' => $negocioA->id, 'role' => 'admin']);
        $cajeroA = User::factory()->cajero()->create(['negocio_id' => $negocioA->id]);

        $negocioB = Negocio::create(['name' => 'Tienda Retiros B']);
        $cajeroB = User::factory()->cajero()->create(['negocio_id' => $negocioB->id]);

        // Turno y retiro en Negocio B
        $this->actingAs($cajeroB);
        $this->post('/caja/abrir', ['monto_inicial' => 50000]);
        $this->post('/caja/retirar', ['monto' => 10000, 'motivo' => 'Retiro Secreto B']);
        $turnoB = TurnoCaja::abierto()->first();

        // Admin A intenta consultar transacciones de Turno B -> 404 (GlobalScope HasNegocio)
        $this->actingAs($adminA);
        $this->getJson("/cajas/{$turnoB->id}/transacciones")->assertStatus(404);

        // RetiroCaja también aislado por HasNegocio
        $this->assertSame(0, RetiroCaja::count());
    }
}
