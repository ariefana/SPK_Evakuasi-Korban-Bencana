<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('victim_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('victim_id')->constrained('victims')->onDelete('cascade');
            $table->foreignId('criterion_id')->constrained('criteria')->onDelete('restrict');
            $table->decimal('score', 8, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('victim_scores');
    }
};
