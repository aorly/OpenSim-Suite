<?php

namespace Modules\OpenSimCharter\Services;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\AircraftStatus;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Modules\OpenSimCharter\Models\CharterRequest;

class CharterGeneratorService
{
    protected static array $scenarios = [
        'vip' => [
            'name'        => 'VIP & Executive Delegation',
            'icon'        => 'crown',
            'clients'     => [
                'Rolex SA Executive Directorate',
                'Sotheby\'s Geneva & London Fine Art Consignors',
                'Red Bull Racing Executive Syndicate',
                'Scuderia Ferrari Corse Clienti',
                'Monaco Yacht Club Syndicate',
                'LVMH Moët Hennessy Private Client Group',
                'Paramount Pictures European Production Board',
                'European Central Bank & Banco de Portugal Protocol',
                'Calouste Gulbenkian Foundation Trustees',
                'Ritz-Carlton Reserve Ultra-HNW Syndicate',
            ],
            'titles'      => [
                'VIP Diplomatic Envoy: European Summit High-Level Transit',
                'Tech Enterprise Executive Board Private Delegation',
                'Superyacht Owner & Family Bespoke Mediterranean Shuttle',
                'Lead Artist & Headline Band Private European Tour Airbridge',
                'Global Wealth Forum: Executive Syndicate Flight',
                'Film Studio Principal Cast & Director On-Location Shuttle',
                'Luxury Watchmakers Annual European Symposium Envoys',
                'Billionaires Club Private Island Retreat Charter',
                'Formula 1 Team Principal & Drivers Monaco Express',
            ],
            'descriptions' => [
                'High-profile delegation requiring utmost discretion, VIP ramp handling, and champagne silver service onboard.',
                'Executive corporate flight booked on short notice for time-critical commercial negotiations. Punctuality is paramount.',
                'Premium private passenger mission. Dedicated catering manifest and bespoke VIP protocol requested at destination.',
                'Diplomatic mission carrying government envoys and protocol security personnel under diplomatic clearance priority.',
            ],
            'advisories'  => [
                'VVIP Silver Service onboard. High cruise altitude requested for turbulence avoidance.',
                'Discreet tarmac boarding arranged. Dedicated VIP lounge handling at arrival.',
                'CTOT Slot Regulated via Eurocontrol Brussels. Ensure strict block-out.',
                'Executive catering loaded. Protocol security manifest in effect.',
            ],
            'bounty_base' => 38000,
            'bounty_rand' => 45000,

            'priority'    => 'normal',
            'expire_days' => [2, 5],
        ],
        'sports' => [
            'name'        => 'Professional Athletics & Sports Teams',
            'icon'        => 'futbol',
            'clients'     => [
                'Sporting Clube de Portugal UEFA Delegation',
                'SL Benfica Champions League Squad',
                'FC Porto European Competitions Team',
                'Formula 1 Paddock Logistics & Race Engineers',
                'Portugal National Football Team (FPF)',
                'Movistar WorldTour Cycling Team Logistics',
                'MotoGP Red Bull KTM Factory Racing Team',
                'EuroLeague Basketball Official Roster',
            ],
            'titles'      => [
                'Champions League Matchday: Squad & Coaching Staff Transit',
                'Formula 1 Race Engineering Telemetry Crew Rapid Airbridge',
                'National Football Selection: European Qualifier Fixture',
                'Grand Slam Tennis Seeded Players & Athletic Trainers Shuttle',
                'WorldTour Professional Cycling Team Grand Tour Transit',
                'EuroLeague Basketball Squad Championship Decider Flight',
                'MotoGP World Championship Mechanics & Paddock Crew Logistics',
            ],
            'descriptions' => [
                'Full professional athletic squad plus medical staff and specialized sports conditioning equipment. Precision block time required.',
                'Championship team charter requiring high reliability, tailored athlete nutrition seating, and oversize sports cargo capacity.',
                'Time-sensitive sports transfer ahead of scheduled fixture. On-time departure critical for pre-match tactical briefing.',
            ],
            'advisories'  => [
                'Strict departure window required for matchday accreditation. Zero delay tolerance.',
                'Oversize athletic equipment and medical physio gear stored in forward cargo hold.',
                'Nutritional sports catering manifest confirmed with team medical staff.',
                'Priority parking stand coordinated with stadium transport convoy.',
            ],
            'bounty_base' => 42000,
            'bounty_rand' => 52000,

            'priority'    => 'urgent',
            'expire_days' => [1, 3],
        ],
        'medical' => [
            'name'        => 'Urgent Medical & Mercy Dispatch',
            'icon'        => 'hospital',
            'clients'     => [
                'INEM Portugal (Instituto Nacional de Emergência Médica)',
                'Médicos Sem Fronteiras (Doctors Without Borders)',
                'Cruz Vermelha Portuguesa (Red Cross)',
                'European Organ Donation & Transplant Registry (Eurotransplant)',
                'World Health Organization (WHO) Rapid Health Intervention',
                'Hospital de Santa Maria Advanced Pediatric Unit',
            ],
            'titles'      => [
                'Urgent Organ Donor Transport: Life Support Express Alpha',
                'Pediatric Surgery Specialist Team Emergency Airlift',
                'Disaster Relief Physicians & Surgical Trauma Dispatch',
                'Critical Patient Medical Evacuation with ICU Paramedics',
                'Emergency Laboratory Plasma & Specialized Antivenom Airbridge',
                'Specialized Neonatal Intensive Care Incubator Transfer',
            ],
            'descriptions' => [
                'PRIORITY STATUS ALPHA: Time-critical human tissue / patient transit under emergency medical protocols.',
                'Urgent airlift of surgical specialists and critical diagnostic equipment for immediate hospital intervention.',
                'Humanitarian medical mission requested by regional health authority. Immediate ATC priority clearance approved.',
            ],
            'advisories'  => [
                'MEDEVAC callsign suffix active. Expedited ATC taxi and direct-to routing authorized.',
                'Cabin pressurization must maintain gentle gradient for onboard patient stability.',
                'Ramp ambulance rendezvous coordinated at gate stand. Priority taxi clearance.',
                'Life support electrical power draw authorized on auxiliary bus.',
            ],
            'bounty_base' => 28000,
            'bounty_rand' => 38000,

            'priority'    => 'urgent',
            'expire_days' => [1, 2],
        ],
        'cargo' => [
            'name'        => 'High-Value & AOG Critical Cargo',
            'icon'        => 'box-open',
            'clients'     => [
                'Airbus Customer Support & AOG Spares Hangar',
                'CFM International Jet Engine Logistics',
                'ASML Semiconductor Photolithography Optics',
                'Aston Martin Aramco F1 Chassis Division',
                'Sotheby\'s Old Masters Art & Precious Gems Transport',
                'Douro Valley Vintage Port Wine Heritage Reserve',
                'Rolls-Royce Trent Spares & Composite Fan Blades',
            ],
            'titles'      => [
                'Aircraft On Ground (AOG): CFM LEAP Engine Replacement Express',
                'Semiconductor Microchips & Quantum Wafers Secure Transfer',
                'Formula 1 Spare Carbon Monocoques & Gearbox Assemblies',
                'Precious Renaissance Museum Masterpieces & Art Consignment',
                'Vintage Douro Heritage Wine Reserve Export Consignment',
                'High-Energy Lithium Battery Cells Special Hazmat Cargo',
                'Emergency Satellite Telemetry Hardware Delivery',
            ],
            'descriptions' => [
                'Zero passenger freight mission. High security manifest with temperature-controlled main deck requirements.',
                'AOG emergency: Aircraft grounded awaiting spare parts. Immediate courier delivery directly to maintenance hangar.',
                'High-value certified cargo requiring secured customs clearance and dedicated tarmac escort upon arrival.',
            ],
            'advisories'  => [
                'Main deck cargo temperature strictly regulated between 15°C and 22°C.',
                'AOG status: Immediate ramp offload directly to maintenance engineers upon block-in.',
                'Secured customs clearance seal intact. Tarmac security escort required.',
                'Pallet tie-downs verified for high-turbulence margins.',
            ],
            'bounty_base' => 32000,
            'bounty_rand' => 60000,

            'priority'    => 'urgent',
            'expire_days' => [1, 3],
        ],
        'leisure' => [
            'name'        => 'Seasonal & Luxury Private Leisure',
            'icon'        => 'umbrella-beach',
            'clients'     => [
                'Belmond Luxury Hotels Guest Charter',
                'KPMG European Advisory Leadership Retreat',
                'Madeira Wine & Flower Festival Hospitality Syndicate',
                'Algarve Vilamoura Golf Masters Invitational',
                'Azores Whale Sanctuary Wildlife Photography Expedition',
                'St. Moritz & Zermatt Private Alpine Ski Club',
                'Ibiza Sound System Production Crew Shuttle',
            ],
            'titles'      => [
                'Madeira Flower & Wine Festival Private Tour Group',
                'Azores Whale Sanctuary Eco-Photographers Expedition',
                'Algarve Championship Golf Invitational Private Shuttle',
                'Balearic Islands Music Festival VIP Conclave Flight',
                'St. Moritz & Swiss Alps Private Winter Ski Group',
                'Nordic Northern Lights Aurora Borealis Private Tour',
                'Monaco Grand Prix & Yacht Show VIP Concierge Shuttle',
            ],
            'descriptions' => [
                'Private bespoke leisure tour organized for an exclusive group. Relaxed turnaround with executive hospitality.',
                'Luxury seasonal charter with specialized baggage allowances (sports gear, photographic equipment, golf bags).',
                'Ad-hoc holiday flight chartered by private agency to cater to high-end resort clients.',
            ],
            'advisories'  => [
                'Heavy leisure sports baggage (golf bags, ski racks, photo cases) loaded in aft cargo.',
                'Scenic low-altitude approach routing requested if weather permits.',
                'Bespoke passenger welcome gift bags staged in cabin seats.',
                'Turnaround handling pre-arranged with local ground handler.',
            ],
            'bounty_base' => 24000,
            'bounty_rand' => 35000,

            'priority'    => 'normal',
            'expire_days' => [3, 7],
        ],
        'acmi' => [
            'name'        => 'Commercial Sub-Charter & ACMI Rescue',
            'icon'        => 'plane-circle-check',
            'clients'     => [
                'TAP Express Commuter ACMI Rescue Operation',
                'Viking Ocean Cruises Delayed Pax Repatriation',
                'EuroAtlantic Airways Operational Sub-Charter',
                'Offshore Renewable Energy Engineers Wind Farm Crew',
                'Stranded European Cruise Line Mediterranean Bridge',
            ],
            'titles'      => [
                'Scheduled Airline ACMI Sub-Charter Substitution',
                'Stranded European Cruise Line Passenger Repatriation',
                'Technical Diversion Passenger Recovery Rescue Shuttle',
                'Offshore Renewable Energy Engineers Crew Change Express',
                'Ad-Hoc Regional Commuter Capacity Reinforcement Shuttle',
            ],
            'descriptions' => [
                'Commercial sub-charter operated on behalf of a partner carrier experiencing technical fleet groundings.',
                'Rapid passenger recovery mission deployed to pick up delayed travelers and return them to their home base.',
                'Corporate crew swap mission shuttling technical personnel to operational site with strict block time constraints.',
            ],
            'advisories'  => [
                'ACMI wet-lease operations protocol. Strict turnaround target: 40 minutes.',
                'Standard commercial catering and full passenger manifest handling.',
                'Eurocontrol CTOT slot monitoring enabled for punctual slot adherence.',
                'Flight logs must be cross-filed with partner carrier ops center.',
            ],
            'bounty_base' => 29000,
            'bounty_rand' => 48000,

            'priority'    => 'normal',
            'expire_days' => [1, 4],
        ],
    ];

    /**
     * Only parked aircraft from active airlines can be proposed.
     */
    public static function getFleetAircraft(): Collection
    {
        try {
            $fleet = Aircraft::where('status', AircraftStatus::ACTIVE)
                ->where('state',0)->whereHas('subfleet.airline',fn($q)=>$q->where('active',true))
                ->whereNotIn('id',\App\Models\Bid::whereNotNull('aircraft_id')->select('aircraft_id'))
                ->whereNotIn('id',app(\Modules\OpenSimCore\Services\CurrentFlightService::class)->query()->whereNotNull('aircraft_id')->select('aircraft_id'))
                ->with(['subfleet.fares','subfleet.airline'])
                ->orderBy('icao')
                ->orderBy('registration')
                ->get();

            if ($fleet->isNotEmpty()) {
                return $fleet;
            }

            return collect();
        } catch (\Throwable $e) {
            Log::warning('CharterGeneratorService getFleetAircraft error: ' . $e->getMessage());
            return collect();
        }
    }

    /**
     * Generate a single realistic, randomized charter request strictly from existing airline fleet
     */
    public static function selectSuitableRoute(array $options):array
    {
        $fleet=self::getFleetAircraft();$fixed=$options['aircraft_id']??null;
        if($fixed&&$fixed!=='any')$fleet=$fleet->where('id',(int)$fixed);
        $assigned = CharterRequest::open()->whereNotNull('aircraft_id')->pluck('aircraft_id')->flip();
        $fleet = $fleet->reject(fn ($tail) => $assigned->has($tail->id));
        if ($fleet->isEmpty()) throw new \RuntimeException('No unassigned aircraft is available for another open charter.');
        $category = $options['category'] ?? 'all';
        $fleet = $fleet->filter(function ($aircraft) use ($category) {
            [$seats, $cargo] = self::capacity($aircraft);
            if ($category === 'cargo') return $cargo > 0;
            return $seats > 0 || ($category === 'all' && $cargo > 0);
        });
        if ($fleet->isEmpty()) throw new \RuntimeException('No available aircraft has the required passenger or cargo capacity.');
        $stations = self::stations();
        $origins = !empty($options['origin']) ? [strtoupper($options['origin'])]
            : $stations->intersect($fleet->pluck('airport_id'))->shuffle()->all();
        $destinations = !empty($options['destination']) ? [strtoupper($options['destination'])] : $stations->shuffle()->all();
        $screen=app(CharterRunwayService::class);
        foreach($origins as $from){
            // Departure suitability is independent of destination; filter once per origin.
            $departing=$fleet->filter(fn($ac)=>$ac->airport_id===$from && !$screen->issues($ac,$from,$from,['takeoff']));
            if($departing->isEmpty())continue;
            foreach($destinations as $to){
                if($from===$to)continue;
                $suitable=$departing->filter(fn($ac)=>!$screen->issues($ac,$from,$to));
                if($suitable->isEmpty())continue;
                return [$from, $to, $suitable->random()];
            }
        }
        throw new \RuntimeException('No suitable aircraft/runway pairing was found for the requested airports. Check runway data and aircraft range/performance profiles.');
    }

    /** Candidate IDs only. StationData applies local overrides, closures and surface rules. */
    private static function stations(): Collection
    {
        $ids = DB::table('opensim_charter_runways')->where('closed', false)
            ->where('surface', 'PAVED')->distinct()->pluck('airport_id');
        $path = storage_path('app/opensim/ourairports-runways.sqlite');
        if (is_file($path) && extension_loaded('pdo_sqlite')) {
            $db = new \PDO('sqlite:'.$path, null, null, [
                \PDO::SQLITE_ATTR_OPEN_FLAGS => \PDO::SQLITE_OPEN_READONLY,
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            ]);
            $snapshot = $db->query('SELECT DISTINCT airport FROM runways WHERE closed = 0')
                ->fetchAll(\PDO::FETCH_COLUMN);
            $overrides = DB::table('opensim_charter_runways')->distinct()->pluck('airport_id');
            $ids = $ids->concat(array_diff($snapshot, $overrides->all()));
        }
        return $ids->intersect(Airport::whereNotNull('lat')->whereNotNull('lon')->pluck('id'));
    }

    private static function capacity(Aircraft $aircraft): array
    {
        $limits = CharterValidationService::limits($aircraft);
        $seats = CharterValidationService::freighter($aircraft) ? 0 : (int) $limits['seats'];
        $cargo = (int) $limits['cargo_kg'];
        if ($limits['payload_kg'] !== null) {
            $seats = $limits['passenger_kg'] ? min($seats, (int) floor($limits['payload_kg'] / $limits['passenger_kg'])) : 0;
            $cargo = min($cargo, $limits['payload_kg']);
        }
        return [$seats, $cargo, $limits];
    }

    public static function generateRandom(array $options = []): CharterRequest
    {
        [$dptIcao,$arrIcao,$selectedAircraft]=self::selectSuitableRoute($options);
        $distanceNm = (int)round(app(CharterRangeService::class)->distance($dptIcao,$arrIcao));
        $rangePlan=app(CharterRangeService::class)->analysis($selectedAircraft,$dptIcao,$arrIcao);
        $minutes=$rangePlan['minutes'];
        $flightTimeFormatted=intdiv($minutes,60).'h '.($minutes%60).'m';

        $subfleet = $selectedAircraft->subfleet;
        $aircraftId = $selectedAircraft->id;
        $acIcao = $selectedAircraft->icao;
        $subfleetName = $subfleet->name;
        $aircraftType = $selectedAircraft->registration.' · '.$acIcao.' ('.$subfleetName.')';
        [$maxPax, $maxCargo, $limits] = self::capacity($selectedAircraft);
        $catKey = $options['category'] ?? 'all';
        if ($catKey === 'all') {
            $catKey = !$maxPax || ($maxCargo && rand(1,100) <= 15)
                ? 'cargo' : collect(['vip','sports','medical','leisure','acmi'])->random();
        }
        $scenario = self::$scenarios[$catKey];
        $pax = 0;
        if ($catKey !== 'cargo') {
            $ranges = ['vip' => [4, 24], 'medical' => [2, 6], 'sports' => [32, 75],
                'leisure' => [(int) ($maxPax * 0.5), (int) ($maxPax * 0.95)],
                'acmi' => [(int) ($maxPax * 0.7), $maxPax]];
            $range = $ranges[$catKey] ?? [20, $maxPax];
            $high = min($maxPax, max(1, $range[1]));
            $low = min($high, max(1, $range[0]));
            $pax = rand($low, $high);
        }
        $cargoHigh = min($maxCargo, $catKey === 'cargo' ? $maxCargo : 4500);
        $cargo = $cargoHigh > 0 ? rand(min($cargoHigh, $catKey === 'cargo' ? 2200 : 150), $cargoHigh) : 0;
        if ($limits['payload_kg'] !== null && $limits['passenger_kg'] !== null) {
            $pax = min($pax, (int) floor($limits['payload_kg'] / $limits['passenger_kg']));
            $cargo = min($cargo, max(0, (int) floor($limits['payload_kg'] - $pax * $limits['passenger_kg'])));
        }
        // 7. Pick Titles, Clients, Advisories, and Compute Financial Bounties
        $title = $scenario['titles'][array_rand($scenario['titles'])];
        $descRaw = $scenario['descriptions'][array_rand($scenario['descriptions'])];
        $client = $scenario['clients'][array_rand($scenario['clients'])];
        $advisory = $scenario['advisories'][array_rand($scenario['advisories'])];


        // Compute realistic contract value based on distance, aircraft size, and urgency
        $distFactor = max(1.0, $distanceNm / 400.0);
        $baseBounty = $scenario['bounty_base'] + rand(0, $scenario['bounty_rand']);
        $totalBounty = round(($baseBounty * $distFactor) / 250) * 250;
        $bountyFormatted = setting('units.currency','USD').' '.number_format($totalBounty);

        // Structured description with telemetry block
        $formattedDescription = $descRaw . "\n\n" .
            "■ Client: {$client}\n" .
            "■ Contract Value: {$bountyFormatted}\n" .
            "■ Ops Advisory: {$advisory}\n" .
            "■ Est. Distance: {$distanceNm} NM | Est. Time: {$flightTimeFormatted}";

        $priority = $options['priority'] ?? $scenario['priority'];
        if ($priority === 'random') {
            $priorities = ['urgent', 'normal', 'low'];
            $priority = $priorities[array_rand($priorities)];
        }

        $expireDays = rand($scenario['expire_days'][0], $scenario['expire_days'][1]);
        $expiresAt = Carbon::now()->addDays($expireDays)->addHours(rand(1, 12));

        // 8. System or poster user
        $posterId = $options['posted_by_user_id'] ?? null;
        if (!$posterId) {
            $admin = User::whereHas('roles', function ($q) {
                $q->where('name', 'admin');
            })->first();
            $posterId = $admin?->id ?? throw new \RuntimeException('A charter administrator is required.');
        }

        // 9. Create CharterRequest
        $attributes = [
            'title'             => $title,
            'description'       => $formattedDescription,
            'dpt_airport_id'    => $dptIcao,
            'arr_airport_id'    => $arrIcao,
            'aircraft_id'       => $aircraftId,
            'aircraft_type'     => $aircraftType,
            'pax_count'         => $pax,
            'cargo_kg'          => $cargo,
            'priority'          => $priority,
            'status'            => 'open',
            'posted_by_user_id' => $posterId,
            'expires_at'        => $expiresAt,
        ];

        return DB::transaction(function () use ($attributes) {
            $tail = Aircraft::lockForUpdate()->findOrFail($attributes['aircraft_id']);
            if ($other = CharterValidationService::openAssignment($tail->id)) {
                throw new \RuntimeException("{$tail->registration} is already assigned to open charter #{$other}.");
            }
            $issues = CharterValidationService::issues($attributes['dpt_airport_id'], $attributes['arr_airport_id'],
                $attributes['pax_count'], $attributes['cargo_kg'], $tail);
            if ($issues) throw new \RuntimeException(implode(' ', $issues));
            return CharterRequest::create($attributes);
        }, 3);
    }

    /**
     * Batch generate random charter requests
     */
    public static function generateBatch(int $count = 5, array $options = []): Collection
    {
        $created = collect();
        $count = max(1, min(20, $count));

        for ($i = 0; $i < $count; $i++) {
            try {
                $created->push(self::generateRandom($options));
            } catch (\Throwable $e) {
                Log::warning('Charter generation stopped', ['error'=>$e->getMessage()]);
                break;
            }
        }

        return $created;
    }

    /**
     * Automatic Rotation & Maintenance Engine for cPanel Cron Jobs
     *
     * 1. Expires outdated open missions
     * 2. Recycles stale open missions older than configured hours (default 48h)
     * 3. Retires 1-2 oldest unaccepted missions if above target to introduce constant variety
     * 4. Generates fresh random missions to maintain active target count
     */
    public static function rotateAndRefresh(int $targetCount = 12, int $forceNew = 0): array
    {
        $cleaned = self::cleanInvalidOrExpired();
        if (self::stations()->count() < 2) {
            return ['cleaned'=>$cleaned,'generated'=>0,'total_open'=>CharterRequest::open()->count()];
        }

        // Recycle stale open requests older than stale_hours
        $staleHours = (int) app(CharterPolicyService::class)->policy()['stale_hours'];
        $staleThreshold = Carbon::now()->subHours($staleHours);
        $staleRecycled = CharterRequest::where('status', 'open')
            ->where('created_at', '<=', $staleThreshold)
            ->update(['status'=>'cancelled']);

        $cleaned += $staleRecycled;

        // Current open count
        $currentCount = CharterRequest::open()->count();

        $needed = max(0, $targetCount - $currentCount) + $forceNew;
        $needed = min(10, max($forceNew, $needed));

        $generated = 0;
        if ($needed > 0) {
            $batch = self::generateBatch($needed);
            $generated = $batch->count();
        }

        $totalOpen = CharterRequest::open()->count();

        return [
            'cleaned'    => $cleaned,
            'generated'  => $generated,
            'total_open' => $totalOpen,
        ];
    }

    /**
     * Auto-populate the board if open requests are below minimum (used by controller index)
     */
    public static function autoPopulateIfLow(int $minimum = 8): int
    {
        self::cleanInvalidOrExpired();

        $currentCount = CharterRequest::open()->count();
        if ($currentCount >= $minimum) {
            return 0;
        }

        $needed = $minimum - $currentCount;
        $batch = self::generateBatch($needed);
        return $batch->count();
    }

    /** Recheck open requests only. Keep the route and load when another local tail fits. */
    public static function cleanInvalidOrExpired(?int $actor = null): int
    {
        $retired = CharterRequest::where('status','open')->where('expires_at','<=',now())
            ->update(['status'=>'cancelled']);
        $ids = CharterRequest::open()->orderBy('id')->pluck('id');
        if ($ids->isEmpty()) return $retired;
        $fleet = self::getFleetAircraft()->groupBy('airport_id');
        if ($fleet->isEmpty() || self::stations()->count() < 2) return $retired;

        foreach ($ids as $id) {
            $retired += DB::transaction(function () use ($id, $actor, $fleet) {
                $m = CharterRequest::open()->lockForUpdate()->find($id);
                if (!$m) return 0;
                $before = $m->getAttributes();
                $tails = $fleet->get($m->dpt_airport_id, collect())->pluck('id')->prepend($m->aircraft_id)
                    ->filter()->unique();
                foreach ($tails as $tailId) {
                    $tail = Aircraft::lockForUpdate()->find($tailId);
                    if (!$tail || $tail->airport_id !== $m->dpt_airport_id) continue;
                    // The oldest valid assignment keeps its tail. Never take another mission's aircraft.
                    $owner = CharterValidationService::openAssignment($tail->id);
                    if ($owner !== null && $owner !== (int) $m->id) continue;
                    if (CharterValidationService::issues($m->dpt_airport_id, $m->arr_airport_id,
                        (int)$m->pax_count, (float)$m->cargo_kg, $tail)) continue;
                    if ((int)$m->aircraft_id === (int)$tail->id) return 0;
                    $m->update(['aircraft_id'=>$tail->id,
                        'aircraft_type'=>$tail->registration.' · '.$tail->icao.' ('.$tail->subfleet->name.')']);
                    if ($actor) app(CharterPolicyService::class)->audit($actor,'mission.reassigned',(string)$id,$before,$m->getAttributes());
                    return 0;
                }
                $m->update(['status'=>'cancelled']);
                if ($actor) app(CharterPolicyService::class)->audit($actor,'mission.retired',(string)$id,$before,$m->getAttributes());
                return 1;
            }, 3);
        }
        return $retired;
    }

    public static function getCategories(): array
    {
        return self::$scenarios;
    }
}
