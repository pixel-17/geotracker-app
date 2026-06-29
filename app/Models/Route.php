<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Route extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'description', 'geojson',
        'scheduled_date', 'start_time', 'estimated_end_time',
        'status', 'vehicle_id', 'driver_id',
        'started_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'geojson'        => 'json',
            'scheduled_date' => 'date',
            'started_at'     => 'datetime',
            'completed_at'   => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function gpsLocations(): HasMany
    {
        return $this->hasMany(GpsLocation::class);
    }

    /** Última posición registrada */
    public function lastLocation(): ?GpsLocation
    {
        return $this->gpsLocations()
            ->orderByDesc('recorded_at')
            ->first();
    }

    public function scopeDeHoy($query)
    {
        return $query->whereDate('scheduled_date', today());
    }

    public function scopeActivas($query)
    {
        return $query->whereIn('status', ['programada', 'en_progreso']);
    }

    public function scopeEnProgreso($query)
    {
        return $query->where('status', 'en_progreso');
    }

    public function getEsActivaAttribute(): bool
    {
        return in_array($this->status, ['programada', 'en_progreso']);
    }
}
