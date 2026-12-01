
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {

            // IDENTIFICADOR DEL PAGO
            $table->id();

            // RELACION CON LA PARTICIPACION
            $table->foreignId('participation_id')
                ->unique()
                ->constrained('participations')
                ->restrictOnDelete();

            // MONTO DEL PAGO
            $table->decimal('amount', 12, 2);

            // ESTADO DEL PAGO
            $table->string('status', 20)
                ->default('pending');

            // FECHA DEL PAGO EXITOSO
            $table->timestamp('paid_at')->nullable();

            // FECHAS DE REGISTRO Y ACTUALIZACION
            $table->timestamps();
        });

        // VALIDAR EL MONTO DEL PAGO
        DB::statement("
            ALTER TABLE payments
            ADD CONSTRAINT payments_amount_check
            CHECK (amount > 0)
        ");

        // ESTADOS PERMITIDOS
        DB::statement("
            ALTER TABLE payments
            ADD CONSTRAINT payments_status_check
            CHECK (
                status IN (
                    'pending',
                    'paid',
                    'failed',
                    'refunded'
                )
            )
        ");

        // VALIDAR LA FECHA DEL PAGO
        DB::statement("
            ALTER TABLE payments
            ADD CONSTRAINT payments_paid_at_check
            CHECK (
                (
                    status IN ('paid', 'refunded')
                    AND paid_at IS NOT NULL
                )
                OR (
                    status IN ('pending', 'failed')
                    AND paid_at IS NULL
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
