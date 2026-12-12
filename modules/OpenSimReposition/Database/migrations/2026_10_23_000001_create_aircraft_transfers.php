<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\OpenSimReposition\Services\TransferSchema;

return new class extends Migration {
    public function up(): void
    {
        app(TransferSchema::class)->install();
    }

    public function down(): void
    {
        // Preserve transfers and receipts.
    }
};
