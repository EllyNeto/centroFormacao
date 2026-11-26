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
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('number_of_identify', 50);
            $table->string('gender', 20)->nullable();
            $table->string('image')->nullable();
            $table->string('shift', 30);
            $table->string('status', 30)->default('Pendente');
            $table->dateTime('date')->nullable();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('course_fee', 12, 2)->nullable();
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->string('discount_reason')->nullable();
            $table->foreignId('fee_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fee_updated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['gender', 'course_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
