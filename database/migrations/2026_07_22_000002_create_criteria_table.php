<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('criteria', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // C1, C2, C3, etc.
            $table->string('name');
            $table->string('type'); // 'benefit', 'cost'
            $table->text('description')->nullable();
            $table->decimal('weight', 8, 4)->default(0.0000); // calculated weight
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('criteria');
    }
};
