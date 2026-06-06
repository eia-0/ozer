<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mine;
use Illuminate\Http\Request;

class MineController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'latitude'  => 'required|numeric',
            'longitude' => 'required|numeric',
            'type'      => 'required|string|in:iron_mine,clay_pit',
        ]);

        $user = auth()->user();
        $hq = $user->headquarters()->first();
        if (!$hq) {
            return response()->json(['message' => 'Сначала постройте штаб'], 422);
        }

        if ($hq->mines()->count() >= $hq->maxMines()) {
            return response()->json(['message' => 'Достигнут лимит шахт'], 422);
        }

        $lat = $request->latitude;
        $lng = $request->longitude;
        $type = $request->type;

        $distToHq = $this->haversine($hq->latitude, $hq->longitude, $lat, $lng);
        if ($distToHq > config('game.construction_radius_from_hq', 200)) {
            return response()->json(['message' => 'Слишком далеко от штаба'], 422);
        }

        $minDist = config('game.construction_min_distance_between', 10);
        $tooClose = $hq->mines()->get()->contains(function ($mine) use ($lat, $lng, $minDist) {
            return $this->haversine($mine->latitude, $mine->longitude, $lat, $lng) < $minDist;
        });
        if ($tooClose) {
            return response()->json(['message' => 'Слишком близко к другой шахте'], 422);
        }

        $typeConfig = config('game.mine_types.' . $type);
        if (!$typeConfig) {
            return response()->json(['message' => 'Неизвестный тип здания'], 422);
        }

        $currentRes = $hq->computeCurrentResources();
        foreach ($typeConfig['cost'] as $res => $amount) {
            if (($currentRes[$res] ?? 0) < $amount) {
                return response()->json(['message' => "Недостаточно {$res} (нужно {$amount})"], 422);
            }
        }

        foreach ($typeConfig['cost'] as $res => $amount) {
            $currentRes[$res] -= $amount;
        }
        $hq->resources = $currentRes;
        $hq->last_updated = now();
        $hq->save();

        $mine = $hq->mines()->create([
            'latitude'        => $lat,
            'longitude'       => $lng,
            'type'            => $type,
            'level'           => 1,
            'production_rate' => 1,
        ]);

        return response()->json($mine, 201);
    }

    public function upgrade(Mine $mine)
    {
        if ($mine->headquarters->user_id !== auth()->id()) {
            abort(403);
        }
        $success = $mine->upgrade();
        if (!$success) {
            return response()->json(['message' => 'Недостаточно ресурсов для улучшения'], 422);
        }
        return response()->json([
            'message'    => 'Шахта улучшена до уровня ' . $mine->level,
            'level'      => $mine->level,
            'production' => $mine->production_rate,
        ]);
    }

    public function sell(Request $request)
    {
        $request->validate([
            'resource' => 'required|string',
            'amount'   => 'required|integer|min:1',
        ]);

        $user = auth()->user();
        $hq = $user->headquarters()->firstOrFail();

        $resource = $request->resource;
        $amount = $request->amount;
        $sellPrices = config('game.sell_prices', []);
        if (!isset($sellPrices[$resource])) {
            return response()->json(['message' => 'Этот ресурс нельзя продать'], 422);
        }

        $resources = $hq->computeCurrentResources();
        if (($resources[$resource] ?? 0) < $amount) {
            return response()->json(['message' => 'Недостаточно ресурса для продажи'], 422);
        }

        $resources[$resource] -= $amount;
        $resources['gold'] = ($resources['gold'] ?? 0) + $sellPrices[$resource] * $amount;
        $hq->resources = $resources;
        $hq->last_updated = now();
        $hq->save();

        return response()->json([
            'message'   => "Продано {$amount} {$resource}, получено " . ($sellPrices[$resource] * $amount) . " золота",
            'resources' => $resources,
        ]);
    }

    private function haversine($lat1, $lng1, $lat2, $lng2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLng / 2) ** 2;
        return $earthRadius * 2 * asin(sqrt($a));
    }
}