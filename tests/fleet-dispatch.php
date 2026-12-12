<?php
use Illuminate\Support\Facades\{DB,Schema};
Schema::create('airlines',function($t){$t->increments('id');$t->string('name');$t->string('icao');$t->boolean('active')->default(true);$t->softDeletes();});
Schema::create('subfleets',function($t){$t->increments('id');$t->integer('airline_id');$t->string('type');$t->string('name');$t->softDeletes();$t->timestamps();});
Schema::table('aircraft',function($t){$t->integer('subfleet_id')->nullable();$t->string('airport_id')->nullable();$t->string('status')->nullable();$t->integer('state')->default(0);$t->timestamps();});
foreach(glob(__DIR__.'/../modules/OpenSimHangar/Database/migrations/*.php') as $path) {
    $migration=require $path; $migration->up(); $migration->up();
}
