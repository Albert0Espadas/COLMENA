
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table) {

            // IDENTIFICADOR DEL REEMBOLSO
            $table->id();

            // RELACION CON EL PAGO
            $table->foreignId('payment_id')
                ->unique()
                ->constrained('payments')
                ->restrictOnDelete();

            // MONTO DEL REEMBOLSO
            $table->decimal('amount', 12, 2);

            // MOTIVO DEL REEMBOLSO
            $table->string('reason', 30);

            // ESTADO DEL REEMBOLSO
            $table->string('status', 20)
                ->default('pending');

            // FECHA DEL REEMBOLSO EXITOSO
            $table->timestamp('refunded_at')->nullable();

            // FECHAS DE REGISTRO Y ACTUALIZACION
            $table->timestamps();
        });

        // VALIDAR EL MONTO
        DB::statement("
            ALTER TABLE refunds
            ADD CONSTRAINT refunds_amount_check
            CHECK (amount > 0)
        ");

        // MOTIVOS PERMITIDOS
        DB::statement("
            ALTER TABLE refunds
            ADD CONSTRAINT refunds_reason_check
            CHECK (
                reason IN (
                    'goal_not_reached',
                    'offer_cancelled'
                )
            )
        ");

        // ESTADOS PERMITIDOS
        DB::statement("
            ALTER TABLE refunds
            ADD CONSTRAINT refunds_status_check
            CHECK (
                status IN (
                    'pending',
                    'completed',
                    'failed'
                )
            )
        ");

        // VALIDAR LA FECHA DEL REEMBOLSO
        DB::statement("
            ALTER TABLE refunds
            ADD CONSTRAINT refunds_date_check
            CHECK (
                (
                    status = 'completed'
                    AND refunded_at IS NOT NULL
                )
                OR (
                    status IN ('pending', 'failed')
                    AND refunded_at IS NULL
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
