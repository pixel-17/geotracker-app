<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GpsLocation extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'route_id', 'vehicle_id',
        'latitude', 'longitude',
        'speed', 'accuracy', 'heading',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'latitude'    => 'float',
            'longitude'   => 'float',
            'speed'       => 'float',
        ];
    }

    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Distancia en km desde este punto a otro (Haversine).
     */
    public function distanciaKm(float $lat, float $lng): float
    {
        $r    = 6371;
        $dLat = deg2rad($lat - $this->latitude);
        $dLng = deg2rad($lng - $this->longitude);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($this->latitude))
            * cos(deg2rad($lat))
            * sin($dLng / 2) ** 2;

        return $r * 2 * asin(sqrt($a));
    }

    /**
     * ¿La señal es reciente? (menos de N segundos)
     */
    public function esReciente(int $segundos = 15): bool
    {
        return $this->recorded_at->diffInSeconds(now()) <= $segundos;
    }
}
