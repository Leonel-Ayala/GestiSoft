<?php

namespace Tests\Feature;

use App\Models\MovimientoStock;
use App\Models\Negocio;
use App\Models\Product;
use App\Models\RetiroCaja;
use App\Models\TurnoCaja;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MysqlReferentialIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_eliminacion_logica_preserva_integridad_de_kardex_y_retiros()
    {
        $negocio = Negocio::create(['name' => 'Comercial Integridad']);
        $admin = User::factory()->create(['negocio_id' => $negocio->id, 'role' => 'admin']);

        $this->actingAs($admin);

        $this->post('/inventory', [
            'sku' => 'INT-01',
            'name' => 'Producto Auditado',
            'price' => 4500,
            'stock' => 10,
        ])->assertRedirect('/inventory');

        $product = Product::where('sku', 'INT-01')->firstOrFail();

        // Borrado lógico (SoftDeletes): el registro de Kardex permanece íntegro
        $this->delete("/inventory/{$product->id}")->assertRedirect('/inventory');

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('movimiento_stocks', [
            'product_id' => $product->id,
            'diferencia' => 10,
        ]);

        // RetiroCaja vinculado a TurnoCaja conserva trazabilidad completa
        $turno = TurnoCaja::create([
            'negocio_id' => $negocio->id,
            'user_id' => $admin->id,
            'monto_inicial' => 30000,
            'total_esperado' => 30000,
            'estado' => 'abierto',
            'fecha_apertura' => now(),
        ]);

        $retiro = RetiroCaja::create([
            'turno_caja_id' => $turno->id,
            'user_id' => $admin->id,
            'monto' => 5000,
            'motivo' => 'Prueba integridad retiro',
        ]);

        $this->assertDatabaseHas('retiros_caja', [
            'id' => $retiro->id,
            'negocio_id' => $negocio->id,
            'turno_caja_id' => $turno->id,
        ]);
    }

    public function test_motor_mysql_bloquea_fisicamente_borrado_directo_de_producto_con_kardex()
    {
        $negocio = Negocio::create(['name' => 'Comercial MySQL FK']);
        $admin = User::factory()->create(['negocio_id' => $negocio->id, 'role' => 'admin']);

        $this->actingAs($admin);

        $product = Product::create([
            'sku' => 'FK-MYSQL-01',
            'name' => 'Producto Protegido FK',
            'price' => 2500,
            'stock' => 5,
        ]);

        MovimientoStock::create([
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'cantidad_anterior' => 0,
            'cantidad_nueva' => 5,
            'diferencia' => 5,
            'motivo' => 'Inventario Inicial',
        ]);

        if (DB::getDriverName() === 'mysql') {
            $this->expectException(QueryException::class);
            DB::table('products')->where('id', $product->id)->delete();
        } else {
            // En SQLite (CI unitario rápido) la protección se ejerce vía SoftDeletes;
            // el job mysql-staging ejecuta esta misma prueba contra MySQL 8.0 validando restrictOnDelete.
            $product->delete();
            $this->assertSoftDeleted('products', ['id' => $product->id]);
            $this->assertSame(1, MovimientoStock::where('product_id', $product->id)->count());
        }
    }
}
