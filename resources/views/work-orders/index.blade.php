<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#4b167d">
  <title>Work Order — MyRepublic</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Kalam:wght@400;700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"><link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body class="dashboard-page" data-open-modal="{{ $initialModal }}" data-error-work-order="{{ old('work_order_id') }}">
  <div class="app-layout">
    @include('layouts.partials.sidebar')
    <main class="main-area">
      <header class="topbar">
        <div class="topbar-left"><button class="mobile-menu" id="menuToggle" aria-label="Buka menu"><i class="bi bi-list"></i></button><button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Tutup menu samping" aria-pressed="false" title="Tutup menu samping"><i class="bi bi-layout-sidebar-inset"></i></button><div class="breadcrumbs"><a href="{{ route('dashboard') }}">Workspace</a> <i class="bi bi-chevron-right"></i> <b>Work Order</b></div></div>
        <div class="top-actions">
          <form class="global-search wo-top-search" method="GET" action="{{ route('work-orders.index') }}"><i class="bi bi-search"></i><input type="search" id="globalSearch" name="search" value="{{ $filters['search'] }}" placeholder="Cari WO, pelanggan..."><input type="hidden" name="status" value="{{ $filters['status'] }}"><input type="hidden" name="sort_by" value="{{ $filters['sortBy'] }}"><input type="hidden" name="direction" value="{{ $filters['direction'] }}"><button type="submit" class="wo-search-submit" aria-label="Cari"><i class="bi bi-arrow-return-left"></i></button></form>
          <button class="icon-button" aria-label="Bantuan"><i class="bi bi-question-circle"></i></button>@include('layouts.partials.notification-center')<span class="top-divider"></span><span class="user-menu"><span class="avatar avatar-purple">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span></span>
        </div>
      </header>
      <div class="page-content wo-page">
        <div class="wo-page-heading"><div><div class="date-line"><span class="live-dot"></span> WORKSPACE / OPERASIONAL</div><h1>Work Order</h1><p>Buat, cari, dan pantau surat tugas teknisi.</p></div>@if($canManage)<button class="btn-primary" id="createWoButton" type="button"><i class="bi bi-plus-lg"></i> Buat Work Order</button>@endif</div>

        @if(session('success'))<div class="wo-alert success-alert"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>@endif
        @if($errors->any())<div class="wo-alert error-alert"><i class="bi bi-exclamation-circle-fill"></i><span>Periksa kembali formulir. {{ $errors->first() }}</span></div>@endif

        <section class="wo-summary-grid" aria-label="Ringkasan Work Order">
          <article class="wo-summary-card"><span class="wo-summary-icon purple-icon"><i class="bi bi-clipboard-data"></i></span><small>Total Work Order</small><b>{{ number_format($totalCount) }}</b></article>
          <article class="wo-summary-card"><span class="wo-summary-icon blue-icon"><i class="bi bi-person-plus"></i></span><small>Menunggu Penugasan</small><b>{{ number_format($pendingCount) }}</b></article>
          <article class="wo-summary-card"><span class="wo-summary-icon orange-icon"><i class="bi bi-tools"></i></span><small>Halaman</small><b>{{ $workOrders->currentPage() }} <span>/ {{ max(1, $workOrders->lastPage()) }}</span></b></article>
        </section>

        <section class="panel wo-list-panel">
          <div class="wo-list-heading"><div><h2>Daftar Work Order</h2><p>Data terbaru dari database operasional.</p></div><span class="live-label"><i></i> Data database</span></div>
          <form method="GET" action="{{ route('work-orders.index') }}" class="wo-filter-bar">
            <input type="hidden" name="search" value="{{ $filters['search'] }}">
            <label><span>Status</span><select name="status"><option value="">Semua status</option>@foreach($statusOptions as $value => $label)<option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>@endforeach</select></label>
            <label><span>Urutkan berdasarkan</span><select name="sort_by"><option value="created_at" @selected($filters['sortBy'] === 'created_at')>Tanggal dibuat</option><option value="wo_number" @selected($filters['sortBy'] === 'wo_number')>Nomor WO</option><option value="scheduled_at" @selected($filters['sortBy'] === 'scheduled_at')>Jadwal</option><option value="priority" @selected($filters['sortBy'] === 'priority')>Prioritas</option></select></label>
            <label><span>Urutan</span><select name="direction"><option value="desc" @selected($filters['direction'] === 'desc')>Terbaru / Z–A</option><option value="asc" @selected($filters['direction'] === 'asc')>Terlama / A–Z</option></select></label>
            <button type="submit" class="btn-outline wo-apply-button"><i class="bi bi-funnel"></i> Terapkan</button>
            <a class="wo-reset-link" href="{{ route('work-orders.index') }}">Reset</a>
          </form>
          <div class="table-scroll wo-table-scroll"><table class="jobs-table wo-table"><thead><tr><th>WORK ORDER</th><th>PELANGGAN / LOKASI</th><th>PEKERJAAN</th><th>JADWAL</th><th>PRIORITAS</th><th>STATUS</th><th>TEKNISI</th>@if($canManage)<th>AKSI</th>@endif</tr></thead><tbody>
          @forelse($workOrders as $workOrder)
            @php($assignment = $workOrder->activeAssignment ?? (in_array($workOrder->status, ['pending_verification', 'completed'], true) ? $workOrder->assignments->first() : null))
            <tr>
              <td><b class="wo-id">{{ $workOrder->wo_number }}</b><small>Dibuat {{ $workOrder->created_at->locale('id')->translatedFormat('d M Y, H.i') }}</small><small>{{ $workOrder->source_channel_label }}</small></td>
              <td><span class="customer-name">{{ $workOrder->customer->name }}</span><small><i class="bi bi-geo-alt"></i> {{ $workOrder->customer->city ?: $workOrder->service_address }}</small></td>
              <td><span class="customer-name">{{ $workOrder->title }}</span><small>{{ $workOrder->work_type }}</small></td>
              <td><span class="schedule-date">{{ $workOrder->scheduled_at?->locale('id')->translatedFormat('d M Y') ?? 'Belum dijadwalkan' }}</span><small>{{ $workOrder->scheduled_at?->format('H.i') ?? '—' }}</small></td>
              <td><span class="priority-tag priority-{{ $workOrder->priority }}">{{ ['low' => 'Rendah', 'normal' => 'Normal', 'high' => 'Tinggi', 'urgent' => 'Urgent'][$workOrder->priority] ?? $workOrder->priority }}</span></td>
              <td><span class="status {{ $workOrder->status_css }}"><i></i> {{ $workOrder->status_label }}</span></td>
              <td>@if($assignment?->technician?->user)<span class="tech"><span class="avatar avatar-purple">{{ strtoupper(substr($assignment->technician->user->name, 0, 2)) }}</span>{{ $assignment->technician->user->name }}</span>@else<span class="unassigned">Belum ditugaskan</span>@endif</td>
              @if($canManage)<td>@if(!in_array($workOrder->status, ['completed', 'pending_verification', 'cancelled'], true))<div class="wo-row-actions"><button class="wo-edit-button" type="button" aria-label="Edit Work Order {{ $workOrder->wo_number }}" data-edit-work-order data-work-order-id="{{ $workOrder->id }}" data-update-url="{{ route('work-orders.update', $workOrder) }}" data-customer-id="{{ $workOrder->customer_id }}" data-technician-id="{{ $assignment?->technician_id }}" data-title="{{ $workOrder->title }}" data-work-type="{{ $workOrder->work_type }}" data-description="{{ $workOrder->description }}" data-service-address="{{ $workOrder->service_address }}" data-priority="{{ $workOrder->priority }}" data-scheduled-at="{{ $workOrder->scheduled_at?->format('Y-m-d\TH:i') }}"><i class="bi bi-pencil-square"></i></button><button type="button" class="wo-cancel-button" data-cancel-work-order data-cancel-url="{{ route('work-orders.cancel', $workOrder) }}" data-wo-number="{{ $workOrder->wo_number }}" aria-label="Batalkan Work Order {{ $workOrder->wo_number }}"><i class="bi bi-x-circle"></i></button>@if($isAdministrator && $workOrder->status === 'pending_assignment' && $workOrder->assignments->isEmpty() && $workOrder->reports_count === 0)<form method="POST" action="{{ route('work-orders.destroy', $workOrder) }}" onsubmit="return confirm('Hapus Work Order yang belum diproses ini?')">@csrf @method('DELETE')<button type="submit" class="wo-cancel-button" aria-label="Hapus Work Order {{ $workOrder->wo_number }}" title="Hapus Work Order"><i class="bi bi-trash3"></i></button></form>@endif</div>@else<span class="closed-label">{{ $workOrder->status === 'pending_verification' ? 'Menunggu verifikasi' : 'Ditutup' }}</span>@endif</td>@endif
            </tr>
          @empty
            <tr><td colspan="{{ $canManage ? 8 : 7 }}" class="empty-state"><i class="bi bi-inbox"></i><b>@if($filters['search'] || $filters['status'])Tidak ada Work Order yang cocok @elseBelum ada Work Order @endif</b><span>@if($filters['search'] || $filters['status'])Ubah kata kunci atau filter Anda.@elseWork Order yang dibuat akan tersimpan dan tampil di sini.@endif</span></td></tr>
          @endforelse
          </tbody></table></div>
          <div class="wo-pagination-row"><span>Menampilkan <b>{{ $workOrders->count() }}</b> dari <b>{{ $workOrders->total() }}</b> Work Order</span><div class="wo-pagination-controls"><a class="wo-page-arrow {{ $workOrders->onFirstPage() ? 'disabled' : '' }}" href="{{ $workOrders->previousPageUrl() ?? '#' }}" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left"></i></a><span>Halaman <b>{{ $workOrders->currentPage() }}</b> dari {{ max(1, $workOrders->lastPage()) }}</span><a class="wo-page-arrow {{ $workOrders->hasMorePages() ? '' : 'disabled' }}" href="{{ $workOrders->nextPageUrl() ?? '#' }}" aria-label="Halaman berikutnya"><i class="bi bi-chevron-right"></i></a>
            <form method="GET" action="{{ route('work-orders.index') }}" class="wo-jump-form"><input type="hidden" name="search" value="{{ $filters['search'] }}"><input type="hidden" name="status" value="{{ $filters['status'] }}"><input type="hidden" name="sort_by" value="{{ $filters['sortBy'] }}"><input type="hidden" name="direction" value="{{ $filters['direction'] }}"><label for="pageJump">Lompat</label><input id="pageJump" type="number" name="page" min="1" max="{{ max(1, $workOrders->lastPage()) }}" value="{{ $workOrders->currentPage() }}" required><button type="submit">Go</button></form>
          </div></div>
        </section>
        <footer class="dashboard-footer"><span><i class="bi bi-lightning-charge-fill"></i> MyRepublic Field Service</span><span>Data diperbarui {{ now()->format('H:i') }}</span></footer>
      </div>
    </main>
  </div>

  @if($canManage)
  <div class="wo-modal-backdrop" id="woModal" hidden>
    <section class="wo-modal" role="dialog" aria-modal="true" aria-labelledby="woModalTitle">
      <div class="wo-modal-heading"><div><span class="modal-kicker">FORMULIR OPERASIONAL</span><h2 id="woModalTitle">Buat Work Order</h2><p>Lengkapi informasi pelanggan dan pekerjaan teknisi.</p></div><button type="button" class="wo-modal-close" data-close-modal aria-label="Tutup"><i class="bi bi-x-lg"></i></button></div>
      <form id="woForm" method="POST" action="{{ route('work-orders.store') }}" data-create-url="{{ route('work-orders.store') }}">
        @csrf<input type="hidden" id="woMethod" name="_method" value="" disabled><input type="hidden" id="woFormContext" name="_form_context" value="create"><input type="hidden" id="woFormId" name="work_order_id" value="">
        <div class="wo-form-grid">
          <label class="wo-field wo-field-full"><span>Pelanggan <em>*</em></span><select id="woCustomer" name="customer_id"><option value="">Pilih pelanggan terdaftar</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->customer_code }} · {{ $customer->name }}</option>@endforeach</select>@error('customer_id')<small class="field-error">{{ $message }}</small>@enderror</label>
          <label class="quick-customer-toggle" id="quickCustomerToggle"><input type="checkbox" id="addCustomerToggle" @checked(old('new_customer_name') || $customers->isEmpty())> <span>{{ $customers->isEmpty() ? 'Tambahkan pelanggan baru untuk Work Order ini' : 'Pelanggan belum terdaftar? Tambah baru' }}</span></label>
          <div class="quick-customer-fields wo-field-full" id="quickCustomerFields" hidden>
            <label class="wo-field"><span>Nama pelanggan <em>*</em></span><input type="text" name="new_customer_name" value="{{ old('new_customer_name') }}" maxlength="255" placeholder="Nama pelanggan">@error('new_customer_name')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="wo-field"><span>Telepon</span><input type="text" name="new_customer_phone" value="{{ old('new_customer_phone') }}" maxlength="30" placeholder="Nomor telepon">@error('new_customer_phone')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="wo-field"><span>Email</span><input type="email" name="new_customer_email" value="{{ old('new_customer_email') }}" maxlength="255" placeholder="email@pelanggan.com">@error('new_customer_email')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="wo-field"><span>Kota</span><input type="text" name="new_customer_city" value="{{ old('new_customer_city') }}" maxlength="100" placeholder="Kota">@error('new_customer_city')<small class="field-error">{{ $message }}</small>@enderror</label>
            <label class="wo-field wo-field-full"><span>Alamat pelanggan <em>*</em></span><textarea name="new_customer_address" rows="2" maxlength="2000" placeholder="Alamat lengkap pelanggan">{{ old('new_customer_address') }}</textarea>@error('new_customer_address')<small class="field-error">{{ $message }}</small>@enderror</label>
          </div>
          <label class="wo-field"><span>Judul pekerjaan <em>*</em></span><input id="woTitle" type="text" name="title" value="{{ old('title') }}" maxlength="255" placeholder="Contoh: Gangguan layanan internet" required>@error('title')<small class="field-error">{{ $message }}</small>@enderror</label>
          <label class="wo-field"><span>Jenis pekerjaan <em>*</em></span><select id="woWorkType" name="work_type" required><option value="">Pilih jenis pekerjaan</option>@foreach($serviceTypes as $serviceType)<option value="{{ $serviceType->name }}" @selected(old('work_type') === $serviceType->name)>{{ $serviceType->name }}{{ $serviceType->is_active ? '' : ' (nonaktif)' }}</option>@endforeach</select>@error('work_type')<small class="field-error">{{ $message }}</small>@enderror</label>
          <label class="wo-field wo-field-full"><span>Deskripsi / keluhan <em>*</em></span><textarea id="woDescription" name="description" rows="3" maxlength="5000" placeholder="Jelaskan kebutuhan pekerjaan teknisi" required>{{ old('description') }}</textarea>@error('description')<small class="field-error">{{ $message }}</small>@enderror</label>
          <label class="wo-field wo-field-full"><span>Alamat lokasi layanan</span><textarea id="woServiceAddress" name="service_address" rows="2" maxlength="2000" placeholder="Kosongkan untuk memakai alamat pelanggan">{{ old('service_address') }}</textarea>@error('service_address')<small class="field-error">{{ $message }}</small>@enderror</label>
          <label class="wo-field"><span>Prioritas <em>*</em></span><select id="woPriority" name="priority" required><option value="normal" @selected(old('priority', 'normal') === 'normal')>Normal</option><option value="low" @selected(old('priority') === 'low')>Rendah</option><option value="high" @selected(old('priority') === 'high')>Tinggi</option><option value="urgent" @selected(old('priority') === 'urgent')>Urgent</option></select>@error('priority')<small class="field-error">{{ $message }}</small>@enderror</label>
          <label class="wo-field"><span>Jadwal kunjungan</span><input id="woScheduledAt" type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}">@error('scheduled_at')<small class="field-error">{{ $message }}</small>@enderror</label>
          <label class="wo-field wo-field-full"><span>Tugaskan teknisi <small>(opsional)</small></span><select id="woTechnician" name="technician_id"><option value="">Belum ditugaskan</option>@foreach($technicians as $technician)<option value="{{ $technician->id }}" @selected(old('technician_id') == $technician->id)>{{ $technician->employee_code }} · {{ $technician->user->name }}</option>@endforeach</select>@error('technician_id')<small class="field-error">{{ $message }}</small>@enderror</label>
        </div>
        <div class="wo-modal-footer"><span><i class="bi bi-info-circle"></i> Nomor WO dibuat otomatis oleh sistem.</span><div><button type="button" class="btn-outline" data-close-modal>Batal</button><button type="submit" class="btn-primary" id="woSubmitButton"><i class="bi bi-check2"></i> Simpan Work Order</button></div></div>
      </form>
    </section>
  </div>
  <div class="wo-modal-backdrop" id="cancelWorkOrderModal" hidden>
    <section class="wo-modal cancel-wo-modal" role="dialog" aria-modal="true" aria-labelledby="cancelWorkOrderTitle">
      <div class="wo-modal-heading"><div><span class="modal-kicker">KONFIRMASI PEMBATALAN</span><h2 id="cancelWorkOrderTitle">Batalkan Work Order</h2><p id="cancelWorkOrderNumber"></p></div><button type="button" class="wo-modal-close" data-close-cancel-wo aria-label="Tutup"><i class="bi bi-x-lg"></i></button></div>
      <form id="cancelWorkOrderForm" method="POST" action="">@csrf
        <label class="wo-field"><span>Alasan pembatalan <em>*</em></span><textarea name="reason" rows="4" maxlength="1000" placeholder="Tuliskan alasan Work Order dibatalkan" required></textarea></label>
        <div class="wo-modal-footer"><span><i class="bi bi-info-circle"></i> Data Work Order tetap tersimpan di riwayat.</span><div><button type="button" class="btn-outline" data-close-cancel-wo>Kembali</button><button type="submit" class="btn-danger"><i class="bi bi-x-circle"></i> Batalkan WO</button></div></div>
      </form>
    </section>
  </div>
  @endif
  @include('layouts.partials.live-refresh')<script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
