
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('group_offers', function (Blueprint $table) {

            // IDENTIFICADOR DE LA OFERTA
            $table->id();

            // RELACION CON EL PRODUCTO
            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            // INFORMACION DE LA OFERTA
            $table->string('title', 200);

            // PRECIOS POR UNIDAD
            $table->decimal('regular_price', 12, 2);
            $table->decimal('unit_price', 12, 2);

            // META COLECTIVA Y LIMITE DE UNIDADES
            $table->integer('min_quantity');
            $table->integer('max_quantity');

            // PERIODO DE LA OFERTA
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at');

            // ESTADO DE LA OFERTA
            $table->string('status', 30)
                ->default('draft');

            // FECHAS DE REGISTRO Y ACTUALIZACION
            $table->timestamps();

            // INDICE PARA CONSULTAR OFERTAS
            $table->index(['status', 'ends_at']);
        });

        // VALIDAR LOS PRECIOS
        DB::statement("
            ALTER TABLE group_offers
            ADD CONSTRAINT group_offers_prices_check
            CHECK (
                regular_price > 0
                AND unit_price > 0
                AND unit_price < regular_price
            )
        ");

        // VALIDAR LAS CANTIDADES
        DB::statement("
            ALTER TABLE group_offers
            ADD CONSTRAINT group_offers_quantity_check
            CHECK (
                min_quantity > 0
                AND max_quantity >= min_quantity
            )
        ");

        // VALIDAR LAS FECHAS
        DB::statement("
            ALTER TABLE group_offers
            ADD CONSTRAINT group_offers_dates_check
            CHECK (
                starts_at IS NULL
                OR ends_at > starts_at
            )
        ");

        // ESTADOS PERMITIDOS
        DB::statement("
            ALTER TABLE group_offers
            ADD CONSTRAINT group_offers_status_check
            CHECK (
                status IN (
                    'draft',
                    'pending_review',
                    'published',
                    'goal_reached',
                    'completed',
                    'expired',
                    'rejected',
                    'cancelled'
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('group_offers');
    }
};
