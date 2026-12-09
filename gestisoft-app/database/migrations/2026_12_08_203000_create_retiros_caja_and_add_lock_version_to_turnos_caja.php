<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('retiros_caja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negocio_id')->constrained('negocios')->cascadeOnDelete();
            $table->foreignId('turno_caja_id')->constrained('turnos_caja')->cascadeOnDelete();
            if (DB::getDriverName() !== 'sqlite') {
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            } else {
                $table->foreignId('user_id')->constrained('users');
            }
            $table->integer('monto');
            $table->string('motivo', 255);
            $table->timestamps();

            $table->index(['negocio_id', 'turno_caja_id']);
        });

        Schema::table('turnos_caja', function (Blueprint $table) {
            if (!Schema::hasColumn('turnos_caja', 'monto_retiros')) {
                $table->integer('monto_retiros')->default(0)->after('monto_ventas_transferencia');
            }
            if (!Schema::hasColumn('turnos_caja', 'lock_version')) {
                $table->unsignedInteger('lock_version')->default(1)->after('diferencia');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('retiros_caja');

        Schema::table('turnos_caja', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('turnos_caja', 'monto_retiros')) {
                $cols[] = 'monto_retiros';
            }
            if (Schema::hasColumn('turnos_caja', 'lock_version')) {
                $cols[] = 'lock_version';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
