
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offer_reviews', function (Blueprint $table) {

            // IDENTIFICADOR DE LA REVISION
            $table->id();

            // RELACION CON LA OFERTA
            $table->foreignId('offer_id')
                ->constrained('group_offers')
                ->restrictOnDelete();

            // ADMINISTRADOR RESPONSABLE
            $table->foreignId('admin_id')
                ->constrained('users')
                ->restrictOnDelete();

            // RESULTADO DE LA REVISION
            $table->string('decision', 20);
            $table->text('comments')->nullable();

            // FECHAS DE REGISTRO Y ACTUALIZACION
            $table->timestamps();
        });

        // DECISIONES PERMITIDAS
        DB::statement("
            ALTER TABLE offer_reviews
            ADD CONSTRAINT offer_reviews_decision_check
            CHECK (decision IN ('approved', 'rejected'))
        ");

        // SOLICITAR UN MOTIVO CUANDO SE RECHAZA
        DB::statement("
            ALTER TABLE offer_reviews
            ADD CONSTRAINT offer_reviews_comments_check
            CHECK (
                decision <> 'rejected'
                OR (
                    comments IS NOT NULL
                    AND LENGTH(TRIM(comments)) > 0
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_reviews');
    }
};
