<?php

namespace Tests\Feature;

use App\Models\Negocio;
use App\Models\Product;
use App\Models\TurnoCaja;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BoletaTermicaTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_genera_comprobante_termico_con_desglose_tributario_y_precios_de_servidor()
    {
        $negocio = Negocio::create(['name' => 'Minimarket Térmico']);
        $cajero = User::factory()->cajero()->create([
            'negocio_id' => $negocio->id,
            'name' => 'Sofía Cajera',
        ]);

        $this->actingAs($cajero);

        TurnoCaja::create([
            'negocio_id' => $negocio->id,
            'user_id' => $cajero->id,
            'monto_inicial' => 30000,
            'estado' => 'abierto',
            'fecha_apertura' => now(),
        ]);

        $prod = Product::create([
            'sku' => 'BOL-01',
            'name' => 'Café Grano 250g',
            'price' => 5950,
            'stock' => 10,
        ]);

        // Intento de enviar precio alterado en cliente: servidor debe calcular $11.900 ($10.000 neto + $1.900 IVA)
        $res = $this->post('/pos/checkout', [
            'items' => [['product_id' => $prod->id, 'quantity' => 2, 'price' => 100]],
            'payment_method' => 'Efectivo',
            'amount_received' => 15000,
        ]);

        $res->assertRedirect();
        $res->assertSessionHasNoErrors();
        $res->assertSessionHas('ultimaBoleta');

        $boleta = session('ultimaBoleta');
        $this->assertSame('Minimarket Térmico', $boleta['negocio_nombre']);
        $this->assertSame('Sofía Cajera', $boleta['cajero']);
        $this->assertSame(11900, $boleta['total']);
        $this->assertSame(10000, $boleta['neto']);
        $this->assertSame(1900, $boleta['iva']);
        $this->assertSame(15000, $boleta['amount_received']);
        $this->assertSame(3100, $boleta['change']);
        $this->assertSame(2, $boleta['total_articulos']);
        $this->assertSame('BOL-01', $boleta['items'][0]['sku']);
        $this->assertSame(5950, $boleta['items'][0]['price']);
        $this->assertStringStartsWith('GS-', $boleta['codigo_verificacion']);
    }

    public function test_cajero_puede_consultar_ultima_boleta_de_su_turno_activo_para_reimpresion()
    {
        $negocio = Negocio::create(['name' => 'Cafetería Reimpresión']);
        $cajero = User::factory()->cajero()->create(['negocio_id' => $negocio->id]);

        $this->actingAs($cajero);

        TurnoCaja::create([
            'negocio_id' => $negocio->id,
            'user_id' => $cajero->id,
            'monto_inicial' => 25000,
            'estado' => 'abierto',
            'fecha_apertura' => now(),
        ]);

        $prod = Product::create([
            'sku' => 'CAP-01',
            'name' => 'Capuccino Doble',
            'price' => 3500,
            'stock' => 20,
        ]);

        $this->post('/pos/checkout', [
            'items' => [['product_id' => $prod->id, 'quantity' => 1]],
            'payment_method' => 'Débito',
        ])->assertSessionHasNoErrors();

        $ultimaVenta = Venta::latest('id')->firstOrFail();

        $res = $this->getJson("/pos/boleta/{$ultimaVenta->id}");
        $res->assertStatus(200);
        $res->assertJsonPath('boleta.id', $ultimaVenta->id);
        $res->assertJsonPath('boleta.total', 3500);
        $res->assertJsonPath('boleta.payment_method', 'Débito');

        // La vista /pos entrega ultimaBoletaTurno para el atajo F6
        $posPage = $this->get('/pos')->assertStatus(200)->viewData('page');
        $this->assertSame($ultimaVenta->id, $posPage['props']['ultimaBoletaTurno']['id']);
    }

    public function test_cajero_no_puede_enumerar_boletas_anteriores_para_evitar_fuga_de_arqueo_ciego()
    {
        $negocio = Negocio::create(['name' => 'Local Arqueo Estricto']);
        $cajero = User::factory()->cajero()->create(['negocio_id' => $negocio->id]);

        $this->actingAs($cajero);

        TurnoCaja::create([
            'negocio_id' => $negocio->id,
            'user_id' => $cajero->id,
            'monto_inicial' => 40000,
            'estado' => 'abierto',
            'fecha_apertura' => now(),
        ]);

        $prod = Product::create([
            'sku' => 'ARR-01',
            'name' => 'Empanada Queso',
            'price' => 2500,
            'stock' => 20,
        ]);

        $this->post('/pos/checkout', [
            'items' => [['product_id' => $prod->id, 'quantity' => 1]],
            'payment_method' => 'Efectivo',
            'amount_received' => 3000,
        ]);
        $primeraVenta = Venta::latest('id')->firstOrFail();

        $this->post('/pos/checkout', [
            'items' => [['product_id' => $prod->id, 'quantity' => 2]],
            'payment_method' => 'Efectivo',
            'amount_received' => 5000,
        ]);
        $segundaVenta = Venta::latest('id')->firstOrFail();

        // Por ADR-04 / DEF-21, la boleta anterior ya no es accesible al cajero (403); solo la última (200)
        $this->getJson("/pos/boleta/{$primeraVenta->id}")->assertStatus(403);
        $this->getJson("/pos/boleta/{$segundaVenta->id}")->assertStatus(200);
    }

    public function test_admin_puede_reimprimir_cualquier_boleta_historica_de_su_negocio()
    {
        $negocio = Negocio::create(['name' => 'Ferretería Histórica']);
        $admin = User::factory()->create(['negocio_id' => $negocio->id, 'role' => 'admin']);
        $cajero = User::factory()->cajero()->create(['negocio_id' => $negocio->id]);

        $turno = TurnoCaja::create([
            'negocio_id' => $negocio->id,
            'user_id' => $cajero->id,
            'monto_inicial' => 20000,
            'estado' => 'abierto',
            'fecha_apertura' => now(),
        ]);

        $this->actingAs($cajero);
        $prod = Product::create([
            'sku' => 'FER-09',
            'name' => 'Destornillador Cruz',
            'price' => 4200,
            'stock' => 15,
        ]);

        $this->post('/pos/checkout', [
            'items' => [['product_id' => $prod->id, 'quantity' => 1]],
            'payment_method' => 'Transferencia',
        ]);
        $venta1 = Venta::latest('id')->firstOrFail();

        $this->post('/pos/checkout', [
            'items' => [['product_id' => $prod->id, 'quantity' => 1]],
            'payment_method' => 'Crédito',
        ]);

        $this->actingAs($admin);
        // Admin sí puede reimprimir boletas históricas y ver folio/codigo_verificacion en transacciones del turno
        $this->getJson("/pos/boleta/{$venta1->id}")
            ->assertStatus(200)
            ->assertJsonPath('boleta.folio', str_pad((string) $venta1->id, 6, '0', STR_PAD_LEFT));

        $tx = $this->getJson("/cajas/{$turno->id}/transacciones")->assertStatus(200);
        $this->assertNotEmpty($tx->json('ventas.0.folio'));
        $this->assertNotEmpty($tx->json('ventas.0.codigo_verificacion'));
        $this->assertSame('FER-09', $tx->json('ventas.0.detalles.0.sku'));
    }

    public function test_aislamiento_multitenant_impide_acceder_a_boleta_de_otro_comercio()
    {
        $negocioA = Negocio::create(['name' => 'Tienda Boletas A']);
        $adminA = User::factory()->create(['negocio_id' => $negocioA->id, 'role' => 'admin']);

        $negocioB = Negocio::create(['name' => 'Tienda Boletas B']);
        $cajeroB = User::factory()->cajero()->create(['negocio_id' => $negocioB->id]);

        $this->actingAs($cajeroB);
        TurnoCaja::create([
            'negocio_id' => $negocioB->id,
            'user_id' => $cajeroB->id,
            'monto_inicial' => 10000,
            'estado' => 'abierto',
            'fecha_apertura' => now(),
        ]);

        $prodB = Product::create([
            'sku' => 'SEC-B1',
            'name' => 'Producto Secreto B',
            'price' => 8000,
            'stock' => 5,
        ]);

        $this->post('/pos/checkout', [
            'items' => [['product_id' => $prodB->id, 'quantity' => 1]],
            'payment_method' => 'Efectivo',
            'amount_received' => 10000,
        ]);
        $ventaB = Venta::latest('id')->firstOrFail();

        // Admin de Tienda A no puede acceder a la boleta de Tienda B (HasNegocio GlobalScope -> 404)
        $this->actingAs($adminA);
        $this->getJson("/pos/boleta/{$ventaB->id}")->assertStatus(404);
    }
}
