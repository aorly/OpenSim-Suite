<?php

return [
    'name' => 'PaxExperience',
    'min_pax_default' => 45,
    'max_pax_default' => 180,
    'landing_rate_thresholds' => [
        'silk' => -150,     // < -150 fpm
        'smooth' => -300,   // -150 to -300 fpm
        'firm' => -500,     // -300 to -500 fpm
        'hard' => -500,     // > -500 fpm
    ],
];
