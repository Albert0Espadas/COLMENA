
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participations', function (Blueprint $table) {

            // IDENTIFICADOR DE LA PARTICIPACION
            $table->id();

            // CLIENTE QUE REALIZA LA COMPRA
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // OFERTA COLECTIVA SELECCIONADA
            $table->foreignId('offer_id')
                ->constrained('group_offers')
                ->restrictOnDelete();

            // CANTIDAD Y PRECIO ACORDADO
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2);

            // ESTADO DE LA PARTICIPACION
            $table->string('status', 25)
                ->default('pending_payment');

            // FECHAS DE REGISTRO Y ACTUALIZACION
            $table->timestamps();

            // INDICE PARA CONSULTAR EL PROGRESO
            $table->index(['offer_id', 'status']);
        });

        // VALIDAR LA CANTIDAD
        DB::statement("
            ALTER TABLE participations
            ADD CONSTRAINT participations_quantity_check
            CHECK (quantity > 0)
        ");

        // VALIDAR EL PRECIO
        DB::statement("
            ALTER TABLE participations
            ADD CONSTRAINT participations_price_check
            CHECK (unit_price > 0)
        ");

        // ESTADOS PERMITIDOS
        DB::statement("
            ALTER TABLE participations
            ADD CONSTRAINT participations_status_check
            CHECK (
                status IN (
                    'pending_payment',
                    'paid',
                    'confirmed',
                    'cancelled',
                    'refunded'
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('participations');
    }
};
