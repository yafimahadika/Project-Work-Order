<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#4b167d">
  <title>Jadwal Teknisi — MyRepublic</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Kalam:wght@400;700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"><link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body class="dashboard-page" data-open-modal="{{ old('_form_context') }}" data-error-work-order="{{ old('work_order_id') }}">
  <div class="app-layout">
    @include('layouts.partials.sidebar')
    <main class="main-area">
      <header class="topbar">
        <div class="topbar-left"><button class="mobile-menu" id="menuToggle" aria-label="Buka menu"><i class="bi bi-list"></i></button><button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Tutup menu samping" aria-pressed="false" title="Tutup menu samping"><i class="bi bi-layout-sidebar-inset"></i></button><div class="breadcrumbs"><a href="{{ route('dashboard') }}">Workspace</a> <i class="bi bi-chevron-right"></i> <b>Jadwal Teknisi</b></div></div>
        <div class="top-actions">
          <form class="global-search wo-top-search" method="GET" action="{{ route('technician-schedule.index') }}"><i class="bi bi-search"></i><input type="search" id="globalSearch" name="search" value="{{ $search }}" placeholder="Cari WO, pelanggan..."><input type="hidden" name="week" value="{{ $weekStart->format('Y-m-d') }}"><input type="hidden" name="day" value="{{ $selectedDay->format('Y-m-d') }}"><input type="hidden" name="status" value="{{ $status }}"><input type="hidden" name="technician_id" value="{{ $technicianId }}"><button type="submit" class="wo-search-submit" aria-label="Cari"><i class="bi bi-arrow-return-left"></i></button></form>
          <button class="icon-button" aria-label="Bantuan"><i class="bi bi-question-circle"></i></button>@include('layouts.partials.notification-center')<span class="top-divider"></span><span class="user-menu"><span class="avatar avatar-purple">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span></span>
        </div>
      </header>
      <div class="page-content schedule-page">
        <div class="schedule-heading"><div><div class="date-line"><span class="live-dot"></span> WORKSPACE / OPERASIONAL</div><h1>Jadwal Teknisi</h1><p>Agenda kunjungan berdasarkan jadwal Work Order di database.</p></div>@if($canManage)<a class="btn-primary" href="{{ route('work-orders.index', ['modal' => 'create']) }}"><i class="bi bi-plus-lg"></i> Buat Work Order</a>@endif</div>
        @if(session('success'))<div class="wo-alert success-alert"><i class="bi bi-check-circle-fill"></i> {{ session('success') }}</div>@endif
        @if($errors->any())<div class="wo-alert error-alert"><i class="bi bi-exclamation-circle-fill"></i><span>Jadwal belum tersimpan. {{ $errors->first() }}</span></div>@endif

        <section class="schedule-summary-grid">
          <article class="schedule-summary-card"><span class="wo-summary-icon purple-icon"><i class="bi bi-calendar-week"></i></span><small>Work Order Terjadwal Minggu Ini</small><b>{{ number_format($weekTotal) }}</b></article>
          <article class="schedule-summary-card"><span class="wo-summary-icon blue-icon"><i class="bi bi-person-check"></i></span><small>Belum Ditugaskan</small><b>{{ number_format($weekUnassigned) }}</b></article>
          <article class="schedule-summary-card"><span class="wo-summary-icon green-icon"><i class="bi bi-calendar-day"></i></span><small>Jadwal Tanggal Terpilih</small><b>{{ number_format($selectedOrders->count()) }}</b></article>
        </section>

        <section class="panel schedule-panel">
          <div class="schedule-toolbar"><div><span class="schedule-kicker">AGENDA MINGGUAN</span><h2>{{ $weekLabel }}</h2></div><div class="week-navigation"><a href="{{ route('technician-schedule.index', ['week' => $previousWeek, 'day' => $previousWeek, 'search' => $search, 'status' => $status, 'technician_id' => $technicianId]) }}" aria-label="Minggu sebelumnya"><i class="bi bi-chevron-left"></i></a><a class="today-button" href="{{ route('technician-schedule.index', ['week' => now()->startOfWeek(1)->format('Y-m-d'), 'day' => now()->format('Y-m-d'), 'search' => $search, 'status' => $status, 'technician_id' => $technicianId]) }}">Hari ini</a><a href="{{ route('technician-schedule.index', ['week' => $nextWeek, 'day' => $nextWeek, 'search' => $search, 'status' => $status, 'technician_id' => $technicianId]) }}" aria-label="Minggu berikutnya"><i class="bi bi-chevron-right"></i></a></div></div>
          <div class="week-strip">
            @foreach($days as $day)
              @php($dayDate = $day['date'])
              <a class="week-day {{ $selectedDay->isSameDay($dayDate) ? 'selected' : '' }} {{ $dayDate->isToday() ? 'today' : '' }}" href="{{ route('technician-schedule.index', ['week' => $weekStart->format('Y-m-d'), 'day' => $dayDate->format('Y-m-d'), 'search' => $search, 'status' => $status, 'technician_id' => $technicianId]) }}"><span>{{ strtoupper($dayDate->locale('id')->translatedFormat('D')) }}</span><b>{{ $dayDate->format('d') }}</b><small>{{ $day['orders']->count() }} jadwal</small></a>
            @endforeach
          </div>

          <form method="GET" action="{{ route('technician-schedule.index') }}" class="schedule-filter-bar">
            <input type="hidden" name="week" value="{{ $weekStart->format('Y-m-d') }}"><input type="hidden" name="day" value="{{ $selectedDay->format('Y-m-d') }}"><input type="hidden" name="search" value="{{ $search }}">
            <label><span>Status pekerjaan</span><select name="status"><option value="">Semua status</option>@foreach($statusOptions as $value => $label)<option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>@endforeach</select></label>
            @if(auth()->user()->role->name !== 'technician')<label><span>Teknisi</span><select name="technician_id"><option value="">Semua teknisi</option>@foreach($technicians as $technician)<option value="{{ $technician->id }}" @selected((string) $technicianId === (string) $technician->id)>{{ $technician->employee_code }} · {{ $technician->user->name }}</option>@endforeach</select></label>@endif
            <button class="btn-outline" type="submit"><i class="bi bi-funnel"></i> Terapkan</button>
            <a href="{{ route('technician-schedule.index', ['week' => $weekStart->format('Y-m-d'), 'day' => $selectedDay->format('Y-m-d')]) }}">Reset filter</a>
          </form>

          <div class="selected-day-heading"><div><span class="schedule-kicker">JADWAL TANGGAL</span><h3>{{ $selectedDay->locale('id')->translatedFormat('l, d F Y') }}</h3></div><span class="day-count">{{ $selectedOrders->count() }} Work Order</span></div>
          <div class="schedule-events">
            @forelse($selectedOrders as $workOrder)
              @php($assignment = $workOrder->activeAssignment ?? (in_array($workOrder->status, ['pending_verification', 'completed'], true) ? $workOrder->assignments->first() : null))
              <article class="schedule-event">
                <div class="event-time"><b>{{ $workOrder->scheduled_at->format('H.i') }}</b><span>WIB</span></div>
                <div class="event-marker"><i></i></div>
                <div class="event-content"><div class="event-title-row"><div><span class="wo-id">{{ $workOrder->wo_number }}</span><h4>{{ $workOrder->title }}</h4></div><span class="status {{ $workOrder->status_css }}"><i></i> {{ $workOrder->status_label }}</span></div><div class="event-meta"><span><i class="bi bi-person"></i> {{ $workOrder->customer->name }}</span><span><i class="bi bi-geo-alt"></i> {{ $workOrder->customer->city ?: $workOrder->service_address }}</span><span><i class="bi bi-tools"></i> {{ $workOrder->work_type }}</span>@if($assignment?->technician?->user)<span><i class="bi bi-person-gear"></i> {{ $assignment->technician->user->name }}</span>@else<span class="unassigned"><i class="bi bi-person-plus"></i> Belum ditugaskan</span>@endif</div></div>
                @if($canManage && !in_array($workOrder->status, ['in_progress', 'pending_verification', 'completed', 'cancelled'], true))<button type="button" class="schedule-edit-button" aria-label="Ubah jadwal {{ $workOrder->wo_number }}" data-edit-schedule data-work-order-id="{{ $workOrder->id }}" data-update-url="{{ route('technician-schedule.update', $workOrder) }}" data-wo-number="{{ $workOrder->wo_number }}" data-title="{{ $workOrder->title }}" data-scheduled-at="{{ $workOrder->scheduled_at->format('Y-m-d\TH:i') }}" data-technician-id="{{ $assignment?->technician_id }}"><i class="bi bi-pencil-square"></i></button>@endif
              </article>
            @empty
              <div class="schedule-empty"><span><i class="bi bi-calendar2-x"></i></span><b>Belum ada jadwal untuk tanggal ini</b><small>WO yang sudah memiliki jadwal kunjungan akan muncul di sini.</small>@if($canManage)<a href="{{ route('work-orders.index', ['modal' => 'create']) }}">Buat Work Order <i class="bi bi-arrow-right"></i></a>@endif</div>
            @endforelse
          </div>
        </section>
        <footer class="dashboard-footer"><span><i class="bi bi-lightning-charge-fill"></i> MyRepublic Field Service</span><span>Data diperbarui {{ now()->format('H:i') }}</span></footer>
      </div>
    </main>
  </div>

  @if($canManage)
  <div class="wo-modal-backdrop" id="scheduleModal" hidden>
    <section class="wo-modal schedule-modal" role="dialog" aria-modal="true" aria-labelledby="scheduleModalTitle">
      <div class="wo-modal-heading"><div><span class="modal-kicker">PENJADWALAN TEKNISI</span><h2 id="scheduleModalTitle">Ubah Jadwal</h2><p id="scheduleModalWorkOrder"></p></div><button type="button" class="wo-modal-close" data-close-schedule-modal aria-label="Tutup"><i class="bi bi-x-lg"></i></button></div>
      <form id="scheduleForm" method="POST" action="">
        @csrf @method('PUT')<input type="hidden" name="work_order_id" id="scheduleWorkOrderId"><input type="hidden" name="_form_context" value="edit"><input type="hidden" name="week" value="{{ $weekStart->format('Y-m-d') }}"><input type="hidden" name="day" value="{{ $selectedDay->format('Y-m-d') }}"><input type="hidden" name="search" value="{{ $search }}"><input type="hidden" name="status_filter" value="{{ $status }}"><input type="hidden" name="technician_filter" value="{{ $technicianId }}">
        <div class="wo-form-grid"><label class="wo-field wo-field-full"><span>Waktu kunjungan <em>*</em></span><input type="datetime-local" name="scheduled_at" id="scheduleDateTime" value="{{ old('scheduled_at') }}" required>@error('scheduled_at')<small class="field-error">{{ $message }}</small>@enderror</label><label class="wo-field wo-field-full"><span>Teknisi</span><select name="technician_id" id="scheduleTechnician"><option value="">Belum ditugaskan</option>@foreach($technicians as $technician)<option value="{{ $technician->id }}" @selected(old('technician_id') == $technician->id)>{{ $technician->employee_code }} · {{ $technician->user->name }}</option>@endforeach</select>@error('technician_id')<small class="field-error">{{ $message }}</small>@enderror</label></div>
        <div class="wo-modal-footer"><span><i class="bi bi-info-circle"></i> Perubahan dicatat pada riwayat Work Order.</span><div><button type="button" class="btn-outline" data-close-schedule-modal>Batal</button><button type="submit" class="btn-primary"><i class="bi bi-check2"></i> Simpan Jadwal</button></div></div>
      </form>
    </section>
  </div>
  @endif
  @include('layouts.partials.live-refresh')<script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
