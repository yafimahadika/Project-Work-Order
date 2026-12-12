<?php

namespace App\Http\Controllers;

use App\Models\WorkOrderAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class WorkOrderAttachmentController extends Controller
{
    public function download(Request $request, WorkOrderAttachment $attachment)
    {
        $user = $request->user();
        $role = $user->role->name;
        $allowed = in_array($role, ['administrator', 'dispatcher', 'supervisor'], true)
            || ($role === 'technician' && $user->technicianProfile?->id === $attachment->report()->value('technician_id'));
        abort_unless($allowed, 403);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404);

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }
}
