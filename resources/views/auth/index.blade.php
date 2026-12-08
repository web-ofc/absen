

<!DOCTYPE html>
<html lang="en">
	<!--begin::Head-->
	@include('layouts._head')
	
	<!--end::Head-->
	<!--begin::Body-->
    
	<body id="kt_body" class="app-blank bgi-size-cover bgi-attachment-fixed bgi-position-center">
		<!--begin::Theme mode setup on page load-->
		<script>var defaultThemeMode = "light"; var themeMode; if ( document.documentElement ) { if ( document.documentElement.hasAttribute("data-bs-theme-mode")) { themeMode = document.documentElement.getAttribute("data-bs-theme-mode"); } else { if ( localStorage.getItem("data-bs-theme") !== null ) { themeMode = localStorage.getItem("data-bs-theme"); } else { themeMode = defaultThemeMode; } } if (themeMode === "system") { themeMode = window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light"; } document.documentElement.setAttribute("data-bs-theme", themeMode); }</script>
		<!--end::Theme mode setup on page load-->
		<!--begin::Root-->
		<div class="d-flex flex-column flex-root" id="kt_app_root">
			<!--begin::Page bg image-->
			<style>body { background-image: url('assets/media/auth/bg10.jpeg'); } [data-bs-theme="dark"] body { background-image: url('assets/media/auth/bg10-dark.jpeg'); }</style>
			<!--end::Page bg image-->
			<!--begin::Authentication - Sign-in -->
			<div class="d-flex flex-column flex-lg-row flex-column-fluid justify-content-center align-items-center">
				<!--begin::Aside-->
				
				<!--begin::Aside-->
				<!--begin::Body-->
				<div class="d-flex flex-column-fluid flex-lg-row-auto justify-content-center justify-content-lg-end p-12">
					<!--begin::Wrapper-->
					<div class="d-flex flex-column flex-center rounded-4 p-1">
						<!--begin::Content-->
						<form class="form w-100" novalidate="novalidate" action="/" method="POST" id="loginForm">
                            @csrf
                            <meta name="csrf-token" content="{{ csrf_token() }}">
                        
                            @if(session()->has('loginError'))
                                <div class="alert alert-danger mb-4 text-center">
                                    {{ session('loginError') }}
                                </div>
                            @endif
                        
                            <!-- Error 419 Handler -->
                            @if($errors->has('TokenMismatchException') || session('error') == 'CSRF token mismatch.')
                                <div class="alert alert-warning mb-4 text-center">
                                    <strong>⏰ Sesi Berakhir!</strong><br>
                                    <small>Halaman terlalu lama tidak digunakan. Silakan coba login lagi.</small>
                                </div>
                            @endif
                        
                            <!--begin::Heading-->
                            <div class="d-flex justify-content-center align-items-center">
                                <img alt="Logo" src="{{ asset('assets/media/Haadhir.png') }}" class="h-200px" />
                            </div>
                        
                            <!--begin::Input group=-->
                            <div class="fv-row mb-8">
                                <!--begin::Email-->
                                <input type="email" placeholder="Email" name="email" value="{{ old('email') }}" autocomplete="email"
                                    class="form-control bg-transparent @error('email') is-invalid @enderror" required />
                                @error('email')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                                <!--end::Email-->
                            </div>
                            <!--end::Input group=-->
                            
                            <div class="fv-row mb-3">
                                <!--begin::Password-->
                                <input type="password" placeholder="Password" name="password" id="passwordInput" autocomplete="current-password"
                                        class="form-control bg-transparent @error('password') is-invalid @enderror" required />
                                    @error('password')
                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>
                                    @enderror
                                <!--end::Password-->
                            </div>
                            <!--end::Input group=-->
                            
                            <!--begin::Wrapper-->
                            <div class="d-flex flex-stack flex-wrap gap-3 fs-base fw-semibold mb-8">
                                <div></div>
                                <!--begin::Link-->
                                <a href="" class="link-primary">Forgot Password ?</a>
                                <!--end::Link-->
                            </div>
                            <!--end::Wrapper-->
                            
                            <!--begin::Submit button-->
                            <div class="d-grid mb-10">
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <span class="indicator-label">Sign In</span>
                                    <span class="indicator-progress" style="display: none;">
                                        Please wait... <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                                    </span>
                                </button>
                            </div>
                            <!--end::Submit button-->
                        
                            <!-- Session Info -->
                            <div class="text-center">
                                <small class="text-muted">
                                    💡 <strong>Tips:</strong> Jika muncul "Page Expired", cukup refresh halaman atau login ulang
                                </small>
                            </div>
                        </form>
                        
                        <script>
                        document.getElementById('loginForm').addEventListener('submit', function(e) {
                            const submitBtn = document.getElementById('submitBtn');
                            const label = submitBtn.querySelector('.indicator-label');
                            const progress = submitBtn.querySelector('.indicator-progress');
                            
                            // Show loading
                            label.style.display = 'none';
                            progress.style.display = 'inline-block';
                            submitBtn.disabled = true;
                            
                            // Reset after 10 seconds in case of error
                            setTimeout(() => {
                                label.style.display = 'inline-block';
                                progress.style.display = 'none';
                                submitBtn.disabled = false;
                            }, 10000);
                        });
                        </script>
						<!--end::Content-->
					</div>
					<!--end::Wrapper-->
				</div>
				<!--end::Body-->
			</div>
			<!--end::Authentication - Sign-in-->
		</div>
		<!--end::Root-->
		<!--begin::Javascript-->
		 @include('layouts._scripts')
		<!--end::Custom Javascript-->
        <script src="{{ asset('pwa-install.js') }}"></script>
		<!--end::Javascript-->
	</body>
	<!--end::Body-->
</html>