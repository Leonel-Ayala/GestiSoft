<?php

namespace Tests\Feature;

use App\Models\MovimientoStock;
use App\Models\Negocio;
use App\Models\Product;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederReproducibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_ejecuta_en_limpio_y_respeta_invariante_kardex()
    {
        // Primera ejecución en base de datos limpia (DEF-20)
        $this->seed();
        // Segunda ejecución para comprobar idempotencia sin duplicar ventas ni corromper stock
        $this->seed();

        $hugo = Negocio::where('name', 'Completos Hugo')->first();
        $poke = Negocio::where('name', 'PokéStore TCG & Coleccionables')->first();
        $helados = Negocio::where('name', 'Heladería Dulce Crema')->first();

        $this->assertNotNull($hugo);
        $this->assertNotNull($poke);
        $this->assertNotNull($helados);

        $this->assertGreaterThan(50, Venta::withoutGlobalScopes()->where('negocio_id', $hugo->id)->count());
        $this->assertGreaterThan(50, Venta::withoutGlobalScopes()->where('negocio_id', $poke->id)->count());
        $this->assertSame(0, Venta::withoutGlobalScopes()->where('negocio_id', $helados->id)->count());

        // Invariante estricto de inventario: Product.stock === SUM(MovimientoStock.diferencia)
        $productos = Product::withoutGlobalScopes()->withTrashed()->get();
        $this->assertGreaterThanOrEqual(40, $productos->count());

        foreach ($productos as $producto) {
            $sumaKardex = (int) MovimientoStock::where('product_id', $producto->id)->sum('diferencia');
            $this->assertSame(
                (int) $producto->stock,
                $sumaKardex,
                "Desfase de Kardex en SKU {$producto->sku}: stock={$producto->stock}, sumKardex={$sumaKardex}"
            );
        }
    }
}
