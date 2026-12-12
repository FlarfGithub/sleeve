<?php

namespace App\Services;

final class SimulatedDistribution
{
    public static function receipt(?string $at): array
    {
        static $catalog;
        $catalog ??= json_decode(file_get_contents(base_path('../contracts/platforms.json')), true, flags: JSON_THROW_ON_ERROR);
        $status = $at ? 'distributed' : 'draft';

        return [
            'mode' => 'simulated',
            'status' => $status,
            'distributed_at' => $at,
            'platforms' => array_map(fn (array $item) => $item + ['status' => $status], $catalog),
        ];
    }
}
