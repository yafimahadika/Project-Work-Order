<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrderAttachment extends Model
{
    protected $fillable = ['work_order_id', 'uploaded_by', 'report_id', 'file_path', 'original_name', 'mime_type', 'file_size'];

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(WorkOrderReport::class, 'report_id');
    }
}
