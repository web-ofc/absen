<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesi Berakhir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .error-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .error-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 3rem;
            text-align: center;
            max-width: 500px;
        }
        .error-icon {
            font-size: 4rem;
            color: #dc3545;
            margin-bottom: 1rem;
        }
        .countdown {
            font-size: 1.5rem;
            font-weight: bold;
            color: #007bff;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-card">
            <div class="error-icon">
                ⏰
            </div>
            <h2 class="mb-4">Sesi Telah Berakhir</h2>
            <p class="text-muted mb-4">
                Maaf, sesi Anda telah berakhir untuk keamanan. Ini biasanya terjadi karena:
            </p>
            <ul class="text-start text-muted mb-4">
                <li>Halaman dibiarkan terlalu lama tanpa aktivitas</li>
                <li>Browser ditutup dan dibuka kembali</li>
                <li>Koneksi internet terputus sementara</li>
            </ul>
            
            <div class="alert alert-info mb-4">
                <strong>Solusi:</strong> Silakan refresh halaman atau klik tombol di bawah untuk kembali ke halaman login
            </div>

            <div class="d-grid gap-2">
                <button onclick="refreshPage()" class="btn btn-primary btn-lg">
                    🔄 Refresh Halaman
                </button>
                <a href="{{ route('login') }}" class="btn btn-outline-secondary">
                    🏠 Kembali ke Login
                </a>
            </div>

            <div class="mt-4">
                <p class="text-muted small">
                    Halaman akan otomatis refresh dalam <span id="countdown" class="countdown">10</span> detik
                </p>
            </div>
        </div>
    </div>

    <script>
        let countdownTime = 10;
        const countdownElement = document.getElementById('countdown');
        
        const countdownTimer = setInterval(() => {
            countdownTime--;
            countdownElement.textContent = countdownTime;
            
            if (countdownTime <= 0) {
                clearInterval(countdownTimer);
                refreshPage();
            }
        }, 1000);

        function refreshPage() {
            window.location.reload();
        }

        // Jika user menekan tombol back browser, redirect ke login
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                window.location.href = "{{ route('login') }}";
            }
        });
    </script>
</body>
</html>