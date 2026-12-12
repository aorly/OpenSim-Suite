<?php
use Illuminate\Database\Migrations\Migration;
return new class extends Migration {public function up():void{app(\Modules\OpenSimRoster\Services\AssignmentSchema::class)->install();}public function down():void{/* Preserve assignments and audit history. */}};
