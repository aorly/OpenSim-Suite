<?php
namespace Modules\OpenSimCore\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\OpenSimCore\Contracts\AirportReference;
use Modules\OpenSimCore\Services\CapabilityRegistry;
use Modules\OpenSimCore\Services\DependencyHealth;

class SuiteController extends Controller
{
    public function index(CapabilityRegistry $registry, AirportReference $airports, DependencyHealth $health)
    {
        $catalogue = json_decode(file_get_contents(__DIR__.'/../../Config/catalogue.json'), true, 512, JSON_THROW_ON_ERROR);
        return view('opensimcore::index', ['catalogue' => $catalogue,
            'modules' => $health->inspect($catalogue, fn ($name) => app('modules')->find($name)),
            'capabilities' => $registry->available(), 'airportCapabilities' => $airports->capabilities()]);
    }
}
