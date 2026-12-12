<?php
namespace Modules\OpenSimDeadhead\Models;
class JumpseatTravel extends \App\Contracts\Model
{
    protected $table='jetsgo_jumpseat_travels';protected $guarded=['id'];
    protected $casts=['pricing'=>'array','amount_minor'=>'integer','points_cost'=>'integer','completed_at'=>'datetime','points_recorded_at'=>'datetime','points_synced_at'=>'datetime'];
    public function pilot(){return $this->belongsTo(\App\Models\User::class,'user_id');}
}
