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
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('county', 100)->index();
            $table->string('sub_county', 100)->index();
            $table->string('division', 100)->index();
            $table->string('location', 100)->index();
            $table->json('sub_locations')->nullable();
            $table->timestamps();

            $table->unique(['county', 'sub_county', 'division', 'location']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
