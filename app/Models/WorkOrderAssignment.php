<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderAssignment extends Model
{
    protected $fillable = ['work_order_id', 'technician_id', 'assigned_by', 'status', 'assigned_at', 'accepted_at', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime', 'accepted_at' => 'datetime', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(Technician::class);
    }
}
