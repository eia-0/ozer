<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Headquarters extends Model
{
    protected $fillable = [
        'user_id', 'latitude', 'longitude', 'level', 'resources', 'last_updated',
        'has_brick_factory', 'has_steel_mill',
    ];

    protected $casts = [
        'last_updated'      => 'datetime',
        'resources'         => 'array',
        'has_brick_factory' => 'boolean',
        'has_steel_mill'    => 'boolean',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function mines(): HasMany { return $this->hasMany(Mine::class); }
    public function productionProcesses(): HasMany { return $this->hasMany(ProductionProcess::class); }

    public function maxMines(): int {
        $perLevel = config('game.headquarters_max_mines_per_level', [1=>5,2=>8,3=>12]);
        return $perLevel[$this->level] ?? (5 + ($this->level-1)*3);
    }

    public function baseProductionRate(): array {
        return config('game.headquarters_base_production', []);
    }

    public function upgradeCost(): int {
        return (int) config('game.headquarters_upgrade_cost', 1000) * $this->level;
    }

    /**
     * Пересчитывает ресурсы и продвигает производственные процессы.
     */
    public function computeCurrentResources(): array
    {
        $now = now();
        $elapsed = (int) $this->last_updated->diffInSeconds($now);
        $resources = $this->resources ?? [];

        if ($elapsed > 0) {
            // Базовая добыча штаба
            foreach ($this->baseProductionRate() as $res => $rate) {
                $resources[$res] = ($resources[$res] ?? 0) + $rate * $elapsed;
            }

            // Добыча шахт
            foreach ($this->mines as $mine) {
                $cfg = config('game.mine_types.'.$mine->type);
                if (!$cfg) continue;
                foreach ($cfg['production'] as $res => $base) {
                    $resources[$res] = ($resources[$res] ?? 0) + $base * $mine->production_rate * $elapsed;
                }
            }

            // Обработка производственных процессов
            $activeProcesses = $this->productionProcesses()
                ->whereNull('stopped_at')
                ->whereColumn('completed_products', '<', 'total_products')
                ->get();

            foreach ($activeProcesses as $process) {
                $secSinceStart = (int) $process->started_at->diffInSeconds($now);
                $cyclesCompleted = floor($secSinceStart / $process->cycle_duration);
                $newCompleted = min($cyclesCompleted, $process->total_products);
                $productsToAdd = $newCompleted - $process->completed_products;

                if ($productsToAdd > 0) {
                    $productName = $process->type === 'brick' ? 'bricks' : 'steel';
                    $resources[$productName] = ($resources[$productName] ?? 0) + $productsToAdd;
                    $process->completed_products = $newCompleted;
                    if ($newCompleted >= $process->total_products) {
                        $process->stopped_at = $now;
                    }
                    $process->save();
                }
            }

            $this->resources = $resources;
            $this->last_updated = $now;
            $this->save();
        }

        return $this->resources;
    }

    public function upgrade(): bool {
        $resources = $this->computeCurrentResources();
        $cost = $this->upgradeCost();
        if (($resources['gold']??0) < $cost) return false;
        $resources['gold'] -= $cost;
        $this->resources = $resources;
        $this->level++;
        $this->last_updated = now();
        $this->save();
        return true;
    }

    public function buyFactory(string $type): bool {
        $resources = $this->computeCurrentResources();
        switch ($type) {
            case 'brick':
                if (($resources['gold']??0) < 50 || ($resources['clay']??0) < 20) return false;
                $resources['gold'] -= 50;
                $resources['clay'] -= 20;
                $this->has_brick_factory = true;
                break;
            case 'steel':
                if (!$this->has_brick_factory) return false;
                if (($resources['gold']??0) < 100 || ($resources['bricks']??0) < 10) return false;
                $resources['gold'] -= 100;
                $resources['bricks'] -= 10;
                $this->has_steel_mill = true;
                break;
            default: return false;
        }
        $this->resources = $resources;
        $this->last_updated = now();
        $this->save();
        return true;
    }

    public function startProduction(string $type, int $gold, int $secondary): int
    {
        $resources = $this->computeCurrentResources();
        $cfg = [
            'brick' => ['factory' => 'has_brick_factory', 'secondary' => 'clay', 'gold_per' => 1, 'sec_per' => 3, 'product' => 'bricks'],
            'steel' => ['factory' => 'has_steel_mill', 'secondary' => 'iron', 'gold_per' => 3, 'sec_per' => 10, 'product' => 'steel'],
        ][$type] ?? null;
        if (!$cfg) return 0;
        if (!$this->{$cfg['factory']}) return 0;

        $goldPer = $cfg['gold_per'];
        $secPer = $cfg['sec_per'];
        $secondaryRes = $cfg['secondary'];

        $maxByGold = $gold > 0 ? floor($gold / $goldPer) : PHP_INT_MAX;
        $maxBySecondary = $secondary > 0 ? floor($secondary / $secPer) : PHP_INT_MAX;
        $maxProducts = min($maxByGold, $maxBySecondary);
        if ($maxProducts <= 0) return 0;

        $totalGoldCost = $maxProducts * $goldPer;
        $totalSecondaryCost = $maxProducts * $secPer;
        if (($resources['gold']??0) < $totalGoldCost || ($resources[$secondaryRes]??0) < $totalSecondaryCost) {
            return 0;
        }

        $resources['gold'] -= $totalGoldCost;
        $resources[$secondaryRes] -= $totalSecondaryCost;
        $this->resources = $resources;
        $this->last_updated = now();
        $this->save();

        $this->productionProcesses()->create([
            'type'               => $type,
            'total_products'     => $maxProducts,
            'completed_products' => 0,
            'resources_consumed' => ['gold' => $totalGoldCost, $secondaryRes => $totalSecondaryCost],
            'started_at'         => now(),
            'cycle_duration'     => 10,
        ]);

        return $maxProducts;
    }

    public function stopProduction(int $processId): bool
    {
        $process = $this->productionProcesses()->whereNull('stopped_at')->find($processId);
        if (!$process) return false;

        $remaining = $process->total_products - $process->completed_products;
        if ($remaining > 0) {
            $resources = $this->computeCurrentResources();
            $cost = $process->resources_consumed;
            $perUnitGold = $cost['gold'] / $process->total_products;
            $perUnitSecondary = ($cost[array_keys($cost)[1]] ?? 0) / $process->total_products;

            $resources['gold'] += $remaining * $perUnitGold;
            $secondaryKey = array_keys($cost)[1] ?? null;
            if ($secondaryKey) {
                $resources[$secondaryKey] += $remaining * $perUnitSecondary;
            }
            $this->resources = $resources;
            $this->last_updated = now();
            $this->save();
        }

        $process->stopped_at = now();
        $process->save();
        return true;
    }
}