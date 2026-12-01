
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {

            // IDENTIFICADOR DEL PRODUCTO
            $table->id();

            // RELACION CON EL PROVEEDOR
            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->restrictOnDelete();

            // INFORMACION DEL PRODUCTO
            $table->string('name', 200);
            $table->text('description');
            $table->string('category', 100);
            $table->string('unit', 30)->default('piece');

            // PRECIO NORMAL POR UNIDAD
            $table->decimal('base_price', 12, 2);

            // IMAGEN DEL PRODUCTO
            $table->string('image_path')->nullable();

            // ESTADO DEL PRODUCTO
            $table->boolean('is_active')->default(true);

            // FECHAS DE REGISTRO Y ACTUALIZACION
            $table->timestamps();
        });

        // VALIDAR EL PRECIO DEL PRODUCTO
        DB::statement("
            ALTER TABLE products
            ADD CONSTRAINT products_base_price_check
            CHECK (base_price > 0)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
