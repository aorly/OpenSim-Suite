<?php

return [
    // Airline screening minima in metres, NOT certified aircraft performance figures.
    // Override by exact ICAO type when reviewed performance/operating approval is available.
    'range_profiles' => [], // Exact ICAO overrides for reviewed airline planning caps.
    'range_margin' => 0.20,
    'range_route_factor' => 1.10,
    'runway_profiles' => [],
    'restricted_airports' => [],
    'runway_mass_bands' => [
        ['max_kg'=>2000, 'takeoff_m'=>800, 'landing_m'=>800, 'width_m'=>18],
        ['max_kg'=>6000, 'takeoff_m'=>1200, 'landing_m'=>1200, 'width_m'=>23],
        ['max_kg'=>15000, 'takeoff_m'=>1600, 'landing_m'=>1600, 'width_m'=>23],
        ['max_kg'=>30000, 'takeoff_m'=>1800, 'landing_m'=>1800, 'width_m'=>30],
        ['max_kg'=>60000, 'takeoff_m'=>2200, 'landing_m'=>2200, 'width_m'=>30],
        ['max_kg'=>100000, 'takeoff_m'=>2500, 'landing_m'=>2500, 'width_m'=>45],
        ['max_kg'=>250000, 'takeoff_m'=>3000, 'landing_m'=>3000, 'width_m'=>45],
        ['max_kg'=>1000000, 'takeoff_m'=>3500, 'landing_m'=>3500, 'width_m'=>45],
    ],
    'route_code'         => 'CHTR',
    'min_flight_number' => 8000,
    'max_flight_number' => 8999,
    'active_target'     => 12, // Number of open charter requests to maintain on the board
    'stale_hours'       => 48, // Recycle open unaccepted missions after 48 hours
];
