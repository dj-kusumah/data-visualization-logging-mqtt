<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('log_temperatures', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->decimal('t', 6, 2)->nullable()->comment('temperature (°C)');
            $table->decimal('h', 6, 2)->nullable()->comment('humidity (%)');
            $table->decimal('p', 8, 2)->nullable()->comment('pressure (hPa)');
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_temperatures');
    }
};
