<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('showtimes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('film_id')->constrained()->restrictOnDelete();
            $table->foreignId('studio_id')->constrained()->restrictOnDelete();
            $table->date('show_date');
            $table->time('start_time');
            $table->unsignedInteger('price_weekday');
            $table->unsignedInteger('price_weekend');
            $table->timestamps();

            $table->index(['show_date', 'start_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showtimes');
    }
};
