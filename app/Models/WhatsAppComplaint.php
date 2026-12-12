<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsAppComplaint extends Model
{
    protected $table = 'whatsapp_complaints';

    protected $fillable = ['external_reference', 'sender_phone', 'customer_id', 'work_order_id', 'payload', 'photo_path', 'status'];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }

    public function workOrder()
    {
        return $this->belongsTo(WorkOrder::class);
    }
}
