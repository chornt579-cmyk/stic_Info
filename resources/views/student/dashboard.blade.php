@extends('layouts.app')

@section('title', __('messages.student_dashboard_title') . ' — STIC Info')

@section('content')
<section class="portal-dashboard-intro portal-dashboard-intro--student" aria-label="{{ __('messages.student_dashboard_title') }}">
    <div class="portal-dashboard-intro-main">
        <button type="button" class="portal-dashboard-avatar" data-student-tab="tab-profile" title="{{ __('messages.profile_photo') }}" aria-label="{{ __('messages.profile_photo') }}">
            @if ($user->avatar)
                <img src="{{ $user->avatar }}" alt="{{ $user->name }}" class="portal-hero-avatar-img">
            @else
                {{ mb_substr($user->name, 0, 1) }}
            @endif
        </button>
        <div class="portal-dashboard-intro-copy">
            <p class="portal-dashboard-date">
                <span>{{ __('messages.today') }}</span>
                <time datetime="{{ now()->timezone('Asia/Phnom_Penh')->toDateString() }}">{{ now()->timezone('Asia/Phnom_Penh')->translatedFormat('l, d F Y') }}</time>
            </p>
            <h1 class="portal-dashboard-title">{{ __('messages.student_greeting') }}, {{ $user->name }}</h1>
            <div class="portal-dashboard-context">
                <span>{{ $user->department->name_kh ?? $user->department->name ?? 'STIC' }}</span>
                <span>{{ $user->schoolClass->name_kh ?? $user->schoolClass->name ?? __('messages.no_class_assigned_notice') }}</span>
                @if (isset($selectedTerm) && $selectedTerm)
                    <span>{{ $selectedTerm->display_name }}</span>
                @endif
            </div>
        </div>
    </div>
    <div class="portal-dashboard-intro-aside">
        <div class="portal-dashboard-metrics" role="group" aria-label="{{ __('messages.student_dashboard_title') }}">
            <div class="portal-dashboard-metric is-featured">
                <strong>{{ $todaySchedules->count() }}</strong>
                <span>{{ __('messages.today_schedule') }}</span>
            </div>
            <div class="portal-dashboard-metric">
                <strong>{{ $schedules->count() }}</strong>
                <span>{{ __('messages.schedules') }}</span>
            </div>
            <div class="portal-dashboard-metric">
                <strong>{{ $classmates->count() }}</strong>
                <span>{{ __('messages.classmates_count') }}</span>
            </div>
        </div>
        <div class="portal-dashboard-actions">
            <button type="button" class="portal-action-link" data-student-tab="tab-weekly">{{ __('messages.weekly_schedule') }}</button>
            <button type="button" class="portal-action-link" data-student-tab="tab-announcements">{{ __('messages.announcements') }}</button>
        </div>
    </div>
</section>

@if(!$user->class_id)
    <div class="alert alert-warning" style="margin-bottom: 1.25rem;">
        <strong>{{ __('messages.no_class_assigned_notice') }}</strong>
    </div>
@endif

<!-- TAB 1: OVERVIEW & TODAY -->
<div id="tab-overview" class="student-tab-content">
    <div class="p2-two-col">
        <!-- Left Column: Today's Timeline + 7-Day Glance Strip -->
        <div>
            <div class="p2-surface">
                <div class="p2-header">
                    <h2 class="p2-title">{{ __('messages.today_schedule') }} · {{ __('messages.' . $today) }}</h2>
                    <span class="p2-pill-date">{{ now()->timezone('Asia/Phnom_Penh')->format('d M Y') }}</span>
                </div>

                @if ($todaySchedules->isEmpty())
                    <div class="p2-body" style="text-align: center; padding: 2rem 1.25rem;">
                        <p class="p2-empty-title">
                            {{ __('messages.no_classes_today') }}
                        </p>
                        <p class="p2-empty-sub">
                            មិនមានកាលវិភាគសិក្សាសម្រាប់ថ្ងៃនេះឡើយ។
                        </p>
                        <button type="button" class="btn btn-outline btn-sm" data-student-tab="tab-weekly">
                            {{ __('messages.tab_weekly_schedule') }} →
                        </button>
                    </div>
                @else
                    <div class="p2-timeline">
                        @foreach ($todaySchedules as $sch)
                            <div class="p2-slot">
                                <div class="p2-slot-time">
                                    @if($sch->start_time && $sch->end_time)
                                        <span class="p2-time-text">{{ $sch->formatted_time_range }}</span>
                                    @endif
                                    <span class="p2-shift-meta">
                                        <span class="p2-shift-dot is-{{ $sch->shift }}"></span>
                                        <span>{{ __('messages.shift_' . $sch->shift) }}</span>
                                    </span>
                                </div>
                                <div class="p2-slot-main">
                                    <div class="p2-slot-subject">{{ $sch->subject }}</div>
                                    <div class="p2-slot-sub">
                                        {{ __('messages.teacher_name') }}: <strong>{{ $sch->teacher->name ?? 'N/A' }}</strong>
                                    </div>
                                </div>
                                <div class="p2-slot-room">
                                    <span class="p2-room-pill">{{ $sch->display_room }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- 7-Day Quick Glance Strip -->
            <div class="p2-surface">
                <div class="p2-header">
                    <h2 class="p2-title">{{ __('messages.weekly_schedule') }}</h2>
                    <button type="button" class="btn btn-outline btn-sm" data-student-tab="tab-weekly">
                        {{ __('messages.all_days') }} →
                    </button>
                </div>
                <div class="p2-week-strip">
                    @foreach ($days as $dayKey)
                        @php $dayCount = $schedulesByDay->get($dayKey, collect())->count(); @endphp
                        <button
                            type="button"
                            class="p2-week-day {{ $dayKey === $today ? 'is-today' : '' }} {{ $dayCount > 0 ? 'has-slots' : '' }}"
                            data-student-tab="tab-weekly"
                        >
                            <span class="p2-week-day-name">{{ __('messages.' . $dayKey) }}</span>
                            <span class="p2-week-day-count">{{ $dayCount }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Column: Clean Minimal Announcements Feed -->
        <div>
            <div class="p2-surface">
                <div class="p2-header">
                    <h2 class="p2-title">{{ __('messages.announcements') }}</h2>
                    <button type="button" class="btn btn-outline btn-sm" data-restore-hidden-ann style="display: none; font-size: 0.74rem; padding: 0.2rem 0.55rem;">
                        {{ __('messages.restore_hidden_announcements') }}
                    </button>
                </div>

                @if ($announcements->isEmpty())
                    <div class="p2-body" style="text-align: center; color: #64748b; padding: 2rem 1rem;">
                        {{ __('messages.empty_data') }}
                    </div>
                @else
                    <div class="p2-feed">
                        @foreach ($announcements->take(5) as $ann)
                            <div class="p2-feed-item" data-dismissible-announcement="{{ $ann->id }}">
                                <div class="p2-feed-top">
                                    @if($ann->target_type === 'class')
                                        <span class="announcement-badge badge-target-class">{{ __('messages.announcement_type_class') }}</span>
                                    @elseif($ann->target_type === 'dept_students')
                                        <span class="announcement-badge badge-target-dept">{{ __('messages.announcement_type_dept_students') }}</span>
                                    @elseif($ann->target_type === 'all_students')
                                        <span class="announcement-badge badge-target-all">{{ __('messages.announcement_type_all_students') }}</span>
                                    @else
                                        <span class="announcement-badge badge-target-public">{{ __('messages.announcement_type_public') }}</span>
                                    @endif

                                    <button type="button" data-dismiss-ann="{{ $ann->id }}" title="{{ __('messages.dismiss_announcement') }}" aria-label="{{ __('messages.dismiss_announcement') }}" style="background: transparent; border: none; color: #94a3b8; cursor: pointer; padding: 2px 4px; border-radius: 6px; display: inline-flex; align-items: center;">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                    </button>
                                </div>
                                <h4 class="p2-feed-title">{{ $ann->title }}</h4>
                                <p class="p2-feed-body">{{ $ann->content }}</p>
                                <div class="p2-feed-meta">
                                    <span>{{ $ann->author->name ?? 'STIC' }}</span>
                                    <span>{{ $ann->created_at->diffForHumans() }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- TAB 2: WEEKLY SCHEDULE (7 DAYS: MON TO SUN) -->
<div id="tab-weekly" class="student-tab-content hidden" style="display: none;">
    <div class="p2-surface">
        <div class="p2-header">
            <div>
                <h2 class="p2-title">{{ __('messages.weekly_schedule') }} (ច័ន្ទ - អាទិត្យ)</h2>
                <p class="p2-subtitle">
                    {{ $user->schoolClass->name_kh ?? $user->schoolClass->name ?? '' }}
                </p>
            </div>
            <div class="portal-weekly-toolbar">
                @if (isset($academicTerms) && $academicTerms->count() > 1)
                    <form method="GET" action="{{ route('student.dashboard') }}" class="portal-term-form">
                        <input type="hidden" name="tab" value="tab-weekly">
                        <select name="term_id" onchange="this.form.submit()" class="form-control portal-term-select" aria-label="{{ __('messages.select_term') }}">
                            @foreach ($academicTerms as $term)
                                <option value="{{ $term->id }}" {{ isset($selectedTerm) && $selectedTerm->id === $term->id ? 'selected' : '' }}>
                                    {{ $term->display_name }} @if($term->is_active) ({{ __('messages.active_badge') }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
                <a href="{{ route('schedules.print', isset($selectedTerm) && $selectedTerm ? ['term_id' => $selectedTerm->id] : []) }}" target="_blank" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                    <span>{{ __('messages.print_schedule') }}</span>
                </a>
            </div>
            <div class="day-pills">
                <button type="button" class="day-pill active" data-student-day-filter="all">{{ __('messages.all_days') }}</button>
                @foreach ($days as $dayKey)
                    <button type="button"
                            class="day-pill {{ $dayKey === $today ? 'is-today' : '' }}"
                            data-student-day-filter="{{ $dayKey }}">
                        {{ __('messages.' . $dayKey) }}@if($dayKey === $today) ({{ __('messages.today') }})@endif
                    </button>
                @endforeach
            </div>
        </div>

        <div class="p2-body">
            @if ($schedules->isEmpty())
                <div style="text-align: center; color: #64748b; padding: 2.5rem 1rem;">
                    <p style="font-size: 0.96rem; font-weight: 600; margin: 0;">{{ __('messages.no_schedule_assigned') }}</p>
                </div>
            @else
                <div class="p2-day-list">
                    @foreach ($days as $dayKey)
                        @php $dayItems = $schedulesByDay->get($dayKey, collect()); @endphp
                        @if ($dayItems->isEmpty())
                            <div class="p2-day-empty" data-student-day-section="{{ $dayKey }}">
                                <div>
                                    <strong>{{ __('messages.' . $dayKey) }}</strong>
                                    @if ($dayKey === $today)
                                        <span class="badge" style="background: #10b981; color: #ffffff; font-size: 0.7rem; margin-left: 4px;">{{ __('messages.today') }}</span>
                                    @endif
                                </div>
                                <span>គ្មានម៉ោងសិក្សា</span>
                            </div>
                        @else
                            <div class="p2-surface" data-student-day-section="{{ $dayKey }}">
                                <div class="p2-header p2-day-subheader">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <span class="p2-day-title">{{ __('messages.' . $dayKey) }}</span>
                                        @if ($dayKey === $today)
                                            <span class="badge" style="background: #10b981; color: #ffffff; font-size: 0.72rem;">{{ __('messages.today') }}</span>
                                        @endif
                                    </div>
                                    <span class="p2-pill-date">{{ $dayItems->count() }} ម៉ោងសិក្សា</span>
                                </div>
                                <div class="p2-timeline">
                                    @foreach ($dayItems as $sch)
                                        <div class="p2-slot">
                                            <div class="p2-slot-time">
                                                @if($sch->start_time && $sch->end_time)
                                                    <span class="p2-time-text">{{ $sch->formatted_time_range }}</span>
                                                @endif
                                                <span class="p2-shift-meta">
                                                    <span class="p2-shift-dot is-{{ $sch->shift }}"></span>
                                                    <span>{{ __('messages.shift_' . $sch->shift) }}</span>
                                                </span>
                                            </div>
                                            <div class="p2-slot-main">
                                                <div class="p2-slot-subject">{{ $sch->subject }}</div>
                                                <div class="p2-slot-sub">
                                                    {{ __('messages.teacher_name') }}: <strong>{{ $sch->teacher->name ?? 'N/A' }}</strong>
                                                </div>
                                            </div>
                                            <div class="p2-slot-room">
                                                <span class="p2-room-pill">{{ $sch->display_room }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<!-- TAB 3: ANNOUNCEMENTS FEED -->
<div id="tab-announcements" class="student-tab-content hidden" style="display: none;">
    <div class="p2-surface">
        <div class="p2-header">
            <h2 class="p2-title">{{ __('messages.announcements') }}</h2>
            <button type="button" class="btn btn-outline btn-sm" data-restore-hidden-ann style="display: none; font-size: 0.78rem;">
                {{ __('messages.restore_hidden_announcements') }}
            </button>
        </div>

        @if ($announcements->isEmpty())
            <div class="p2-body" style="text-align: center; color: #64748b; padding: 3rem 1rem;">
                {{ __('messages.empty_data') }}
            </div>
        @else
            <div class="p2-feed">
                @foreach ($announcements as $ann)
                    <div class="p2-feed-item" data-dismissible-announcement="{{ $ann->id }}">
                        <div class="p2-feed-top">
                            <div>
                                @if($ann->target_type === 'class')
                                    <span class="announcement-badge badge-target-class">{{ __('messages.announcement_type_class') }}</span>
                                @elseif($ann->target_type === 'dept_students')
                                    <span class="announcement-badge badge-target-dept">{{ __('messages.announcement_type_dept_students') }}</span>
                                @elseif($ann->target_type === 'all_students')
                                    <span class="announcement-badge badge-target-all">{{ __('messages.announcement_type_all_students') }}</span>
                                @else
                                    <span class="announcement-badge badge-target-public">{{ __('messages.announcement_type_public') }}</span>
                                @endif
                            </div>
                            <button type="button" class="btn btn-sm btn-outline" data-dismiss-ann="{{ $ann->id }}" style="display: inline-flex; align-items: center; gap: 4px; padding: 0.2rem 0.55rem; font-size: 0.75rem; color: var(--stic-danger); border-color: #fecaca;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                <span>{{ __('messages.dismiss_announcement') }}</span>
                            </button>
                        </div>
                        <h3 class="p2-feed-title" style="font-size: 1.04rem;">{{ $ann->title }}</h3>
                        <p class="p2-feed-body">{{ $ann->content }}</p>
                        <div class="p2-feed-meta">
                            <span>{{ $ann->author->name ?? 'STIC' }}</span>
                            <span>{{ $ann->created_at->diffForHumans() }} · {{ $ann->created_at->timezone('Asia/Phnom_Penh')->format('d/m/Y g:i A') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="p2-body" style="padding-top: 0.75rem;">
                {{ $announcements->appends(request()->query())->fragment('tab-announcements')->links() }}
            </div>
        @endif
    </div>
</div>

<!-- TAB 4: MY CLASS & CLASSMATES (PRIVACY PROTECTED) -->
<div id="tab-classmates" class="student-tab-content hidden" style="display: none;">
    <div class="p2-surface">
        <div class="p2-header">
            <h2 class="p2-title">ព័ត៌មានលម្អិតអំពីថ្នាក់រៀន</h2>
            @if ($user->schoolClass)
                <span class="p2-pill-date">{{ $user->schoolClass->department->code ?? '' }} · ឆ្នាំទី {{ $user->schoolClass->year }}</span>
            @endif
        </div>
        <div class="p2-body">
            @if($user->schoolClass)
                <div class="p2-id-list" style="margin-bottom: 0;">
                    <div class="p2-id-row">
                        <span class="p2-id-label">ឈ្មោះថ្នាក់</span>
                        <span class="p2-id-value">{{ $user->schoolClass->name_kh ?? $user->schoolClass->name }}</span>
                    </div>
                    <div class="p2-id-row">
                        <span class="p2-id-label">{{ __('messages.departments') }}</span>
                        <span class="p2-id-value">{{ $user->schoolClass->department->name_kh ?? $user->schoolClass->department->name }}</span>
                    </div>
                    <div class="p2-id-row">
                        <span class="p2-id-label">{{ __('messages.shift') }}</span>
                        <span class="p2-id-value">{{ __('messages.shift_' . $user->schoolClass->shift) }}</span>
                    </div>
                    <div class="p2-id-row">
                        <span class="p2-id-label">{{ __('messages.room') }} / {{ __('messages.floor') }}</span>
                        <span class="p2-id-value">{{ $user->schoolClass->room ?? 'N/A' }} ({{ __('messages.floor') }} {{ $user->schoolClass->floor ?? '-' }})</span>
                    </div>
                </div>
            @else
                <p style="color: #64748b; margin: 0;">{{ __('messages.no_class_assigned_notice') }}</p>
            @endif
        </div>
    </div>

    <div class="p2-surface">
        <div class="p2-header">
            <div>
                <h2 class="p2-title">{{ __('messages.tab_my_class') }} ({{ $classmates->count() }} នាក់)</h2>
                <p class="p2-subtitle p2-privacy-note">{{ __('messages.privacy_protected') }}</p>
            </div>
        </div>
        <div class="p2-body">
            @if ($classmates->isEmpty())
                <p style="text-align: center; color: var(--stic-muted); padding: 1.5rem 0; margin: 0;">
                    មិនទាន់មានសិស្សផ្សេងទៀតក្នុងថ្នាក់នេះនៅឡើយទេ។
                </p>
            @else
                <div class="p2-classmates-grid">
                    @foreach ($classmates as $cm)
                        <div class="p2-classmate-item">
                            <div class="p2-classmate-avatar">
                                @if ($cm->avatar)
                                    <img src="{{ $cm->avatar }}" alt="{{ $cm->name }}" class="p2-classmate-avatar-img">
                                @else
                                    {{ mb_substr($cm->name, 0, 1) }}
                                @endif
                            </div>
                            <div style="min-width: 0;">
                                <div class="p2-classmate-name">
                                    {{ $cm->name }}
                                </div>
                                <div class="p2-classmate-meta">
                                    សមាជិកតាំងពី {{ $cm->created_at->format('M Y') }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<!-- TAB 5: PROFILE & SECURITY -->
<div id="tab-profile" class="student-tab-content hidden" style="display: none;">
    <div class="p2-equal-col">
        <!-- Digital Student ID & Phone Update -->
        <div class="p2-surface">
            <div class="p2-header">
                <h2 class="p2-title">{{ __('messages.profile') }}</h2>
            </div>
            <div class="p2-body">
                <div class="p2-id-list">
                    <div class="p2-id-row">
                        <span class="p2-id-label">{{ __('messages.full_name') }}</span>
                        <span class="p2-id-value">{{ $user->name }}</span>
                    </div>
                    <div class="p2-id-row">
                        <span class="p2-id-label">{{ __('messages.email') }}</span>
                        <span class="p2-id-value">{{ $user->email }}</span>
                    </div>
                    <div class="p2-id-row">
                        <span class="p2-id-label">{{ __('messages.departments') }}</span>
                        <span class="p2-id-value">{{ $user->department->name_kh ?? $user->department->name ?? 'N/A' }}</span>
                    </div>
                    <div class="p2-id-row">
                        <span class="p2-id-label">{{ __('messages.classes') }}</span>
                        <span class="p2-id-value">{{ $user->schoolClass->name_kh ?? $user->schoolClass->name ?? 'N/A' }}</span>
                    </div>
                </div>

                <form action="{{ route('student.profile.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    @include('layouts.partials.avatar-upload', ['user' => $user, 'inputId' => 'student_avatar'])
                    <div class="form-group">
                        <label for="student_phone" class="form-label">{{ __('messages.phone') }}</label>
                        <input type="text"
                               name="phone"
                               id="student_phone"
                               class="form-control"
                               value="{{ old('phone', $user->phone) }}"
                               placeholder="{{ __('messages.phone_placeholder') }}">
                        <small style="color: #64748b; font-size: 0.78rem;">
                            ទម្រង់លេខទូរស័ព្ទត្រឹមត្រូវ (ឧ. 012 345 678)
                        </small>
                    </div>
                    <button type="submit" class="btn btn-primary">{{ __('messages.save') }}</button>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="p2-surface">
            <div class="p2-header">
                <h2 class="p2-title">{{ __('messages.change_password') }}</h2>
            </div>
            <div class="p2-body">
                <form action="{{ route('password.change') }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label for="student_current_password" class="form-label">{{ __('messages.current_password') }} *</label>
                        <input type="password" name="current_password" id="student_current_password" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="student_new_password" class="form-label">{{ __('messages.new_password') }} *</label>
                        <input type="password" name="new_password" id="student_new_password" class="form-control" required minlength="8">
                        <small style="color: #64748b; font-size: 0.78rem;">{{ __('messages.password_min') }}</small>
                    </div>

                    <div class="form-group">
                        <label for="student_new_password_confirmation" class="form-label">{{ __('messages.new_password_confirmation') }} *</label>
                        <input type="password" name="new_password_confirmation" id="student_new_password_confirmation" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-warning" style="width: 100%;">{{ __('messages.change_password') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
