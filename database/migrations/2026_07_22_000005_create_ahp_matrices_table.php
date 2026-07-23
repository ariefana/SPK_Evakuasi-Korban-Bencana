<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ahp_matrices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('criterion_1_id')->constrained('criteria')->onDelete('cascade');
            $table->foreignId('criterion_2_id')->constrained('criteria')->onDelete('cascade');
            $table->decimal('score_value', 8, 4); // Saaty scale (e.g. 9.0000, 0.1111)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ahp_matrices');
    }
};
