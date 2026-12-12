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
        $groups = [
            'Choose a flight' => [
                'opensimroster.index' => ['My assignments', 'calendar3'],
                'opensimdispatch.index' => ['Free route dispatch', 'airplane'],
                'opensimcharter.index' => ['Charter board', 'briefcase'],
                'opensimchallenges.index' => ['Events and challenges', 'flag'],
                'sharedcockpit.index' => ['Shared cockpit', 'people'],
            ],
            'Prepare and travel' => [
                'opensimdeadhead.index' => ['Jumpseat', 'ticket'],
                'opensimreposition.index' => ['Aircraft transfers', 'arrow-left-right'],
                'standplan.index' => ['Gate assignments', 'signpost'],
                'loadsheet.index' => ['Cargo planner', 'box-seam'],
                'opensimacars.profile.scenery' => ['My scenery', 'map'],
                'opensimacars.download' => ['ACARS download', 'download'],
            ],
            'My flying' => [
                'opensimoperations.index' => ['Points and aircraft issues', 'activity'],
                'pilotlogbook.index' => ['Pilot logbook', 'journal'],
                'paxexperience.index' => ['Cabin experience', 'chat-square-text'],
                'pilotpassport.index' => ['Pilot passport', 'globe'],
                'typerating-exams.index' => ['Type rating academy', 'mortarboard'],
            ],
        ];
        foreach ($groups as $title => $links) {
            $groups[$title] = array_filter($links, fn ($name) => app('router')->has($name), ARRAY_FILTER_USE_KEY);
        }
        return view('opensimcore::pilot', ['groups' => array_filter($groups)]);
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
