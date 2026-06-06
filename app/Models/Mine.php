<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mine extends Model
{
    protected $fillable = [
        'headquarters_id', 'latitude', 'longitude', 'type', 'level', 'production_rate',
    ];

    public function headquarters(): BelongsTo
    {
        return $this->belongsTo(Headquarters::class);
    }

    /**
     * Стоимость улучшения шахты (массив ресурсов).
     */
    public function upgradeCost(): array
    {
        $baseCost = config("game.mine_types.{$this->type}.upgrade_cost", ['gold' => 500]);
        $cost = [];
        foreach ($baseCost as $res => $amount) {
            $cost[$res] = $amount * $this->level;
        }
        return $cost;
    }

    /**
     * Улучшить шахту.
     */
    public function upgrade(): bool
    {
        $hq = $this->headquarters;
        $current = $hq->computeCurrentResources();
        $cost = $this->upgradeCost();

        // Проверка наличия всех необходимых ресурсов
        foreach ($cost as $res => $amount) {
            if (($current[$res] ?? 0) < $amount) {
                return false;
            }
        }

        // Списываем
        foreach ($cost as $res => $amount) {
            $current[$res] -= $amount;
        }
        $hq->resources = $current;
        $hq->last_updated = now();
        $hq->save();

        $this->level++;
        $this->production_rate = $this->level;
        $this->save();

        return true;
    }
}