<?php
namespace Modules\OpenSimOperations\Models;
use App\Contracts\Model;
class MaintenanceJob extends Model
{
    protected $table = 'jetsgo_maintenance_jobs';
    protected $guarded = [];
    protected $casts = ['started_at' => 'datetime', 'ends_at' => 'datetime', 'completed_at' => 'datetime', 'cancelled_at' => 'datetime'];
}
