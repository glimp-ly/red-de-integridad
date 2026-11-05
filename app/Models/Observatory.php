<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Observatory extends Model
{
    protected $table = 'observatorios';

    protected $fillable = [
        'tipo',
        'titulo',
        'descripcion',
        'url',
        'imagen',
    ];

    /**
     * Get readable name for tipo
     */
    public function getTipoNombreAttribute()
    {
        $tipos = [
            'estadisticas' => 'Estadísticas',
            'fiscalizacion' => 'Fiscalización',
            'legal' => 'Marco Legal',
            'instituciones' => 'Instituciones',
            'denuncias' => 'Denuncias',
            'sociedad-civil' => 'Sociedad Civil',
            'regional' => 'Regional',
        ];

        return $tipos[$this->tipo] ?? $this->tipo;
    }

    /**
     * Get icon for tipo
     */
    public function getTipoIconoAttribute()
    {
        $iconos = [
            'estadisticas' => 'fa-chart-bar',
            'fiscalizacion' => 'fa-search',
            'legal' => 'fa-gavel',
            'instituciones' => 'fa-landmark',
            'denuncias' => 'fa-exclamation-circle',
            'sociedad-civil' => 'fa-users',
            'regional' => 'fa-map-marker-alt',
        ];

        return $iconos[$this->tipo] ?? 'fa-link';
    }

    /**
     * Scope para filtrar por tipo
     */
    public function scopePorTipo($query, $tipo)
    {
        return $query->where('tipo', $tipo);
    }
}
