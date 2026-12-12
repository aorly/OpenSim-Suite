<?php
return new class extends \Illuminate\Database\Migrations\Migration {
    public function up():void {app(\Modules\OpenSimDeadhead\Services\JumpseatSchema::class)->install();}
    public function down():void {/* Preserve financial receipts when disabling the module. */}
};
