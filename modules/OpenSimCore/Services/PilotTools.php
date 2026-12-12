<?php
namespace Modules\OpenSimCore\Services;

final class PilotTools
{
    public function groups(): array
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
        return array_filter($groups);
    }
}
