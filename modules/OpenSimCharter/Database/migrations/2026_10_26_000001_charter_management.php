<?php
use Illuminate\Database\Migrations\Migration;
return new class extends Migration {
 public function up():void{app(\Modules\OpenSimCharter\Services\CharterPolicyService::class)->install();}
 public function down():void{/* Preserve policy and audit history. */}
};
