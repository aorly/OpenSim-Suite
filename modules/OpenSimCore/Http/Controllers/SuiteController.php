<?php
namespace Modules\OpenSimCore\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\OpenSimCore\Contracts\AirportReference;
use Modules\OpenSimCore\Services\CapabilityRegistry;
use Modules\OpenSimCore\Services\DependencyHealth;

class SuiteController extends Controller
{
    public function pilot()
    {
        $groups = app(\Modules\OpenSimCore\Services\PilotTools::class)->groups();
        return view('opensimcore::pilot', compact('groups'));
    }

    public function index(CapabilityRegistry $registry, AirportReference $airports, DependencyHealth $health)
    {
        $catalogue = json_decode(file_get_contents(__DIR__.'/../../Config/catalogue.json'), true, 512, JSON_THROW_ON_ERROR);
        return view('opensimcore::index', ['catalogue' => $catalogue,
            'modules' => $health->inspect($catalogue, fn ($name) => app('modules')->find($name)),
            'integrations' => $health->integrations($registry),
            'capabilities' => $registry->available(), 'airportCapabilities' => $airports->capabilities()]);
    }
}
