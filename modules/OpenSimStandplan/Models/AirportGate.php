<?php

namespace Modules\OpenSimStandplan\Models;

use App\Contracts\Model;
use App\Models\Airport;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AirportGate extends Model
{
    public $table = 'airport_gates';

    protected $fillable = [
        'airport_id',
        'terminal',
        'concourse',
        'gate_number',
        'gate_type',        // 'jetway', 'remote', 'walkup', 'cargo'
        'allowed_sizes',    // 'turboprop', 'narrowbody', 'widebody', 'all'
        'preferred_airlines', // comma-separated, e.g. 'AAA,BBB'
        'is_active',
        'coordinates',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'airport_id', 'id');
    }



    /**
     * Formatted string e.g. "Gate 14 (Terminal 1)"
     */
    public function getFormattedNameAttribute(): string
    {
        $term = $this->terminal ? " ({$this->terminal})" : '';
        return "{$this->gate_number}{$term}";
    }
}
