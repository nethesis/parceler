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
        Schema::create('snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('repository');
            $table->dateTime('started_at');
            $table->string('path')->unique();
            $table->string('state');
            $table->json('manifest');
            $table->timestamps();
            $table->unique(['repository', 'started_at']);
            $table->index(['repository', 'state']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('snapshots');
    }
};
