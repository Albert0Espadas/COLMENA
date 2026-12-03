
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {

            // id del pronedor 
            $table->id();

            // R ususario 
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();

            // info negocio 
            $table->string('business_name', 200);
            $table->string('phone', 20);
            $table->text('description')->nullable();
            $table->text('address');
            $table->string('logo_path')->nullable();

            // estado probedor 
            $table->string('status', 20)
                ->default('pending');

            // control adm
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();

            // actualias fecha y regirtroppp
            $table->timestamps();
        });

        // permitidso 
        DB::statement("
            ALTER TABLE suppliers
            ADD CONSTRAINT suppliers_status_check
            CHECK (
                status IN (
                    'pending',
                    'approved',
                    'rejected'
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
