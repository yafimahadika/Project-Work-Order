<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#4b167d">
  <title>Masuk — MyRepublic Work Order</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Kalam:wght@400;700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body class="login-page">
  <main class="login-shell">
    <section class="login-art" aria-label="MyRepublic Work Order">
      <div class="art-glow"></div><div class="stars" aria-hidden="true"></div>
      <a class="brand brand-light" href="{{ route('login') }}" aria-label="MyRepublic Work Order">
        <span class="brand-mark"><svg viewBox="0 0 64 64" role="img" aria-label="Ikon roket"><path d="M35 7c9-5 17-4 21-3 1 5 2 13-3 22L39 45 20 26 35 7Z" fill="#fff"/><path d="m20 26-8 2-7 9 15 1 1-12Zm19 19-1 12 9-7 2-8-10 3Z" fill="#ffc857"/><path d="M22 28 9 41l-2 12 12-3 13-13-10-9Z" fill="#d92991"/><circle cx="41" cy="17" r="6" fill="#22b8e6" stroke="#6f2ba5" stroke-width="3"/><path d="m8 45-3 12 12-4" fill="#ff8b37"/><path d="M23 34c-5 1-9 4-11 9 5 0 9-2 12-5" fill="#7a36b8"/></svg></span>
        <span class="brand-word">MyRepublic<small>WORK ORDER</small></span>
      </a>
      <div class="art-copy">
        <span class="eyebrow"><i class="bi bi-stars"></i> FIELD SERVICE PORTAL</span>
        <h1>Terhubung lebih cepat.<br><em>Bekerja lebih cerdas.</em></h1>
        <p>Kelola penugasan teknisi, pantau progres, dan selesaikan setiap pekerjaan pelanggan dalam satu tempat.</p>
      </div>
      <div class="rocket-scene" aria-hidden="true">
        <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
        <div class="planet planet-one"></div><div class="planet planet-two"></div>
        <div class="rocket"><svg viewBox="0 0 120 160"><path d="M73 15C87 2 105 3 112 5c2 14 1 30-12 44L63 88 34 59 73 15Z" fill="#fff"/><path d="m34 59-18 4L4 80l30 1 10-12-10-10Zm29 29 1 18 17-12 4-18-22 12Z" fill="#e63a9a"/><path d="M44 50 22 72l-6 26 26-6 22-22-20-20Z" fill="#882bb7"/><circle cx="83" cy="34" r="10" fill="#43c7ee" stroke="#d7f6ff" stroke-width="5"/><path d="m42 87-4 23 18-17" fill="#ffca58"/><path d="m37 94-6 31 19-22" fill="#ff7b3d"/></svg></div>
        <div class="trail"></div>
      </div>
      <div class="art-footer"><span><i class="bi bi-shield-check"></i> Portal operasional teknisi</span><span>PT. Eka Mas Republik</span></div>
    </section>
    <section class="login-panel">
      <div class="mobile-brand brand">
        <span class="brand-mark"><svg viewBox="0 0 64 64"><path d="M35 7c9-5 17-4 21-3 1 5 2 13-3 22L39 45 20 26 35 7Z" fill="#7526a8"/><path d="m20 26-8 2-7 9 15 1 1-12Zm19 19-1 12 9-7 2-8-10 3Z" fill="#ffc857"/><path d="M22 28 9 41l-2 12 12-3 13-13-10-9Z" fill="#d92991"/><circle cx="41" cy="17" r="6" fill="#22b8e6" stroke="#6f2ba5" stroke-width="3"/></svg></span><span class="brand-word">MyRepublic<small>WORK ORDER</small></span>
      </div>
      <div class="form-wrap">
        <div class="login-heading"><span class="welcome-chip"><i class="bi bi-rocket-takeoff"></i> Selamat datang kembali</span><h2>Masuk ke akun Anda</h2><p>Gunakan akun kerja untuk melanjutkan ke portal.</p></div>
        <form id="loginForm" method="POST" action="{{ route('login.store') }}">
          @if(session('status'))<p class="form-success">{{ session('status') }}</p>@endif
          @csrf
          <label for="email">Email</label>
          <div class="input-wrap"><i class="bi bi-person"></i><input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="admin@myrepublic.local" autocomplete="username" required><span class="input-focus"></span></div>
          @error('email')<p class="form-error">{{ $message }}</p>@enderror
          <div class="label-row"><label for="password">Kata sandi</label><a href="{{ route('password.request') }}">Lupa kata sandi?</a></div>
          <div class="input-wrap"><i class="bi bi-lock"></i><input id="password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required><button class="password-toggle" type="button" aria-label="Tampilkan kata sandi"><i class="bi bi-eye"></i></button></div>
          <div class="form-options"><label class="check-label"><input type="checkbox" name="remember" value="1"><span class="custom-check"><i class="bi bi-check"></i></span> Ingat saya</label><span class="secure-note"><i class="bi bi-shield-lock"></i> Login aman</span></div>
          <button class="btn-login" type="submit"><span>Masuk ke Portal</span><i class="bi bi-arrow-right"></i></button>
          <p class="demo-note"><i class="bi bi-info-circle"></i> Masuk menggunakan akun yang terdaftar.</p>
        </form>
        <div class="login-help">Ada kendala masuk? <a href="mailto:helpdesk@myrepublic.co.id">Hubungi helpdesk</a><br>Pelanggan MyRepublic? <a href="{{ route('customer-requests.create') }}">Kirim laporan melalui Web</a></div>
      </div>
      <div class="panel-footer"><span>© 2026 MyRepublic · Work Order</span><span><i class="bi bi-circle-fill"></i> Sistem operasional</span></div>
    </section>
  </main>
  
  <script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>

