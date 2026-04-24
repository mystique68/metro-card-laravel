<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id_ref')->constrained('cards')->cascadeOnDelete();
            $table->string('check_in_station');
            $table->timestamp('check_in_time');
            $table->string('check_out_station')->nullable();
            $table->timestamp('check_out_time')->nullable();
            $table->decimal('fare', 10, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
