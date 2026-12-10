<?php

namespace Tests\Feature;

use App\Models\Negocio;
use App\Models\Product;
use App\Models\RetiroCaja;
use App\Models\TurnoCaja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RetiroCajaAndLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_cajero_no_puede_registrar_retiro_parcial_sin_autorizacion_retorna_403()
    {
        $negocio = Negocio::create(['name' => 'Comercial Solo Admin']);
        $cajero = User::factory()->cajero()->create(['negocio_id' => $negocio->id]);

        $this->actingAs($cajero);
        $this->post('/caja/abrir', ['monto_inicial' => 50000])->assertRedirect(route('pos.index'));
        $turno = TurnoCaja::abierto()->firstOrFail();

        $res = $this->post('/caja/retirar', [
            'monto' => 5000,
            'motivo' => 'Intento retiro sin supervisor',
            'lock_version' => $turno->lock_version,
        ]);

        $res->assertStatus(403);
        $this->assertDatabaseCount('retiros_caja', 0);

        $turno->refresh();
        $this->assertSame(0, $turno->monto_retiros);
        $this->assertSame(50000, $turno->total_esperado);
    }

    public function test_cajero_con_credenciales_admin_invalidas_o_de_otro_negocio_es_rechazado()
    {
        $negocioA = Negocio::create(['name' => 'Local Autorización A']);
        $adminA = User::factory()->create([
            'negocio_id' => $negocioA->id,
            'role' => 'admin',
            'email' => 'admin.a@gestisoft.cl',
            'password' => Hash::make('secretA123'),
        ]);
        $cajeroA = User::factory()->cajero()->create(['negocio_id' => $negocioA->id]);

        $negocioB = Negocio::create(['name' => 'Local Autorización B']);
        $adminB = User::factory()->create([
            'negocio_id' => $negocioB->id,
            'role' => 'admin',
            'email' => 'admin.b@gestisoft.cl',
            'password' => Hash::make('secretB123'),
        ]);

        $this->actingAs($cajeroA);
        $this->post('/caja/abrir', ['monto_inicial' => 50000]);
        $turno = TurnoCaja::abierto()->firstOrFail();

        // Contraseña incorrecta del admin del mismo negocio -> 403
        $this->postJson('/caja/retirar', [
            'monto' => 5000,
            'motivo' => 'Clave errónea',
            'lock_version' => $turno->lock_version,
            'admin_email' => $adminA->email,
            'admin_password' => 'incorrecta',
        ])->assertStatus(403);

        // Credenciales válidas pero de Admin de OTRO negocio -> 403
        $this->postJson('/caja/retirar', [
            'monto' => 5000,
            'motivo' => 'Admin cruzado',
            'lock_version' => $turno->lock_version,
            'admin_email' => $adminB->email,
            'admin_password' => 'secretB123',
        ])->assertStatus(403);

        // Otro cajero intentando autorizar -> 403
        $cajero2 = User::factory()->cajero()->create([
            'negocio_id' => $negocioA->id,
            'email' => 'cajero2@gestisoft.cl',
            'password' => Hash::make('cajero1234'),
        ]);
        $this->postJson('/caja/retirar', [
            'monto' => 5000,
            'motivo' => 'Autorización entre cajeros',
            'lock_version' => $turno->lock_version,
            'admin_email' => $cajero2->email,
            'admin_password' => 'cajero1234',
        ])->assertStatus(403);

        $this->assertDatabaseCount('retiros_caja', 0);
    }

    public function test_cajero_puede_registrar_retiro_parcial_con_autorizacion_de_admin_del_mismo_negocio()
    {
        $negocio = Negocio::create(['name' => 'Local Manager Override']);
        $admin = User::factory()->create([
            'negocio_id' => $negocio->id,
            'name' => 'Dueño Autorizador',
            'role' => 'admin',
            'email' => 'dueno@gestisoft.cl',
            'password' => Hash::make('claveSuper123'),
        ]);
        $cajero = User::factory()->cajero()->create([
            'negocio_id' => $negocio->id,
            'name' => 'Cajero Mostrador',
        ]);

        $this->actingAs($cajero);
        $this->post('/caja/abrir', ['monto_inicial' => 50000])->assertRedirect(route('pos.index'));
        $turno = TurnoCaja::abierto()->firstOrFail();

        $res = $this->post('/caja/retirar', [
            'monto' => 12000,
            'motivo' => 'Pago envío insumos urgentes',
            'lock_version' => $turno->lock_version,
            'admin_email' => $admin->email,
            'admin_password' => 'claveSuper123',
        ]);

        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        // Sesión activa sigue perteneciendo al cajero sin cerrar ni perder carrito
        $this->assertAuthenticatedAs($cajero);

        $turno->refresh();
        $this->assertSame(12000, $turno->monto_retiros);
        $this->assertSame(38000, $turno->total_esperado);
        $this->assertSame(2, $turno->lock_version);

        // Auditoría registra al Administrador autorizador como responsable en retiros_caja
        $this->assertDatabaseHas('retiros_caja', [
            'negocio_id' => $negocio->id,
            'turno_caja_id' => $turno->id,
            'user_id' => $admin->id,
            'monto' => 12000,
            'motivo' => 'Pago envío insumos urgentes',
        ]);
    }

    public function test_admin_no_puede_registrar_retiro_parcial_sin_turno_abierto()
    {
        $negocio = Negocio::create(['name' => 'Comercial Sin Turno']);
        $admin = User::factory()->create(['negocio_id' => $negocio->id, 'role' => 'admin']);

        $this->actingAs($admin);

        // Sin ningún turno abierto
        $resSinTurno = $this->postJson('/caja/retirar', [
            'monto' => 5000,
            'motivo' => 'Retiro sin turno activo',
        ]);
        $resSinTurno->assertStatus(422);
        $this->assertDatabaseCount('retiros_caja', 0);

        // Con turno explícitamente cerrado tampoco debe permitir retirar
        $turnoCerrado = TurnoCaja::create([
            'negocio_id' => $negocio->id,
            'user_id' => $admin->id,
            'monto_inicial' => 40000,
            'total_esperado' => 40000,
            'estado' => 'cerrado',
            'fecha_apertura' => now()->subHours(4),
            'fecha_cierre' => now()->subHour(),
        ]);

        $resCerrado = $this->postJson('/caja/retirar', [
            'turno_caja_id' => $turnoCerrado->id,
            'monto' => 5000,
            'motivo' => 'Retiro sobre turno cerrado',
        ]);
        $resCerrado->assertStatus(422);
        $this->assertDatabaseCount('retiros_caja', 0);
    }

    public function test_admin_puede_registrar_retiro_parcial_con_motivo_y_descuenta_total_esperado()
    {
        $negocio = Negocio::create(['name' => 'Comercial Retiros']);
        $admin = User::factory()->create(['negocio_id' => $negocio->id, 'role' => 'admin']);
        $cajero = User::factory()->cajero()->create(['negocio_id' => $negocio->id]);

        // 1. Admin abre turno propio en POS y registra retiro
        $this->actingAs($admin);
        $this->post('/caja/abrir', ['monto_inicial' => 50000])->assertRedirect(route('pos.index'));
        $turnoAdmin = TurnoCaja::abierto()->where('user_id', $admin->id)->firstOrFail();

        $res = $this->post('/caja/retirar', [
            'monto' => 15000,
            'motivo' => 'Pago proveedor insumos menores',
            'lock_version' => $turnoAdmin->lock_version,
        ]);

        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $turnoAdmin->refresh();
        $this->assertSame(15000, $turnoAdmin->monto_retiros);
        $this->assertSame(35000, $turnoAdmin->total_esperado);
        $this->assertSame(2, $turnoAdmin->lock_version);

        // 2. Cajero abre su turno y el Administrador retira desde /cajas indicando turno_caja_id
        $this->actingAs($cajero);
        $this->post('/caja/abrir', ['monto_inicial' => 40000])->assertRedirect(route('pos.index'));
        $turnoCajero = TurnoCaja::abierto()->where('user_id', $cajero->id)->firstOrFail();

        $this->actingAs($admin);
        $this->post('/caja/retirar', [
            'turno_caja_id' => $turnoCajero->id,
            'monto' => 10000,
            'motivo' => 'Retiro de seguridad a caja fuerte',
            'lock_version' => $turnoCajero->lock_version,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $turnoCajero->refresh();
        $this->assertSame(10000, $turnoCajero->monto_retiros);
        $this->assertSame(30000, $turnoCajero->total_esperado);

        $this->assertDatabaseHas('retiros_caja', [
            'negocio_id' => $negocio->id,
            'turno_caja_id' => $turnoCajero->id,
            'user_id' => $admin->id,
            'monto' => 10000,
            'motivo' => 'Retiro de seguridad a caja fuerte',
        ]);
    }

    public function test_retiro_parcial_sin_motivo_o_monto_invalido_es_rechazado()
    {
        $negocio = Negocio::create(['name' => 'Comercial Validación Retiro']);
        $admin = User::factory()->create(['negocio_id' => $negocio->id, 'role' => 'admin']);

        $this->actingAs($admin);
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
        $admin = User::factory()->create(['negocio_id' => $negocio->id, 'role' => 'admin']);

        $this->actingAs($admin);
        TurnoCaja::create([
            'negocio_id' => $negocio->id,
            'user_id' => $admin->id,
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
        $this->assertStringNotContainsString('20000', $mensaje);
        $this->assertStringNotContainsString('20.000', $mensaje);
        $this->assertDatabaseCount('retiros_caja', 0);
    }

    public function test_cierre_de_caja_con_retiros_calcula_arqueo_ciego_exacto()
    {
        $negocio = Negocio::create(['name' => 'Comercial Arqueo Retiros']);
        $admin = User::factory()->create(['negocio_id' => $negocio->id, 'role' => 'admin']);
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

        $turno = TurnoCaja::abierto()->where('user_id', $cajero->id)->firstOrFail();
        $this->assertSame(2, $turno->lock_version);

        // Administrador retira $15.000 del turno del cajero -> esperado en gaveta $45.000
        $this->actingAs($admin);
        $this->post('/caja/retirar', [
            'turno_caja_id' => $turno->id,
            'monto' => 15000,
            'motivo' => 'Drop de seguridad',
            'lock_version' => $turno->lock_version,
        ])->assertSessionHasNoErrors();

        $turno->refresh();
        $this->assertSame(3, $turno->lock_version);

        // Cajero cierra declarando $45.000 exactos -> diferencia = 0
        $this->actingAs($cajero);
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
        $admin = User::factory()->create(['negocio_id' => $negocio->id, 'role' => 'admin']);
        $cajero = User::factory()->cajero()->create(['negocio_id' => $negocio->id]);

        $this->actingAs($cajero);
        $this->post('/caja/abrir', ['monto_inicial' => 30000]);

        $prod = Product::create([
            'sku' => 'LCK-01',
            'name' => 'Producto Lock',
            'price' => 5000,
            'stock' => 10,
        ]);

        // Venta sube lock_version a 2
        $this->post('/pos/checkout', [
            'items' => [['product_id' => $prod->id, 'quantity' => 1]],
            'payment_method' => 'Efectivo',
            'amount_received' => 5000,
        ]);
        $turno = TurnoCaja::abierto()->where('user_id', $cajero->id)->firstOrFail();

        // Admin intenta retirar con versión obsoleta (lock_version = 1) -> 409 Conflict
        $this->actingAs($admin);
        $resRetiro = $this->postJson('/caja/retirar', [
            'turno_caja_id' => $turno->id,
            'monto' => 5000,
            'motivo' => 'Retiro concurrente obsoleto',
            'lock_version' => 1,
        ]);
        $resRetiro->assertStatus(409);

        // Cajero intenta cerrar con versión obsoleta (lock_version = 1) -> 409 Conflict
        $this->actingAs($cajero);
        $resCierre = $this->postJson('/caja/cerrar', [
            'monto_declarado' => 30000,
            'lock_version' => 1,
        ]);
        $resCierre->assertStatus(409);

        $turno->refresh();
        $this->assertSame('abierto', $turno->estado);
        $this->assertSame(2, $turno->lock_version);
    }

    public function test_aislamiento_multitenant_en_retiros_de_caja()
    {
        $negocioA = Negocio::create(['name' => 'Tienda Retiros A']);
        $adminA = User::factory()->create(['negocio_id' => $negocioA->id, 'role' => 'admin']);

        $negocioB = Negocio::create(['name' => 'Tienda Retiros B']);
        $adminB = User::factory()->create(['negocio_id' => $negocioB->id, 'role' => 'admin']);

        // Turno y retiro en Negocio B por Admin B
        $this->actingAs($adminB);
        $this->post('/caja/abrir', ['monto_inicial' => 50000]);
        $turnoB = TurnoCaja::abierto()->firstOrFail();
        $this->post('/caja/retirar', [
            'turno_caja_id' => $turnoB->id,
            'monto' => 10000,
            'motivo' => 'Retiro Secreto B',
        ])->assertRedirect();

        // Admin A intenta consultar transacciones (404) o retirar de Turno B (422 por GlobalScope HasNegocio)
        $this->actingAs($adminA);
        $this->getJson("/cajas/{$turnoB->id}/transacciones")->assertStatus(404);
        $this->postJson('/caja/retirar', [
            'turno_caja_id' => $turnoB->id,
            'monto' => 5000,
            'motivo' => 'Intento retiro cruzado',
        ])->assertStatus(422);

        // RetiroCaja también aislado por HasNegocio
        $this->assertSame(0, RetiroCaja::count());
    }
}
