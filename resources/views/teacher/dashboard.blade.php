@extends('layouts.app')

@section('title', __('messages.teacher_dashboard_title') . ' — STIC Info')

@section('styles')
<style>
    .teacher-tabs {
        display: flex;
        gap: 0.5rem;
        border-bottom: 2px solid var(--border);
        margin-bottom: 1.5rem;
        overflow-x: auto;
        white-space: nowrap;
        padding-bottom: 4px;
        -webkit-overflow-scrolling: touch;
    }
    .teacher-tab-btn {
        background: transparent;
        border: none;
        padding: 0.52rem 0.95rem;
        font-family: inherit;
        font-size: 0.88rem;
        font-weight: 500;
        color: var(--text-muted);
        cursor: pointer;
        border-radius: 6px 6px 0 0;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    .teacher-tab-btn:hover {
        color: var(--primary);
        background: #f1f3f4;
    }
    .teacher-tab-btn.active {
        color: var(--primary);
        font-weight: 600;
        border-bottom: 3px solid var(--primary);
        background: #ffffff;
    }
    .stat-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 0.85rem;
        margin-bottom: 1.25rem;
    }
    .stat-card {
        background: #ffffff;
        border-radius: 10px;
        padding: 1rem 1.15rem;
        border: 1px solid var(--border);
        box-shadow: var(--shadow-sm);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .stat-title {
        font-size: 0.8rem;
        font-weight: 600;
        color: var(--text-muted);
        margin-bottom: 0.35rem;
    }
    .stat-value {
        font-size: 1.55rem;
        font-weight: 700;
        color: var(--dark);
    }
    .two-col-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 1.5rem;
    }
    .classes-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.2rem;
    }
    .class-box {
        background: #ffffff;
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 1.2rem;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .class-box:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    }
    .day-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
        margin-bottom: 1rem;
        width: 100%;
    }
    .day-pill {
        padding: 0.38rem 0.85rem;
        border-radius: 999px;
        border: 1px solid var(--border);
        background: #ffffff;
        cursor: pointer;
        font-family: inherit;
        font-size: 0.82rem;
        font-weight: 600;
        color: var(--text-main);
        transition: all 0.16s ease;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .day-pill:hover {
        border-color: var(--primary);
        color: var(--primary);
    }
    .day-pill.is-today {
        border-color: #21865b;
        color: #166534;
        background: #f0fdf4;
    }
    .day-pill.active {
        background: var(--primary);
        color: #ffffff;
        border-color: var(--primary);
    }
    @media (max-width: 900px) {
        .day-pills {
            flex-wrap: nowrap;
            overflow-x: auto;
            scrollbar-width: none;
            -ms-overflow-style: none;
            padding-bottom: 2px;
        }
        .day-pills::-webkit-scrollbar {
            display: none;
        }
    }
    .schedule-day-block {
        margin-bottom: 1.5rem;
        border: 1px solid var(--border);
        border-radius: 8px;
        background: #ffffff;
        overflow: hidden;
    }
    .schedule-day-header {
        background: #f8f9fa;
        padding: 0.75rem 1.2rem;
        font-weight: 600;
        font-size: 1rem;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .time-slot {
        display: inline-block;
        padding: 0.2rem 0.5rem;
        border-radius: 4px;
        background: #e8f0fe;
        color: var(--primary);
        font-weight: 600;
        font-size: 0.85rem;
    }
    .announcement-item {
        border-left: 3px solid var(--secondary);
        padding: 0.9rem;
        background: #f8f9fa;
        border-radius: 4px;
        margin-bottom: 0.8rem;
    }

    @media (max-width: 900px) {
        .two-col-grid {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 480px) {
        .stat-grid {
            grid-template-columns: 1fr;
        }
        .stat-value {
            font-size: 1.4rem;
        }
    }
</style>
@endsection

@section('content')
<!-- Clean Institutional White Welcome Card (STIC Royal Blue & Khmer Gold) -->
<section class="portal-welcome-card is-teacher" aria-label="Teacher Summary">
    <div class="portal-welcome-left">
        <div class="portal-welcome-avatar" aria-hidden="true">
            {{ mb_substr($user->name, 0, 1) }}
        </div>
        <div>
            <h1 class="portal-welcome-title">{{ __('messages.teacher_greeting') }}, {{ $user->name }}</h1>
            <p class="portal-welcome-meta">
                <span>{{ $user->department->name_kh ?? $user->department->name ?? 'STIC' }}</span>
                @if($user->phone)
                    <span class="portal-welcome-chip">{{ $user->phone }}</span>
                @endif
                @if (isset($selectedTerm) && $selectedTerm)
                    <span class="portal-welcome-chip">{{ $selectedTerm->display_name }}</span>
                @endif
            </p>
        </div>
    </div>

    <div class="portal-welcome-metrics">
        <div class="portal-metric-item">
            <span class="portal-metric-val">{{ $todaySchedules->count() }}</span>
            <span class="portal-metric-lbl">{{ __('messages.today') }}</span>
        </div>
        <div class="portal-metric-item">
            <span class="portal-metric-val">{{ $schedules->count() }}</span>
            <span class="portal-metric-lbl">{{ __('messages.schedules') }}</span>
        </div>
        <div class="portal-metric-item">
            <span class="portal-metric-val">{{ $classes->count() }}</span>
            <span class="portal-metric-lbl">{{ __('messages.assigned_classes') }}</span>
        </div>
    </div>
</section>

<!-- TAB 1: OVERVIEW & TODAY -->
<div id="tab-overview" class="teacher-tab-content">
    <div class="two-col-grid">
        <!-- Today's Schedule -->
        <div>
            <div class="card" style="border-top: 4px solid var(--primary);">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <h2 class="card-title"> {{ __('messages.today_schedule') }} ({{ __('messages.' . $today) }})</h2>
                    <span class="badge" style="background: #e8f0fe; color: var(--primary);">{{ now()->timezone('Asia/Phnom_Penh')->format('d M Y') }}</span>
                </div>

                @if ($todaySchedules->isEmpty())
                    <div style="text-align: center; color: var(--text-muted); padding: 1.75rem 1rem;">
                        <p style="font-size: 1rem; font-weight: 600; color: var(--stic-text); margin-bottom: 0.25rem;">{{ __('messages.no_classes_today') }}</p>
                        <p style="font-size: 0.85rem; margin-bottom: 1rem;">លោកគ្រូ/អ្នកគ្រូមិនមានកាលវិភាគបង្រៀនសម្រាប់ថ្ងៃនេះឡើយ។</p>
                        <button type="button" class="btn btn-outline btn-sm" data-teacher-tab="tab-weekly">
                            {{ __('messages.tab_weekly_schedule') }} →
                        </button>
                    </div>
                @else
                    <div class="schedule-card-list" style="padding: 0.25rem 0;">
                        @foreach ($todaySchedules as $sch)
                            <div class="schedule-item-card is-teacher">
                                <div class="schedule-item-timecol">
                                    @if($sch->start_time && $sch->end_time)
                                        <span class="schedule-time-pill">{{ $sch->formatted_time_range }}</span>
                                    @endif
                                    <span class="schedule-shift-pill">{{ __('messages.shift_' . $sch->shift) }}</span>
                                </div>
                                <div class="schedule-item-main">
                                    <div class="schedule-item-subject">{{ $sch->subject }}</div>
                                    <div class="schedule-item-sub">
                                        <span><strong>{{ $sch->schoolClass->name_kh ?? $sch->schoolClass->name }}</strong></span>
                                        <span>· {{ $sch->schoolClass->department->name_kh ?? $sch->schoolClass->department->name }}</span>
                                    </div>
                                </div>
                                <div class="schedule-item-roomcol">
                                    <span class="schedule-room-pill">{{ $sch->display_room }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Upcoming / Weekly Teaching Preview (keeps left column balanced on days off) -->
            @if ($schedules->isNotEmpty())
                <div class="card" style="margin-top: 1.25rem;">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                        <h2 class="card-title">{{ __('messages.weekly_schedule') }}</h2>
                        <button type="button" class="btn btn-sm btn-outline" data-teacher-tab="tab-weekly">
                            {{ __('messages.all_days') }} →
                        </button>
                    </div>
                    <div class="schedule-card-list" style="padding: 0.25rem 0;">
                        @foreach ($schedules->take(4) as $sch)
                            <div class="schedule-item-card is-teacher">
                                <div class="schedule-item-timecol">
                                    <span class="schedule-shift-pill" style="background: var(--stic-gold-soft); color: var(--stic-gold-dark);">{{ __('messages.' . $sch->day_of_week) }}</span>
                                    @if($sch->start_time && $sch->end_time)
                                        <span class="schedule-time-pill">{{ $sch->formatted_time_range }}</span>
                                    @endif
                                </div>
                                <div class="schedule-item-main">
                                    <div class="schedule-item-subject">{{ $sch->subject }}</div>
                                    <div class="schedule-item-sub">
                                        <span><strong>{{ $sch->schoolClass->name_kh ?? $sch->schoolClass->name }}</strong></span>
                                    </div>
                                </div>
                                <div class="schedule-item-roomcol">
                                    <span class="schedule-room-pill">{{ $sch->display_room }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Right Column: Internal Announcements for Teachers -->
        <div>
            <div class="card" style="border-top: 4px solid var(--secondary);">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                    <h2 class="card-title"> {{ __('messages.internal_announcements') }}</h2>
                    <button type="button" class="btn btn-outline btn-sm" data-restore-hidden-ann style="display: none; font-size: 0.74rem; padding: 0.2rem 0.55rem;">
                        {{ __('messages.restore_hidden_announcements') }}
                    </button>
                </div>
                @if ($internalAnnouncements->isEmpty())
                    <p style="text-align: center; color: var(--text-muted); padding: 1.5rem;">
                        {{ __('messages.empty_data') }}
                    </p>
                @else
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        @foreach ($internalAnnouncements as $ann)
                            <div class="portal-announcement-item" data-dismissible-announcement="{{ $ann->id }}">
                                <div class="portal-announcement-meta">
                                    <span class="badge" style="background: #fef6e9; color: #b45309; font-size: 0.72rem;">{{ __('messages.internal_announcements') }}</span>
                                    <button type="button" data-dismiss-ann="{{ $ann->id }}" title="{{ __('messages.dismiss_announcement') }}" aria-label="{{ __('messages.dismiss_announcement') }}" style="background: transparent; border: none; color: #94a3b8; cursor: pointer; padding: 2px 4px; border-radius: 4px; display: inline-flex; align-items: center; flex-shrink: 0;">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                    </button>
                                </div>
                                <h4 style="font-size: 0.94rem; font-weight: 700; margin: 0 0 0.3rem 0; color: var(--dark); line-height: 1.45;">
                                    {{ $ann->title }}
                                </h4>
                                <p style="font-size: 0.84rem; color: var(--text-main); margin-bottom: 0.45rem; white-space: pre-line; line-height: 1.55;">
                                    {{ $ann->content }}
                                </p>
                                <span style="font-size: 0.74rem; color: var(--text-muted); display: block;">
                                     {{ $ann->author->name ?? 'Admin' }} · {{ $ann->created_at->diffForHumans() }}
                                </span>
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
    <div class="card">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.8rem;">
            <div>
                <h2 class="card-title"> {{ __('messages.weekly_schedule') }} (ច័ន្ទ - អាទិត្យ)</h2>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 0.2rem;">
                    គ្របដណ្ដប់ទាំង ៧ ថ្ងៃក្នុងសប្ដាហ៍ ទាំងថ្នាក់ធម្មតា និងវគ្គបច្ចេកទេសចុងសប្ដាហ៍
                </p>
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
            <!-- Day Filter Pills -->
            <div class="day-pills">
                <button type="button" class="day-pill active" data-day-filter="all">{{ __('messages.all_days') }}</button>
                @foreach ($days as $dayKey)
                    <button type="button" 
                            class="day-pill {{ $dayKey === $today ? 'is-today' : '' }}" 
                            data-day-filter="{{ $dayKey }}">
                        {{ __('messages.' . $dayKey) }}
                        @if($dayKey === $today)
                            ({{ __('messages.today') }})
                        @endif
                    </button>
                @endforeach
            </div>
        </div>

        @if ($schedules->isEmpty())
            <div style="text-align: center; color: var(--text-muted); padding: 3rem 1rem;">
                <div style="font-size: 2.5rem; margin-bottom: 0.5rem;"></div>
                <p style="font-size: 1rem; font-weight: 500;">{{ __('messages.no_schedule_assigned') }}</p>
            </div>
        @else
            @foreach ($days as $dayKey)
                @php
                    $dayItems = $schedulesByDay->get($dayKey, collect());
                @endphp
                <div class="schedule-day-block" data-day-section="{{ $dayKey }}">
                    <div class="schedule-day-header">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span> {{ __('messages.' . $dayKey) }}</span>
                            @if ($dayKey === $today)
                                <span class="badge" style="background: #34a853; color: #ffffff; font-size: 0.75rem;">{{ __('messages.today') }}</span>
                            @endif
                        </div>
                        <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: normal;">
                            {{ $dayItems->count() }} ម៉ោងបង្រៀន
                        </span>
                    </div>

                    @if ($dayItems->isEmpty())
                        <div style="padding: 1.2rem; text-align: center; color: var(--text-muted); font-size: 0.9rem;">
                            គ្មានម៉ោងបង្រៀនសម្រាប់ {{ __('messages.' . $dayKey) }} ឡើយ។
                        </div>
                    @else
                        <div class="schedule-card-list">
                            @foreach ($dayItems as $sch)
                                <div class="schedule-item-card is-teacher">
                                    <div class="schedule-item-timecol">
                                        @if($sch->start_time && $sch->end_time)
                                            <span class="schedule-time-pill">{{ $sch->formatted_time_range }}</span>
                                        @endif
                                        <span class="schedule-shift-pill">{{ __('messages.shift_' . $sch->shift) }}</span>
                                    </div>
                                    <div class="schedule-item-main">
                                        <div class="schedule-item-subject">{{ $sch->subject }}</div>
                                        <div class="schedule-item-sub">
                                            <span><strong>{{ $sch->schoolClass->name_kh ?? $sch->schoolClass->name }}</strong></span>
                                            <span>· {{ $sch->schoolClass->department->name_kh ?? $sch->schoolClass->department->name }}</span>
                                        </div>
                                    </div>
                                    <div class="schedule-item-roomcol">
                                        <span class="schedule-room-pill">{{ $sch->display_room }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        @endif
    </div>
</div>

<!-- TAB 3: ASSIGNED CLASSES & STUDENTS -->
<div id="tab-classes" class="teacher-tab-content hidden" style="display: none;">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title"> {{ __('messages.assigned_classes') }} ({{ $classes->count() }})</h2>
        </div>

        @if ($classes->isEmpty())
            <div style="text-align: center; color: var(--text-muted); padding: 3rem 1rem;">
                <div style="font-size: 2.5rem; margin-bottom: 0.5rem;"></div>
                <p style="font-size: 1rem; font-weight: 500;">{{ __('messages.no_classes_assigned') }}</p>
            </div>
        @else
            <div class="classes-grid">
                @foreach ($classes as $c)
                    <div class="class-box">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.8rem;">
                            <div>
                                <h3 style="font-size: 1.15rem; color: var(--dark); font-weight: 700;">
                                    {{ $c->name_kh ?? $c->name }}
                                </h3>
                                <p style="font-size: 0.85rem; color: var(--text-muted);">
                                    {{ $c->department->name_kh ?? $c->department->name }}
                                </p>
                            </div>
                            <span class="badge" style="background: #e8f0fe; color: var(--primary);">
                                ឆ្នាំទី {{ $c->year }}
                            </span>
                        </div>

                        <div style="margin-bottom: 1rem; font-size: 0.9rem; display: flex; flex-direction: column; gap: 0.3rem;">
                            <div> {{ __('messages.shift') }}: <strong>{{ ucfirst($c->shift) }}</strong></div>
                            <div> {{ __('messages.room') }}: <strong>{{ $c->room ?? 'N/A' }}</strong> ({{ __('messages.floor') }} {{ $c->floor ?? '-' }})</div>
                            @if($c->pivot->subject)
                                <div> {{ __('messages.subject') }}: <strong>{{ $c->pivot->subject }}</strong></div>
                            @endif
                            <div> {{ __('messages.students_count') }}: <strong>{{ $c->students_count }} នាក់</strong></div>
                        </div>

                        <div style="border-top: 1px solid var(--border); padding-top: 0.8rem;">
                            <button type="button" 
                                    class="btn btn-secondary btn-sm" 
                                    style="width: 100%; text-align: center;"
                                    data-announce-class-id="{{ $c->id }}">
                                 {{ __('messages.post_announcement') }}
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<!-- TAB 4: CLASS ANNOUNCEMENTS -->
<div id="tab-announcements" class="teacher-tab-content hidden" style="display: none;">
    @php
        $teacherClassLookup = $classes->keyBy('id');
        $quickShareAnnouncement = session('quick_share_announcement');
    @endphp

    @if (is_array($quickShareAnnouncement) && !empty($quickShareAnnouncement['text']))
        <div id="teacher-quick-share-card" class="card" style="background: #f0f9ff; border: 1px solid #7dd3fc; border-left: 4px solid #0284c7; margin-bottom: 1.25rem; max-width: 100%;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.65rem;">
                <div style="min-width: 0;">
                    <div style="font-size: 0.95rem; font-weight: 700; color: #0c4a6e;">
                        {{ __('messages.quick_share_telegram_title') }}
                        @if (!empty($quickShareAnnouncement['audience']))
                            <span class="badge" style="background: #e0f2fe; color: #0369a1; font-size: 0.75rem; margin-left: 6px;">
                                {{ $quickShareAnnouncement['audience'] }}
                            </span>
                        @endif
                    </div>
                    <p style="font-size: 0.8rem; color: #0369a1; margin: 0.2rem 0 0 0;">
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
            <pre style="margin: 0; padding: 0.7rem 0.85rem; background: #ffffff; border: 1px solid #bae6fd; border-radius: 8px; font-family: inherit; font-size: 0.8rem; color: #334155; max-height: 120px; overflow-y: auto; white-space: pre-wrap; word-break: break-word;">{{ $quickShareAnnouncement['text'] }}</pre>
        </div>
    @endif

    <div class="two-col-grid">
        <!-- Post Announcement Form -->
        <div>
            <div class="card" style="border-top: 4px solid var(--primary);">
                <div class="card-header">
                    <h2 class="card-title"> {{ __('messages.post_announcement') }}</h2>
                </div>

                @if ($classes->isEmpty())
                    <p style="color: var(--text-muted); padding: 1.5rem;">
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
                            <small style="color: var(--text-muted); font-size: 0.8rem;">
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
                            <small style="color: var(--text-muted); font-size: 0.8rem;">
                                 កម្រិតការពារ Rate Limit: អនុញ្ញាតអតិបរមា ១០ ដង/ម៉ោង
                            </small>
                        </div>

                        <div class="form-group" style="background: #f8fafc; padding: 0.85rem; border-radius: 8px; border: 1px solid #e2e8f0; margin-top: 0.5rem;">
                            <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer; margin-bottom: 0.4rem;">
                                <input type="checkbox" name="send_telegram" value="1" checked style="margin-top: 3px;">
                                <div>
                                    <strong style="font-size: 0.88rem; color: #1e293b;">ផ្ញើការជូនដំណឹងបន្ទាន់ទៅកាន់ទូរស័ព្ទដៃតាម Telegram (Phone Alert)</strong>
                                    <p style="font-size: 0.78rem; color: #64748b; margin: 0;">
                                        ប្រព័ន្ធនឹងផ្ញើសេចក្តីជូនដំណឹងនេះទៅកាន់ Telegram Channel/Group ដែលបន្លឺសំឡេងរោទិ៍ Push Notification ផ្ទាល់លើទូរស័ព្ទដៃសិស្សក្នុងថ្នាក់។
                                    </p>
                                </div>
                            </label>
                            <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer;">
                                <input type="checkbox" name="send_browser_alert" value="1" checked style="margin-top: 3px;">
                                <div>
                                    <strong style="font-size: 0.88rem; color: #1e293b;">បញ្ជូនការជូនដំណឹងលើ Browser & Computer (Web Notification Alert)</strong>
                                    <p style="font-size: 0.78rem; color: #64748b; margin: 0;">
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

        <!-- Sent Announcements History -->
        <div>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title"> {{ __('messages.sent_announcements') }}</h2>
                </div>

                @if ($sentAnnouncements->isEmpty())
                    <p style="text-align: center; color: var(--text-muted); padding: 2rem 1rem;">
                        {{ __('messages.no_announcements_sent') }}
                    </p>
                @else
                    <div style="display: flex; flex-direction: column; gap: 0.8rem;">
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
                            <div class="announcement-item" style="border-left-color: var(--primary);">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.5rem;">
                                    <div style="min-width: 0;">
                                        <h4 style="font-size: 0.95rem; font-weight: 600; margin-bottom: 0.25rem; color: var(--dark);">
                                            {{ $ann->title }}
                                        </h4>
                                        @if ($annClassObj)
                                            <span class="badge" style="background: #e8f0fe; color: var(--primary); font-size: 0.72rem; margin-bottom: 0.35rem;">
                                                {{ $annClassLabel }}
                                            </span>
                                        @endif
                                    </div>
                                    <div style="display: inline-flex; flex-wrap: wrap; gap: 0.35rem; align-items: center;">
                                        <button
                                            type="button"
                                            class="btn btn-sm teacher-copy-ann-btn"
                                            style="background: #e2e8f0; color: #1e293b; padding: 0.26rem 0.55rem; font-size: 0.76rem; white-space: nowrap;"
                                            data-share-text="{{ $annShareText }}"
                                        >
                                            {{ __('messages.copy_message') }}
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-sm teacher-telegram-ann-btn"
                                            style="background: #0088cc; color: #ffffff; padding: 0.26rem 0.55rem; font-size: 0.76rem; white-space: nowrap;"
                                            data-share-text="{{ $annShareText }}"
                                        >
                                            Telegram
                                        </button>
                                        <!-- Delete Button -->
                                        <form action="{{ route('teacher.announcements.destroy', $ann) }}" 
                                              method="POST" 
                                              class="delete-announcement-form"
                                              data-confirm="{{ __('messages.confirm_delete') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="btn btn-danger btn-sm" 
                                                    style="display: inline-flex; align-items: center; gap: 4px; padding: 0.26rem 0.55rem; font-size: 0.76rem; white-space: nowrap;" 
                                                    title="{{ __('messages.delete') }}">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                <span>{{ __('messages.delete') }}</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <p style="font-size: 0.85rem; color: var(--text-main); margin-bottom: 0.4rem; white-space: pre-line;">
                                    {{ $ann->content }}
                                </p>
                                <span style="font-size: 0.75rem; color: var(--text-muted); display: block;">
                                     {{ $ann->created_at->diffForHumans() }} · {{ $annTimeStr }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- TAB 5: PROFILE & SECURITY -->
<div id="tab-profile" class="teacher-tab-content hidden" style="display: none;">
    <div class="two-col-grid">
        <!-- Contact & Profile Details -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title"> {{ __('messages.profile') }}</h2>
            </div>
            
            <form action="{{ route('teacher.profile.update') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="form-group">
                    <label class="form-label">{{ __('messages.full_name') }}</label>
                    <input type="text" class="form-control" value="{{ $user->name }}" readonly style="background: #f8f9fa;">
                </div>

                <div class="form-group">
                    <label class="form-label">{{ __('messages.email') }}</label>
                    <input type="email" class="form-control" value="{{ $user->email }}" readonly style="background: #f8f9fa;">
                </div>

                <div class="form-group">
                    <label class="form-label">{{ __('messages.departments') }}</label>
                    <input type="text" class="form-control" value="{{ $user->department->name_kh ?? $user->department->name ?? 'N/A' }}" readonly style="background: #f8f9fa;">
                </div>

                <div class="form-group">
                    <label for="teacher_phone" class="form-label">{{ __('messages.phone') }}</label>
                    <input type="text" 
                           name="phone" 
                           id="teacher_phone" 
                           class="form-control" 
                           value="{{ old('phone', $user->phone) }}" 
                           placeholder="{{ __('messages.phone_placeholder') }}">
                    <small style="color: var(--text-muted); font-size: 0.8rem;">
                        ទម្រង់លេខទូរស័ព្ទត្រឹមត្រូវ (ឧ. 012 345 678)
                    </small>
                </div>

                <button type="submit" class="btn btn-primary">
                     {{ __('messages.save') }}
                </button>
            </form>
        </div>

        <!-- Change Password Card -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title"> {{ __('messages.change_password') }}</h2>
            </div>

            <form action="{{ route('password.change') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="teacher_current_password" class="form-label">{{ __('messages.current_password') }} *</label>
                    <input type="password" 
                           name="current_password" 
                           id="teacher_current_password" 
                           class="form-control" 
                           required>
                </div>

                <div class="form-group">
                    <label for="teacher_new_password" class="form-label">{{ __('messages.new_password') }} *</label>
                    <input type="password" 
                           name="new_password" 
                           id="teacher_new_password" 
                           class="form-control" 
                           required 
                           minlength="8">
                    <small style="color: var(--text-muted); font-size: 0.8rem;">
                        {{ __('messages.password_min') }}
                    </small>
                </div>

                <div class="form-group">
                    <label for="teacher_new_password_confirmation" class="form-label">{{ __('messages.new_password_confirmation') }} *</label>
                    <input type="password" 
                           name="new_password_confirmation" 
                           id="teacher_new_password_confirmation" 
                           class="form-control" 
                           required>
                </div>

                <button type="submit" class="btn btn-warning" style="width: 100%;">
                     {{ __('messages.change_password') }}
                </button>
            </form>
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
