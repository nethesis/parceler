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
        Schema::create('releases', function (Blueprint $table) {
            $table->id();
            $table->string('repository');
            $table->foreignId('snapshot_id')->constrained();
            $table->foreignId('previous_release_id')->nullable()->constrained('releases');
            $table->unsignedTinyInteger('percentage');
            $table->string('state');
            $table->timestamps();
            $table->index(['repository', 'state']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('releases');
    }
};
