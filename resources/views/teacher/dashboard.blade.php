@extends('layouts.app')

@section('title', __('messages.teacher_dashboard_title') . ' — STIC Info')

@section('content')
<section class="portal-dashboard-intro portal-dashboard-intro--teacher" aria-label="{{ __('messages.teacher_dashboard_title') }}">
    <div class="portal-dashboard-intro-main">
        <button type="button" class="portal-dashboard-avatar" data-teacher-tab="tab-profile" title="{{ __('messages.profile_photo') }}" aria-label="{{ __('messages.profile_photo') }}">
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
            <h1 class="portal-dashboard-title">{{ __('messages.teacher_greeting') }}, {{ $user->name }}</h1>
            <div class="portal-dashboard-context">
                <span>{{ $user->department->name_kh ?? $user->department->name ?? 'STIC' }}</span>
                @if (isset($selectedTerm) && $selectedTerm)
                    <span>{{ $selectedTerm->display_name }}</span>
                @endif
            </div>
        </div>
    </div>
    <div class="portal-dashboard-intro-aside">
        <div class="portal-dashboard-metrics" role="group" aria-label="{{ __('messages.teacher_overview') }}">
            <div class="portal-dashboard-metric is-featured">
                <strong>{{ $todaySchedules->count() }}</strong>
                <span>{{ __('messages.today_teaching_slots') }}</span>
            </div>
            <div class="portal-dashboard-metric">
                <strong>{{ $schedules->count() }}</strong>
                <span>{{ __('messages.weekly_teaching_slots') }}</span>
            </div>
            <div class="portal-dashboard-metric">
                <strong>{{ $classes->count() }}</strong>
                <span>{{ __('messages.assigned_classes') }}</span>
            </div>
        </div>
        <div class="portal-dashboard-actions">
            <button type="button" class="portal-action-link" data-teacher-tab="tab-weekly">{{ __('messages.weekly_schedule') }}</button>
            <button type="button" class="portal-action-link" data-teacher-tab="tab-classes">{{ __('messages.assigned_classes') }}</button>
            <button type="button" class="portal-action-link" data-teacher-tab="tab-announcements">{{ __('messages.post_announcement') }}</button>
        </div>
    </div>
</section>

<!-- TAB 1: OVERVIEW & TODAY -->
<div id="tab-overview" class="teacher-tab-content">
    <div class="p2-two-col">
        <!-- Left Column: Today's Teaching Timeline + 7-Day Glance Strip -->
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
                            លោកគ្រូ/អ្នកគ្រូមិនមានកាលវិភាគបង្រៀនសម្រាប់ថ្ងៃនេះឡើយ។
                        </p>
                        <button type="button" class="btn btn-outline btn-sm" data-teacher-tab="tab-weekly">
                            {{ __('messages.tab_weekly_schedule') }} →
                        </button>
                    </div>
                @else
                    <div class="p2-timeline">
                        @foreach ($todaySchedules as $sch)
                            <div class="p2-slot is-teacher">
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
                                        <strong>{{ $sch->schoolClass->name_kh ?? $sch->schoolClass->name }}</strong>
                                        <span>· {{ $sch->schoolClass->department->name_kh ?? $sch->schoolClass->department->name }}</span>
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

            <!-- 7-Day Teaching Glance Strip -->
            <div class="p2-surface">
                <div class="p2-header">
                    <h2 class="p2-title">{{ __('messages.weekly_schedule') }}</h2>
                    <button type="button" class="btn btn-outline btn-sm" data-teacher-tab="tab-weekly">
                        {{ __('messages.all_days') }} →
                    </button>
                </div>
                <div class="p2-week-strip">
                    @foreach ($days as $dayKey)
                        @php $dayCount = $schedulesByDay->get($dayKey, collect())->count(); @endphp
                        <button
                            type="button"
                            class="p2-week-day {{ $dayKey === $today ? 'is-today' : '' }} {{ $dayCount > 0 ? 'has-slots' : '' }}"
                            data-teacher-tab="tab-weekly"
                        >
                            <span class="p2-week-day-name">{{ __('messages.' . $dayKey) }}</span>
                            <span class="p2-week-day-count">{{ $dayCount }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Column: Internal / Faculty Notices -->
        <div>
            <div class="p2-surface">
                <div class="p2-header">
                    <h2 class="p2-title">{{ __('messages.internal_announcements') }}</h2>
                    <button type="button" class="btn btn-outline btn-sm" data-restore-hidden-ann style="display: none; font-size: 0.74rem; padding: 0.2rem 0.55rem;">
                        {{ __('messages.restore_hidden_announcements') }}
                    </button>
                </div>

                @if ($internalAnnouncements->isEmpty())
                    <div class="p2-body" style="text-align: center; color: #64748b; padding: 2rem 1rem;">
                        {{ __('messages.empty_data') }}
                    </div>
                @else
                    <div class="p2-feed">
                        @foreach ($internalAnnouncements as $ann)
                            <div class="p2-feed-item" data-dismissible-announcement="{{ $ann->id }}">
                                <div class="p2-feed-top">
                                    <span class="announcement-badge badge-target-dept">
                                        {{ __('messages.internal_announcements') }}
                                    </span>
                                    <button type="button" data-dismiss-ann="{{ $ann->id }}" title="{{ __('messages.dismiss_announcement') }}" aria-label="{{ __('messages.dismiss_announcement') }}" style="background: transparent; border: none; color: #94a3b8; cursor: pointer; padding: 2px 4px; border-radius: 6px; display: inline-flex; align-items: center; flex-shrink: 0;">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                    </button>
                                </div>
                                <h4 class="p2-feed-title">{{ $ann->title }}</h4>
                                <p class="p2-feed-body">{{ $ann->content }}</p>
                                <div class="p2-feed-meta">
                                    <span>{{ $ann->author->name ?? 'Admin' }}</span>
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
<div id="tab-weekly" class="teacher-tab-content hidden" style="display: none;">
    <div class="p2-surface">
        <div class="p2-header">
            <div>
                <h2 class="p2-title">{{ __('messages.weekly_schedule') }} (ច័ន្ទ - អាទិត្យ)</h2>
                <p class="p2-subtitle">គ្របដណ្ដប់ទាំង ៧ ថ្ងៃក្នុងសប្ដាហ៍ ទាំងថ្នាក់ធម្មតា និងវគ្គបច្ចេកទេសចុងសប្ដាហ៍</p>
            </div>
            <div class="portal-weekly-toolbar">
                @if (isset($academicTerms) && $academicTerms->count() > 1)
                    <form method="GET" action="{{ route('teacher.dashboard') }}" class="portal-term-form">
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
                <button type="button" class="day-pill active" data-day-filter="all">{{ __('messages.all_days') }}</button>
                @foreach ($days as $dayKey)
                    <button type="button"
                            class="day-pill {{ $dayKey === $today ? 'is-today' : '' }}"
                            data-day-filter="{{ $dayKey }}">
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
                            <div class="p2-day-empty" data-day-section="{{ $dayKey }}">
                                <div>
                                    <strong>{{ __('messages.' . $dayKey) }}</strong>
                                    @if ($dayKey === $today)
                                        <span class="badge" style="background: #10b981; color: #ffffff; font-size: 0.7rem; margin-left: 4px;">{{ __('messages.today') }}</span>
                                    @endif
                                </div>
                                <span>គ្មានម៉ោងបង្រៀន</span>
                            </div>
                        @else
                            <div class="p2-surface" data-day-section="{{ $dayKey }}">
                                <div class="p2-header p2-day-subheader">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <span class="p2-day-title">{{ __('messages.' . $dayKey) }}</span>
                                        @if ($dayKey === $today)
                                            <span class="badge" style="background: #10b981; color: #ffffff; font-size: 0.72rem;">{{ __('messages.today') }}</span>
                                        @endif
                                    </div>
                                    <span class="p2-pill-date">{{ $dayItems->count() }} ម៉ោងបង្រៀន</span>
                                </div>
                                <div class="p2-timeline">
                                    @foreach ($dayItems as $sch)
                                        <div class="p2-slot is-teacher">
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
                                                    <strong>{{ $sch->schoolClass->name_kh ?? $sch->schoolClass->name }}</strong>
                                                    <span>· {{ $sch->schoolClass->department->name_kh ?? $sch->schoolClass->department->name }}</span>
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

<!-- TAB 3: ASSIGNED CLASSES & STUDENTS -->
<div id="tab-classes" class="teacher-tab-content hidden" style="display: none;">
    <div class="p2-surface">
        <div class="p2-header">
            <h2 class="p2-title">{{ __('messages.assigned_classes') }} ({{ $classes->count() }})</h2>
        </div>
        <div class="p2-body">
            @if ($classes->isEmpty())
                <div style="text-align: center; color: #64748b; padding: 2.5rem 1rem;">
                    <p style="font-size: 0.96rem; font-weight: 600; margin: 0;">{{ __('messages.no_classes_assigned') }}</p>
                </div>
            @else
                <div class="p2-classes-grid">
                    @foreach ($classes as $c)
                        <div class="p2-class-card">
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.45rem;">
                                    <h3 class="p2-class-title">
                                        {{ $c->name_kh ?? $c->name }}
                                    </h3>
                                    <span class="announcement-badge badge-target-public" style="flex-shrink: 0;">
                                        ឆ្នាំទី {{ $c->year }}
                                    </span>
                                </div>
                                <p style="font-size: 0.82rem; color: var(--stic-muted); margin: 0 0 0.75rem 0;">
                                    {{ $c->department->name_kh ?? $c->department->name }}
                                </p>
                                <div class="p2-chip-row">
                                    <span class="p2-soft-chip">{{ __('messages.shift_' . $c->shift) }}</span>
                                    <span class="p2-soft-chip">{{ __('messages.room') }} {{ $c->room ?? 'N/A' }}</span>
                                    <span class="p2-soft-chip">{{ $c->students_count }} នាក់</span>
                                    @foreach ($c->active_subjects ?? array_filter([$c->pivot->subject ?? null]) as $subj)
                                        <span class="p2-soft-chip is-gold">{{ $subj }}</span>
                                    @endforeach
                                </div>
                            </div>

                            <button type="button"
                                    class="btn btn-outline btn-sm"
                                    style="width: 100%; text-align: center;"
                                    data-announce-class-id="{{ $c->id }}">
                                {{ __('messages.post_announcement') }} →
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<!-- TAB 4: CLASS ANNOUNCEMENTS -->
<div id="tab-announcements" class="teacher-tab-content hidden" style="display: none;">
    @php
        $teacherClassLookup = $classes->keyBy('id');
        $quickShareAnnouncement = session('quick_share_announcement');
    @endphp

    @if (is_array($quickShareAnnouncement) && !empty($quickShareAnnouncement['text']))
        <div id="teacher-quick-share-card" class="p2-surface p2-quick-share" style="margin-bottom: 1.25rem; max-width: 100%;">
            <div class="p2-body">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.65rem;">
                    <div style="min-width: 0;">
                        <div class="p2-quick-share-title">
                            {{ __('messages.quick_share_telegram_title') }}
                            @if (!empty($quickShareAnnouncement['audience']))
                                <span class="badge p2-quick-share-badge" style="font-size: 0.75rem; margin-left: 6px;">
                                    {{ $quickShareAnnouncement['audience'] }}
                                </span>
                            @endif
                        </div>
                        <p class="p2-quick-share-hint">
                            {{ __('messages.quick_share_telegram_hint') }}
                        </p>
                    </div>
                    <div style="display: inline-flex; flex-wrap: wrap; gap: 0.5rem;">
                        <button type="button" class="btn btn-sm btn-secondary teacher-copy-ann-btn" data-share-text="{{ $quickShareAnnouncement['text'] }}">
                            {{ __('messages.copy_message') }}
                        </button>
                        <button type="button" class="btn btn-sm teacher-telegram-ann-btn" style="background: #0088cc; color: #ffffff;" data-share-text="{{ $quickShareAnnouncement['text'] }}">
                            {{ __('messages.open_telegram_share') }}
                        </button>
                    </div>
                </div>
                <pre class="p2-quick-share-pre">{{ $quickShareAnnouncement['text'] }}</pre>
            </div>
        </div>
    @endif

    <div class="p2-equal-col">
        <!-- Post Announcement Form -->
        <div class="p2-surface">
            <div class="p2-header">
                <h2 class="p2-title">{{ __('messages.post_announcement') }}</h2>
            </div>
            <div class="p2-body">
                @if ($classes->isEmpty())
                    <p style="color: #64748b; padding: 1rem 0; margin: 0;">
                        {{ __('messages.no_classes_assigned') }}
                    </p>
                @else
                    <form action="{{ route('teacher.announcements.store') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label for="announcement_class_id" class="form-label">{{ __('messages.select_class') }} *</label>
                            <select name="class_id" id="announcement_class_id" class="form-control" required>
                                <option value="">-- {{ __('messages.select_class') }} --</option>
                                @foreach ($classes as $c)
                                    <option value="{{ $c->id }}" data-class-name="{{ $c->name_kh ?? $c->name }}">
                                        {{ $c->name_kh ?? $c->name }} ({{ $c->department->name_kh ?? $c->department->name }})
                                    </option>
                                @endforeach
                            </select>
                            <small style="color: #64748b; font-size: 0.78rem;">
                                {{ __('messages.only_teaching_classes_allowed') }}
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="announcement_title" class="form-label">{{ __('messages.announcement_title') }} *</label>
                            <input type="text"
                                   name="title"
                                   id="announcement_title"
                                   class="form-control"
                                   required
                                   maxlength="255"
                                   placeholder="ឧ. ដំណឹងស្ដីពីការប្រគល់កិច្ចការផ្ទះ ឬការប្ដូរម៉ោងរៀន...">
                        </div>

                        <div class="form-group">
                            <label for="announcement_content" class="form-label">{{ __('messages.announcement_content') }} *</label>
                            <textarea name="content"
                                      id="announcement_content"
                                      class="form-control"
                                      rows="5"
                                      required
                                      placeholder="សរសេរខ្លឹមសារលម្អិតនៅទីនេះ..."></textarea>
                            <small style="color: #64748b; font-size: 0.78rem;">
                                កម្រិតការពារ Rate Limit: អនុញ្ញាតអតិបរមា ១០ ដង/ម៉ោង
                            </small>
                        </div>

                        <div class="form-group p2-option-box">
                            <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer; margin-bottom: 0.45rem;">
                                <input type="checkbox" name="send_telegram" value="1" checked style="margin-top: 3px;">
                                <div>
                                    <strong class="p2-option-title">ផ្ញើការជូនដំណឹងបន្ទាន់ទៅកាន់ទូរស័ព្ទដៃតាម Telegram (Phone Alert)</strong>
                                    <p style="font-size: 0.76rem; color: var(--stic-muted); margin: 0;">
                                        ប្រព័ន្ធនឹងផ្ញើសេចក្តីជូនដំណឹងនេះទៅកាន់ Telegram Channel/Group ដែលបន្លឺសំឡេងរោទិ៍ Push Notification ផ្ទាល់លើទូរស័ព្ទដៃសិស្សក្នុងថ្នាក់។
                                    </p>
                                </div>
                            </label>
                            <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer;">
                                <input type="checkbox" name="send_browser_alert" value="1" checked style="margin-top: 3px;">
                                <div>
                                    <strong class="p2-option-title">បញ្ជូនការជូនដំណឹងលើ Browser & Computer (Web Notification Alert)</strong>
                                    <p style="font-size: 0.76rem; color: var(--stic-muted); margin: 0;">
                                        បន្លឺសំឡេង និងលោតផ្ទាំង Alert លើ Browser កុំព្យូទ័រ ឬទូរស័ព្ទដៃរបស់សិស្សដែលកំពុងបើកប្រព័ន្ធ STIC Info។
                                    </p>
                                </div>
                            </label>
                        </div>

                        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
                            <button type="button" id="teacher-ann-copy-btn" class="btn btn-outline btn-sm" style="flex: 1 1 130px;">
                                {{ __('messages.copy_message') }}
                            </button>
                            <button type="button" id="teacher-ann-telegram-btn" class="btn btn-sm" style="flex: 1 1 150px; background: #0088cc; color: #ffffff;">
                                {{ __('messages.open_telegram_share') }}
                            </button>
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;">
                            {{ __('messages.publish') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Sent Announcements History Feed -->
        <div class="p2-surface">
            <div class="p2-header">
                <h2 class="p2-title">{{ __('messages.sent_announcements') }}</h2>
            </div>

            @if ($sentAnnouncements->isEmpty())
                <div class="p2-body" style="text-align: center; color: #64748b; padding: 2rem 1rem;">
                    {{ __('messages.no_announcements_sent') }}
                </div>
            @else
                <div class="p2-feed">
                    @foreach ($sentAnnouncements as $ann)
                        @php
                            $annClassObj = $teacherClassLookup->get($ann->target_id);
                            $annClassLabel = $annClassObj ? ($annClassObj->name_kh ?? $annClassObj->name) : __('messages.classes');
                            $annTimeStr = ($ann->created_at ?? now())->timezone('Asia/Phnom_Penh')->format('d/m/Y g:i A');
                            $annShareText = "សេចក្ដីជូនដំណឹង — STIC Info\n"
                                . "--------------------\n"
                                . "ចំណងជើង៖ {$ann->title}\n"
                                . "គោលដៅ៖ {$annClassLabel}\n\n"
                                . strip_tags((string) $ann->content) . "\n\n"
                                . "--------------------\n"
                                . "ផ្សាយដោយ៖ {$user->name} · {$annTimeStr}";
                        @endphp
                        <div class="p2-feed-item">
                            <div class="p2-feed-top" style="flex-wrap: wrap;">
                                <div style="min-width: 0;">
                                    @if ($annClassObj)
                                        <span class="announcement-badge badge-target-public">
                                            {{ $annClassLabel }}
                                        </span>
                                    @endif
                                </div>
                                <div style="display: inline-flex; flex-wrap: wrap; gap: 0.35rem; align-items: center;">
                                    <button
                                        type="button"
                                        class="btn btn-sm p2-btn-soft teacher-copy-ann-btn"
                                        data-share-text="{{ $annShareText }}"
                                    >
                                        {{ __('messages.copy_message') }}
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-sm teacher-telegram-ann-btn"
                                        style="background: #0088cc; color: #ffffff; padding: 0.24rem 0.55rem; font-size: 0.75rem; white-space: nowrap;"
                                        data-share-text="{{ $annShareText }}"
                                    >
                                        Telegram
                                    </button>
                                    <form action="{{ route('teacher.announcements.destroy', $ann) }}"
                                          method="POST"
                                          class="delete-announcement-form"
                                          data-confirm="{{ __('messages.confirm_delete') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-danger btn-sm"
                                                style="display: inline-flex; align-items: center; gap: 4px; padding: 0.24rem 0.55rem; font-size: 0.75rem; white-space: nowrap;"
                                                title="{{ __('messages.delete') }}">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                            <span>{{ __('messages.delete') }}</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <h4 class="p2-feed-title">{{ $ann->title }}</h4>
                            <p class="p2-feed-body">{{ $ann->content }}</p>
                            <div class="p2-feed-meta">
                                <span>{{ $ann->created_at->diffForHumans() }} · {{ $annTimeStr }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<!-- TAB 5: PROFILE & SECURITY -->
<div id="tab-profile" class="teacher-tab-content hidden" style="display: none;">
    <div class="p2-equal-col">
        <!-- Digital Faculty ID & Phone Update -->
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
                </div>

                <form action="{{ route('teacher.profile.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    @include('layouts.partials.avatar-upload', ['user' => $user, 'inputId' => 'teacher_avatar'])
                    <div class="form-group">
                        <label for="teacher_phone" class="form-label">{{ __('messages.phone') }}</label>
                        <input type="text"
                               name="phone"
                               id="teacher_phone"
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
                        <label for="teacher_current_password" class="form-label">{{ __('messages.current_password') }} *</label>
                        <input type="password" name="current_password" id="teacher_current_password" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="teacher_new_password" class="form-label">{{ __('messages.new_password') }} *</label>
                        <input type="password" name="new_password" id="teacher_new_password" class="form-control" required minlength="8">
                        <small style="color: #64748b; font-size: 0.78rem;">{{ __('messages.password_min') }}</small>
                    </div>

                    <div class="form-group">
                        <label for="teacher_new_password_confirmation" class="form-label">{{ __('messages.new_password_confirmation') }} *</label>
                        <input type="password" name="new_password_confirmation" id="teacher_new_password_confirmation" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-warning" style="width: 100%;">{{ __('messages.change_password') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const teacherShareCfg = {
        copiedLabel: {{ \Illuminate\Support\Js::from(__('messages.copied_message')) }},
        fillFirstMsg: {{ \Illuminate\Support\Js::from(__('messages.fill_title_content_first')) }},
        shareBaseUrl: {{ \Illuminate\Support\Js::from(route('home') . '#announcements') }},
        teacherName: {{ \Illuminate\Support\Js::from($user->name) }},
        defaultClassLabel: {{ \Illuminate\Support\Js::from(__('messages.classes')) }}
    };

    function fallbackCopyText(text) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
        } finally {
            document.body.removeChild(ta);
        }
    }

    function copyTextToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text).catch(function () {
                return fallbackCopyText(text);
            });
        }
        return Promise.resolve(fallbackCopyText(text));
    }

    function flashCopiedState(btn) {
        if (!btn) return;
        const originalText = btn.dataset.originalLabel || btn.textContent;
        btn.dataset.originalLabel = originalText;
        btn.textContent = teacherShareCfg.copiedLabel;
        clearTimeout(btn._copyTimer);
        btn._copyTimer = setTimeout(function () {
            btn.textContent = originalText;
        }, 1800);
    }

    function openTelegramAppWithText(text) {
        copyTextToClipboard(text);
        const shareText = text.length > 1400 ? text.slice(0, 1397) + '...' : text;
        const tgUrl = `https://t.me/share/url?url=${encodeURIComponent(teacherShareCfg.shareBaseUrl)}&text=${encodeURIComponent(shareText)}`;
        window.open(tgUrl, '_blank', 'noopener,noreferrer');
    }

    document.querySelectorAll('.teacher-copy-ann-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const text = btn.dataset.shareText || '';
            if (!text) return;
            copyTextToClipboard(text).then(function () {
                flashCopiedState(btn);
            });
        });
    });

    document.querySelectorAll('.teacher-telegram-ann-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const text = btn.dataset.shareText || '';
            if (!text) return;
            openTelegramAppWithText(text);
        });
    });

    function buildTeacherDraftShareText() {
        const classEl = document.getElementById('announcement_class_id');
        const titleEl = document.getElementById('announcement_title');
        const contentEl = document.getElementById('announcement_content');
        const title = titleEl ? titleEl.value.trim() : '';
        const content = contentEl ? contentEl.value.trim() : '';

        if (!title || !content) {
            alert(teacherShareCfg.fillFirstMsg);
            return null;
        }

        let classLabel = teacherShareCfg.defaultClassLabel;
        if (classEl && classEl.value && classEl.selectedIndex >= 0) {
            const opt = classEl.options[classEl.selectedIndex];
            classLabel = opt.dataset.className || opt.textContent.trim();
        }

        return `សេចក្ដីជូនដំណឹង — STIC Info\n`
            + `--------------------\n`
            + `ចំណងជើង៖ ${title}\n`
            + `គោលដៅ៖ ${classLabel}\n\n`
            + `${content}\n\n`
            + `--------------------\n`
            + `ផ្សាយដោយ៖ ${teacherShareCfg.teacherName}`;
    }

    const teacherCopyDraftBtn = document.getElementById('teacher-ann-copy-btn');
    if (teacherCopyDraftBtn) {
        teacherCopyDraftBtn.addEventListener('click', function () {
            const draft = buildTeacherDraftShareText();
            if (!draft) return;
            copyTextToClipboard(draft).then(function () {
                flashCopiedState(teacherCopyDraftBtn);
            });
        });
    }

    const teacherTgDraftBtn = document.getElementById('teacher-ann-telegram-btn');
    if (teacherTgDraftBtn) {
        teacherTgDraftBtn.addEventListener('click', function () {
            const draft = buildTeacherDraftShareText();
            if (!draft) return;
            openTelegramAppWithText(draft);
        });
    }

    if (document.getElementById('teacher-quick-share-card')) {
        setTimeout(function () {
            const annTabBtn = document.querySelector('[data-teacher-tab="tab-announcements"]');
            if (annTabBtn) {
                annTabBtn.click();
            }
        }, 60);
    }
});
</script>
@endsection
