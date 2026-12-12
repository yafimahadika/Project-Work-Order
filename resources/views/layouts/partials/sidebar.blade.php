<aside class="sidebar" id="sidebar">
  <a class="brand side-brand" href="{{ route('dashboard') }}">
    <span class="brand-mark"><svg viewBox="0 0 64 64" aria-hidden="true"><path d="M35 7c9-5 17-4 21-3 1 5 2 13-3 22L39 45 20 26 35 7Z" fill="#7526a8"/><path d="m20 26-8 2-7 9 15 1 1-12Zm19 19-1 12 9-7 2-8-10 3Z" fill="#ffc857"/><path d="M22 28 9 41l-2 12 12-3 13-13-10-9Z" fill="#d92991"/><circle cx="41" cy="17" r="6" fill="#22b8e6" stroke="#6f2ba5" stroke-width="3"/></svg></span>
    <span class="brand-word">MyRepublic<small>WORK ORDER</small></span>
  </a>
  <div class="workspace-label">WORKSPACE <button type="button" aria-label="Workspace"><i class="bi bi-chevron-down"></i></button></div>
  <nav class="side-nav" aria-label="Navigasi utama">
    <a class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span></a>
    @php($roleName = auth()->user()->role->name)
    @php($isTechnician = $roleName === 'technician')
    @php($isSupervisor = $roleName === 'supervisor')
    <a class="nav-item {{ request()->routeIs('work-orders.*') || request()->routeIs('technician-tasks.*') ? 'active' : '' }}" href="{{ $isTechnician ? route('technician-tasks.index') : route('work-orders.index') }}"><i class="bi bi-clipboard2-check"></i><span>{{ $isTechnician ? 'Tugas Saya' : 'Work Order' }}</span><b class="nav-count">{{ number_format($pendingCount ?? ($stats['pending'] ?? 0)) }}</b></a>
    <a class="nav-item {{ request()->routeIs('technician-schedule.*') ? 'active' : '' }}" href="{{ route('technician-schedule.index') }}"><i class="bi bi-calendar3"></i><span>Jadwal Teknisi</span></a>
    @if($isSupervisor)<a class="nav-item {{ request()->routeIs('supervisor-reviews.*') ? 'active' : '' }}" href="{{ route('supervisor-reviews.index') }}"><i class="bi bi-clipboard2-check"></i><span>Verifikasi Laporan</span></a>@endif
    @if(!$isTechnician)<a class="nav-item {{ request()->routeIs('customers.*') ? 'active' : '' }}" href="{{ route('customers.index') }}"><i class="bi bi-people"></i><span>Pelanggan</span></a>@endif
    @if(!$isTechnician)<a class="nav-item {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}"><i class="bi bi-file-earmark-bar-graph"></i><span>Laporan</span></a>@endif
    <div class="nav-divider"></div><div class="nav-section">PENGELOLAAN</div>
    @if(!$isTechnician)<a class="nav-item {{ request()->routeIs('technicians.*') ? 'active' : '' }}" href="{{ route('technicians.index') }}"><i class="bi bi-person-gear"></i><span>Data Teknisi</span></a>@endif
    @if(!$isTechnician && !$isSupervisor)<a class="nav-item {{ request()->routeIs('services.*') ? 'active' : '' }}" href="{{ route('services.index') }}"><i class="bi bi-hdd-network"></i><span>Jenis Pekerjaan</span></a>@endif
    @if($roleName === 'administrator')<a class="nav-item {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}"><i class="bi bi-person-vcard"></i><span>Manajemen Akun</span></a>@endif
    <a class="nav-item {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}"><i class="bi bi-gear"></i><span>Pengaturan</span></a>
  </nav>
  <div class="sidebar-bottom">
    <div class="help-card"><span class="help-icon"><i class="bi bi-headset"></i></span><div><b>Butuh bantuan?</b><small>Tim support siap membantu</small></div><i class="bi bi-arrow-up-right"></i></div>
    <div class="profile-mini"><span class="avatar avatar-purple">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span><span class="profile-text"><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->role->label }}</small></span></div>
    <form method="POST" action="{{ route('logout') }}" class="logout-form">@csrf<button type="submit" class="logout-button"><i class="bi bi-box-arrow-right"></i> Keluar</button></form>
  </div>
</aside>
