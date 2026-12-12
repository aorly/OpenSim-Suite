<?php
use Illuminate\Database\Migrations\Migration;
return new class extends Migration {
 public function up():void{app(\Modules\OpenSimDispatch\Services\DispatchSchema::class)->install();}
 public function down():void{/* Preserve private-flight dispatch history on module rollback. */}
};
