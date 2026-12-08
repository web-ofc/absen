<!DOCTYPE html>
<html lang="id">
	<!--begin::Head-->
	@include('layouts._head')
	<!--end::Head-->

	<!--begin::Body-->
	<body id="kt_body" class="app-blank">
		<!--begin::Theme mode setup on page load-->
		<script>var defaultThemeMode = "light"; var themeMode; if ( document.documentElement ) { if ( document.documentElement.hasAttribute("data-bs-theme-mode")) { themeMode = document.documentElement.getAttribute("data-bs-theme-mode"); } else { if ( localStorage.getItem("data-bs-theme") !== null ) { themeMode = localStorage.getItem("data-bs-theme"); } else { themeMode = defaultThemeMode; } } if (themeMode === "system") { themeMode = window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light"; } document.documentElement.setAttribute("data-bs-theme", themeMode); }</script>
		<!--end::Theme mode setup on page load-->

		<style>
			/* ================= TOKENS ================= */
			.hl-auth {
				--hl-primary: #1d4ed8;
				--hl-primary-dark: #1e3a8a;
				--hl-teal: #0ea5b7;
				--hl-bg: #f4f7fb;
				--hl-surface: #ffffff;
				--hl-border: #e3e8ef;
				--hl-text: #0f172a;
				--hl-muted: #64748b;
				--hl-danger: #dc2626;
				--hl-danger-bg: #fef2f2;
				--hl-warning: #b45309;
				--hl-warning-bg: #fffbeb;
				--hl-focus: rgba(29, 78, 216, .15);
			}
			[data-bs-theme="dark"] .hl-auth {
				--hl-bg: #0f1420;
				--hl-surface: #161c2b;
				--hl-border: #263043;
				--hl-text: #e5e9f0;
				--hl-muted: #94a3b8;
				--hl-danger-bg: rgba(220, 38, 38, .12);
				--hl-warning-bg: rgba(180, 83, 9, .14);
				--hl-focus: rgba(96, 140, 255, .22);
			}

			body.app-blank { background: var(--hl-bg, #f4f7fb); }

			/* ================= LAYOUT ================= */
			.hl-auth {
				min-height: 100vh;
				display: grid;
				grid-template-columns: 1fr;
				background: var(--hl-bg);
				color: var(--hl-text);
			}
			@media (min-width: 992px) {
				.hl-auth { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
			}

			/* ---------- Panel brand (laptop) ---------- */
			.hl-brand {
				display: none;
				position: relative;
				overflow: hidden;
				padding: 56px;
				color: #fff;
				background:
					radial-gradient(1200px 600px at -10% -20%, rgba(14, 165, 183, .55), transparent 60%),
					radial-gradient(900px 500px at 110% 120%, rgba(14, 165, 183, .35), transparent 60%),
					linear-gradient(150deg, #1e3a8a 0%, #1d4ed8 55%, #0e7490 100%);
			}
			@media (min-width: 992px) {
				.hl-brand { display: flex; flex-direction: column; justify-content: space-between; }
			}
			.hl-brand::after {
				content: "";
				position: absolute;
				right: -120px;
				bottom: -120px;
				width: 420px;
				height: 420px;
				border-radius: 50%;
				border: 60px solid rgba(255, 255, 255, .06);
				pointer-events: none;
			}
			.hl-brand-top {
				display: flex;
				align-items: center;
				gap: 12px;
				font-weight: 800;
				font-size: 20px;
				letter-spacing: .04em;
			}
			.hl-brand-sub {
				font-size: 13px;
				font-weight: 600;
				letter-spacing: .2em;
				text-transform: uppercase;
				color: rgba(255, 255, 255, .7);
			}
			.hl-brand-copy { position: relative; z-index: 1; max-width: 460px; }
			.hl-brand-copy h2 {
				margin: 0 0 12px;
				font-size: 34px;
				line-height: 1.2;
				font-weight: 800;
				color: #fff;
			}
			.hl-brand-copy p {
				margin: 0 0 28px;
				font-size: 16px;
				line-height: 1.6;
				color: rgba(255, 255, 255, .82);
			}
			.hl-features { list-style: none; margin: 0; padding: 0; display: grid; gap: 14px; }
			.hl-features li { display: flex; align-items: center; gap: 12px; font-size: 15px; color: rgba(255, 255, 255, .92); }
			.hl-features .hl-ico {
				flex-shrink: 0;
				width: 36px;
				height: 36px;
				border-radius: 10px;
				background: rgba(255, 255, 255, .14);
				display: grid;
				place-items: center;
			}
			.hl-features svg { width: 18px; height: 18px; }
			.hl-brand-foot { position: relative; z-index: 1; font-size: 13px; color: rgba(255, 255, 255, .65); }

			/* ---------- Panel form ---------- */
			.hl-main {
				display: flex;
				align-items: center;
				justify-content: center;
				padding: 32px 20px;
			}
			.hl-card {
				width: 100%;
				max-width: 420px;
			}
			@media (max-width: 991.98px) {
				.hl-card {
					padding: 32px 24px;
					border-radius: 20px;
					background: var(--hl-surface);
					border: 1px solid var(--hl-border);
					box-shadow: 0 10px 30px rgba(15, 23, 42, .06);
				}
			}

			.hl-logo { display: flex; justify-content: center; margin-bottom: 24px; }
			.hl-logo img { height: 96px; width: auto; }
			@media (min-width: 992px) { .hl-logo { justify-content: flex-start; } .hl-logo img { height: 72px; } }

			.hl-heading h1 {
				margin: 0 0 6px;
				font-size: 26px;
				font-weight: 800;
				color: var(--hl-text);
			}
			.hl-heading p { margin: 0 0 28px; font-size: 15px; color: var(--hl-muted); }
			@media (max-width: 991.98px) { .hl-heading { text-align: center; } }

			/* ---------- Alert ---------- */
			.hl-alert {
				display: flex;
				align-items: flex-start;
				gap: 10px;
				margin-bottom: 20px;
				padding: 12px 14px;
				border-radius: 12px;
				font-size: 14px;
				line-height: 1.45;
			}
			.hl-alert svg { flex-shrink: 0; width: 18px; height: 18px; margin-top: 1px; }
			.hl-alert strong { display: block; margin-bottom: 2px; }
			.hl-alert-danger  { background: var(--hl-danger-bg);  color: var(--hl-danger);  border: 1px solid rgba(220, 38, 38, .2); }
			.hl-alert-warning { background: var(--hl-warning-bg); color: var(--hl-warning); border: 1px solid rgba(180, 83, 9, .2); }

			/* ---------- Field ---------- */
			.hl-field { margin-bottom: 18px; }
			.hl-label-row { display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 8px; }
			.hl-label { font-size: 14px; font-weight: 600; color: var(--hl-text); }
			.hl-link { font-size: 13px; font-weight: 600; color: var(--hl-primary); text-decoration: none; }
			.hl-link:hover { text-decoration: underline; }

			.hl-input-wrap { position: relative; }
			.hl-input-wrap > svg {
				position: absolute;
				left: 14px;
				top: 50%;
				width: 18px;
				height: 18px;
				transform: translateY(-50%);
				color: var(--hl-muted);
				pointer-events: none;
			}
			.hl-input {
				width: 100%;
				height: 48px;
				padding: 0 14px 0 44px;
				border-radius: 12px;
				border: 1px solid var(--hl-border);
				background: var(--hl-surface);
				color: var(--hl-text);
				font-size: 15px;
				transition: border-color .15s, box-shadow .15s;
			}
			.hl-input::placeholder { color: #9aa5b5; }
			.hl-input:focus {
				outline: none;
				border-color: var(--hl-primary);
				box-shadow: 0 0 0 4px var(--hl-focus);
			}
			.hl-input.is-invalid { border-color: var(--hl-danger); }
			.hl-input.is-invalid:focus { box-shadow: 0 0 0 4px rgba(220, 38, 38, .14); }
			.hl-input.has-toggle { padding-right: 48px; }

			.hl-toggle {
				position: absolute;
				right: 6px;
				top: 50%;
				transform: translateY(-50%);
				width: 36px;
				height: 36px;
				border: 0;
				border-radius: 8px;
				background: transparent;
				color: var(--hl-muted);
				display: grid;
				place-items: center;
				cursor: pointer;
			}
			.hl-toggle:hover { background: rgba(100, 116, 139, .1); color: var(--hl-text); }
			.hl-toggle svg { width: 20px; height: 20px; }
			.hl-toggle svg[hidden] { display: none; } /* atribut hidden tidak otomatis berlaku di SVG */

			.hl-error { margin-top: 6px; font-size: 13px; color: var(--hl-danger); }
			.hl-hint  { margin-top: 6px; font-size: 13px; color: var(--hl-warning); display: flex; align-items: center; gap: 6px; }
			.hl-hint[hidden] { display: none; }

			/* ---------- Button ---------- */
			.hl-submit {
				width: 100%;
				height: 50px;
				margin-top: 8px;
				border: 0;
				border-radius: 12px;
				background: linear-gradient(135deg, var(--hl-primary) 0%, var(--hl-primary-dark) 100%);
				color: #fff;
				font-size: 16px;
				font-weight: 700;
				display: inline-flex;
				align-items: center;
				justify-content: center;
				gap: 10px;
				cursor: pointer;
				box-shadow: 0 8px 20px rgba(29, 78, 216, .25);
				transition: transform .1s, box-shadow .2s, opacity .2s;
			}
			.hl-submit:hover { box-shadow: 0 10px 24px rgba(29, 78, 216, .32); }
			.hl-submit:active { transform: translateY(1px); }
			.hl-submit:disabled { opacity: .75; cursor: wait; }
			.hl-submit:focus-visible { outline: none; box-shadow: 0 0 0 4px var(--hl-focus); }
			.hl-spinner {
				width: 18px;
				height: 18px;
				border: 2px solid rgba(255, 255, 255, .4);
				border-top-color: #fff;
				border-radius: 50%;
				animation: hlSpin .8s linear infinite;
			}
			@keyframes hlSpin { to { transform: rotate(360deg); } }

			.hl-foot {
				margin-top: 28px;
				text-align: center;
				font-size: 13px;
				color: var(--hl-muted);
			}

			@media (prefers-reduced-motion: reduce) {
				.hl-spinner { animation-duration: 2s; }
				.hl-submit, .hl-input { transition: none; }
			}
		</style>

		<div class="hl-auth" id="kt_app_root">

			<!--begin::Brand panel (laptop)-->
			<aside class="hl-brand" aria-hidden="true">
				<div class="hl-brand-top">
					HAADHIR <span class="hl-brand-sub">Presensi</span>
				</div>

				<div class="hl-brand-copy">
					<h2>Absensi cepat, aman, dan akurat.</h2>
					<p>Cukup hadapkan wajah ke kamera. Kehadiran Anda tercatat lengkap dengan waktu dan lokasi.</p>
					<ul class="hl-features">
						<li>
							<span class="hl-ico">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><circle cx="12" cy="10" r="3"/><path d="M7.5 17a5 5 0 0 1 9 0"/></svg>
							</span>
							Verifikasi wajah dalam hitungan detik
						</li>
						<li>
							<span class="hl-ico">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
							</span>
							Lokasi absen tercatat otomatis
						</li>
						<li>
							<span class="hl-ico">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
							</span>
							Riwayat kehadiran bisa dilihat kapan saja
						</li>
					</ul>
				</div>

				<div class="hl-brand-foot">&copy; {{ date('Y') }} Haadhir Presensi</div>
			</aside>
			<!--end::Brand panel-->

			<!--begin::Form panel-->
			<main class="hl-main">
				<div class="hl-card">
					<div class="hl-logo">
						<img src="{{ asset('assets/media/Haadhir.png') }}" alt="Haadhir Presensi">
					</div>

					<div class="hl-heading">
						<h1>Selamat datang</h1>
						<p>Masuk dengan akun Anda untuk melakukan absensi.</p>
					</div>

					@if(session()->has('loginError'))
						<div class="hl-alert hl-alert-danger" role="alert">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
							<div>{{ session('loginError') }}</div>
						</div>
					@endif

					@if($errors->has('TokenMismatchException') || session('error') == 'CSRF token mismatch.')
						<div class="hl-alert hl-alert-warning" role="alert">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
							<div>
								<strong>Sesi berakhir</strong>
								Halaman terlalu lama tidak digunakan. Silakan masuk kembali.
							</div>
						</div>
					@endif

					<form class="form w-100" novalidate="novalidate" action="/" method="POST" id="loginForm">
						@csrf
						<meta name="csrf-token" content="{{ csrf_token() }}">

						<!--begin::Email-->
						<div class="hl-field">
							<div class="hl-label-row">
								<label class="hl-label" for="emailInput">Email</label>
							</div>
							<div class="hl-input-wrap">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
								<input type="email" id="emailInput" name="email" value="{{ old('email') }}"
									placeholder="nama@gmail.com" autocomplete="email" inputmode="email"
									autocapitalize="off" spellcheck="false" required autofocus
									class="hl-input @error('email') is-invalid @enderror"
									@error('email') aria-invalid="true" aria-describedby="emailError" @enderror />
							</div>
							@error('email')
								<div class="hl-error" id="emailError">{{ $message }}</div>
							@enderror
						</div>
						<!--end::Email-->

						<!--begin::Password-->
						<div class="hl-field">
							<div class="hl-label-row">
								<label class="hl-label" for="passwordInput">Password</label>
								<a href="" class="hl-link">Lupa password?</a>
							</div>
							<div class="hl-input-wrap">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
								<input type="password" id="passwordInput" name="password"
									placeholder="Masukkan password" autocomplete="current-password" required
									class="hl-input has-toggle @error('password') is-invalid @enderror"
									@error('password') aria-invalid="true" aria-describedby="passwordError" @enderror />
								<button type="button" class="hl-toggle" id="togglePassword" aria-label="Tampilkan password" aria-pressed="false">
									<svg id="iconEye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
									<svg id="iconEyeOff" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" hidden><path d="M3 3l18 18"/><path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.2M6.6 6.6C3.9 8.4 2 12 2 12s3.5 7 10 7c1.7 0 3.2-.4 4.5-1.1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
								</button>
							</div>
							@error('password')
								<div class="hl-error" id="passwordError">{{ $message }}</div>
							@enderror
							<div class="hl-hint" id="capsHint" hidden>
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4 4 12h4v6h8v-6h4z"/></svg>
								Caps Lock sedang aktif
							</div>
						</div>
						<!--end::Password-->

						<button type="submit" class="hl-submit" id="submitBtn">
							<span class="indicator-label">Masuk</span>
							<span class="indicator-progress" style="display: none;">
								<span class="hl-spinner" aria-hidden="true"></span>
							</span>
							<span class="indicator-progress-text" style="display: none;">Memproses...</span>
						</button>
					</form>

					<div class="hl-foot">&copy; {{ date('Y') }} Haadhir Presensi</div>
				</div>
			</main>
			<!--end::Form panel-->
		</div>

		<script>
		(function () {
			var form = document.getElementById('loginForm');
			var submitBtn = document.getElementById('submitBtn');
			var passwordInput = document.getElementById('passwordInput');
			var toggleBtn = document.getElementById('togglePassword');
			var iconEye = document.getElementById('iconEye');
			var iconEyeOff = document.getElementById('iconEyeOff');
			var capsHint = document.getElementById('capsHint');

			// Tampilkan / sembunyikan password
			toggleBtn.addEventListener('click', function () {
				var show = passwordInput.type === 'password';
				passwordInput.type = show ? 'text' : 'password';
				iconEye.hidden = show;
				iconEyeOff.hidden = !show;
				toggleBtn.setAttribute('aria-pressed', show ? 'true' : 'false');
				toggleBtn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
				passwordInput.focus();
			});

			// Peringatan Caps Lock
			function checkCaps(e) {
				if (e.getModifierState) capsHint.hidden = !e.getModifierState('CapsLock');
			}
			passwordInput.addEventListener('keydown', checkCaps);
			passwordInput.addEventListener('keyup', checkCaps);
			passwordInput.addEventListener('blur', function () { capsHint.hidden = true; });

			// Loading saat submit
			form.addEventListener('submit', function () {
				var label = submitBtn.querySelector('.indicator-label');
				var progress = submitBtn.querySelector('.indicator-progress');
				var progressText = submitBtn.querySelector('.indicator-progress-text');

				label.style.display = 'none';
				progress.style.display = 'inline-flex';
				progressText.style.display = 'inline';
				submitBtn.disabled = true;

				// Pulihkan tombol kalau halaman tidak berpindah (mis. jaringan bermasalah)
				setTimeout(function () {
					label.style.display = 'inline';
					progress.style.display = 'none';
					progressText.style.display = 'none';
					submitBtn.disabled = false;
				}, 10000);
			});
		})();
		</script>

		<!--begin::Javascript-->
		@include('layouts._scripts')
		<script src="{{ asset('pwa-install.js') }}"></script>
		<!--end::Javascript-->
	</body>
	<!--end::Body-->
</html>
