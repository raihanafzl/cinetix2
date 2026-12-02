<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('films', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('synopsis');
            $table->string('poster')->nullable();
            $table->unsignedSmallInteger('duration_min');
            $table->string('genre');
            $table->string('rating', 10);
            $table->date('release_date');
            $table->enum('status', ['now_playing', 'upcoming'])->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('films');
    }
};
