<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Headquarters;
use Illuminate\Http\Request;

class HeadquartersController extends Controller
{
    public function index()
    {
        $all = Headquarters::with(['user:id,nickname', 'mines', 'productionProcesses'])->get();

        foreach ($all as $hq) {
            if ($hq->user_id === auth()->id()) {
                $hq->computeCurrentResources();
                $hq->refresh();
                $hq->load('productionProcesses');
            }
        }

        return response()->json($all);
    }

    public function store(Request $request)
    {
        $request->validate([
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $user = auth()->user();
        if ($user->headquarters()->exists()) {
            return response()->json(['message' => 'Штаб уже построен'], 422);
        }

        $headquarters = $user->headquarters()->create([
            'latitude'  => $request->latitude,
            'longitude' => $request->longitude,
            'resources' => ['gold' => 500, 'iron' => 200],
        ]);

        $headquarters->load(['user:id,nickname', 'mines']);
        return response()->json($headquarters, 201);
    }

    public function resources(Headquarters $headquarters)
    {
        if ($headquarters->user_id !== auth()->id()) abort(403);
        $resources = $headquarters->computeCurrentResources();
        return response()->json(['resources' => $resources]);
    }

    public function upgrade(Headquarters $headquarters)
    {
        if ($headquarters->user_id !== auth()->id()) abort(403);
        if (!$headquarters->upgrade()) {
            return response()->json(['message' => 'Недостаточно золота для улучшения штаба'], 422);
        }
        return response()->json([
            'message'    => 'Штаб улучшен до уровня ' . $headquarters->level,
            'level'      => $headquarters->level,
            'max_mines'  => $headquarters->maxMines(),
        ]);
    }

    public function buyFactory(Request $request)
    {
        $request->validate(['type' => 'required|in:brick,steel']);
        $headquarters = auth()->user()->headquarters;
        if (!$headquarters) return response()->json(['message' => 'Нет штаба'], 404);
        if (!$headquarters->buyFactory($request->type)) {
            return response()->json(['message' => 'Недостаточно ресурсов или не выполнены условия'], 422);
        }
        return response()->json(['message' => 'Завод успешно куплен!']);
    }

    public function startProduction(Request $request)
    {
        $request->validate([
            'type'   => 'required|in:brick,steel',
            'gold'   => 'required|integer|min:0',
            'secondary' => 'required|integer|min:0',
        ]);
        $headquarters = auth()->user()->headquarters;
        if (!$headquarters) return response()->json(['message' => 'Нет штаба'], 404);

        $count = $headquarters->startProduction($request->type, $request->gold, $request->secondary);
        if ($count <= 0) {
            return response()->json(['message' => 'Недостаточно ресурсов или неверные данные'], 422);
        }
        return response()->json([
            'message' => "Производство запущено! Будет произведено {$count} ед. через {$count}0 сек."
        ]);
    }

    public function stopProduction(Request $request, $processId)
    {
        $headquarters = auth()->user()->headquarters;
        if (!$headquarters) return response()->json(['message' => 'Нет штаба'], 404);
        $success = $headquarters->stopProduction($processId);
        if (!$success) {
            return response()->json(['message' => 'Процесс не найден или уже остановлен'], 422);
        }
        return response()->json(['message' => 'Производство остановлено, оставшиеся ресурсы возвращены на склад']);
    }

    private function haversine($lat1, $lng1, $lat2, $lng2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $earthRadius * 2 * asin(sqrt($a));
    }
}