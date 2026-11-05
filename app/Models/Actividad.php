<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Carbon\Carbon;

class Actividad extends Model
{
    protected $table = 'actividades';

    protected $fillable = [
        'title',
        'description',
        'image_path',
        'activity_date',
    ];

    protected $casts = [
        'activity_date' => 'date',
    ];

    /**
     * Get the status of the activity based on the date.
     */
    public function getStatusTextAttribute()
    {
        $today = Carbon::today();
        $date = Carbon::parse($this->activity_date)->startOfDay();

        if ($date->gt($today)) {
            return 'Actividad Nueva';
        } elseif ($date->lt($today)) {
            return 'Actividad Pasada';
        } else {
            return 'Actividad desarrollándose actualmente';
        }
    }

    /**
     * Get the CSS class for the status.
     */
    public function getStatusClassAttribute()
    {
        $today = Carbon::today();
        $date = Carbon::parse($this->activity_date)->startOfDay();

        if ($date->gt($today)) {
            return 'status-new';
        } elseif ($date->lt($today)) {
            return 'status-past';
        } else {
            return 'status-current';
        }
    }
}
