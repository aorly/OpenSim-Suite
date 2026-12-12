<?php
namespace Modules\OpenSimCore\Services;

use App\Models\User;

class PilotFleet
{
    public function allowed(User $user):array
    {
        if(setting('pireps.restrict_aircraft_to_rank',true)&&!$user->rank)return [];
        $sf=app(\App\Services\UserService::class)->getAllowableSubfleets($user);
        if(setting('pilots.restrict_to_company'))$sf=$sf->where('airline_id',$user->airline_id);
        return $sf->pluck('id')->map(fn($id)=>(int)$id)->all();
    }
}
