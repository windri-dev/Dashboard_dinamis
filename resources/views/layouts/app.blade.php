<html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dashboard Domain</title>
        <link rel="icon" href="{{ asset('assets/image/fav-icon/icon-logo.png') }}" type="image/png">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('assets/dashboard/css/stylie.css') }}">
        <link rel="stylesheet" href="{{ asset('css/action-buttons.css') }}">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @yield('styles')
    </head>
    <body>
        <div class="overlay"></div>
        <div class="container">
            @include('partials.sidebar')
            @include('partials.header')
            <main class="main">
                @yield('content')
            </main>
            @include('partials.footer')
        </div>
        {{-- 2FA Modal & Overlay (Global Level) --}}
        <div id="profileModalOverlay" class="profile-modal-overlay"></div>
        <div id="twoFAModal" class="profile-mini-modal modal-centered" style="display: none; width: 400px;">
            <div class="profile-modal-header">
                <div class="item-icon-wrapper">
                    <i class="fas fa-key"></i>
                </div>
                <div class="modal-user-details">
                    <span class="modal-username">Authenticator (2FA)</span>
                    <span class="modal-role">Keamanan Ganda</span>
                </div>
                <button id="close2FAModal" style="margin-left: auto; background: none; border: none; font-size: 24px; cursor: pointer; color: #666;">&times;</button>
            </div>
            <div class="profile-modal-body" id="twoFAModalBody" style="padding: 25px;">
                <div style="text-align: center;">
                    <i class="fas fa-spinner fa-spin fa-2x" style="color: var(--color-primary);"></i>
                    <p style="margin-top: 10px; color: #666;">Memuat pengaturan keamanan...</p>
                </div>
            </div>
        </div>

        <!-- Chart.js untuk grafik -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.7.0/chart.min.js"></script>
        <script src="{{ asset('assets/dashboard/js/toast.js') }}"></script>
        <script src="{{ asset('assets/dashboard/js/script.js') }}"></script>
        <script src="{{ asset('assets/dashboard/js/action-dropdown.js') }}"></script>
        <script src="{{ asset('assets/dashboard/js/stats-updater.js') }}"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        @stack('scripts')
    </body>
</html>
