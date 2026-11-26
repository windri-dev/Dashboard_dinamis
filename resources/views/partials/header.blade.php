<header class="header">
    <div class="header-left">
        <button class="toggle-sidebar" aria-label="Toggle Sidebar" title="Toggle Sidebar">
            <i class="fas fa-bars"></i>
        </button>
        <div class="search-bar">
            <i class="fas fa-search"></i>
            <input type="text" placeholder="Cari..." aria-label="Cari data di dashboard">
        </div>
    </div>

    <div class="header-right">
        <!-- Theme Selector -->
        <div class="theme-selector">
            <button class="theme-toggle-btn" id="themeToggle" aria-label="Pilih Tema" title="Ganti Tema Visual">
                <i class="fas fa-palette"></i>
            </button>
            <div class="theme-dropdown" id="themeDropdown">
                <div class="theme-dropdown-header">
                    <i class="fas fa-palette"></i>
                    <span>Pilih Tema</span>
                </div>
                <div class="theme-options">
                    <div class="theme-option" data-theme="default">
                        <div class="theme-preview">
                            <div class="theme-color" style="background: #0E2954;"></div>
                            <div class="theme-color" style="background: #1F6E8C;"></div>
                            <div class="theme-color" style="background: #48d1cc;"></div>
                        </div>
                        <span class="theme-name">Default</span>
                    </div>
                    <div class="theme-option" data-theme="ocean">
                        <div class="theme-preview">
                            <div class="theme-color" style="background: #0F3460;"></div>
                            <div class="theme-color" style="background: #16537e;"></div>
                            <div class="theme-color" style="background: #4A90A4;"></div>
                        </div>
                        <span class="theme-name">Ocean</span>
                    </div>
                    <div class="theme-option" data-theme="sunset">
                        <div class="theme-preview">
                            <div class="theme-color" style="background: #FF6B35;"></div>
                            <div class="theme-color" style="background: #F7931E;"></div>
                            <div class="theme-color" style="background: #06FFA5;"></div>
                        </div>
                        <span class="theme-name">Sunset</span>
                    </div>
                    <div class="theme-option" data-theme="forest">
                        <div class="theme-preview">
                            <div class="theme-color" style="background: #2D5016;"></div>
                            <div class="theme-color" style="background: #3F6B23;"></div>
                            <div class="theme-color" style="background: #90EE90;"></div>
                        </div>
                        <span class="theme-name">Forest</span>
                    </div>
                    <div class="theme-option" data-theme="purple">
                        <div class="theme-preview">
                            <div class="theme-color" style="background: #4C1D95;"></div>
                            <div class="theme-color" style="background: #7C3AED;"></div>
                            <div class="theme-color" style="background: #EC4899;"></div>
                        </div>
                        <span class="theme-name">Purple</span>
                    </div>
                    <div class="theme-option" data-theme="dark">
                        <div class="theme-preview">
                            <div class="theme-color" style="background: #1F2937;"></div>
                            <div class="theme-color" style="background: #374151;"></div>
                            <div class="theme-color" style="background: #3B82F6;"></div>
                        </div>
                        <span class="theme-name">Dark</span>
                    </div>
                    <div class="theme-option" data-theme="rose">
                        <div class="theme-preview">
                            <div class="theme-color" style="background: #BE185D;"></div>
                            <div class="theme-color" style="background: #EC4899;"></div>
                            <div class="theme-color" style="background: #FBBF24;"></div>
                        </div>
                        <span class="theme-name">Rose Gold</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="notification" aria-label="Notifikasi" title="Anda memiliki 3 pemberitahuan">
            <a href="#">
            </a>
            <i class="fas fa-bell"></i>
            <div class="notification-badge">3</div>
        </div>

        <div class="profile" id="userProfileBtn">
            <img src="/assets/image/png-clipart-google-contacts-mobile-app-contact-manager-app-store-android-application-package-email-miscellaneous-blue-thumbnail.png" alt="Avatar" class="avatar">
            <div class="user-info">
                <p class="username">{{ Auth::user()->username }}</p>
                <p class="role">{{ Auth::user()->role->role }}</p>
            </div>
            <i class="fas fa-caret-down dropdown-icon"></i>

            {{-- Profile Dropdown (Absolute positioned to .profile) --}}
            <div id="profileDropdown" class="profile-dropdown">
                <div class="profile-dropdown-body">
                    <a href="{{ route('settings.users.password.change') }}" class="profile-dropdown-item">
                        <div class="item-icon-wrapper">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <span>Profil Saya</span>
                    </a>
                    <a href="#" class="profile-dropdown-item" id="open2FAModal">
                        <div class="item-icon-wrapper">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <span>Keamanan 2FA</span>
                    </a>
                    <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form-modal').submit();" class="profile-dropdown-item logout">
                        <div class="item-icon-wrapper">
                            <i class="fas fa-sign-out-alt"></i>
                        </div>
                        <span>Keluar</span>
                    </a>
            </div>

            {{-- Hidden logout form --}}
            <form id="logout-form-modal" action="{{ route('logout') }}" method="POST" style="display: none;">@csrf</form>
        </div>
    </div>
</header>
