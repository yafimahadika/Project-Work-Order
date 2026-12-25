<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkOrder extends Model
{
    use SoftDeletes;

    protected $fillable = ['wo_number', 'customer_id', 'created_by', 'source_channel', 'contact_phone', 'title', 'work_type', 'description', 'service_address', 'priority', 'status', 'scheduled_at', 'completed_at'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending_assignment' => 'Menunggu',
            'assigned', 'scheduled' => 'Dijadwalkan',
            'in_progress' => 'Dikerjakan',
            'pending_verification' => 'Menunggu Verifikasi',
            'completed' => 'Selesai',
            'delayed' => 'Tertunda',
            'cancelled' => 'Dibatalkan',
            default => ucwords(str_replace('_', ' ', $this->status)),
        };
    }

    public function getStatusCssAttribute(): string
    {
        return match ($this->status) {
            'pending_assignment', 'pending_verification' => 'status-pending',
            'assigned', 'scheduled' => 'status-scheduled',
            'in_progress' => 'status-progress',
            'completed' => 'status-done',
            'delayed', 'cancelled' => 'status-delayed',
            default => 'status-pending',
        };
    }

    public function getSourceChannelLabelAttribute(): string
    {
        return match ($this->source_channel) {
            'web' => 'Portal Web',
            'whatsapp' => 'WhatsApp Bot',
            default => 'Petugas',
        };
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(WorkOrderAssignment::class)->latest('assigned_at');
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(WorkOrderAssignment::class)
            ->whereNull('finished_at')
            ->whereIn('status', ['assigned', 'accepted', 'in_progress'])
            ->latestOfMany('assigned_at');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(WorkOrderReport::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(WorkOrderHistory::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(WorkOrderAttachment::class);
    }
}
