<?php
// Default virtual-airline program; administrator overrides are persisted in the database.
return ['wear' => ['firm_landing_rate' => 600], 'intervals' => [
            'airframe' => ['hours' => 750, 'cycles' => 500, 'days' => 180],
            'engines' => ['hours' => 1000, 'cycles' => 750, 'days' => 365],
            'gear' => ['hours' => 500, 'cycles' => 300, 'days' => 180],
        ], 'jobs' => [
            'inspection' => ['name' => 'Post-flight / firm-landing inspection', 'minutes' => 120, 'cost' => 2500, 'components' => []],
            'airframe' => ['name' => 'Airframe scheduled servicing', 'minutes' => 480, 'cost' => 8000, 'components' => ['airframe']],
            'engines' => ['name' => 'Engine scheduled servicing', 'minutes' => 720, 'cost' => 12000, 'components' => ['engines']],
            'gear' => ['name' => 'Landing gear, tyre & brake servicing', 'minutes' => 240, 'cost' => 3500, 'components' => ['gear']],
        ]];
