<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('shared_cockpit_listings','bid_id')) {
            Schema::table('shared_cockpit_listings',function(Blueprint $table) {
                $table->unsignedBigInteger('bid_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::table('shared_cockpit_listings',fn(Blueprint $table)=>$table->dropColumn('bid_id'));
    }
};
