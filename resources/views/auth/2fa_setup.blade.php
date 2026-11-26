@extends('layouts.app')

@section('content')
<section class="main">
    <div class="page-header">
        <h1 class="page-title">Keamanan Authenticator (2FA)</h1>
    </div>

    <div class="card" style="max-width: 600px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden;">
        <div class="card-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center;">
            <i class="fas fa-shield-alt fa-3x mb-3"></i>
            <h2 style="margin: 0; font-size: 1.5rem;">Lindungi Akun Anda</h2>
        </div>
        
        <div class="card-body" style="padding: 40px;">
            @if(session('error'))
                <div class="alert alert-danger" style="background: #fee2e2; color: #dc2626; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #dc2626;">
                    <i class="fas fa-exclamation-circle me-2"></i> {{ session('error') }}
                </div>
            @endif

            @if(session('success'))
                <div class="alert alert-success" style="background: #ecfdf5; color: #059669; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #059669;">
                    <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
                </div>
            @endif

            @if($enabled)
                <div style="text-align: center;">
                    <div style="background: #f0fdf4; color: #166534; padding: 20px; border-radius: 12px; margin-bottom: 30px;">
                        <i class="fas fa-check-double fa-2x mb-2"></i>
                        <p style="margin: 0; font-weight: 600;">Authenticator 2FA Aktif</p>
                        <p style="margin: 0; font-size: 0.9rem; color: #16a34a;">Akun Anda sekarang terlindungi dengan keamanan ganda.</p>
                    </div>
                    
                    <form action="{{ route('2fa.disable') }}" method="POST" id="disable2faForm">
                        @csrf
                        <div class="mb-4">
                            <input type="text" name="code" id="disable_code" class="form-control @error('code') is-invalid @enderror" placeholder="000000" maxlength="6" required 
                                   style="text-align: center; font-size: 1.5rem; letter-spacing: 5px; height: 60px; border-radius: 12px; border: 2px solid #e2e8f0; transition: border-color 0.2s;">
                            @error('code')
                                <div class="invalid-feedback" style="text-align: center; margin-top: 10px;">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <button type="submit" class="btn btn-danger" style="padding: 12px 30px; border-radius: 10px; font-weight: 600; width: 100%;" onclick="return confirm('Apakah Anda yakin ingin menonaktifkan keamanan ganda?')">
                            <i class="fas fa-power-off me-2"></i> Nonaktifkan 2FA
                        </button>
                    </form>
                </div>
            @else
                <div style="text-align: center; margin-bottom: 30px;">
                    <p style="color: #64748b; margin-bottom: 25px;">Scan QR Code di bawah ini menggunakan aplikasi <strong>Google Authenticator</strong> atau <strong>Authy</strong> di ponsel Anda.</p>
                    
                    <div style="background: white; padding: 15px; display: inline-block; border-radius: 15px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px rgba(0,0,0,0.02);">
                        {!! $qrCodeSvg !!}
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <p style="font-size: 0.8rem; color: #94a3b8; margin-bottom: 5px;">Atau masukkan kode rahasia secara manual:</p>
                        <code style="background: #f1f5f9; padding: 5px 15px; border-radius: 5px; color: #475569; font-weight: bold; letter-spacing: 1px;">{{ $secret }}</code>
                    </div>
                </div>

                <form action="{{ route('2fa.enable') }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label for="code" class="form-label" style="display: block; text-align: left; margin-bottom: 8px; font-weight: 600; color: #334155;">Masukkan Kode 6-Digit</label>
                        <input type="text" name="code" id="code" class="form-control" placeholder="000000" maxlength="6" required 
                               style="text-align: center; font-size: 1.5rem; letter-spacing: 5px; height: 60px; border-radius: 12px; border: 2px solid #e2e8f0; transition: border-color 0.2s;">
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="background: #6366f1; border: none; padding: 15px; width: 100%; border-radius: 12px; font-weight: 700; font-size: 1rem; box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);">
                        Verifikasi & Aktifkan
                    </button>
                </form>
            @endif
        </div>
        
        <div style="background: #f8fafc; padding: 20px; text-align: center; border-top: 1px solid #f1f5f9;">
            <a href="{{ route('dashboard.index') }}" style="color: #64748b; text-decoration: none; font-size: 0.9rem;">
                <i class="fas fa-arrow-left me-1"></i> Kembali ke Dashboard
            </a>
        </div>
    </div>
</section>

<style>
    #code:focus, #disable_code:focus {
        border-color: #6366f1 !important;
        box-shadow: none !important;
        outline: none;
    }
</style>
@endsection
