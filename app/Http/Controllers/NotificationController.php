<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function read(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();
        $destination = data_get($item->data, 'url', route('dashboard'));
        $destinationHost = parse_url($destination, PHP_URL_HOST);
        $scheme = parse_url($destination, PHP_URL_SCHEME);
        $relativeInternalPath = str_starts_with($destination, '/') && ! str_starts_with($destination, '//');
        $absoluteSameOrigin = $destinationHost === $request->getHost() && in_array($scheme, ['http', 'https'], true);
        if (! $relativeInternalPath && ! $absoluteSameOrigin) {
            $destination = route('dashboard');
        }

        return redirect()->to($destination);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai telah dibaca.');
    }
}
