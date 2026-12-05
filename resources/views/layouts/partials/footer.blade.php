<!-- ========================================== -->
<!-- INSTITUTIONAL FULL-WIDTH FOOTER            -->
<!-- ========================================== -->
<footer class="institutional-footer" role="contentinfo">
    <div class="footer-container">
        <div class="footer-grid">
            <!-- Brand Column -->
            <div class="footer-brand-block">
                <img src="{{ asset('images/stic-logo.png') }}" alt="STIC Logo" class="footer-brand-logo">
                <h2 class="footer-title">{{ __('messages.institute_name') }}</h2>
                <div class="footer-subtitle">{{ __('messages.hero_subtitle') }}</div>
                <p class="footer-desc">
                    {{ __('messages.hero_desc') }}
                </p>
            </div>

            <!-- Quick Navigation Links -->
            <div>
                <h3 class="footer-heading">{{ __('messages.quick_links') }}</h3>
                <ul class="footer-nav-list">
                    <li><a href="{{ route('home') }}" class="footer-nav-link">{{ __('messages.home') }}</a></li>
                    <li><a href="{{ route('home') }}#departments" class="footer-nav-link">{{ __('messages.academic_departments') }}</a></li>
                    <li><a href="{{ route('home') }}#announcements" class="footer-nav-link">{{ __('messages.official_announcements') }}</a></li>
                    <li><a href="{{ route('home') }}#about" class="footer-nav-link">{{ __('messages.about_institute') }}</a></li>
                    @guest
                        <li><a href="{{ route('login') }}" class="footer-nav-link">{{ __('messages.login') }}</a></li>
                        <li><a href="{{ route('login') }}#register" class="footer-nav-link">{{ __('messages.register') }}</a></li>
                    @else
                        <li><a href="{{ route('dashboard') }}" class="footer-nav-link">{{ __('messages.dashboard') }}</a></li>
                    @endguest
                </ul>
            </div>

            <!-- Campus Information & Location -->
            <div>
                <h3 class="footer-heading">{{ __('messages.contact_title') }}</h3>
                <div class="footer-info-block">
                    <div>
                        <span class="footer-info-label">{{ __('messages.location_title') }}</span>
                        <span>{{ __('messages.location_address') }}</span>
                    </div>
                    <div>
                        <span class="footer-info-label">{{ __('messages.contact_title') }}</span>
                        <span>info@stic.edu.kh · (+855) 63 760 000</span>
                    </div>
                    <div>
                        <span class="footer-info-label">{{ __('messages.official_platform') }}</span>
                        <span>STIC Information & Timetable Management System</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Copyright Bar -->
    <div class="footer-bottom-bar">
        <div class="footer-bottom-container">
            <div>
                &copy; {{ date('Y') }} <span class="footer-bottom-brand">{{ __('messages.institute_name') }}</span> (STIC Siem Reap). {{ __('messages.all_rights_reserved') }}.
            </div>
            <div>
                <span>{{ __('messages.institution_values') }}</span>
            </div>
        </div>
    </div>
</footer>
