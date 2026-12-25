<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#4f1678">
  <meta name="description" content="Ajukan laporan kendala layanan MyRepublic melalui WhatsApp Bot atau Portal Web.">
  <title>Portal Pelanggan — MyRepublic</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="{{ asset('assets/css/customer-portal.css') }}">
</head>
<body class="customer-portal">
  <header class="portal-header">
    <a class="portal-brand" href="{{ route('customer-requests.create') }}" aria-label="MyRepublic Portal Pelanggan">
      <span class="portal-brand-mark" aria-hidden="true"><i class="bi bi-rocket-takeoff-fill"></i></span>
      <span>MyRepublic<small>PORTAL PELANGGAN</small></span>
    </a>
  </header>

  <main>
    <section class="portal-hero">
      <div class="hero-copy">
        <span class="eyebrow"><span class="eyebrow-dot"></span> BANTUAN LAYANAN INTERNET</span>
        <h1>Ada kendala?<br><em>Kami siap membantu.</em></h1>
        <p>Pilih cara yang paling nyaman untuk melaporkan kendala. Tim kami akan meninjau laporan dan memberi kabar melalui WhatsApp.</p>
        <a class="hero-jump" href="#pilih-kanal">Pilih cara melapor <i class="bi bi-arrow-down-right"></i></a>
      </div>
      <div class="hero-art" aria-hidden="true">
        <div class="hero-orbit orbit-a"></div><div class="hero-orbit orbit-b"></div>
        <div class="signal-card"><span class="signal-icon"><i class="bi bi-wifi"></i></span><div><small>DUKUNGAN PELANGGAN</small><b>Selalu terhubung</b></div><span class="signal-status"></span></div>
        <div class="hero-star star-a">✦</div><div class="hero-star star-b">✧</div>
      </div>
    </section>

    <section class="channel-section" id="pilih-kanal" aria-labelledby="channel-title">
      <div class="section-heading"><div><span class="section-kicker">DUA CARA, SATU TUJUAN</span><h2 id="channel-title">Pilih jalur pengaduan</h2></div><p>Laporan dari kedua jalur akan masuk ke sistem Work Order yang sama.</p></div>
      <div class="channel-grid">
        <article class="channel-card channel-whatsapp">
          <div class="channel-card-top"><span class="channel-icon"><i class="bi bi-whatsapp"></i></span><span class="channel-step">01 / CHAT</span></div>
          <h3>WhatsApp Bot</h3>
          <p>Ikuti panduan singkat, pilih jenis kendala, lalu ceritakan masalah Anda lewat chat.</p>
          @if($whatsappUrl)
            <a class="channel-action whatsapp-action" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Buka WhatsApp Bot <i class="bi bi-arrow-up-right"></i></a>
          @else
            <span class="channel-action channel-action-disabled" aria-disabled="true">Nomor bot belum dikonfigurasi</span>
            <small class="channel-hint">Tim pengelola perlu mengisi <code>WHATSAPP_CUSTOMER_NUMBER</code> di <code>.env</code>.</small>
          @endif
        </article>
        <article class="channel-card channel-web">
          <div class="channel-card-top"><span class="channel-icon"><i class="bi bi-globe2"></i></span><span class="channel-step">02 / FORM</span></div>
          <h3>Portal Web</h3>
          <p>Isi formulir kapan saja dari komputer atau ponsel. Nomor tiket langsung tampil setelah laporan dikirim.</p>
          <a class="channel-action web-action" href="#form-laporan">Isi formulir web <i class="bi bi-arrow-down-right"></i></a>
        </article>
      </div>
    </section>

    <section class="request-section" id="form-laporan" aria-labelledby="form-title">
      <div class="request-intro">
        <span class="section-kicker">LAPORAN KENDALA</span>
        <h2 id="form-title">Ceritakan kendala Anda</h2>
        <p>Gunakan ID layanan dan nama yang terdaftar. Informasi ini membantu kami mengarahkan laporan ke layanan yang tepat.</p>
        <div class="request-note"><i class="bi bi-shield-check"></i><span><b>Data Anda dijaga.</b> Informasi yang dikirim hanya digunakan untuk memproses laporan dan menghubungi Anda.</span></div>
        <div class="request-note"><i class="bi bi-clock-history"></i><span>Setelah laporan terkirim, Dispatcher akan meninjau dan mengatur penanganan teknisi.</span></div>
      </div>

      <div class="request-form-card">
        @if(session('ticket'))
          <div class="request-success" role="status" aria-live="polite">
            <span class="success-icon"><i class="bi bi-check-lg"></i></span>
            <div><span class="success-kicker">LAPORAN BERHASIL DIKIRIM</span><h3>Terima kasih, laporan Anda tercatat.</h3><p>Simpan nomor tiket ini untuk pengecekan.</p><strong>{{ session('ticket') }}</strong></div>
          </div>
        @endif

        @if($errors->has('request'))
          <div class="portal-alert" role="alert"><i class="bi bi-exclamation-circle"></i>{{ $errors->first('request') }}</div>
        @endif
        @if($serviceTypes->isEmpty())
          <div class="portal-alert" role="alert"><i class="bi bi-exclamation-circle"></i>Jenis pekerjaan belum tersedia. Silakan coba lagi nanti atau gunakan WhatsApp Bot.</div>
        @endif

        <form id="customerRequestForm" method="POST" action="{{ route('customer-requests.store') }}" enctype="multipart/form-data" novalidate>
          @csrf
          <div class="form-heading"><span>FORMULIR PELANGGAN</span><small><i class="bi bi-asterisk"></i> Wajib diisi</small></div>
          <div class="form-fields">
            <label class="portal-field">
              <span>ID layanan <em>*</em></span>
              <div class="field-control"><i class="bi bi-receipt-cutoff"></i><input type="text" name="service_number" value="{{ old('service_number') }}" placeholder="Contoh: 1100001" autocomplete="off" maxlength="80" required></div>
              @error('service_number')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="portal-field">
              <span>Nama pelanggan terdaftar <em>*</em></span>
              <div class="field-control"><i class="bi bi-person"></i><input type="text" name="customer_name" value="{{ old('customer_name') }}" placeholder="Nama sesuai data layanan" autocomplete="name" maxlength="255" required></div>
              @error('customer_name')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="portal-field">
              <span>Nomor WhatsApp aktif <em>*</em></span>
              <div class="field-control"><i class="bi bi-whatsapp"></i><input type="tel" name="contact_phone" value="{{ old('contact_phone') }}" placeholder="08xx atau 628xx" autocomplete="tel" inputmode="tel" maxlength="30" required></div>
              <small class="field-hint">Nomor ini digunakan untuk mengirim pembaruan status Work Order.</small>
              @error('contact_phone')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="portal-field">
              <span>Jenis pekerjaan <em>*</em></span>
              <div class="field-control select-control"><i class="bi bi-tools"></i><select name="issue_type" required><option value="">Pilih jenis kendala</option>@foreach($serviceTypes as $serviceType)<option value="{{ $serviceType->name }}" @selected(old('issue_type') === $serviceType->name)>{{ $serviceType->name }}</option>@endforeach</select><i class="bi bi-chevron-down select-chevron"></i></div>
              @error('issue_type')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="portal-field field-wide">
              <span>Uraian kendala <em>*</em></span>
              <textarea id="requestDescription" name="description" rows="5" minlength="15" maxlength="5000" placeholder="Jelaskan kendala yang dialami, sejak kapan terjadi, dan informasi lain yang membantu teknisi." required>{{ old('description') }}</textarea>
              <small class="field-meta"><span>Minimal 15 karakter</span><span id="descriptionCount">0 / 5000</span></small>
              @error('description')<small class="field-error">{{ $message }}</small>@enderror
            </label>
            <label class="portal-field field-wide">
              <span>Foto pendukung <small>(opsional)</small></span>
              <span class="upload-control"><i class="bi bi-paperclip"></i><span id="uploadLabel">Pilih foto JPG, PNG, atau WebP</span><input id="requestPhoto" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></span>
              <small class="field-hint" id="uploadHint">Maksimal 5 MB. Foto disimpan bersama laporan.</small>
              @error('photo')<small class="field-error">{{ $message }}</small>@enderror
            </label>
          </div>
          <div class="form-footer"><span><i class="bi bi-lock-fill"></i> Koneksi formulir dilindungi</span><button id="submitRequest" type="submit" @disabled($serviceTypes->isEmpty())>Kirim laporan <i class="bi bi-arrow-right"></i></button></div>
        </form>
      </div>
    </section>
  </main>

  <footer class="portal-footer"><a class="portal-brand footer-brand" href="{{ route('customer-requests.create') }}"><span class="portal-brand-mark" aria-hidden="true"><i class="bi bi-rocket-takeoff-fill"></i></span><span>MyRepublic<small>PORTAL PELANGGAN</small></span></a><span>Butuh bantuan? Kirim laporan melalui salah satu kanal di atas.</span></footer>
  <script src="{{ asset('assets/js/customer-portal.js') }}" defer></script>
</body>
</html>
