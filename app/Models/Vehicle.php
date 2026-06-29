<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use SoftDeletes;

    protected $fillable = ['plate', 'brand', 'model', 'year', 'capacity', 'status', 'notes'];

    public function routes(): HasMany
    {
        return $this->hasMany(Route::class);
    }

    public function gpsLocations(): HasMany
    {
        return $this->hasMany(GpsLocation::class);
    }

    public function scopeActivos($query)
    {
        return $query->where('status', 'activo');
    }
}
