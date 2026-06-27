<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicaments', function (Blueprint $table) {
            $table->id();
            $table->string('dci');
            $table->string('dosage')->nullable();
            $table->string('categorie_therapeutique')->nullable();
            $table->enum('forme', ['comprime', 'sirop', 'injectable', 'pommade', 'autre'])->default('comprime');
            $table->boolean('ordonnance_obligatoire')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicaments');
    }
};