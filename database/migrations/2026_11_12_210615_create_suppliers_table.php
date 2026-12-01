<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();
        });

            $teble->string('business_name', 200)
            $table->string('phone'20)
            $table->string('decription')->nullable();

            $table->string('business_name'200)
            $table->string('phone'20)
            $table->text('description')->nullable();

            $table->string('status'20)
                ->dafailt('pending');

            $stable->foreingId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timetamp('reviewd_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
