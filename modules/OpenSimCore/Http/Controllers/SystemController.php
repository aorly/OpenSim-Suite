<?php
namespace Modules\OpenSimCore\Http\Controllers;

use Illuminate\Http\Request;
use Modules\OpenSimCore\Services\{CronMonitor,CapabilityRegistry,SuiteRelease};

class SystemController
{
    public function setup(\Modules\OpenSimCore\Services\SetupReport $report)
    {
        return view('opensimcore::setup',$report->inspect());
    }

    public function crons(CronMonitor $monitor, CapabilityRegistry $registry)
    {
        return view('opensimcore::crons',['rows'=>$monitor->rows($registry)]);
    }

    public function releases(SuiteRelease $service)
    {
        return view('opensimcore::updates',[
            'state'=>$service->state(), 'version'=>$service->version(),
            'managed'=>app(\Modules\OpenSimCore\Services\SetupReport::class)->inspect()['patches'],
        ]);
    }

    public function save(Request $request, SuiteRelease $service)
    {
        $data = $request->validate(['action'=>'required|in:check,enable,disable,queue,cancel,rollback','expected'=>'required_if:action,queue,rollback|string|max:128']);
        try {
            $service->run($data['action'],(int)$request->user()->id,$data['expected']??'');
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['updates'=>'Update settings unavailable. Refresh the release and check storage permissions.']);
        }
        return redirect()->route('opensim.admin.updates')->with('os_saved',true);
    }
}
