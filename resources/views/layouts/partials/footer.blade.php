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
                    <li>
                        <a href="{{ route('home') }}" class="footer-nav-link" style="display: inline-flex; align-items: center; gap: 8px;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                            <span>{{ __('messages.home') }}</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('home') }}#departments" class="footer-nav-link" style="display: inline-flex; align-items: center; gap: 8px;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-4"></path></svg>
                            <span>{{ __('messages.academic_departments') }}</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('home') }}#announcements" class="footer-nav-link" style="display: inline-flex; align-items: center; gap: 8px;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                            <span>{{ __('messages.official_announcements') }}</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('home') }}#about" class="footer-nav-link" style="display: inline-flex; align-items: center; gap: 8px;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                            <span>{{ __('messages.about_institute') }}</span>
                        </a>
                    </li>
                    @guest
                        <li>
                            <a href="{{ route('login') }}#login" class="footer-nav-link" style="display: inline-flex; align-items: center; gap: 8px;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                                <span>{{ __('messages.login') }}</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('login') }}#register" class="footer-nav-link" style="display: inline-flex; align-items: center; gap: 8px;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                                <span>{{ __('messages.register') }}</span>
                            </a>
                        </li>
                    @else
                        <li>
                            <a href="{{ route('dashboard') }}" class="footer-nav-link" style="display: inline-flex; align-items: center; gap: 8px;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                                <span>{{ __('messages.dashboard') }}</span>
                            </a>
                        </li>
                    @endguest
                </ul>
            </div>

            <!-- Campus Information & Location -->
            <div>
                <h3 class="footer-heading">{{ __('messages.contact_title') }}</h3>
                <div class="footer-info-block">
                    <div>
                        <span class="footer-info-label" style="display: inline-flex; align-items: center; gap: 6px;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                            <span>{{ __('messages.location_title') }}</span>
                        </span>
                        <span>{{ __('messages.location_address') }}</span>
                    </div>
                    <div>
                        <span class="footer-info-label" style="display: inline-flex; align-items: center; gap: 6px;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                            <span>{{ __('messages.contact_title') }}</span>
                        </span>
                        <span>info@stic.edu.kh · (+855) 63 760 000</span>
                    </div>
                    <div>
                        <span class="footer-info-label" style="display: inline-flex; align-items: center; gap: 6px;">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                            <span>{{ __('messages.official_platform') }}</span>
                        </span>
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
