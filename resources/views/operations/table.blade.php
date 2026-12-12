<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }} — MyRepublic Work Order</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"><link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body class="dashboard-page">
<div class="app-layout">
  @include('layouts.partials.sidebar')
  <main class="main-area">
    <header class="topbar">
      <div class="topbar-left"><button class="mobile-menu" id="menuToggle" aria-label="Buka menu"><i class="bi bi-list"></i></button><button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Tutup menu samping"><i class="bi bi-layout-sidebar-inset"></i></button><div class="breadcrumbs"><a href="{{ route('dashboard') }}">Workspace</a><i class="bi bi-chevron-right"></i><b>{{ $title }}</b></div></div>
      <div class="top-actions">@include('layouts.partials.notification-center')<span class="top-divider"></span><span class="user-menu"><span class="avatar avatar-purple">{{ strtoupper(substr(auth()->user()->name,0,2)) }}</span></span></div>
    </header>

    <div class="page-content ops-page" data-open-ops-modal="{{ old('_form_context') }}" data-error-ops-id="{{ old('id') }}">
      <div class="ops-heading"><div><div class="date-line"><span class="live-dot"></span> WORKSPACE / PENGELOLAAN</div><h1>{{ $title }}</h1><p>{{ $description }}</p></div>@if($canManage)<button type="button" class="btn-primary" id="openOpsModal"><i class="bi bi-plus-lg"></i> Tambah {{ $module === 'customers' ? 'Pelanggan' : ($module === 'technicians' ? 'Teknisi' : 'Jenis Pekerjaan') }}</button>@endif</div>
      @if(session('success'))<div class="wo-alert success-alert"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>@endif
      @if($errors->any())<div class="wo-alert error-alert"><i class="bi bi-exclamation-circle-fill"></i> Periksa kembali data. {{ $errors->first() }}</div>@endif

      <section class="panel ops-panel">
        <div class="ops-toolbar"><div><h2>Daftar {{ $title }}</h2><small>{{ number_format($items->total()) }} data tersimpan</small></div><form class="ops-search" method="GET"><i class="bi bi-search"></i><input name="search" value="{{ $search }}" placeholder="Cari {{ strtolower($title) }}..."><button type="submit">Cari</button></form></div>
        <div class="ops-table-wrap"><table class="ops-table">
          <thead><tr>@foreach($columns as $column)<th>{{ $column['label'] }}</th>@endforeach @if($canManage)<th>Aksi</th>@endif</tr></thead>
          <tbody>
          @forelse($rows as $row)
            <tr>
              @foreach($columns as $column)
                @php($value = data_get($row['values'], $column['name'], data_get($row['record'], $column['name'])))
                <td>@if(in_array($column['name'], ['status','is_active_label','availability'], true))<span class="ops-pill {{ in_array((string)$value,['active','Aktif','available'],true) ? 'good' : (in_array((string)$value,['busy','Sedang bertugas'],true) ? 'warn' : 'muted') }}">{{ $value === 'active' ? 'Aktif' : ($value === 'inactive' ? 'Nonaktif' : ($value === 'available' ? 'Tersedia' : ($value === 'busy' ? 'Sedang bertugas' : ($value === 'leave' ? 'Tidak bertugas' : $value)))) }}</span>@else{{ $value ?: '—' }}@endif</td>
              @endforeach
              @if($canManage)
                <td><div class="ops-actions">
                  <button class="ops-edit" type="button" data-edit-ops data-record-id="{{ $row['record']->id }}" @foreach($row['values'] as $key => $value)data-{{ $key }}="{{ is_bool($value) ? (int)$value : $value }}" @endforeach><i class="bi bi-pencil-square"></i> Edit</button>
                  @if($canDelete && $module === 'customers')
                    <form method="POST" action="{{ route('customers.destroy', $row['record']) }}" onsubmit="return confirm('{{ $row['record']->work_orders_count ? 'Pelanggan memiliki riwayat WO dan akan dinonaktifkan. Lanjutkan?' : 'Hapus pelanggan ini?' }}')">@csrf @method('DELETE')<button class="ops-delete" type="submit"><i class="bi bi-{{ $row['record']->work_orders_count ? 'person-slash' : 'trash3' }}"></i> {{ $row['record']->work_orders_count ? 'Nonaktifkan' : 'Hapus' }}</button></form>
                  @endif
                  @if($canDelete && $module === 'technicians' && $row['record']->user->is_active)
                    <form method="POST" action="{{ route('technicians.destroy', $row['record']) }}" onsubmit="return confirm('Nonaktifkan akun teknisi ini? Riwayat penugasan tetap disimpan.')">@csrf @method('DELETE')<button class="ops-delete" type="submit" @disabled($row['record']->active_assignments_count > 0) title="{{ $row['record']->active_assignments_count > 0 ? 'Alihkan Work Order aktif terlebih dahulu' : 'Nonaktifkan akun teknisi' }}"><i class="bi bi-person-slash"></i> Nonaktifkan</button></form>
                  @endif
                  @if($canDelete && $module === 'services' && $row['record']->is_active)
                    <form method="POST" action="{{ route('services.destroy', $row['record']) }}" onsubmit="return confirm('{{ $row['record']->work_orders_count ? 'Jenis pekerjaan memiliki riwayat WO dan akan dinonaktifkan. Lanjutkan?' : 'Hapus jenis pekerjaan ini?' }}')">@csrf @method('DELETE')<button class="ops-delete" type="submit"><i class="bi bi-{{ $row['record']->work_orders_count ? 'archive' : 'trash3' }}"></i> {{ $row['record']->work_orders_count ? 'Nonaktifkan' : 'Hapus' }}</button></form>
                  @endif
                </div></td>
              @endif
            </tr>
          @empty
            <tr><td colspan="{{ count($columns) + ($canManage ? 1 : 0) }}"><div class="ops-empty"><i class="bi bi-inbox"></i><b>Belum ada data {{ strtolower($title) }}</b><span>Data yang disimpan akan muncul di sini.</span></div></td></tr>
          @endforelse
          </tbody>
        </table></div>
        <div class="ops-pagination"><span>Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} data</span>{{ $items->links() }}</div>
      </section>
      <footer class="dashboard-footer"><span><i class="bi bi-lightning-charge-fill"></i> MyRepublic Field Service</span><span>Data diperbarui {{ now()->format('H:i') }}</span></footer>
    </div>
  </main>
</div>

@if($canManage)
<div class="wo-modal-backdrop" id="opsModal" hidden><section class="wo-modal ops-modal" role="dialog" aria-modal="true">
  <div class="wo-modal-heading"><div><span class="modal-kicker">PENGELOLAAN DATA</span><h2 id="opsModalTitle">Tambah Data</h2><p>Isi informasi berikut, lalu simpan.</p></div><button type="button" class="wo-modal-close" data-close-ops aria-label="Tutup"><i class="bi bi-x-lg"></i></button></div>
  <form id="opsForm" method="POST" action="{{ route($module.'.save') }}">@csrf<input type="hidden" name="id" id="opsRecordId"><input type="hidden" name="_form_context" id="opsFormContext" value="create"><div class="wo-form-grid">
    @foreach($fields as $field)
      <label class="wo-field {{ in_array($field['type'] ?? '', ['textarea']) ? 'wo-field-full' : '' }}" @if(!empty($field['create_only']))data-create-only @endif>
        <span>{{ $field['label'] }} @if(!empty($field['required']))<em>*</em>@endif</span>
        @if(($field['type'] ?? '') === 'textarea')
          <textarea name="{{ $field['name'] }}" rows="3" @required(!empty($field['required']))>{{ old($field['name']) }}</textarea>
        @elseif(($field['type'] ?? '') === 'select')
          <select name="{{ $field['name'] }}" @required(!empty($field['required']))>@foreach($field['options'] as $value => $label)<option value="{{ $value }}" @selected((string)old($field['name'], (string)array_key_first($field['options'])) === (string)$value)>{{ $label }}</option>@endforeach</select>
        @else
          <input type="{{ $field['type'] ?? 'text' }}" name="{{ $field['name'] }}" value="{{ old($field['name']) }}" @if(!empty($field['required']))required @endif @if(($field['type'] ?? '') === 'password')minlength="12" autocomplete="new-password" @endif>
        @endif
      </label>
    @endforeach
  </div><div class="wo-modal-footer"><span><i class="bi bi-info-circle"></i> Data tersimpan langsung ke database.</span><div><button type="button" class="btn-outline" data-close-ops>Batal</button><button type="submit" class="btn-primary"><i class="bi bi-check2"></i> Simpan</button></div></div></form>
</section></div>
@endif
@include('layouts.partials.live-refresh')<script src="{{ asset('assets/js/app.js') }}"></script></body></html>
