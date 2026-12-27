<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Racer Robotic</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/racer-logo.webp') }}">
    <!-- Google Font: Poppins & Fredoka -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.25rem;
            position: relative;
            background-image: url("{{ asset('assets/background.png') }}");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.62);
            backdrop-filter: blur(4px);
            z-index: 0;
        }

        .forgot-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 450px;
        }

        .brand-title {
            font-family: 'Fredoka', 'Poppins', sans-serif;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.35);
        }

        .forgot-card {
            background: #ffffff;
            border-radius: 24px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.35);
            padding: 2.25rem 2rem;
        }

        .icon-badge {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: linear-gradient(135deg, #dbeafe 0%, #eff6ff 100%);
            color: #1570EF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.75rem;
            box-shadow: 0 6px 18px rgba(21, 112, 239, 0.16);
        }

        .form-control-custom {
            border-radius: 12px;
            padding: 0.72rem 1rem;
            border: 1.5px solid #e2e8f0;
            font-size: 0.94rem;
            transition: all 0.2s ease;
        }

        .form-control-custom:focus {
            border-color: #1570EF;
            box-shadow: 0 0 0 4px rgba(21, 112, 239, 0.14);
        }

        .input-group-custom .input-group-text {
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-right: none;
            border-radius: 12px 0 0 12px;
            color: #64748b;
        }

        .input-group-custom .form-control-custom {
            border-left: none;
            border-radius: 0 12px 12px 0;
        }

        .btn-submit-reset {
            background: linear-gradient(135deg, #1570EF 0%, #0d5bbd 100%);
            border: none;
            border-radius: 12px;
            padding: 0.8rem 1.25rem;
            font-weight: 600;
            font-size: 0.95rem;
            color: #ffffff;
            transition: transform 0.15s ease, box-shadow 0.2s ease;
            box-shadow: 0 8px 20px rgba(21, 112, 239, 0.28);
        }

        .btn-submit-reset:hover {
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(21, 112, 239, 0.36);
        }

        .btn-back-home {
            position: fixed;
            top: 20px;
            left: 24px;
            color: #ffffff;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            padding: 0.5rem 1.15rem;
            border-radius: 50rem;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s ease;
            z-index: 20;
        }

        .btn-back-home:hover {
            color: #ffffff;
            background: rgba(21, 112, 239, 0.7);
        }
    </style>
</head>

<body>
    <a href="{{ route('home') }}" class="btn-back-home">
        <i class="bi bi-arrow-left"></i> Beranda
    </a>

    <div class="forgot-wrapper">
        <div class="text-center text-white mb-4">
            <img src="{{ asset('images/racer-logo.webp') }}" alt="Logo Racer Robotic" class="rounded-circle bg-white p-1 shadow-sm mb-2" style="width: 68px; height: 68px; object-fit: cover;">
            <h1 class="brand-title h2 mb-1">RACER ROBOTIC</h1>
            <p class="mb-0 text-white-50" style="font-size: 0.9rem;">Robotic &amp; Coding Academy</p>
        </div>

        <div class="forgot-card">
            <div class="text-center mb-4">
                <div class="icon-badge mb-3">
                    <i class="bi bi-key-fill"></i>
                </div>
                <h2 class="fw-bold text-dark mb-1" style="font-size: 1.5rem;">Lupa Password?</h2>
                <p class="text-muted mb-0" style="font-size: 0.88rem; line-height: 1.55;">
                    Masukkan alamat email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang password.
                </p>
            </div>

            @if (session('status'))
                <div class="alert alert-success border-0 rounded-3 d-flex align-items-center gap-2 py-2 px-3 mb-3" style="font-size: 0.86rem;">
                    <i class="bi bi-check-circle-fill flex-shrink-0"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger border-0 rounded-3 d-flex align-items-center gap-2 py-2 px-3 mb-3" style="font-size: 0.86rem;">
                    <i class="bi bi-exclamation-circle-fill flex-shrink-0"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold text-dark mb-1" style="font-size: 0.88rem;">Alamat Email</label>
                    <div class="input-group input-group-custom">
                        <span class="input-group-text">
                            <i class="bi bi-envelope"></i>
                        </span>
                        <input type="email" class="form-control form-control-custom @error('email') is-invalid @enderror"
                            id="email" name="email" value="{{ old('email') }}"
                            placeholder="nama@email.com" required autofocus>
                    </div>
                </div>

                <button type="submit" class="btn btn-submit-reset w-100 mb-3">
                    <i class="bi bi-send-fill me-2"></i>Kirim Link Reset Password
                </button>
            </form>

            <div class="text-center pt-2 border-top">
                <a href="{{ route('login') }}" class="text-decoration-none fw-semibold" style="color: #1570EF; font-size: 0.88rem;">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Halaman Login
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
