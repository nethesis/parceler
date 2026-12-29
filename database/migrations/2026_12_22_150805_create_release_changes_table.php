<?php

use App\Models\Snapshot;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('release_changes', function (Blueprint $table) {
            $table->id();
            // not constrained, an override deletes the waiting release but its changes are kept
            $table->unsignedBigInteger('release_id')->index();
            $table->foreignIdFor(Snapshot::class)->index()->constrained();
            $table->string('state');
            $table->unsignedTinyInteger('percentage');
            $table->timestamp('created_at');
        });

        // without its current state, a release overridden right after the upgrade would look like it never started
        DB::table('release_changes')->insertUsing(
            ['release_id', 'snapshot_id', 'state', 'percentage', 'created_at'],
            DB::table('releases')->select(['id', 'snapshot_id', 'state', 'percentage', 'updated_at'])->orderBy('id'),
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('release_changes');
    }
};
