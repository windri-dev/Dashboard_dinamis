<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Otorisasi - {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('assets/image/fav-icon/icon-logo.png') }}" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets/auth/css/stylie.css') }}">
    <style>
        .form-group .form-control-2fa {
            width: 100%;
            padding: 12px 20px;
            border: none;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            color: white;
            font-size: 24px;
            text-align: center;
            letter-spacing: 10px;
            transition: all 0.3s ease;
        }
        .form-group .form-control-2fa:focus {
            outline: none;
            background: rgba(255, 255, 255, 0.2);
        }
        .verify-icon {
            color: white;
            margin-bottom: 30px;
            display: block;
        }
        .alert-2fa {
            background: rgba(220, 38, 38, 0.2);
            color: white;
            padding: 12px;
            border-radius: 10px;
            font-size: 0.85rem;
            margin-bottom: 20px;
            border: 1px solid rgba(220, 38, 38, 0.3);
            text-align: center;
        }
        .footer-link-2fa {
            text-align: center;
            margin-top: 25px;
        }
        .footer-link-2fa a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.2s;
        }
        .footer-link-2fa a:hover {
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-container">
            <div class="verify-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" style="margin: 0 auto; display: block;">
                    <g fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                        <path stroke-dasharray="20" stroke-dashoffset="20" d="M12 2C16.42 2 20 5.58 20 10C20 15.52 12 22 12 22C12 22 4 15.52 4 10C4 5.58 7.58 2 12 2Z">
                            <animate fill="freeze" attributeName="stroke-dashoffset" dur="0.5s" values="20;0"/>
                        </path>
                        <circle cx="12" cy="10" r="3" fill="currentColor" fill-opacity="0">
                            <animate fill="freeze" attributeName="fill-opacity" begin="0.5s" dur="0.5s" values="0;1"/>
                        </circle>
                    </g>
                </svg>
            </div>

            <h2 style="font-size: 20px; margin-bottom: 10px;">Otorisasi Tambahan</h2>
            <p style="color: rgba(255, 255, 255, 0.7); text-align: center; font-size: 0.9rem; margin-bottom: 30px;">
                Masukkan kode dari Google Authenticator
            </p>

            @if(session('error'))
                <div class="alert-2fa">
                    <i class="fas fa-exclamation-circle me-1"></i> {{ session('error') }}
                </div>
            @endif

            <form class="form" action="{{ route('2fa.verify.post') }}" method="POST">
                @csrf
                <div class="form-group">
                    <input type="text" name="code" class="form-control-2fa" maxlength="6" autofocus required placeholder="000000">
                </div>
                <button type="submit" class="submit-btn" style="margin-top: 10px;">Verifikasi & Aktifkan</button>
            </form>

            <div class="footer-link-2fa">
                <a href="{{ route('login') }}"><i class="fas fa-arrow-left me-1"></i> Kembali ke Login</a>
            </div>
        </div>
    </div>

    <script>
        // Auto submit when 6 characters are entered
        document.querySelector('input[name="code"]').addEventListener('input', function(e) {
            if(this.value.length === 6) {
                this.form.submit();
            }
        });
    </script>
</body>
</html>
