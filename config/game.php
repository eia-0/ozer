<?php

return [
    'start_resources' => [
        'gold' => 500,
        'iron' => 200,
    ],

    'headquarters' => [
        'max_mines_per_level' => [
            1 => 5,
            2 => 8,
            3 => 12,
        ],
        'base_production' => [
            // 'gold' => 1,
        ],
        'upgrade_cost' => 1000,
    ],

    'mine_types' => [
        'iron_mine' => [
            'name' => 'Железный рудник',
            'cost' => ['gold' => 100],
            'production' => ['iron' => 1],
            'upgrade_cost' => ['gold' => 500],
        ],
        'clay_pit' => [
            'name' => 'Глиняный карьер',
            'cost' => ['iron' => 100],
            'production' => ['clay' => 1],
            'upgrade_cost' => ['gold' => 500],
        ],
    ],

    'sell_prices' => [
        'clay' => 5,
        'iron' => 10,
    ],

    'construction' => [
        'radius_from_hq' => 200,
        'min_distance_between' => 10,
        'min_distance_hq' => 100,
        'building_radius' => 5,
    ],
];