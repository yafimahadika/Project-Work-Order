<div class="notification-center" id="notificationCenter">
  <button class="icon-button notification-button" id="notificationToggle" type="button" aria-label="Notifikasi" aria-expanded="false"><i class="bi bi-bell"></i>@if($notificationCount)<span class="notification-badge">{{ $notificationCount > 9 ? '9+' : $notificationCount }}</span>@endif</button>
  <section class="notification-panel" id="notificationPanel" hidden aria-label="Notifikasi terbaru">
    <div class="notification-panel-heading"><div><b>Notifikasi</b><small>{{ $notificationCount }} belum dibaca</small></div>@if($notificationCount)<form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button type="submit">Tandai dibaca</button></form>@endif</div>
    <div class="notification-list">
      @forelse($recentNotifications as $notification)
        @php($data = $notification->data)
        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">@csrf<button type="submit" class="notification-item {{ $notification->read_at ? '' : 'unread' }}"><i class="bi {{ $notification->read_at ? 'bi-check-circle' : 'bi-bell-fill' }}"></i><span><b>{{ $data['title'] ?? 'Pembaruan Work Order' }}</b><small>{{ $data['message'] ?? 'Ada pembaruan pada sistem.' }}</small><time>{{ $notification->created_at->diffForHumans() }}</time></span></button></form>
      @empty<div class="notification-empty"><i class="bi bi-bell-slash"></i><span>Belum ada notifikasi.</span></div>@endforelse
    </div>
  </section>
</div>
