@extends('layouts.app')

@section('title', __('messages.admin_dashboard_title') . ' — ' . config('app.name'))

@section('styles')
<style>
    #admin-tabs-nav {
        scrollbar-width: none;
        -ms-overflow-style: none;
    }
    #admin-tabs-nav::-webkit-scrollbar {
        display: none;
    }
    #admin-tabs-nav .admin-tab-btn {
        white-space: nowrap;
        flex-shrink: 0;
        padding: 0.52rem 0.9rem;
        font-size: 0.88rem;
    }
    .admin-panel .badge {
        white-space: nowrap;
        line-height: 1.35;
    }
    .admin-panel .table th {
        font-size: 0.82rem;
        font-weight: 700;
        color: var(--stic-muted);
        white-space: nowrap;
    }
    .admin-panel .table td {
        vertical-align: middle;
    }
    .admin-panel .table tbody tr:hover {
        background-color: var(--stic-surface-muted);
    }
    .admin-panel .table tbody tr.row-highlight-created {
        background-color: #ecfdf5 !important;
        box-shadow: inset 4px 0 0 #10b981;
    }
    .admin-panel .table tbody tr.row-highlight-updated {
        background-color: #fefce8 !important;
        box-shadow: inset 4px 0 0 #f59e0b;
    }
    .admin-panel .table tbody tr.row-editing-active {
        background-color: #eff6ff !important;
        box-shadow: inset 4px 0 0 #2563eb;
    }
    .badge-just-created {
        background: #d1fae5;
        color: #065f46;
        font-size: 0.7rem;
        padding: 0.12rem 0.45rem;
        font-weight: 700;
        margin-left: 6px;
    }
    .badge-just-updated {
        background: #fef3c7;
        color: #92400e;
        font-size: 0.7rem;
        padding: 0.12rem 0.45rem;
        font-weight: 700;
        margin-left: 6px;
    }
    .row-timestamp-meta {
        display: inline-flex;
        align-items: center;
        font-size: 0.72rem;
        font-weight: 600;
        margin-top: 4px;
        padding: 0.12rem 0.5rem;
        border-radius: 999px;
        line-height: 1.35;
        white-space: nowrap;
    }
    .row-timestamp-meta.is-created {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .row-timestamp-meta.is-edited {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid rgba(245, 158, 11, 0.45);
    }
    .edit-target-pill {
        display: inline-block;
        background: #fef3c7;
        color: #92400e;
        font-size: 0.78rem;
        font-weight: 600;
        padding: 0.16rem 0.6rem;
        border-radius: 999px;
        margin-left: 0.4rem;
    }
    .teacher-avail-panel {
        margin-top: 1rem;
        padding: 1rem;
        border-radius: 10px;
        border: 1px solid var(--stic-border);
        background: var(--stic-surface-muted);
        min-width: 0;
        max-width: 100%;
    }
    .teacher-avail-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 0.65rem;
    }
    .teacher-avail-filters {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.4rem;
        margin-bottom: 0.75rem;
    }
    .teacher-avail-filter-btn {
        border: 1px solid var(--stic-border);
        background: var(--stic-surface);
        color: var(--stic-muted);
        border-radius: 999px;
        padding: 0.24rem 0.68rem;
        font-size: 0.76rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .teacher-avail-filter-btn.is-active {
        background: var(--stic-primary);
        border-color: var(--stic-primary);
        color: #ffffff;
    }
    .teacher-avail-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(min(210px, 100%), 1fr));
        gap: 0.55rem;
        max-height: 240px;
        overflow-y: auto;
        padding-right: 2px;
    }
    .teacher-chip {
        text-align: left;
        border: 1px solid var(--stic-border);
        border-radius: 8px;
        padding: 0.55rem 0.7rem;
        background: var(--stic-surface);
        color: var(--stic-text);
        cursor: pointer;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        min-width: 0;
        width: 100%;
    }
    .teacher-chip:hover {
        border-color: var(--stic-primary-light);
        box-shadow: 0 2px 6px rgba(26, 115, 232, 0.08);
    }
    .teacher-chip--new {
        border-left: 4px solid #10b981;
    }
    .teacher-chip--available {
        border-left: 4px solid #1a73e8;
    }
    .teacher-chip--busy {
        border-left: 4px solid #ef4444;
        background: #fef2f2;
        opacity: 0.92;
    }
    .teacher-chip.is-selected {
        outline: 2px solid var(--stic-primary);
        background: #eff6ff;
    }
    .teacher-schedule-preview {
        margin-top: 0.75rem;
        padding-top: 0.7rem;
        border-top: 1px dashed var(--stic-border);
        font-size: 0.8rem;
    }
    .teacher-slot-pill {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.3rem;
        background: var(--stic-surface);
        border: 1px solid var(--stic-border);
        border-radius: 6px;
        padding: 0.25rem 0.55rem;
        font-size: 0.76rem;
        color: var(--stic-text);
    }
    .teacher-slot-pill.is-conflict {
        border-color: #fca5a5;
        background: #fef2f2;
        color: #991b1b;
    }
    html[data-theme="dark"] .admin-panel .table tbody tr.row-highlight-created {
        background-color: rgba(16, 185, 129, 0.16) !important;
    }
    html[data-theme="dark"] .admin-panel .table tbody tr.row-highlight-updated {
        background-color: rgba(245, 158, 11, 0.15) !important;
    }
    html[data-theme="dark"] .admin-panel .table tbody tr.row-editing-active {
        background-color: rgba(59, 130, 246, 0.16) !important;
    }
    html[data-theme="dark"] .badge-just-created {
        background: rgba(16, 185, 129, 0.2);
        color: #6ee7b7;
    }
    html[data-theme="dark"] .badge-just-updated {
        background: rgba(245, 158, 11, 0.2);
        color: #fcd34d;
    }
    html[data-theme="dark"] .row-timestamp-meta.is-created {
        background: rgba(16, 185, 129, 0.16);
        color: #6ee7b7;
        border-color: rgba(16, 185, 129, 0.35);
    }
    html[data-theme="dark"] .row-timestamp-meta.is-edited {
        background: rgba(245, 158, 11, 0.16);
        color: #fcd34d;
        border-color: rgba(245, 158, 11, 0.35);
    }
    html[data-theme="dark"] .edit-target-pill {
        background: rgba(245, 158, 11, 0.2);
        color: #fcd34d;
    }
    html[data-theme="dark"] .teacher-chip--busy {
        background: rgba(239, 68, 68, 0.14);
    }
    html[data-theme="dark"] .teacher-chip.is-selected {
        background: rgba(59, 130, 246, 0.18);
    }
    html[data-theme="dark"] .teacher-slot-pill.is-conflict {
        border-color: rgba(248, 113, 113, 0.45);
        background: rgba(239, 68, 68, 0.18);
        color: #fca5a5;
    }
</style>
@endsection

@section('content')
@php
    $classesByDept = $classes->groupBy('department_id');
    $deptLookup = $departments->keyBy('id');
    $classLookup = $classes->keyBy('id');
    $quickShareAnnouncement = session('quick_share_announcement');
    $highlightedRecord = session('highlighted_record');
    $recordRowMeta = function ($model, string $type) use ($highlightedRecord): array {
        $isHighlighted = is_array($highlightedRecord)
            && ($highlightedRecord['type'] ?? null) === $type
            && (int) ($highlightedRecord['id'] ?? 0) === (int) $model->id;
        $hlAction = $highlightedRecord['action'] ?? null;
        $rowClass = $isHighlighted
            ? ($hlAction === 'created' ? 'row-highlight-created' : 'row-highlight-updated')
            : '';
        $isEdited = $model->created_at
            && $model->updated_at
            && $model->updated_at->gt($model->created_at->copy()->addSeconds(2));
        $timeLabel = $isEdited ? __('messages.updated_at_short') : __('messages.created_at_short');
        $timeFormatted = ($isEdited ? $model->updated_at : ($model->created_at ?? $model->updated_at))
            ?->timezone('Asia/Phnom_Penh')
            ->format('d/m/Y g:i A');

        return compact('isHighlighted', 'hlAction', 'rowClass', 'isEdited', 'timeLabel', 'timeFormatted');
    };
@endphp
<div style="margin-bottom: 2rem;">
    <!-- Page Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
        <div>
            <h1 style="font-size: 1.35rem; font-weight: 700; color: var(--stic-text); display: flex; align-items: center; gap: 8px;">
                {{ __('messages.admin_dashboard_title') }}
            </h1>
            <p style="color: var(--stic-muted); font-size: 0.86rem; margin-top: 0.15rem;">
                {{ __('messages.institute_name') }}
            </p>
        </div>
        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            @if ($activeTerm)
                <span class="badge adm-badge-blue" style=" font-size: 0.78rem; padding: 0.32rem 0.75rem; font-weight: 600;">
                    {{ __('messages.active_academic_term') }}: {{ $activeTerm->display_name }}
                </span>
            @endif
            <span class="badge badge-admin" style="font-size: 0.8rem; padding: 0.32rem 0.8rem; font-weight: 600;">
                {{ __('messages.role_admin') }}
            </span>
        </div>
    </div>

    <!-- TABS SUB-NAVIGATION -->
    <div id="admin-tabs-nav" data-active-tab="{{ session('active_tab', '') }}" style="display: flex; gap: 0.4rem; border-bottom: 2px solid var(--stic-border); margin-bottom: 1.25rem; overflow-x: auto; padding-bottom: 0.35rem;" role="tablist" aria-label="Admin Navigation Tabs">
        <button type="button" class="admin-tab-btn tab-btn tab-active" data-tab="overview" role="tab" aria-selected="true">
            {{ __('messages.dashboard') }}
        </button>
        <button type="button" class="admin-tab-btn tab-btn tab-inactive" data-tab="approvals" role="tab" aria-selected="false">
            {{ __('messages.pending_approvals') }}
            @if ($pendingTeachers->count() > 0)
                <span class="badge badge-danger" style="margin-left: 5px; font-size: 0.72rem; padding: 0.15rem 0.45rem;">{{ $pendingTeachers->count() }}</span>
            @endif
        </button>
        <button type="button" class="admin-tab-btn tab-btn tab-inactive" data-tab="departments" role="tab" aria-selected="false">
            {{ __('messages.departments') }}
        </button>
        <button type="button" class="admin-tab-btn tab-btn tab-inactive" data-tab="classes" role="tab" aria-selected="false">
            {{ __('messages.classes') }}
        </button>
        <button type="button" class="admin-tab-btn tab-btn tab-inactive" data-tab="teachers" role="tab" aria-selected="false">
            {{ __('messages.teachers') }}
        </button>
        <button type="button" class="admin-tab-btn tab-btn tab-inactive" data-tab="students" role="tab" aria-selected="false">
            {{ __('messages.students') }}
        </button>
        <button type="button" class="admin-tab-btn tab-btn tab-inactive" data-tab="schedules" role="tab" aria-selected="false">
            {{ __('messages.schedules') }}
        </button>
        <button type="button" class="admin-tab-btn tab-btn tab-inactive" data-tab="rooms" role="tab" aria-selected="false">
            {{ __('messages.rooms') }}
        </button>
        <button type="button" class="admin-tab-btn tab-btn tab-inactive" data-tab="announcements" role="tab" aria-selected="false">
            {{ __('messages.announcements') }}
        </button>
        <button type="button" class="admin-tab-btn tab-btn tab-inactive" data-tab="audit-logs" role="tab" aria-selected="false">
            {{ __('messages.audit_logs') }}
        </button>
    </div>

    <!-- ========================================== -->
    <!-- TAB 1: EXECUTIVE OVERVIEW (ទិដ្ឋភាពទូទៅ)    -->
    <!-- ========================================== -->
    <div id="panel-overview" class="admin-panel">
        <!-- 1. System Statistics Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.75rem; margin-bottom: 1.5rem;">
            <!-- Departments Card -->
            <div class="card" style="padding: 0.9rem 1.05rem; border-left: 3.5px solid #1a73e8; background: var(--stic-surface); margin-bottom: 0;">
                <div style="color: var(--stic-muted); font-size: 0.78rem; font-weight: 600;">{{ __('messages.total_departments') }}</div>
                <div style="font-size: 1.5rem; font-weight: 700; color: var(--stic-text); margin-top: 0.2rem;">{{ $stats['total_departments'] }}</div>
            </div>

            <!-- Classes Card -->
            <div class="card" style="padding: 0.9rem 1.05rem; border-left: 3.5px solid #34a853; background: var(--stic-surface); margin-bottom: 0;">
                <div style="color: var(--stic-muted); font-size: 0.78rem; font-weight: 600;">{{ __('messages.total_classes') }}</div>
                <div style="font-size: 1.5rem; font-weight: 700; color: var(--stic-text); margin-top: 0.2rem;">{{ $stats['total_classes'] }}</div>
            </div>

            <!-- Active Teachers Card -->
            <div class="card" style="padding: 0.9rem 1.05rem; border-left: 3.5px solid #fbbc04; background: var(--stic-surface); margin-bottom: 0;">
                <div style="color: var(--stic-muted); font-size: 0.78rem; font-weight: 600;">{{ __('messages.total_teachers') }}</div>
                <div style="font-size: 1.5rem; font-weight: 700; color: var(--stic-text); margin-top: 0.2rem;">{{ $stats['total_teachers'] }}</div>
            </div>

            <!-- Pending Approvals Card (Alert) -->
            <div class="card adm-kpi-pending {{ $stats['pending_teachers'] > 0 ? 'has-pending' : '' }}" style="padding: 0.9rem 1.05rem; border-left: 3.5px solid {{ $stats['pending_teachers'] > 0 ? '#ea4335' : '#bdc1c6' }}; margin-bottom: 0;">
                <div style="color: {{ $stats['pending_teachers'] > 0 ? '#ea4335' : 'var(--stic-muted)' }}; font-size: 0.78rem; font-weight: 600;">
                    {{ __('messages.pending_approvals') }}
                </div>
                <div style="font-size: 1.5rem; font-weight: 700; color: {{ $stats['pending_teachers'] > 0 ? '#ea4335' : 'var(--stic-text)' }}; margin-top: 0.2rem;">
                    {{ $stats['pending_teachers'] }}
                </div>
            </div>

            <!-- Students Card -->
            <div class="card" style="padding: 0.9rem 1.05rem; border-left: 3.5px solid #8b5cf6; background: var(--stic-surface); margin-bottom: 0;">
                <div style="color: var(--stic-muted); font-size: 0.78rem; font-weight: 600;">{{ __('messages.total_students') }}</div>
                <div style="font-size: 1.5rem; font-weight: 700; color: var(--stic-text); margin-top: 0.2rem;">{{ $stats['total_students'] }}</div>
            </div>

            <!-- Rooms Card -->
            <div class="card" style="padding: 0.9rem 1.05rem; border-left: 3.5px solid #06b6d4; background: var(--stic-surface); margin-bottom: 0;">
                <div style="color: var(--stic-muted); font-size: 0.78rem; font-weight: 600;">{{ __('messages.rooms') }}</div>
                <div style="font-size: 1.5rem; font-weight: 700; color: var(--stic-text); margin-top: 0.2rem;">{{ $stats['total_rooms'] }}</div>
            </div>

            <!-- Schedules Card -->
            <div class="card" style="padding: 0.9rem 1.05rem; border-left: 3.5px solid #f97316; background: var(--stic-surface); margin-bottom: 0;">
                <div style="color: var(--stic-muted); font-size: 0.78rem; font-weight: 600;">{{ __('messages.active_schedules') }}</div>
                <div style="font-size: 1.5rem; font-weight: 700; color: var(--stic-text); margin-top: 0.2rem;">{{ $stats['total_schedules'] }}</div>
            </div>

            <!-- Audit Logs Card -->
            <div class="card" style="padding: 0.9rem 1.05rem; border-left: 3.5px solid #0284c7; background: var(--stic-surface); margin-bottom: 0;">
                <div style="color: var(--stic-muted); font-size: 0.78rem; font-weight: 600;">{{ __('messages.audit_logs') }}</div>
                <div style="font-size: 1.5rem; font-weight: 700; color: var(--stic-text); margin-top: 0.2rem;">{{ $stats['total_logs'] }}</div>
            </div>
        </div>

        <!-- 2. Urgent Attention: Pending Teacher Approvals Alert (if any) -->
        @if ($pendingTeachers->isNotEmpty())
            <div class="card" style="background: var(--stic-surface); padding: 1.25rem; border-radius: 10px; margin-bottom: 1.5rem; border-top: 3.5px solid #ea4335;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; flex-wrap: wrap; gap: 0.5rem;">
                    <div>
                        <h2 style="font-size: 1.15rem; font-weight: 700; color: #b91c1c; display: flex; align-items: center; gap: 8px;">
                            <span>សំណើចុះឈ្មោះគ្រូបង្រៀនកំពុងរង់ចាំការអនុម័ត</span>
                            <span class="badge badge-danger" style="font-size: 0.72rem; padding: 0.15rem 0.5rem;">{{ $pendingTeachers->count() }}</span>
                        </h2>
                        <p style="font-size: 0.82rem; color: var(--stic-muted); margin-top: 0.15rem;">
                            ទាមទារការត្រួតពិនិត្យ និងអនុម័តដោយផ្ទាល់ពីអ្នកគ្រប់គ្រង មុនពេលគ្រូបង្រៀនអាចចូលប្រើប្រព័ន្ធ
                        </p>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary quick-jump-btn" data-jump-tab="approvals" style="font-size: 0.8rem; padding: 0.32rem 0.75rem;">
                        ពិនិត្យសំណើទាំងអស់ &rarr;
                    </button>
                </div>
                <div style="overflow-x: auto; width: 100%;">
                    <table class="table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr class="adm-urgent-thead" style="text-align: left;">
                                <th style="padding: 0.65rem;">{{ __('messages.full_name') }}</th>
                                <th style="padding: 0.65rem;">{{ __('messages.email') }}</th>
                                <th style="padding: 0.65rem;">{{ __('messages.phone') }}</th>
                                <th style="padding: 0.65rem;">{{ __('messages.departments') }}</th>
                                <th style="padding: 0.65rem;">កាលបរិច្ឆេទ</th>
                                <th style="padding: 0.65rem; text-align: right;">{{ __('messages.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pendingTeachers->take(5) as $pt)
                                <tr style="border-bottom: 1px solid var(--stic-border);">
                                    <td style="padding: 0.65rem; font-weight: 600;">{{ $pt->name }}</td>
                                    <td style="padding: 0.65rem;">{{ $pt->email }}</td>
                                    <td style="padding: 0.65rem;">{{ $pt->phone ?? '-' }}</td>
                                    <td style="padding: 0.65rem;">
                                        <span class="badge adm-badge-blue" style="">
                                            {{ $pt->department ? ($pt->department->name_kh ?? $pt->department->name) : '-' }}
                                        </span>
                                    </td>
                                    <td style="padding: 0.65rem; font-size: 0.85rem; color: var(--stic-muted);">
                                        {{ $pt->created_at->timezone('Asia/Phnom_Penh')->format('d/m/Y g:i A') }}
                                    </td>
                                    <td style="padding: 0.65rem; text-align: right;">
                                        <div style="display: inline-flex; gap: 6px;">
                                            <form action="{{ route('admin.teachers.approve', $pt) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm" style="background: #34a853; color: #ffffff; padding: 0.3rem 0.75rem; font-size: 0.82rem; border-radius: 6px;">
                                                    {{ __('messages.approve') }}
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.teachers.reject', $pt) }}" method="POST" onsubmit="return confirm('តើអ្នកប្រាកដជាចង់បដិសេធគ្រូបង្រៀនរូបនេះមែនទេ?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm" style="background: #ea4335; color: #ffffff; padding: 0.3rem 0.75rem; font-size: 0.82rem; border-radius: 6px;">
                                                    {{ __('messages.reject') }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- 3. Quick Data Navigation Hub -->
        <div style="margin-bottom: 2rem;">
            <div style="margin-bottom: 1rem;">
                <h2 style="font-size: 1.25rem; font-weight: 700; color: var(--stic-text);">
                    ទិន្នន័យគ្រប់គ្រងស្ថាប័ន (Institutional Management Data)
                </h2>
                <p style="font-size: 0.88rem; color: var(--stic-muted); margin-top: 0.2rem;">
                    ចុចលើផ្នែកនីមួយៗដើម្បីពិនិត្យ ស្វែងរក និងគ្រប់គ្រងទិន្នន័យលម្អិត
                </p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
                <!-- Departments Shortcut Card -->
                <div class="card" style="background: var(--stic-surface); padding: 1.25rem; border-radius: 10px; border: 1px solid var(--stic-border); display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <span style="font-weight: 700; color: var(--stic-text); font-size: 1rem;">{{ __('messages.departments') }}</span>
                            <span class="badge adm-badge-blue" style="">{{ $stats['total_departments'] }} សរុប</span>
                        </div>
                        <p style="font-size: 0.85rem; color: var(--stic-muted); margin-bottom: 1rem;">
                            ដេប៉ាតឺម៉ង់បណ្តុះបណ្តាល និងជំនាញបច្ចេកទេសទាំងអស់ក្នុងវិទ្យាស្ថាន
                        </p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline quick-jump-btn adm-jump-blue" data-jump-tab="departments" style="width: 100%;">
                        ពិនិត្យបញ្ជីដេប៉ាតឺម៉ង់ &rarr;
                    </button>
                </div>

                <!-- Classes Shortcut Card -->
                <div class="card" style="background: var(--stic-surface); padding: 1.25rem; border-radius: 10px; border: 1px solid var(--stic-border); display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <span style="font-weight: 700; color: var(--stic-text); font-size: 1rem;">{{ __('messages.classes') }}</span>
                            <span class="badge adm-badge-green" style="">{{ $stats['total_classes'] }} ថ្នាក់</span>
                        </div>
                        <p style="font-size: 0.85rem; color: var(--stic-muted); margin-bottom: 1rem;">
                            ថ្នាក់រៀនតាមវេនព្រឹក រសៀល យប់ និងកម្រិតឆ្នាំសិក្សានីមួយៗ
                        </p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline quick-jump-btn adm-jump-green" data-jump-tab="classes" style="width: 100%;">
                        ពិនិត្យបញ្ជីថ្នាក់រៀន &rarr;
                    </button>
                </div>

                <!-- Schedules Shortcut Card -->
                <div class="card" style="background: var(--stic-surface); padding: 1.25rem; border-radius: 10px; border: 1px solid var(--stic-border); display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <span style="font-weight: 700; color: var(--stic-text); font-size: 1rem;">{{ __('messages.schedules') }}</span>
                            <span class="badge adm-badge-amber" style="">{{ $stats['total_schedules'] }} ម៉ោង</span>
                        </div>
                        <p style="font-size: 0.85rem; color: var(--stic-muted); margin-bottom: 1rem;">
                            កាលវិភាគបង្រៀន ៧ ថ្ងៃក្នុងមួយសប្តាហ៍ ជាមួយម៉ាស៊ីនការពារការជាន់ម៉ោង
                        </p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline quick-jump-btn adm-jump-amber" data-jump-tab="schedules" style="width: 100%;">
                        ពិនិត្យកាលវិភាគ &rarr;
                    </button>
                </div>

                <!-- Rooms Shortcut Card -->
                <div class="card" style="background: var(--stic-surface); padding: 1.25rem; border-radius: 10px; border: 1px solid var(--stic-border); display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <span style="font-weight: 700; color: var(--stic-text); font-size: 1rem;">{{ __('messages.rooms') }}</span>
                            <span class="badge adm-badge-cyan" style="">{{ $stats['total_rooms'] }} បន្ទប់</span>
                        </div>
                        <p style="font-size: 0.85rem; color: var(--stic-muted); margin-bottom: 1rem;">
                            បន្ទប់ទ្រឹស្តី បន្ទប់ពិសោធន៍កុំព្យូទ័រ និងរោងជាងបច្ចេកទេស
                        </p>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline quick-jump-btn adm-jump-cyan" data-jump-tab="rooms" style="width: 100%;">
                        ពិនិត្យបន្ទប់រៀន &rarr;
                    </button>
                </div>
            </div>
        </div>

        <!-- 4. Two-Column Activity & Announcements Snapshot -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1.5rem;">
            <!-- Left: Recent System Audit Activities -->
            <div class="card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px; border: 1px solid var(--stic-border);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                        កំណត់ត្រាសកម្មភាពថ្មីៗ (Recent Audit Logs)
                    </h3>
                    <button type="button" class="btn btn-sm btn-outline quick-jump-btn" data-jump-tab="audit-logs">
                        មើលទាំងអស់ &rarr;
                    </button>
                </div>
                <div style="overflow-x: auto;">
                    <table class="table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                        <thead>
                            <tr style="background: var(--stic-surface-muted); border-bottom: 2px solid var(--stic-border); text-align: left;">
                                <th style="padding: 0.6rem;">កាលបរិច្ឆេទ</th>
                                <th style="padding: 0.6rem;">សកម្មភាព (Event)</th>
                                <th style="padding: 0.6rem;">អ្នកធ្វើ (Actor)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($auditLogs->take(6) as $log)
                                <tr style="border-bottom: 1px solid var(--stic-border);">
                                    <td style="padding: 0.6rem; color: var(--stic-muted); white-space: nowrap;">
                                        {{ $log->created_at->timezone('Asia/Phnom_Penh')->format('d/m H:i') }}
                                    </td>
                                    <td style="padding: 0.6rem;">
                                        <span class="badge" style="background: var(--stic-surface-muted); color: var(--stic-text); font-family: monospace; font-size: 0.78rem;">
                                            {{ $log->action }}
                                        </span>
                                    </td>
                                    <td style="padding: 0.6rem; font-weight: 600;">
                                        {{ $log->user ? $log->user->name : 'System' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" style="padding: 1.5rem; text-align: center; color: #94a3b8;">
                                        {{ __('messages.empty_data') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right: Institutional Announcements Snapshot -->
            <div class="card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px; border: 1px solid var(--stic-border);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                        {{ __('messages.official_announcements') }}
                    </h3>
                    <span class="badge adm-badge-blue" style="">
                        {{ $announcements->count() }} ចុងក្រោយ
                    </span>
                </div>
                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    @forelse ($announcements->take(4) as $ann)
                        <div style="padding: 0.85rem; border-radius: 8px; background: var(--stic-surface-muted); border: 1px solid var(--stic-border);">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.25rem;">
                                <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                                    {{ $ann->title }}
                                </h4>
                                <span class="badge adm-badge-blue" style=" font-size: 0.72rem; white-space: nowrap;">
                                    {{ ucfirst($ann->target_audience) }}
                                </span>
                            </div>
                            <p style="font-size: 0.82rem; color: var(--stic-muted); margin-bottom: 0.4rem; line-height: 1.4;">
                                {{ Str::limit($ann->content, 90) }}
                            </p>
                            <div style="font-size: 0.75rem; color: #94a3b8; display: flex; justify-content: space-between;">
                                <span>{{ $ann->author ? $ann->author->name : 'Admin' }}</span>
                                <span>{{ $ann->created_at->timezone('Asia/Phnom_Penh')->format('d/m/Y') }}</span>
                            </div>
                        </div>
                    @empty
                        <div style="padding: 2rem; text-align: center; color: #94a3b8;">
                            {{ __('messages.no_public_announcements') }}
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 2: PENDING TEACHER APPROVALS           -->
    <!-- ========================================== -->
    <div id="panel-approvals" class="admin-panel hidden">
        <div class="card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
                <div>
                    <h2 style="font-size: 1.25rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                        {{ __('messages.pending_approvals') }} ({{ $pendingTeachers->count() }})
                    </h2>
                    <p style="font-size: 0.85rem; color: var(--stic-muted); margin-top: 0.2rem;">
                        រាល់ការអនុម័ត ឬបដិសេធ ត្រូវបានដំណើរការដោយសុវត្ថិភាព Database Transaction និង Pessimistic Row Locking
                    </p>
                </div>
            </div>

            @if ($pendingTeachers->isEmpty())
                <div style="text-align: center; padding: 3rem 1rem; color: var(--stic-muted);">
                    <p style="font-weight: 600; font-size: 1.05rem;">គ្មានសំណើសុំចុះឈ្មោះគ្រូដែលកំពុងរង់ចាំឡើយ!</p>
                    <p style="font-size: 0.88rem; margin-top: 0.25rem;">គណនីគ្រូទាំងអស់ត្រូវបានអនុម័តរួចរាល់។</p>
                </div>
            @else
                <div style="overflow-x: auto; width: 100%;">
                    <table class="table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: var(--stic-surface-muted); border-bottom: 2px solid var(--stic-border); text-align: left;">
                                <th style="padding: 0.75rem;">{{ __('messages.full_name') }}</th>
                                <th style="padding: 0.75rem;">{{ __('messages.email') }}</th>
                                <th style="padding: 0.75rem;">{{ __('messages.phone') }}</th>
                                <th style="padding: 0.75rem;">{{ __('messages.departments') }}</th>
                                <th style="padding: 0.75rem;">កាលបរិច្ឆេទចុះឈ្មោះ</th>
                                <th style="padding: 0.75rem; text-align: right;">{{ __('messages.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pendingTeachers as $pt)
                                <tr style="border-bottom: 1px solid var(--stic-border);">
                                    <td style="padding: 0.75rem; font-weight: 600;">{{ $pt->name }}</td>
                                    <td style="padding: 0.75rem;">{{ $pt->email }}</td>
                                    <td style="padding: 0.75rem;">{{ $pt->phone ?? '-' }}</td>
                                    <td style="padding: 0.75rem;">
                                        <span class="badge adm-badge-blue" style="">
                                            {{ $pt->department ? ($pt->department->name_kh ?? $pt->department->name) : '-' }}
                                        </span>
                                    </td>
                                    <td style="padding: 0.75rem; font-size: 0.85rem; color: var(--stic-muted);">
                                        {{ $pt->created_at->timezone('Asia/Phnom_Penh')->format('d/m/Y g:i A') }}
                                    </td>
                                    <td style="padding: 0.75rem; text-align: right;">
                                        <div style="display: inline-flex; gap: 8px;">
                                            <form action="{{ route('admin.teachers.approve', $pt) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm" style="background: #34a853; color: #ffffff; padding: 0.35rem 0.8rem; font-size: 0.85rem; border-radius: 6px;">
                                                    {{ __('messages.approve') }}
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.teachers.reject', $pt) }}" method="POST" onsubmit="return confirm('តើអ្នកប្រាកដជាចង់បដិសេធគ្រូបង្រៀនរូបនេះមែនទេ?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm" style="background: #ea4335; color: #ffffff; padding: 0.35rem 0.8rem; font-size: 0.85rem; border-radius: 6px;">
                                                    {{ __('messages.reject') }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 3: DEPARTMENTS MANAGEMENT              -->
    <!-- ========================================== -->
    <div id="panel-departments" class="admin-panel hidden">
        <!-- Section Header with Title & Add New Button -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2 style="font-size: 1.3rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                    {{ __('messages.departments') }} ({{ $departments->count() }})
                </h2>
                <p style="font-size: 0.88rem; color: var(--stic-muted); margin-top: 0.2rem;">
                    បញ្ជីដេប៉ាតឺម៉ង់បណ្តុះបណ្តាលផ្លូវការរបស់វិទ្យាស្ថាន STIC
                </p>
            </div>
            <button type="button" class="btn btn-primary toggle-create-btn" data-target="create-dept-card" style="display: inline-flex; align-items: center; gap: 6px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>{{ __('messages.create') }} {{ __('messages.departments') }}</span>
            </button>
        </div>

        <!-- Collapsible Create Department Form (Hidden by default unless validation error) -->
        <div id="create-dept-card" class="card collapsible-form-card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px; margin-bottom: 1.5rem; border: 1px solid var(--stic-border); box-shadow: 0 4px 12px rgba(48, 58, 152, 0.06); {{ $errors->hasAny(['code', 'name', 'name_kh']) ? 'display: block;' : 'display: none;' }}">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--stic-border);">
                <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                    {{ __('messages.create') }} {{ __('messages.departments') }}
                </h3>
            </div>
            <form action="{{ route('admin.departments.store') }}" method="POST">
                @csrf
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label for="dept-code" class="form-label">{{ __('messages.dept_code') }} (e.g. IT, CE) *</label>
                        <input type="text" id="dept-code" name="code" class="form-control" required maxlength="10" placeholder="IT" value="{{ old('code') }}">
                    </div>
                    <div class="form-group">
                        <label for="dept-name" class="form-label">{{ __('messages.dept_name') }} (English) *</label>
                        <input type="text" id="dept-name" name="name" class="form-control" required placeholder="Information Technology" value="{{ old('name') }}">
                    </div>
                    <div class="form-group">
                        <label for="dept-name-kh" class="form-label">{{ __('messages.dept_name_kh') }}</label>
                        <input type="text" id="dept-name-kh" name="name_kh" class="form-control" placeholder="បច្ចេកវិទ្យាព័ត៌មាន" value="{{ old('name_kh') }}">
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
                    <button type="button" class="btn btn-secondary close-create-btn" data-target="create-dept-card">
                        {{ __('messages.cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary">
                        {{ __('messages.save') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Collapsible Edit Department Form -->
        <div id="edit-dept-card" class="card collapsible-form-card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px; margin-bottom: 1.5rem; border: 1px solid rgba(245, 158, 11, 0.45); box-shadow: 0 4px 12px rgba(217, 119, 6, 0.08); display: none;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--stic-border);">
                <h3 style="font-size: 1.1rem; font-weight: 700; color: #b45309; margin: 0;">
                    {{ __('messages.edit_department') }}
                    <span id="edit-dept-target-label" class="edit-target-pill" style="display: none;"></span>
                </h3>
            </div>
            <form id="edit-dept-form" action="#" method="POST">
                @csrf
                @method('PUT')
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label for="edit_dept_code" class="form-label">{{ __('messages.dept_code') }} *</label>
                        <input type="text" id="edit_dept_code" name="code" class="form-control" required maxlength="10">
                    </div>
                    <div class="form-group">
                        <label for="edit_dept_name" class="form-label">{{ __('messages.dept_name') }} (English) *</label>
                        <input type="text" id="edit_dept_name" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_dept_name_kh" class="form-label">{{ __('messages.dept_name_kh') }}</label>
                        <input type="text" id="edit_dept_name_kh" name="name_kh" class="form-control">
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
                    <button type="button" class="btn btn-secondary" id="cancel-edit-dept-btn">
                        {{ __('messages.cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary">
                        {{ __('messages.update') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Departments Table (Full-Width 100%) -->
        <div class="card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px;">
            <div style="overflow-x: auto; width: 100%;">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--stic-surface-muted); border-bottom: 2px solid var(--stic-border); text-align: left;">
                            <th style="padding: 0.75rem;">{{ __('messages.dept_code') }}</th>
                            <th style="padding: 0.75rem;">{{ __('messages.departments') }}</th>
                            <th style="padding: 0.75rem;">ថ្នាក់រៀនសរុប</th>
                            <th style="padding: 0.75rem;">សិស្ស និងគ្រូបង្រៀន</th>
                            <th style="padding: 0.75rem; text-align: right;">{{ __('messages.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($departments as $dept)
                            @php $deptMeta = $recordRowMeta($dept, 'department'); @endphp
                            <tr id="row-department-{{ $dept->id }}" class="{{ $deptMeta['rowClass'] }}" @if($deptMeta['isHighlighted']) data-highlighted-row="1" @endif style="border-bottom: 1px solid var(--stic-border);">
                                <td style="padding: 0.75rem; font-weight: 700; color: var(--stic-primary-light);">{{ $dept->code }}</td>
                                <td style="padding: 0.75rem;">
                                    <div style="font-weight: 600;">
                                        {{ $dept->name_kh ?? $dept->name }}
                                        @if ($deptMeta['isHighlighted'])
                                            <span class="badge {{ $deptMeta['hlAction'] === 'created' ? 'badge-just-created' : 'badge-just-updated' }}">
                                                {{ $deptMeta['hlAction'] === 'created' ? __('messages.just_created') : __('messages.just_updated') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.8rem; color: var(--stic-muted);">{{ $dept->name }}</div>
                                    @if ($deptMeta['timeFormatted'])
                                        <div class="row-timestamp-meta {{ $deptMeta['isEdited'] ? 'is-edited' : 'is-created' }}">
                                            {{ $deptMeta['timeLabel'] }}: {{ $deptMeta['timeFormatted'] }}
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 0.75rem;">
                                    <span class="badge" style="background: var(--stic-surface-muted); color: var(--stic-text);">
                                        {{ $dept->classes_count }} ថ្នាក់
                                    </span>
                                </td>
                                <td style="padding: 0.75rem;">
                                    <span class="badge adm-badge-blue" style="">
                                        {{ $dept->users_count }} នាក់
                                    </span>
                                </td>
                                <td style="padding: 0.75rem; text-align: right; white-space: nowrap;">
                                    <button
                                        type="button"
                                        class="btn btn-sm edit-dept-btn"
                                        style="background: #f59e0b; color: #ffffff; border-radius: 4px; padding: 0.3rem 0.65rem; font-size: 0.82rem; margin-right: 4px;"
                                        data-action="{{ route('admin.departments.update', $dept) }}"
                                        data-code="{{ $dept->code }}"
                                        data-name="{{ $dept->name }}"
                                        data-name-kh="{{ $dept->name_kh ?? '' }}"
                                    >
                                        {{ __('messages.edit') }}
                                    </button>
                                    <form action="{{ route('admin.departments.destroy', $dept) }}" method="POST" onsubmit="return confirm('{{ __('messages.confirm_delete') }}');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm" style="background: #ea4335; color: #ffffff; border-radius: 4px; padding: 0.3rem 0.7rem; font-size: 0.82rem;">
                                            {{ __('messages.delete') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 2.5rem; text-align: center; color: #94a3b8;">
                                    {{ __('messages.empty_data') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 4: CLASSES MANAGEMENT                  -->
    <!-- ========================================== -->
    <div id="panel-classes" class="admin-panel hidden">
        <!-- Section Header with Title & Add New Button -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2 style="font-size: 1.3rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                    {{ __('messages.classes') }} ({{ $classes->count() }})
                </h2>
                <p style="font-size: 0.88rem; color: var(--stic-muted); margin-top: 0.2rem;">
                    បញ្ជីថ្នាក់រៀនតាមវេន និងឆ្នាំសិក្សានីមួយៗក្នុងដេប៉ាតឺម៉ង់
                </p>
            </div>
            <button type="button" class="btn btn-primary toggle-create-btn" data-target="create-class-card" style="display: inline-flex; align-items: center; gap: 6px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>{{ __('messages.create') }} {{ __('messages.classes') }}</span>
            </button>
        </div>

        <!-- Collapsible Create Class Form -->
        <div id="create-class-card" class="card collapsible-form-card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px; margin-bottom: 1.5rem; border: 1px solid var(--stic-border); box-shadow: 0 4px 12px rgba(48, 58, 152, 0.06); {{ $errors->hasAny(['department_id', 'name', 'name_kh', 'year', 'shift', 'room', 'capacity']) ? 'display: block;' : 'display: none;' }}">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--stic-border);">
                <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                    {{ __('messages.create') }} {{ __('messages.classes') }}
                </h3>
                <span style="font-size: 0.78rem; color: var(--stic-muted);">
                    {{ __('messages.auto_filled_editable') }}
                </span>
            </div>
            <form action="{{ route('admin.classes.store') }}" method="POST">
                @csrf
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; align-items: end;">
                    <div class="form-group">
                        <label for="cls-dept" class="form-label">{{ __('messages.departments') }} *</label>
                        <select id="cls-dept" name="department_id" class="form-control" required>
                            <option value="">-- {{ __('messages.select_department') }} --</option>
                            @foreach ($departments as $dept)
                                <option
                                    value="{{ $dept->id }}"
                                    data-code="{{ $dept->code }}"
                                    data-name-kh="{{ $dept->name_kh ?? $dept->name }}"
                                    {{ old('department_id') == $dept->id ? 'selected' : '' }}
                                >
                                    {{ $dept->name_kh ?? $dept->name }} ({{ $dept->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cls-year" class="form-label">{{ __('messages.year') }} *</label>
                        <select id="cls-year" name="year" class="form-control" required>
                            @foreach ([1, 2, 3, 4, 5] as $y)
                                <option value="{{ $y }}" {{ old('year', 1) == $y ? 'selected' : '' }}>
                                    {{ __('messages.year_number', ['number' => $y]) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cls-semester" class="form-label">{{ __('messages.semester') }} *</label>
                        <select id="cls-semester" name="semester" class="form-control" required>
                            <option value="1" {{ old('semester', 1) == 1 ? 'selected' : '' }}>{{ __('messages.semester_1') }}</option>
                            <option value="2" {{ old('semester') == 2 ? 'selected' : '' }}>{{ __('messages.semester_2') }}</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cls-shift" class="form-label">{{ __('messages.shift') }} *</label>
                        <select id="cls-shift" name="shift" class="form-control" required>
                            <option value="morning" {{ old('shift') == 'morning' ? 'selected' : '' }}>{{ __('messages.shift_morning') }}</option>
                            <option value="afternoon" {{ old('shift') == 'afternoon' ? 'selected' : '' }}>{{ __('messages.shift_afternoon') }}</option>
                            <option value="evening" {{ old('shift') == 'evening' ? 'selected' : '' }}>{{ __('messages.shift_evening') }}</option>
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; align-items: end; margin-top: 0.75rem;">
                    <div class="form-group">
                        <label for="cls-name" class="form-label">{{ __('messages.class_name') }} (English) *</label>
                        <input type="text" id="cls-name" name="name" class="form-control" required placeholder="IT Year 1 Sem 1 Morning" value="{{ old('name') }}">
                    </div>
                    <div class="form-group">
                        <label for="cls-name-kh" class="form-label">{{ __('messages.class_name_kh') }}</label>
                        <input type="text" id="cls-name-kh" name="name_kh" class="form-control" placeholder="IT ឆ្នាំទី១ ឆមាស១ ព្រឹក" value="{{ old('name_kh') }}">
                    </div>
                    <div class="form-group">
                        <label for="cls-room" class="form-label">{{ __('messages.room') }}</label>
                        <select id="cls-room" name="room" class="form-control">
                            <option value="">-- {{ __('messages.select_room') }} --</option>
                            @foreach ($rooms as $r)
                                <option
                                    value="{{ $r->name }}"
                                    data-capacity="{{ $r->capacity }}"
                                    data-floor="{{ $r->floor ?? '' }}"
                                    {{ old('room') == $r->name ? 'selected' : '' }}
                                >
                                    {{ $r->display_name }} · {{ $r->capacity }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="cls-capacity" class="form-label">{{ __('messages.capacity') }}</label>
                        <input type="number" id="cls-capacity" name="capacity" class="form-control" min="1" value="{{ old('capacity', 35) }}">
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
                    <button type="button" class="btn btn-secondary close-create-btn" data-target="create-class-card">
                        {{ __('messages.cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary">
                        {{ __('messages.save') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Collapsible Edit Class Form -->
        <div id="edit-class-card" class="card collapsible-form-card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px; margin-bottom: 1.5rem; border: 1px solid rgba(245, 158, 11, 0.45); box-shadow: 0 4px 12px rgba(217, 119, 6, 0.08); display: none;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--stic-border);">
                <h3 style="font-size: 1.1rem; font-weight: 700; color: #b45309; margin: 0;">
                    {{ __('messages.edit_class') }}
                    <span id="edit-class-target-label" class="edit-target-pill" style="display: none;"></span>
                </h3>
                <span style="font-size: 0.78rem; color: var(--stic-muted);">
                    {{ __('messages.auto_filled_editable') }}
                </span>
            </div>
            <form id="edit-class-form" action="#" method="POST">
                @csrf
                @method('PUT')
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 1rem; align-items: end;">
                    <div class="form-group">
                        <label for="edit_cls_dept" class="form-label">{{ __('messages.departments') }} *</label>
                        <select id="edit_cls_dept" name="department_id" class="form-control" required>
                            @foreach ($departments as $dept)
                                <option
                                    value="{{ $dept->id }}"
                                    data-code="{{ $dept->code }}"
                                    data-name-kh="{{ $dept->name_kh ?? $dept->name }}"
                                >
                                    {{ $dept->name_kh ?? $dept->name }} ({{ $dept->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_cls_year" class="form-label">{{ __('messages.year') }} *</label>
                        <select id="edit_cls_year" name="year" class="form-control" required>
                            @foreach ([1, 2, 3, 4, 5] as $y)
                                <option value="{{ $y }}">{{ __('messages.year_number', ['number' => $y]) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_cls_semester" class="form-label">{{ __('messages.semester') }} *</label>
                        <select id="edit_cls_semester" name="semester" class="form-control" required>
                            <option value="1">{{ __('messages.semester_1') }}</option>
                            <option value="2">{{ __('messages.semester_2') }}</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_cls_shift" class="form-label">{{ __('messages.shift') }} *</label>
                        <select id="edit_cls_shift" name="shift" class="form-control" required>
                            <option value="morning">{{ __('messages.shift_morning') }}</option>
                            <option value="afternoon">{{ __('messages.shift_afternoon') }}</option>
                            <option value="evening">{{ __('messages.shift_evening') }}</option>
                        </select>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 1rem; align-items: end; margin-top: 0.75rem;">
                    <div class="form-group">
                        <label for="edit_cls_name" class="form-label">{{ __('messages.class_name') }} (English) *</label>
                        <input type="text" id="edit_cls_name" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_cls_name_kh" class="form-label">{{ __('messages.class_name_kh') }}</label>
                        <input type="text" id="edit_cls_name_kh" name="name_kh" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_cls_room" class="form-label">{{ __('messages.room') }}</label>
                        <select id="edit_cls_room" name="room" class="form-control">
                            <option value="">-- {{ __('messages.select_room') }} --</option>
                            @foreach ($rooms as $r)
                                <option
                                    value="{{ $r->name }}"
                                    data-capacity="{{ $r->capacity }}"
                                    data-floor="{{ $r->floor ?? '' }}"
                                >
                                    {{ $r->display_name }} · {{ $r->capacity }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_cls_floor" class="form-label">{{ __('messages.floor') }}</label>
                        <input type="text" id="edit_cls_floor" name="floor" class="form-control" maxlength="20">
                    </div>
                    <div class="form-group">
                        <label for="edit_cls_capacity" class="form-label">{{ __('messages.capacity') }}</label>
                        <input type="number" id="edit_cls_capacity" name="capacity" class="form-control" min="1">
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
                    <button type="button" class="btn btn-secondary" id="cancel-edit-class-btn">
                        {{ __('messages.cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary">
                        {{ __('messages.update') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Classes Table (Full-Width 100%) -->
        <div class="card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px;">
            <div style="overflow-x: auto; width: 100%;">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--stic-surface-muted); border-bottom: 2px solid var(--stic-border); text-align: left;">
                            <th style="padding: 0.75rem;">{{ __('messages.classes') }}</th>
                            <th style="padding: 0.75rem;">{{ __('messages.departments') }}</th>
                            <th style="padding: 0.75rem;">{{ __('messages.shift') }}</th>
                            <th style="padding: 0.75rem;">{{ __('messages.room') }}</th>
                            <th style="padding: 0.75rem;">សិស្សចុះឈ្មោះ</th>
                            <th style="padding: 0.75rem; text-align: right;">{{ __('messages.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($classes as $c)
                            @php $classMeta = $recordRowMeta($c, 'class'); @endphp
                            <tr id="row-class-{{ $c->id }}" class="{{ $classMeta['rowClass'] }}" @if($classMeta['isHighlighted']) data-highlighted-row="1" @endif style="border-bottom: 1px solid var(--stic-border);">
                                <td style="padding: 0.75rem; font-weight: 600;">
                                    <div>
                                        {{ $c->name_kh ?? $c->name }}
                                        @if ($classMeta['isHighlighted'])
                                            <span class="badge {{ $classMeta['hlAction'] === 'created' ? 'badge-just-created' : 'badge-just-updated' }}">
                                                {{ $classMeta['hlAction'] === 'created' ? __('messages.just_created') : __('messages.just_updated') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.8rem; color: var(--stic-muted);">ឆ្នាំទី {{ $c->year }} · {{ __('messages.semester_number', ['number' => $c->semester ?? 1]) }} ({{ $c->name }})</div>
                                    @if ($classMeta['timeFormatted'])
                                        <div class="row-timestamp-meta {{ $classMeta['isEdited'] ? 'is-edited' : 'is-created' }}">
                                            {{ $classMeta['timeLabel'] }}: {{ $classMeta['timeFormatted'] }}
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 0.75rem;">
                                    <span class="badge adm-badge-blue" style="">
                                        {{ $c->department->code }}
                                    </span>
                                </td>
                                <td style="padding: 0.75rem;">
                                    <span class="badge" style="background: var(--stic-surface-muted); color: var(--stic-text);">
                                        {{ __('messages.shift_' . $c->shift) }}
                                    </span>
                                </td>
                                <td style="padding: 0.75rem;">{{ $c->room ?? '-' }}</td>
                                <td style="padding: 0.75rem;">
                                    <span class="badge adm-badge-purple" style="">
                                        {{ $c->students_count }} នាក់
                                    </span>
                                </td>
                                <td style="padding: 0.75rem; text-align: right; white-space: nowrap;">
                                    <button
                                        type="button"
                                        class="btn btn-sm edit-class-btn"
                                        style="background: #f59e0b; color: #ffffff; border-radius: 4px; padding: 0.3rem 0.65rem; font-size: 0.82rem; margin-right: 4px;"
                                        data-action="{{ route('admin.classes.update', $c) }}"
                                        data-department-id="{{ $c->department_id }}"
                                        data-name="{{ $c->name }}"
                                        data-name-kh="{{ $c->name_kh ?? '' }}"
                                        data-year="{{ $c->year }}"
                                        data-semester="{{ $c->semester ?? 1 }}"
                                        data-shift="{{ $c->shift }}"
                                        data-room="{{ $c->room ?? '' }}"
                                        data-floor="{{ $c->floor ?? '' }}"
                                        data-capacity="{{ $c->capacity ?? 35 }}"
                                    >
                                        {{ __('messages.edit') }}
                                    </button>
                                    <form action="{{ route('admin.classes.destroy', $c) }}" method="POST" onsubmit="return confirm('{{ __('messages.confirm_delete') }}');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm" style="background: #ea4335; color: #ffffff; border-radius: 4px; padding: 0.3rem 0.7rem; font-size: 0.82rem;">
                                            {{ __('messages.delete') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 2.5rem; text-align: center; color: #94a3b8;">
                                    {{ __('messages.empty_data') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 5: TEACHERS DIRECTORY                  -->
    <!-- ========================================== -->
    <div id="panel-teachers" class="admin-panel hidden">
        <div class="card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.5rem;">
                <div>
                    <h2 style="font-size: 1.25rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                        បញ្ជីគ្រូបង្រៀនទាំងអស់ (Teachers Directory)
                    </h2>
                    <p style="font-size: 0.88rem; color: var(--stic-muted); margin-top: 0.2rem;">
                        ទិន្នន័យលោកគ្រូ អ្នកគ្រូ ដេប៉ាតឺម៉ង់ និងថ្នាក់រៀនដែលបានចាត់តាំង
                    </p>
                </div>
            </div>

            <div style="overflow-x: auto; width: 100%;">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--stic-surface-muted); border-bottom: 2px solid var(--stic-border); text-align: left;">
                            <th style="padding: 0.75rem;">{{ __('messages.teachers') }}</th>
                            <th style="padding: 0.75rem;">{{ __('messages.departments') }}</th>
                            <th style="padding: 0.75rem;">ថ្នាក់បង្រៀន (Assigned Classes)</th>
                            <th style="padding: 0.75rem;">{{ __('messages.status') }}</th>
                            <th style="padding: 0.75rem; text-align: right;">{{ __('messages.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($teachers as $t)
                            @php $teacherMeta = $recordRowMeta($t, 'teacher'); @endphp
                            <tr id="row-teacher-{{ $t->id }}" style="border-bottom: 1px solid var(--stic-border);">
                                <td style="padding: 0.75rem;">
                                    <div style="font-weight: 700; color: var(--stic-text);">{{ $t->name }}</div>
                                    <div style="font-size: 0.78rem; color: var(--stic-muted); margin-top: 2px;">
                                        {{ $t->email }}@if($t->phone) · {{ $t->phone }}@endif
                                    </div>
                                    @if ($teacherMeta['timeFormatted'])
                                        <div class="row-timestamp-meta {{ $teacherMeta['isEdited'] ? 'is-edited' : 'is-created' }}">
                                            {{ $teacherMeta['timeLabel'] }}: {{ $teacherMeta['timeFormatted'] }}
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 0.75rem;">
                                    @if ($t->department)
                                        <span class="badge adm-badge-blue" style="" title="{{ $t->department->name_kh ?? $t->department->name }}">
                                            {{ $t->department->code }}
                                        </span>
                                    @else
                                        <span style="color: #94a3b8;">-</span>
                                    @endif
                                </td>
                                <td style="padding: 0.75rem;">
                                    @if ($t->teachingClasses->isEmpty())
                                        <span style="color: #94a3b8; font-size: 0.84rem;">មិនទាន់ចាត់តាំង</span>
                                    @else
                                        <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                            @foreach ($t->teachingClasses as $tc)
                                                <span class="badge badge-student" style="font-size: 0.74rem; padding: 0.2rem 0.55rem;">
                                                    {{ $tc->name_kh ?? $tc->name }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                    <div style="margin-top: 5px;">
                                        @if ($t->status === 'active' && (int) ($t->active_term_schedules_count ?? 0) === 0)
                                            <span class="badge adm-badge-green" style=" font-size: 0.72rem; padding: 0.14rem 0.5rem;">
                                                {{ __('messages.teacher_free_new_badge') }}
                                            </span>
                                        @elseif ((int) ($t->active_term_schedules_count ?? 0) > 0)
                                            <span class="badge adm-badge-indigo" style=" font-size: 0.72rem; padding: 0.14rem 0.5rem;">
                                                {{ __('messages.teacher_teaching_slots_badge', ['count' => $t->active_term_schedules_count]) }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding: 0.75rem;">
                                    <span class="badge badge-{{ $t->status }}">
                                        {{ __('messages.status_' . $t->status) }}
                                    </span>
                                </td>
                                <td style="padding: 0.75rem; text-align: right; white-space: nowrap;">
                                    <div style="display: inline-flex; gap: 6px; align-items: center;">
                                        @if ($t->status === 'pending')
                                            <form action="{{ route('admin.teachers.approve', $t) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm" style="background: #34a853; color: #ffffff; padding: 0.3rem 0.65rem; font-size: 0.8rem; border-radius: 4px;">
                                                    {{ __('messages.approve') }}
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.teachers.reject', $t) }}" method="POST" onsubmit="return confirm('តើអ្នកប្រាកដជាចង់បដិសេធគ្រូបង្រៀនរូបនេះមែនទេ?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm" style="background: #ea4335; color: #ffffff; padding: 0.3rem 0.65rem; font-size: 0.8rem; border-radius: 4px;">
                                                    {{ __('messages.reject') }}
                                                </button>
                                            </form>
                                        @elseif ($t->status === 'active')
                                            <form action="{{ route('admin.users.status', $t) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="suspended">
                                                <button type="submit" class="btn btn-sm" style="background: #fbbc04; color: var(--stic-text); padding: 0.3rem 0.65rem; font-size: 0.8rem; border-radius: 4px;">
                                                    {{ __('messages.suspend') }}
                                                </button>
                                            </form>
                                        @elseif ($t->status === 'suspended')
                                            <form action="{{ route('admin.users.status', $t) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="active">
                                                <button type="submit" class="btn btn-sm" style="background: #34a853; color: #ffffff; padding: 0.3rem 0.65rem; font-size: 0.8rem; border-radius: 4px;">
                                                    {{ __('messages.activate') }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 2.5rem; text-align: center; color: #94a3b8;">
                                    {{ __('messages.empty_data') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1rem;">
                {{ $teachers->appends(array_merge(request()->query(), ['tab' => 'teachers']))->fragment('teachers')->links() }}
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 6: STUDENTS DIRECTORY                  -->
    <!-- ========================================== -->
    <div id="panel-students" class="admin-panel hidden">
        <div class="card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h2 style="font-size: 1.25rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                        បញ្ជីសិស្ស/និស្សិត (Students Directory)
                    </h2>
                    <p style="font-size: 0.88rem; color: var(--stic-muted); margin-top: 0.2rem;">
                        ទិន្នន័យសិស្ស/និស្សិតដែលបានចុះឈ្មោះក្នុងប្រព័ន្ធ
                    </p>
                </div>

                <!-- Search and Filter Form -->
                <form action="{{ route('admin.dashboard') }}" method="GET" style="display: flex; gap: 0.5rem; flex-wrap: wrap; max-width: 100%;">
                    <input type="hidden" name="tab" value="students">
                    <input type="text" name="student_search" class="form-control" style="width: 200px; max-width: 100%;" placeholder="ស្វែងរកតាមឈ្មោះ/Email..." value="{{ request('student_search') }}">
                    <select name="student_dept_id" class="form-control" style="width: 170px; max-width: 100%;">
                        <option value="">-- គ្រប់ដេប៉ាតឺម៉ង់ --</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}" {{ request('student_dept_id') == $dept->id ? 'selected' : '' }}>
                                {{ $dept->code }} - {{ $dept->name_kh ?? $dept->name }}
                            </option>
                        @endforeach
                    </select>
                    <select name="student_class_id" class="form-control" style="width: 215px; max-width: 100%;">
                        <option value="">-- {{ __('messages.all_classes') }} --</option>
                        @foreach ($classesByDept as $deptId => $deptClasses)
                            @php $grpDept = $deptClasses->first()?->department; @endphp
                            <optgroup label="{{ $grpDept?->code ?? 'DEPT' }} — {{ $grpDept?->name_kh ?? $grpDept?->name ?? '' }}">
                                @foreach ($deptClasses as $c)
                                    <option value="{{ $c->id }}" {{ request('student_class_id') == $c->id ? 'selected' : '' }}>
                                        {{ $c->name_kh ?? $c->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">ស្វែងរក</button>
                    @if (request()->hasAny(['student_search', 'student_dept_id', 'student_class_id']))
                        <a href="{{ route('admin.dashboard') }}#students" class="btn btn-secondary btn-sm">កំណត់ឡើងវិញ</a>
                    @endif
                </form>
            </div>

            <!-- Bulk Graduation / Deactivate / Archive Students by Class -->
            <div style="background: var(--stic-background); border: 1px solid var(--stic-border); border-left: 4px solid var(--stic-gold); border-radius: 10px; padding: 1rem 1.15rem; margin-bottom: 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.75rem;">
                    <div>
                        <h3 style="font-size: 0.96rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                            {{ __('messages.bulk_student_graduation_title') }}
                        </h3>
                        <p style="font-size: 0.82rem; color: var(--stic-muted); margin: 0.2rem 0 0 0;">
                            {{ __('messages.bulk_student_graduation_desc') }}
                        </p>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                        <a id="btn-print-class-students" href="{{ route('admin.students.print') }}" data-base-url="{{ route('admin.students.print') }}" target="_blank" class="btn btn-secondary btn-sm">
                            {{ __('messages.print_student_list') }}
                        </a>
                        <a id="btn-export-class-students" href="{{ route('admin.students.export') }}" data-base-url="{{ route('admin.students.export') }}" class="btn btn-outline btn-sm">
                            {{ __('messages.export_students_csv') }}
                        </a>
                    </div>
                </div>

                <form action="{{ route('admin.students.bulk-class-action') }}" method="POST" onsubmit="return confirm('{{ __('messages.bulk_action_confirm') }}');" style="display: flex; flex-wrap: wrap; gap: 0.6rem; align-items: center;">
                    @csrf
                    <select name="class_id" id="bulk_student_class_id" class="form-control" required style="flex: 1 1 200px; min-width: 0; max-width: 100%;">
                        <option value="">-- {{ __('messages.select_class') }} --</option>
                        @foreach ($classesByDept as $deptId => $deptClasses)
                            @php $grpDept = $deptClasses->first()?->department; @endphp
                            <optgroup label="{{ $grpDept?->code ?? 'DEPT' }} — {{ $grpDept?->name_kh ?? $grpDept?->name ?? '' }}">
                                @foreach ($deptClasses as $c)
                                    <option value="{{ $c->id }}">
                                        {{ $c->name_kh ?? $c->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>

                    <select name="action" id="bulk_student_action" class="form-control" required style="flex: 1 1 220px; min-width: 0; max-width: 100%;">
                        <option value="promote">{{ __('messages.bulk_action_promote') }}</option>
                        <option value="suspend">{{ __('messages.bulk_action_suspend') }}</option>
                        <option value="archive">{{ __('messages.bulk_action_archive') }}</option>
                        <option value="activate">{{ __('messages.bulk_action_activate') }}</option>
                    </select>

                    <div id="bulk_target_class_wrapper" style="flex: 1 1 220px; min-width: 0; max-width: 100%;">
                        <select name="target_class_id" id="bulk_target_class_id" class="form-control" style="width: 100%;">
                            <option value="">-- {{ __('messages.select_target_class') }} --</option>
                            @foreach ($classesByDept as $deptId => $deptClasses)
                                @php $grpDept = $deptClasses->first()?->department; @endphp
                                <optgroup label="{{ $grpDept?->code ?? 'DEPT' }} — {{ $grpDept?->name_kh ?? $grpDept?->name ?? '' }}">
                                    @foreach ($deptClasses as $c)
                                        <option value="{{ $c->id }}" data-department-id="{{ $c->department_id }}">
                                            {{ $c->name_kh ?? $c->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <button type="submit" class="btn btn-warning btn-sm" style="padding: 0.55rem 1rem; white-space: nowrap;">
                        {{ __('messages.bulk_action_apply') }}
                    </button>
                </form>
                <p style="font-size: 0.78rem; color: var(--stic-muted); margin: 0.65rem 0 0 0;">
                    {{ __('messages.bulk_promote_guide') }}
                </p>
            </div>

            <!-- Collapsible Individual Student Class Transfer Card -->
            <div id="transfer-student-card" class="card collapsible-form-card" style="background: var(--stic-surface); padding: 1.25rem; border-radius: 10px; margin-bottom: 1.25rem; border: 1px solid var(--stic-border); box-shadow: 0 4px 12px rgba(26, 115, 232, 0.08); display: none;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; padding-bottom: 0.65rem; border-bottom: 1px solid var(--stic-border); gap: 0.5rem; flex-wrap: wrap;">
                    <div>
                        <h3 style="font-size: 1.05rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                            {{ __('messages.transfer_student_title') }}: <span id="transfer-student-name-display" style="color: var(--stic-primary-light);"></span>
                        </h3>
                        <p style="font-size: 0.8rem; color: var(--stic-muted); margin: 0.2rem 0 0 0;">
                            {{ __('messages.transfer_student_hint') }}
                        </p>
                    </div>
                </div>

                <form id="transfer-student-form" action="#" method="POST" style="display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: flex-end;">
                    @csrf
                    @method('PATCH')
                    <div class="form-group" style="flex: 1 1 260px; margin-bottom: 0; min-width: 0; max-width: 100%;">
                        <label for="transfer_student_class_id" class="form-label">{{ __('messages.select_target_class') }} *</label>
                        <select name="class_id" id="transfer_student_class_id" class="form-control" required>
                            @foreach ($classesByDept as $deptId => $deptClasses)
                                @php $grpDept = $deptClasses->first()?->department; @endphp
                                <optgroup label="{{ $grpDept?->code ?? 'DEPT' }} — {{ $grpDept?->name_kh ?? $grpDept?->name ?? '' }}">
                                    @foreach ($deptClasses as $c)
                                        <option value="{{ $c->id }}" data-department-id="{{ $c->department_id }}">
                                            {{ $c->name_kh ?? $c->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div style="display: flex; gap: 0.5rem;">
                        <button type="button" class="btn btn-secondary btn-sm" id="cancel-transfer-student-btn">
                            {{ __('messages.cancel') }}
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm">
                            {{ __('messages.save') }}
                        </button>
                    </div>
                </form>
            </div>

            <div style="overflow-x: auto; width: 100%;">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--stic-surface-muted); border-bottom: 2px solid var(--stic-border); text-align: left;">
                            <th style="padding: 0.75rem;">{{ __('messages.students') }}</th>
                            <th style="padding: 0.75rem;">{{ __('messages.departments') }}</th>
                            <th style="padding: 0.75rem;">{{ __('messages.classes') }}</th>
                            <th style="padding: 0.75rem;">{{ __('messages.status') }}</th>
                            <th style="padding: 0.75rem; text-align: right;">{{ __('messages.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $st)
                            @php $studentMeta = $recordRowMeta($st, 'student'); @endphp
                            <tr id="row-student-{{ $st->id }}" style="border-bottom: 1px solid var(--stic-border);">
                                <td style="padding: 0.75rem;">
                                    <div style="font-weight: 700; color: var(--stic-text);">{{ $st->name }}</div>
                                    <div style="font-size: 0.78rem; color: var(--stic-muted); margin-top: 2px;">
                                        {{ $st->email }}@if($st->phone) · {{ $st->phone }}@endif
                                    </div>
                                    @if ($studentMeta['timeFormatted'])
                                        <div class="row-timestamp-meta {{ $studentMeta['isEdited'] ? 'is-edited' : 'is-created' }}">
                                            {{ $studentMeta['timeLabel'] }}: {{ $studentMeta['timeFormatted'] }}
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 0.75rem;">
                                    <span class="badge adm-badge-blue" style="">
                                        {{ $st->department ? $st->department->code : '-' }}
                                    </span>
                                </td>
                                <td style="padding: 0.75rem;">
                                    {{ $st->schoolClass ? ($st->schoolClass->name_kh ?? $st->schoolClass->name) : '-' }}
                                </td>
                                <td style="padding: 0.75rem;">
                                    <span class="badge badge-{{ $st->status }}">
                                        {{ __('messages.status_' . $st->status) }}
                                    </span>
                                </td>
                                <td style="padding: 0.75rem; text-align: right; white-space: nowrap;">
                                    <button
                                        type="button"
                                        class="btn btn-sm transfer-student-btn"
                                        style="background: #1a73e8; color: #ffffff; border-radius: 4px; padding: 0.3rem 0.65rem; font-size: 0.8rem; margin-right: 4px;"
                                        data-action="{{ route('admin.students.transfer-class', $st) }}"
                                        data-student-name="{{ $st->name }}"
                                        data-current-class-id="{{ $st->class_id ?? '' }}"
                                        data-current-class-name="{{ $st->schoolClass ? ($st->schoolClass->name_kh ?? $st->schoolClass->name) : '-' }}"
                                    >
                                        {{ __('messages.transfer_class') }}
                                    </button>
                                    <form action="{{ route('admin.users.destroy', $st) }}" method="POST" onsubmit="return confirm('តើអ្នកប្រាកដជាចង់លុបគណនីសិស្សនេះមែនទេ? (Soft Delete)');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm" style="background: #ea4335; color: #ffffff; border-radius: 4px; padding: 0.3rem 0.65rem; font-size: 0.8rem;">
                                            {{ __('messages.delete') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 2.5rem; text-align: center; color: #94a3b8;">
                                    {{ __('messages.empty_data') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1rem;">
                {{ $students->appends(array_merge(request()->query(), ['tab' => 'students']))->fragment('students')->links() }}
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 7: TIMETABLE & ADVANCED CONFLICT ENGINE -->
    <!-- ========================================== -->
    <div id="panel-schedules" class="admin-panel hidden">
        <!-- Academic Year & Semester Status Bar -->
        <div class="card" style="background: var(--stic-surface-muted); border: 1px solid var(--stic-border); border-left: 4px solid #1a73e8; padding: 1rem 1.25rem; border-radius: 10px; margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <div style="font-size: 0.78rem; font-weight: 600; color: var(--stic-muted); text-transform: uppercase;">
                    {{ __('messages.active_academic_term') }}
                </div>
                <div style="font-size: 1.05rem; font-weight: 700; color: var(--stic-text); margin-top: 0.15rem; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <span>{{ $activeTerm ? $activeTerm->display_name : __('messages.no_active_term') }}</span>
                    @if ($activeTerm)
                        <span class="badge adm-badge-green" style=" font-size: 0.75rem;">{{ __('messages.active_badge') }}</span>
                    @endif
                </div>
            </div>
            <button type="button" class="btn btn-outline btn-sm toggle-create-btn adm-jump-blue" data-target="manage-terms-card">
                {{ __('messages.manage_academic_terms') }} ({{ $academicTerms->count() }})
            </button>
        </div>

        <!-- Collapsible Academic Year & Semester Management Card -->
        <div id="manage-terms-card" class="card collapsible-form-card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px; margin-bottom: 1.5rem; border: 1px solid var(--stic-border); box-shadow: 0 4px 12px rgba(26, 115, 232, 0.06); {{ $errors->hasAny(['academic_year', 'semester', 'start_date', 'end_date']) ? 'display: block;' : 'display: none;' }}">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--stic-border);">
                <h3 style="font-size: 1.08rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                    {{ __('messages.academic_terms') }}
                </h3>
                <button type="button" class="btn btn-sm btn-secondary close-create-btn" data-target="manage-terms-card">
                    {{ __('messages.cancel') }}
                </button>
            </div>

            <form action="{{ route('admin.academic-terms.store') }}" method="POST" style="margin-bottom: 1.5rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--stic-border);">
                @csrf
                <h4 style="font-size: 0.95rem; font-weight: 700; color: var(--stic-text); margin: 0 0 0.75rem 0;">
                    {{ __('messages.create_academic_term') }}
                </h4>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr)); gap: 0.9rem; align-items: end;">
                    <div class="form-group">
                        <label for="term_academic_year" class="form-label">{{ __('messages.academic_year') }} *</label>
                        <input type="text" id="term_academic_year" name="academic_year" class="form-control" required maxlength="20" placeholder="{{ __('messages.academic_year_placeholder') }}" value="{{ old('academic_year') }}">
                    </div>
                    <div class="form-group">
                        <label for="term_semester" class="form-label">{{ __('messages.semester') }} *</label>
                        <select id="term_semester" name="semester" class="form-control" required>
                            <option value="1" {{ old('semester') == 1 ? 'selected' : '' }}>{{ __('messages.semester_1') }}</option>
                            <option value="2" {{ old('semester') == 2 ? 'selected' : '' }}>{{ __('messages.semester_2') }}</option>
                            <option value="3" {{ old('semester') == 3 ? 'selected' : '' }}>{{ __('messages.semester_3') }}</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="term_name" class="form-label">{{ __('messages.term_name') }}</label>
                        <input type="text" id="term_name" name="name" class="form-control" maxlength="100" placeholder="2025-2026 — Semester 1" value="{{ old('name') }}">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr)); gap: 0.9rem; align-items: end; margin-top: 0.75rem;">
                    <div class="form-group">
                        <label for="term_name_kh" class="form-label">{{ __('messages.term_name_kh') }}</label>
                        <input type="text" id="term_name_kh" name="name_kh" class="form-control" maxlength="100" placeholder="ឆ្នាំសិក្សា 2025-2026 — ឆមាសទី ១" value="{{ old('name_kh') }}">
                    </div>
                    <div class="form-group">
                        <label for="term_start_date" class="form-label">{{ __('messages.start_date') }}</label>
                        <input type="date" id="term_start_date" name="start_date" class="form-control" value="{{ old('start_date') }}">
                    </div>
                    <div class="form-group">
                        <label for="term_end_date" class="form-label">{{ __('messages.end_date') }}</label>
                        <input type="date" id="term_end_date" name="end_date" class="form-control" value="{{ old('end_date') }}">
                    </div>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-top: 0.75rem;">
                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer; margin: 0; font-size: 0.88rem; color: var(--stic-text);">
                        <input type="checkbox" name="set_active" value="1" {{ old('set_active') ? 'checked' : '' }}>
                        <span>{{ __('messages.set_as_active_term') }}</span>
                    </label>
                    <button type="submit" class="btn btn-primary btn-sm">
                        {{ __('messages.save') }}
                    </button>
                </div>
            </form>

            <div style="overflow-x: auto; width: 100%;">
                <table class="table" style="width: 100%; border-collapse: collapse; font-size: 0.88rem;">
                    <thead>
                        <tr style="background: var(--stic-surface-muted); border-bottom: 2px solid var(--stic-border); text-align: left;">
                            <th style="padding: 0.65rem;">{{ __('messages.academic_term') }}</th>
                            <th style="padding: 0.65rem;">{{ __('messages.start_date') }} - {{ __('messages.end_date') }}</th>
                            <th style="padding: 0.65rem;">{{ __('messages.term_schedules_count') }}</th>
                            <th style="padding: 0.65rem;">{{ __('messages.status') }}</th>
                            <th style="padding: 0.65rem; text-align: right;">{{ __('messages.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($academicTerms as $term)
                            <tr style="border-bottom: 1px solid var(--stic-border);">
                                <td style="padding: 0.65rem;">
                                    <div style="font-weight: 700; color: var(--stic-text);">{{ $term->display_name }}</div>
                                    <div style="font-size: 0.78rem; color: var(--stic-muted);">{{ $term->academic_year }} · {{ __('messages.semester_number', ['number' => $term->semester]) }}</div>
                                </td>
                                <td style="padding: 0.65rem; color: var(--stic-muted);">
                                    @if ($term->start_date || $term->end_date)
                                        {{ $term->start_date?->format('d/m/Y') ?? '-' }} - {{ $term->end_date?->format('d/m/Y') ?? '-' }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td style="padding: 0.65rem;">
                                    <span class="badge" style="background: var(--stic-surface-muted); color: var(--stic-text);">{{ $term->schedules_count }}</span>
                                </td>
                                <td style="padding: 0.65rem;">
                                    @if ($term->is_active)
                                        <span class="badge adm-badge-green" style="">{{ __('messages.active_badge') }}</span>
                                    @else
                                        <span class="badge" style="background: var(--stic-surface-muted); color: var(--stic-muted);">{{ __('messages.archived_term_badge') }}</span>
                                    @endif
                                </td>
                                <td style="padding: 0.65rem; text-align: right; white-space: nowrap;">
                                    @if (!$term->is_active)
                                        <form action="{{ route('admin.academic-terms.activate', $term) }}" method="POST" onsubmit="return confirm('{{ __('messages.term_switch_confirm') }}');" style="display: inline;">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm" style="background: #34a853; color: #ffffff; border-radius: 4px; padding: 0.28rem 0.65rem; font-size: 0.78rem; margin-right: 4px;">
                                                {{ __('messages.activate_term') }}
                                            </button>
                                        </form>
                                        @if ($term->schedules_count === 0)
                                            <form action="{{ route('admin.academic-terms.destroy', $term) }}" method="POST" onsubmit="return confirm('{{ __('messages.confirm_delete') }}');" style="display: inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm" style="background: #ea4335; color: #ffffff; border-radius: 4px; padding: 0.28rem 0.65rem; font-size: 0.78rem;">
                                                    {{ __('messages.delete') }}
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span style="font-size: 0.78rem; color: #137333; font-weight: 600;">{{ __('messages.active_badge') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 1.5rem; text-align: center; color: #94a3b8;">
                                    {{ __('messages.empty_data') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Section Header with Title & Primary Actions -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.9rem; flex-wrap: wrap; gap: 0.75rem;">
            <div>
                <h2 style="font-size: 1.3rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                    {{ __('messages.schedules') }} ({{ $schedules->total() }})
                </h2>
                <p style="font-size: 0.88rem; color: var(--stic-muted); margin-top: 0.2rem;">
                    កាលវិភាគបង្រៀនពេញមួយសប្តាហ៍ ៧ ថ្ងៃ (ច័ន្ទ ដល់ អាទិត្យ)
                </p>
            </div>

            <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                <a href="{{ route('schedules.print', array_filter(['term_id' => $selectedScheduleTermParam !== '' ? $selectedScheduleTermParam : null, 'class_id' => request('schedule_class_id'), 'day_of_week' => request('schedule_day')])) }}" target="_blank" class="btn btn-secondary btn-sm" style="display: inline-flex; align-items: center; gap: 6px;">
                    <span>{{ __('messages.print_schedule') }}</span>
                </a>

                <a href="{{ route('admin.schedules.export', array_filter(['schedule_term_id' => $selectedScheduleTermParam !== '' ? $selectedScheduleTermParam : null, 'schedule_class_id' => request('schedule_class_id'), 'schedule_day' => request('schedule_day')])) }}" class="btn btn-outline btn-sm" style="display: inline-flex; align-items: center; gap: 6px;">
                    <span>{{ __('messages.export_csv') }}</span>
                </a>

                <button type="button" class="btn btn-primary btn-sm toggle-create-btn" data-target="create-schedule-card" style="display: inline-flex; align-items: center; gap: 6px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>{{ __('messages.create') }} {{ __('messages.schedules') }}</span>
                </button>
            </div>
        </div>

        <!-- Clean Filter Toolbar Row -->
        <form action="{{ route('admin.dashboard') }}" method="GET" style="background: var(--stic-surface-muted); border: 1px solid var(--stic-border); border-radius: 10px; padding: 0.75rem 1rem; margin-bottom: 1.25rem; display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
            <input type="hidden" name="tab" value="schedules">
            @if ($academicTerms->isNotEmpty())
                <select name="schedule_term_id" class="form-control" style="flex: 1 1 240px; min-width: 0; font-size: 0.85rem;">
                    <option value="all" {{ $selectedScheduleTermParam === 'all' ? 'selected' : '' }}>-- {{ __('messages.all_terms') }} --</option>
                    @foreach ($academicTerms as $term)
                        <option value="{{ $term->id }}" {{ (string) $selectedScheduleTermParam === (string) $term->id ? 'selected' : '' }}>
                            {{ $term->display_name }} @if($term->is_active) ({{ __('messages.active_badge') }}) @endif
                        </option>
                    @endforeach
                </select>
            @endif
            <select name="schedule_class_id" class="form-control" style="flex: 1 1 200px; min-width: 0; font-size: 0.85rem;">
                <option value="">-- គ្រប់ថ្នាក់ --</option>
                @foreach ($classesByDept as $deptId => $deptClasses)
                    @php $grpDept = $deptClasses->first()?->department; @endphp
                    <optgroup label="{{ $grpDept?->code ?? 'DEPT' }} — {{ $grpDept?->name_kh ?? $grpDept?->name ?? '' }}">
                        @foreach ($deptClasses as $c)
                            <option value="{{ $c->id }}" {{ request('schedule_class_id') == $c->id ? 'selected' : '' }}>
                                {{ $c->name_kh ?? $c->name }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <select name="schedule_day" class="form-control" style="flex: 0 1 150px; min-width: 0; font-size: 0.85rem;">
                <option value="">-- គ្រប់ថ្ងៃ --</option>
                @foreach ($days as $d)
                    <option value="{{ $d }}" {{ request('schedule_day') == $d ? 'selected' : '' }}>
                        {{ __('messages.' . $d) }}
                    </option>
                @endforeach
            </select>
            <div style="display: inline-flex; gap: 0.4rem; flex-shrink: 0;">
                <button type="submit" class="btn btn-secondary btn-sm">ចម្រាញ់</button>
                @if (request()->hasAny(['schedule_term_id', 'schedule_class_id', 'schedule_day']))
                    <a href="{{ route('admin.dashboard') }}#schedules" class="btn btn-sm" style="background: var(--stic-surface-muted); color: var(--stic-muted);">កំណត់ឡើងវិញ</a>
                @endif
            </div>
        </form>

        <!-- Collapsible Create Schedule Form -->
        <div id="create-schedule-card" class="card collapsible-form-card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px; margin-bottom: 1.5rem; border: 1px solid var(--stic-border); box-shadow: 0 4px 12px rgba(48, 58, 152, 0.06); {{ $errors->hasAny(['class_id', 'teacher_id', 'subject', 'day_of_week', 'shift', 'start_time', 'end_time', 'room_id', 'room', 'conflict']) ? 'display: block;' : 'display: none;' }}">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--stic-border);">
                <div>
                    <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                        {{ __('messages.create') }} {{ __('messages.schedules') }}
                    </h3>
                    <span class="badge adm-badge-blue" style=" font-size: 0.75rem; margin-top: 4px;">
                        ម៉ាស៊ីនទប់ស្កាត់ការជាន់ម៉ោងស្វ័យប្រវត្តិ (Overlap Math Engine)
                    </span>
                </div>
            </div>

            <p style="font-size: 0.82rem; color: var(--stic-muted); margin-bottom: 1rem;">
                ការពារការជាន់គ្នាចំពោះគ្រូ ថ្នាក់ និងបន្ទប់ (Math Formula: start &lt; exist.end &amp;&amp; end &gt; exist.start) ដោយអនុញ្ញាតម៉ោងបន្តបន្ទាប់។
            </p>

            <form action="{{ route('admin.schedules.store') }}" method="POST">
                @csrf
                @if ($academicTerms->isNotEmpty())
                    <div class="form-group" style="margin-bottom: 0.75rem;">
                        <label for="sch_term_id" class="form-label">{{ __('messages.academic_term') }}</label>
                        <select name="academic_term_id" id="sch_term_id" class="form-control">
                            @foreach ($academicTerms as $term)
                                <option value="{{ $term->id }}" {{ old('academic_term_id', $selectedScheduleTermId ?? $activeTerm?->id) == $term->id ? 'selected' : '' }}>
                                    {{ $term->display_name }} @if($term->is_active) ({{ __('messages.active_badge') }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label for="sch_class_id" class="form-label">{{ __('messages.classes') }} *</label>
                        <select name="class_id" id="sch_class_id" class="form-control" required>
                            <option value="">-- {{ __('messages.select_class') }} --</option>
                            @foreach ($classesByDept as $deptId => $deptClasses)
                                @php $grpDept = $deptClasses->first()?->department; @endphp
                                <optgroup label="{{ $grpDept?->code ?? 'DEPT' }} — {{ $grpDept?->name_kh ?? $grpDept?->name ?? '' }}">
                                    @foreach ($deptClasses as $c)
                                        <option value="{{ $c->id }}" data-department-id="{{ $c->department_id }}" {{ old('class_id') == $c->id ? 'selected' : '' }}>
                                            {{ $c->name_kh ?? $c->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="sch_teacher_id" class="form-label">{{ __('messages.teachers') }} *</label>
                        <select name="teacher_id" id="sch_teacher_id" class="form-control" required>
                            <option value="">-- ជ្រើសរើសគ្រូបង្រៀន --</option>
                            @foreach ($allTeachers as $t)
                                <option value="{{ $t->id }}" {{ old('teacher_id') == $t->id ? 'selected' : '' }}>
                                    {{ $t->name }} ({{ $t->department->code ?? '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="sch_subject" class="form-label">{{ __('messages.subject') }} *</label>
                        <input type="text" name="subject" id="sch_subject" class="form-control" required value="{{ old('subject') }}" placeholder="ឧ. Web Development, Database">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 0.75rem;">
                    <div class="form-group">
                        <label for="sch_day" class="form-label">ថ្ងៃសិក្សា (ច័ន្ទ-អាទិត្យ) *</label>
                        <select name="day_of_week" id="sch_day" class="form-control" required>
                            @foreach ($days as $d)
                                <option value="{{ $d }}" {{ old('day_of_week') == $d ? 'selected' : '' }}>
                                    {{ __('messages.' . $d) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sch_shift" class="form-label">{{ __('messages.shift') }} *</label>
                        <select name="shift" id="sch_shift" class="form-control" required>
                            <option value="morning" {{ old('shift') == 'morning' ? 'selected' : '' }}>{{ __('messages.shift_morning') }}</option>
                            <option value="afternoon" {{ old('shift') == 'afternoon' ? 'selected' : '' }}>{{ __('messages.shift_afternoon') }}</option>
                            <option value="evening" {{ old('shift') == 'evening' ? 'selected' : '' }}>{{ __('messages.shift_evening') }}</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sch_start_time" class="form-label">{{ __('messages.start_time') }} (HH:MM)</label>
                        <input type="time" name="start_time" id="sch_start_time" class="form-control" value="{{ old('start_time') }}">
                    </div>
                    <div class="form-group">
                        <label for="sch_end_time" class="form-label">{{ __('messages.end_time') }} (HH:MM)</label>
                        <input type="time" name="end_time" id="sch_end_time" class="form-control" value="{{ old('end_time') }}">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; margin-top: 0.75rem;">
                    <div class="form-group">
                        <label for="sch_room_id" class="form-label">{{ __('messages.rooms') }} (Room Entity)</label>
                        <select name="room_id" id="sch_room_id" class="form-control">
                            <option value="">-- ជ្រើសរើសបន្ទប់ផ្លូវការ --</option>
                            @foreach ($rooms as $r)
                                <option value="{{ $r->id }}" {{ old('room_id') == $r->id ? 'selected' : '' }}>
                                    {{ $r->display_name }} [{{ ucfirst($r->room_type) }} - {{ $r->building }}]
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="sch_room_custom" class="form-label">ឬ ឈ្មោះបន្ទប់ផ្សេងៗ (Custom Room Name)</label>
                        <input type="text" name="room" id="sch_room_custom" class="form-control" value="{{ old('room') }}" placeholder="ឧ. Lab 3, Workshop 1">
                    </div>
                </div>

                <!-- Live Teacher Availability Assistant (Create Schedule) -->
                <div class="teacher-avail-panel" id="create-teacher-avail-panel">
                    <div class="teacher-avail-header">
                        <div>
                            <div style="font-weight: 700; font-size: 0.9rem; color: var(--stic-text);">
                                {{ __('messages.teacher_availability_title') }}
                            </div>
                            <div style="font-size: 0.77rem; color: var(--stic-muted);">
                                {{ __('messages.teacher_availability_hint') }}
                            </div>
                        </div>
                        <span id="create-teacher-slot-badge" class="badge adm-badge-blue" style=" font-size: 0.76rem;"></span>
                    </div>
                    <div class="teacher-avail-filters">
                        <button type="button" class="teacher-avail-filter-btn is-active" data-create-avail-filter="all">{{ __('messages.teacher_filter_all') }}</button>
                        <button type="button" class="teacher-avail-filter-btn" data-create-avail-filter="new_free">{{ __('messages.teacher_status_new_unassigned') }}</button>
                        <button type="button" class="teacher-avail-filter-btn" data-create-avail-filter="available">{{ __('messages.teacher_status_available') }}</button>
                        <button type="button" class="teacher-avail-filter-btn" data-create-avail-filter="busy">{{ __('messages.teacher_status_busy') }}</button>
                        <label style="display: inline-flex; align-items: center; gap: 5px; font-size: 0.78rem; color: var(--stic-muted); margin: 0 0 0 auto; cursor: pointer;">
                            <input type="checkbox" id="create-avail-same-dept">
                            <span>{{ __('messages.teacher_same_dept_only') }}</span>
                        </label>
                    </div>
                    <div id="create-teacher-avail-list" class="teacher-avail-grid"></div>
                    <div id="create-teacher-schedule-preview" class="teacher-schedule-preview" style="display: none;"></div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
                    <button type="button" class="btn btn-secondary close-create-btn" data-target="create-schedule-card">
                        {{ __('messages.cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary">
                        {{ __('messages.save') }} {{ __('messages.schedules') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Collapsible Edit Schedule Form -->
        <div id="edit-schedule-card" class="card collapsible-form-card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px; margin-bottom: 1.5rem; border: 1px solid rgba(245, 158, 11, 0.45); box-shadow: 0 4px 12px rgba(217, 119, 6, 0.08); display: none;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--stic-border);">
                <div>
                    <h3 style="font-size: 1.1rem; font-weight: 700; color: #b45309; margin: 0;">
                        {{ __('messages.edit_schedule') }}
                        <span id="edit-schedule-target-label" class="edit-target-pill" style="display: none;"></span>
                    </h3>
                    <span class="badge adm-badge-amber" style=" font-size: 0.75rem; margin-top: 4px;">
                        ម៉ាស៊ីនទប់ស្កាត់ការជាន់ម៉ោងស្វ័យប្រវត្តិ (Overlap Math Engine)
                    </span>
                </div>
            </div>

            <form id="edit-schedule-form" action="#" method="POST">
                @csrf
                @method('PUT')
                @if ($academicTerms->isNotEmpty())
                    <div class="form-group" style="margin-bottom: 0.75rem;">
                        <label for="edit_sch_term_id" class="form-label">{{ __('messages.academic_term') }}</label>
                        <select name="academic_term_id" id="edit_sch_term_id" class="form-control">
                            @foreach ($academicTerms as $term)
                                <option value="{{ $term->id }}">
                                    {{ $term->display_name }} @if($term->is_active) ({{ __('messages.active_badge') }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label for="edit_sch_class_id" class="form-label">{{ __('messages.classes') }} *</label>
                        <select name="class_id" id="edit_sch_class_id" class="form-control" required>
                            @foreach ($classesByDept as $deptId => $deptClasses)
                                @php $grpDept = $deptClasses->first()?->department; @endphp
                                <optgroup label="{{ $grpDept?->code ?? 'DEPT' }} — {{ $grpDept?->name_kh ?? $grpDept?->name ?? '' }}">
                                    @foreach ($deptClasses as $c)
                                        <option value="{{ $c->id }}" data-department-id="{{ $c->department_id }}">
                                            {{ $c->name_kh ?? $c->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_sch_teacher_id" class="form-label">{{ __('messages.teachers') }} *</label>
                        <select name="teacher_id" id="edit_sch_teacher_id" class="form-control" required>
                            @foreach ($allTeachers as $t)
                                <option value="{{ $t->id }}">
                                    {{ $t->name }} ({{ $t->department->code ?? '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_sch_subject" class="form-label">{{ __('messages.subject') }} *</label>
                        <input type="text" name="subject" id="edit_sch_subject" class="form-control" required>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 0.75rem;">
                    <div class="form-group">
                        <label for="edit_sch_day" class="form-label">{{ __('messages.day') }} (ច័ន្ទ-អាទិត្យ) *</label>
                        <select name="day_of_week" id="edit_sch_day" class="form-control" required>
                            @foreach ($days as $d)
                                <option value="{{ $d }}">{{ __('messages.' . $d) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_sch_shift" class="form-label">{{ __('messages.shift') }} *</label>
                        <select name="shift" id="edit_sch_shift" class="form-control" required>
                            <option value="morning">{{ __('messages.shift_morning') }}</option>
                            <option value="afternoon">{{ __('messages.shift_afternoon') }}</option>
                            <option value="evening">{{ __('messages.shift_evening') }}</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_sch_start_time" class="form-label">{{ __('messages.start_time') }} (HH:MM)</label>
                        <input type="time" name="start_time" id="edit_sch_start_time" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="edit_sch_end_time" class="form-label">{{ __('messages.end_time') }} (HH:MM)</label>
                        <input type="time" name="end_time" id="edit_sch_end_time" class="form-control">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; margin-top: 0.75rem;">
                    <div class="form-group">
                        <label for="edit_sch_room_id" class="form-label">{{ __('messages.rooms') }} (Room Entity)</label>
                        <select name="room_id" id="edit_sch_room_id" class="form-control">
                            <option value="">-- {{ __('messages.rooms') }} --</option>
                            @foreach ($rooms as $r)
                                <option value="{{ $r->id }}">
                                    {{ $r->display_name }} [{{ ucfirst($r->room_type) }} - {{ $r->building }}]
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_sch_room_custom" class="form-label">{{ __('messages.room') }} (Custom)</label>
                        <input type="text" name="room" id="edit_sch_room_custom" class="form-control">
                    </div>
                </div>

                <!-- Live Teacher Availability Assistant (Edit Schedule) -->
                <div class="teacher-avail-panel" id="edit-teacher-avail-panel">
                    <div class="teacher-avail-header">
                        <div>
                            <div style="font-weight: 700; font-size: 0.9rem; color: #b45309;">
                                {{ __('messages.teacher_availability_title') }}
                            </div>
                            <div style="font-size: 0.77rem; color: var(--stic-muted);">
                                {{ __('messages.teacher_availability_hint') }}
                            </div>
                        </div>
                        <span id="edit-teacher-slot-badge" class="badge adm-badge-amber" style=" font-size: 0.76rem;"></span>
                    </div>
                    <div class="teacher-avail-filters">
                        <button type="button" class="teacher-avail-filter-btn is-active" data-edit-avail-filter="all">{{ __('messages.teacher_filter_all') }}</button>
                        <button type="button" class="teacher-avail-filter-btn" data-edit-avail-filter="new_free">{{ __('messages.teacher_status_new_unassigned') }}</button>
                        <button type="button" class="teacher-avail-filter-btn" data-edit-avail-filter="available">{{ __('messages.teacher_status_available') }}</button>
                        <button type="button" class="teacher-avail-filter-btn" data-edit-avail-filter="busy">{{ __('messages.teacher_status_busy') }}</button>
                        <label style="display: inline-flex; align-items: center; gap: 5px; font-size: 0.78rem; color: var(--stic-muted); margin: 0 0 0 auto; cursor: pointer;">
                            <input type="checkbox" id="edit-avail-same-dept">
                            <span>{{ __('messages.teacher_same_dept_only') }}</span>
                        </label>
                    </div>
                    <div id="edit-teacher-avail-list" class="teacher-avail-grid"></div>
                    <div id="edit-teacher-schedule-preview" class="teacher-schedule-preview" style="display: none;"></div>
                </div>

                <div style="margin-top: 0.75rem; padding: 0.75rem; background: var(--stic-surface-muted); border: 1px solid var(--stic-border); border-radius: 8px;">
                    <label style="display: flex; align-items: flex-start; gap: 0.5rem; cursor: pointer; margin: 0;">
                        <input type="checkbox" name="notify_telegram" value="1" style="margin-top: 3px;">
                        <span>
                            <strong style="font-size: 0.88rem; color: var(--stic-text);">{{ __('messages.notify_telegram_schedule_change') }}</strong>
                            <span style="display: block; font-size: 0.78rem; color: var(--stic-muted);">{{ __('messages.notify_telegram_schedule_hint') }}</span>
                        </span>
                    </label>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
                    <button type="button" class="btn btn-secondary" id="cancel-edit-schedule-btn">
                        {{ __('messages.cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary">
                        {{ __('messages.update_schedule') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Schedules Table (Full-Width 100%) -->
        <div class="card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px;">
            <div style="overflow-x: auto; width: 100%;">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--stic-surface-muted); border-bottom: 2px solid var(--stic-border); text-align: left;">
                            <th style="padding: 0.75rem;">ថ្ងៃ & ម៉ោង</th>
                            <th style="padding: 0.75rem;">{{ __('messages.classes') }}</th>
                            <th style="padding: 0.75rem;">{{ __('messages.subject') }} & {{ __('messages.teachers') }}</th>
                            <th style="padding: 0.75rem;">{{ __('messages.rooms') }}</th>
                            <th style="padding: 0.75rem; text-align: right;">{{ __('messages.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($schedules as $sch)
                            @php $schMeta = $recordRowMeta($sch, 'schedule'); @endphp
                            <tr id="row-schedule-{{ $sch->id }}" class="{{ $schMeta['rowClass'] }}" @if($schMeta['isHighlighted']) data-highlighted-row="1" @endif style="border-bottom: 1px solid var(--stic-border); font-size: 0.88rem;">
                                <td style="padding: 0.75rem; white-space: nowrap;">
                                    <strong>{{ __('messages.' . $sch->day_of_week) }}</strong>
                                    @if ($schMeta['isHighlighted'])
                                        <span class="badge {{ $schMeta['hlAction'] === 'created' ? 'badge-just-created' : 'badge-just-updated' }}">
                                            {{ $schMeta['hlAction'] === 'created' ? __('messages.just_created') : __('messages.just_updated') }}
                                        </span>
                                    @endif
                                    <div style="display: flex; align-items: center; gap: 4px; margin-top: 3px; flex-wrap: wrap;">
                                        @if($sch->start_time && $sch->end_time)
                                            <span class="adm-badge-blue" style="font-size: 0.76rem; padding: 0.15rem 0.45rem; border-radius: 4px; font-weight: 600;">
                                                {{ $sch->formatted_time_range }}
                                            </span>
                                        @endif
                                        <span class="badge" style="background: var(--stic-surface-muted); color: var(--stic-muted); font-size: 0.73rem; padding: 0.15rem 0.45rem;">
                                            {{ __('messages.shift_' . $sch->shift) }}
                                        </span>
                                    </div>
                                </td>
                                <td style="padding: 0.75rem;">
                                    <div style="font-weight: 700; color: var(--stic-text);">{{ $sch->schoolClass->name_kh ?? $sch->schoolClass->name }}</div>
                                    <div style="display: flex; align-items: center; gap: 4px; margin-top: 3px; flex-wrap: wrap;">
                                        @if ($sch->schoolClass?->department?->code)
                                            <span class="badge adm-badge-blue" style=" font-size: 0.72rem; padding: 0.12rem 0.45rem;">
                                                {{ $sch->schoolClass->department->code }}
                                            </span>
                                        @endif
                                        @if ($selectedScheduleTermParam === 'all' && $sch->academicTerm)
                                            <span class="badge" style="background: var(--stic-surface-muted); color: var(--stic-muted); font-size: 0.72rem; padding: 0.12rem 0.45rem;">
                                                {{ $sch->academicTerm->display_name }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding: 0.75rem;">
                                    <div style="font-weight: 700; color: var(--stic-text);">{{ $sch->subject }}</div>
                                    <div style="font-size: 0.8rem; color: var(--stic-muted); margin-top: 2px;">
                                        {{ $sch->teacher->name ?? '-' }}
                                    </div>
                                    @if ($schMeta['timeFormatted'])
                                        <div class="row-timestamp-meta {{ $schMeta['isEdited'] ? 'is-edited' : 'is-created' }}">
                                            {{ $schMeta['timeLabel'] }}: {{ $schMeta['timeFormatted'] }}
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 0.75rem;">
                                    @if ($sch->roomRelation)
                                        <div style="font-weight: 600; color: var(--stic-text);">{{ $sch->roomRelation->name }}</div>
                                        @if ($sch->roomRelation->name_kh && $sch->roomRelation->name_kh !== $sch->roomRelation->name)
                                            <div style="font-size: 0.76rem; color: var(--stic-muted);">{{ $sch->roomRelation->name_kh }}</div>
                                        @endif
                                    @else
                                        <span style="font-weight: 600; color: var(--stic-text);">{{ $sch->room ?? 'N/A' }}</span>
                                    @endif
                                </td>
                                <td style="padding: 0.75rem; text-align: right; white-space: nowrap;">
                                    <button
                                        type="button"
                                        class="btn btn-sm edit-schedule-btn"
                                        style="background: #f59e0b; color: #ffffff; border-radius: 4px; padding: 0.3rem 0.65rem; font-size: 0.8rem; margin-right: 4px;"
                                        data-action="{{ route('admin.schedules.update', $sch) }}"
                                        data-schedule-id="{{ $sch->id }}"
                                        data-term-id="{{ $sch->academic_term_id ?? '' }}"
                                        data-class-id="{{ $sch->class_id }}"
                                        data-class-name="{{ $sch->schoolClass->name_kh ?? $sch->schoolClass->name }}"
                                        data-teacher-id="{{ $sch->teacher_id }}"
                                        data-subject="{{ $sch->subject }}"
                                        data-day="{{ $sch->day_of_week }}"
                                        data-shift="{{ $sch->shift }}"
                                        data-start-time="{{ $sch->start_time ? substr($sch->start_time, 0, 5) : '' }}"
                                        data-end-time="{{ $sch->end_time ? substr($sch->end_time, 0, 5) : '' }}"
                                        data-room-id="{{ $sch->room_id ?? '' }}"
                                        data-room="{{ $sch->room ?? '' }}"
                                    >
                                        {{ __('messages.edit') }}
                                    </button>
                                    <form action="{{ route('admin.schedules.destroy', $sch) }}" method="POST" onsubmit="return confirm('{{ __('messages.confirm_delete') }}');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm" style="background: #ea4335; color: #ffffff; border-radius: 4px; padding: 0.3rem 0.65rem; font-size: 0.8rem;">
                                            {{ __('messages.delete') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 2.5rem; text-align: center; color: #94a3b8;">
                                    {{ __('messages.empty_data') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1rem;">
                {{ $schedules->appends(array_merge(request()->query(), ['tab' => 'schedules']))->fragment('schedules')->links() }}
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 8: ROOMS & FACILITIES MANAGEMENT       -->
    <!-- ========================================== -->
    <div id="panel-rooms" class="admin-panel hidden">
        <!-- Section Header with Title & Add New Button -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2 style="font-size: 1.3rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                    {{ __('messages.rooms') }} ({{ $rooms->count() }})
                </h2>
                <p style="font-size: 0.88rem; color: var(--stic-muted); margin-top: 0.2rem;">
                    បញ្ជីបន្ទប់រៀន បន្ទប់ពិសោធន៍ និងរោងជាងបច្ចេកទេស
                </p>
            </div>
            <button type="button" class="btn btn-primary toggle-create-btn" data-target="create-room-card" style="display: inline-flex; align-items: center; gap: 6px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>{{ __('messages.create') }} {{ __('messages.rooms') }}</span>
            </button>
        </div>

        <!-- Collapsible Create Room Form -->
        <div id="create-room-card" class="card collapsible-form-card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px; margin-bottom: 1.5rem; border: 1px solid var(--stic-border); box-shadow: 0 4px 12px rgba(48, 58, 152, 0.06); {{ $errors->hasAny(['name', 'name_kh', 'building', 'floor', 'capacity', 'room_type']) ? 'display: block;' : 'display: none;' }}">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--stic-border);">
                <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                    {{ __('messages.create') }} {{ __('messages.rooms') }}
                </h3>
            </div>
            <form action="{{ route('admin.rooms.store') }}" method="POST">
                @csrf
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label for="room_name_code" class="form-label">{{ __('messages.room_name') }} (Code/Name) *</label>
                        <input type="text" name="name" id="room_name_code" class="form-control" required placeholder="ឧ. Room 101, Lab 1" value="{{ old('name') }}">
                    </div>

                    <div class="form-group">
                        <label for="room_name_khmer" class="form-label">{{ __('messages.room_name_kh') }}</label>
                        <input type="text" name="name_kh" id="room_name_khmer" class="form-control" placeholder="ឧ. បន្ទប់ ១០១, បន្ទប់ពិសោធន៍ ១" value="{{ old('name_kh') }}">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-top: 0.75rem;">
                    <div class="form-group">
                        <label for="room_bld" class="form-label">{{ __('messages.building') }}</label>
                        <input type="text" name="building" id="room_bld" class="form-control" placeholder="ឧ. Building A" value="{{ old('building') }}">
                    </div>
                    <div class="form-group">
                        <label for="room_flr" class="form-label">{{ __('messages.floor') }}</label>
                        <input type="text" name="floor" id="room_flr" class="form-control" placeholder="ឧ. 1, 2" value="{{ old('floor') }}">
                    </div>
                    <div class="form-group">
                        <label for="room_cap" class="form-label">{{ __('messages.capacity') }}</label>
                        <input type="number" name="capacity" id="room_cap" class="form-control" value="{{ old('capacity', 35) }}" min="1" max="500">
                    </div>
                    <div class="form-group">
                        <label for="room_tp" class="form-label">{{ __('messages.room_type') }} *</label>
                        <input
                            type="text"
                            name="room_type"
                            id="room_tp"
                            list="room_type_suggestions"
                            class="form-control"
                            required
                            maxlength="100"
                            placeholder="{{ __('messages.room_type_placeholder') }}"
                            value="{{ old('room_type') }}"
                        >
                        <datalist id="room_type_suggestions">
                            <option value="{{ __('messages.room_type_lecture') }}"></option>
                            <option value="{{ __('messages.room_type_lab') }}"></option>
                            <option value="{{ __('messages.room_type_workshop') }}"></option>
                            <option value="{{ __('messages.room_type_hall') }}"></option>
                        </datalist>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
                    <button type="button" class="btn btn-secondary close-create-btn" data-target="create-room-card">
                        {{ __('messages.cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary">
                        {{ __('messages.save') }} {{ __('messages.rooms') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Collapsible Edit Room Form -->
        <div id="edit-room-card" class="card collapsible-form-card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px; margin-bottom: 1.5rem; border: 1px solid rgba(245, 158, 11, 0.45); box-shadow: 0 4px 12px rgba(217, 119, 6, 0.08); display: none;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--stic-border);">
                <h3 style="font-size: 1.1rem; font-weight: 700; color: #b45309; margin: 0;">
                    {{ __('messages.edit_room') }}
                    <span id="edit-room-target-label" class="edit-target-pill" style="display: none;"></span>
                </h3>
            </div>
            <form id="edit-room-form" action="#" method="POST">
                @csrf
                @method('PUT')
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label for="edit_room_name" class="form-label">{{ __('messages.room_name') }} (Code/Name) *</label>
                        <input type="text" name="name" id="edit_room_name" class="form-control" required maxlength="50">
                    </div>

                    <div class="form-group">
                        <label for="edit_room_name_kh" class="form-label">{{ __('messages.room_name_kh') }}</label>
                        <input type="text" name="name_kh" id="edit_room_name_kh" class="form-control" maxlength="100">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 1rem; margin-top: 0.75rem;">
                    <div class="form-group">
                        <label for="edit_room_building" class="form-label">{{ __('messages.building') }}</label>
                        <input type="text" name="building" id="edit_room_building" class="form-control" maxlength="50">
                    </div>
                    <div class="form-group">
                        <label for="edit_room_floor" class="form-label">{{ __('messages.floor') }}</label>
                        <input type="text" name="floor" id="edit_room_floor" class="form-control" maxlength="20">
                    </div>
                    <div class="form-group">
                        <label for="edit_room_capacity" class="form-label">{{ __('messages.capacity') }}</label>
                        <input type="number" name="capacity" id="edit_room_capacity" class="form-control" min="1" max="500">
                    </div>
                    <div class="form-group">
                        <label for="edit_room_type" class="form-label">{{ __('messages.room_type') }} *</label>
                        <input
                            type="text"
                            name="room_type"
                            id="edit_room_type"
                            list="room_type_suggestions"
                            class="form-control"
                            required
                            maxlength="100"
                            placeholder="{{ __('messages.room_type_placeholder') }}"
                        >
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
                    <button type="button" class="btn btn-secondary" id="cancel-edit-room-btn">
                        {{ __('messages.cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary">
                        {{ __('messages.update') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Rooms Table (Full-Width 100%) -->
        <div class="card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px;">
            <div style="overflow-x: auto; width: 100%;">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--stic-surface-muted); border-bottom: 2px solid var(--stic-border); text-align: left;">
                            <th style="padding: 0.75rem;">{{ __('messages.rooms') }}</th>
                            <th style="padding: 0.75rem;">{{ __('messages.building') }} & ជាន់</th>
                            <th style="padding: 0.75rem;">{{ __('messages.room_type') }}</th>
                            <th style="padding: 0.75rem;">{{ __('messages.capacity') }}</th>
                            <th style="padding: 0.75rem;">{{ __('messages.room_schedule_slots_header') }}</th>
                            <th style="padding: 0.75rem; text-align: right;">{{ __('messages.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rooms as $r)
                            @php $roomMeta = $recordRowMeta($r, 'room'); @endphp
                            <tr id="row-room-{{ $r->id }}" class="{{ $roomMeta['rowClass'] }}" @if($roomMeta['isHighlighted']) data-highlighted-row="1" @endif style="border-bottom: 1px solid var(--stic-border); font-size: 0.88rem;">
                                <td style="padding: 0.75rem;">
                                    <div>
                                        <strong>{{ $r->name }}</strong>
                                        @if ($roomMeta['isHighlighted'])
                                            <span class="badge {{ $roomMeta['hlAction'] === 'created' ? 'badge-just-created' : 'badge-just-updated' }}">
                                                {{ $roomMeta['hlAction'] === 'created' ? __('messages.just_created') : __('messages.just_updated') }}
                                            </span>
                                        @endif
                                    </div>
                                    @if($r->name_kh && $r->name_kh !== $r->name)
                                        <div style="font-size: 0.78rem; color: var(--stic-muted);">{{ $r->name_kh }}</div>
                                    @endif
                                    @if ($roomMeta['timeFormatted'])
                                        <div class="row-timestamp-meta {{ $roomMeta['isEdited'] ? 'is-edited' : 'is-created' }}">
                                            {{ $roomMeta['timeLabel'] }}: {{ $roomMeta['timeFormatted'] }}
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 0.75rem;">
                                    {{ $r->building ?? '-' }} (ជាន់ {{ $r->floor ?? '-' }})
                                </td>
                                <td style="padding: 0.75rem;">
                                    <span class="badge adm-badge-blue" style=" font-size: 0.78rem;">
                                        {{ ucfirst($r->room_type) }}
                                    </span>
                                </td>
                                <td style="padding: 0.75rem;">
                                    {{ $r->capacity }} នាក់
                                </td>
                                <td style="padding: 0.75rem;">
                                    <span class="badge" style="background: var(--stic-surface-muted); color: var(--stic-muted);">
                                        {{ $r->schedules_count }} {{ __('messages.schedule_slots_unit') }}
                                    </span>
                                </td>
                                <td style="padding: 0.75rem; text-align: right; white-space: nowrap;">
                                    <button
                                        type="button"
                                        class="btn btn-sm edit-room-btn"
                                        style="background: #f59e0b; color: #ffffff; border-radius: 4px; padding: 0.3rem 0.65rem; font-size: 0.8rem; margin-right: 4px;"
                                        data-action="{{ route('admin.rooms.update', $r) }}"
                                        data-name="{{ $r->name }}"
                                        data-name-kh="{{ $r->name_kh ?? '' }}"
                                        data-building="{{ $r->building ?? '' }}"
                                        data-floor="{{ $r->floor ?? '' }}"
                                        data-capacity="{{ $r->capacity ?? 35 }}"
                                        data-room-type="{{ $r->room_type }}"
                                    >
                                        {{ __('messages.edit') }}
                                    </button>
                                    <form action="{{ route('admin.rooms.destroy', $r) }}" method="POST" onsubmit="return confirm('{{ __('messages.confirm_delete') }}');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm" style="background: #ea4335; color: #ffffff; border-radius: 4px; padding: 0.3rem 0.65rem; font-size: 0.8rem;">
                                            {{ __('messages.delete') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 2.5rem; text-align: center; color: #94a3b8;">
                                    {{ __('messages.empty_data') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 9: ANNOUNCEMENTS MANAGEMENT            -->
    <!-- ========================================== -->
    <div id="panel-announcements" class="admin-panel hidden">
        <!-- Section Header with Title & Add New Button -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h2 style="font-size: 1.3rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                    {{ __('messages.official_announcements') }} ({{ $allAnnouncements->total() }})
                </h2>
                <p style="font-size: 0.88rem; color: var(--stic-muted); margin-top: 0.2rem;">
                    ផ្សាយសេចក្តីជូនដំណឹងផ្លូវការ ជាមួយប្រព័ន្ធបន្លឺសំឡេង និងផ្ញើ Alert ទៅកាន់ Browser និងទូរស័ព្ទដៃ
                </p>
            </div>
            <button type="button" class="btn btn-primary toggle-create-btn" data-target="create-announcement-card" style="display: inline-flex; align-items: center; gap: 6px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                <span>ផ្សាយសេចក្តីជូនដំណឹងថ្មី</span>
            </button>
        </div>

        <!-- Quick Share Banner shown immediately after publishing/updating an announcement -->
        @if (is_array($quickShareAnnouncement) && !empty($quickShareAnnouncement['text']))
            <div id="quick-share-announcement-card" class="card p2-quick-share" style="padding: 1.15rem 1.35rem; border-radius: 10px; margin-bottom: 1.25rem; border-left: 4px solid #0284c7; max-width: 100%;">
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
                        <button type="button" class="btn btn-sm btn-secondary copy-ann-btn" data-share-text="{{ $quickShareAnnouncement['text'] }}">
                            {{ __('messages.copy_message') }}
                        </button>
                        <button type="button" class="btn btn-sm telegram-ann-btn" style="background: #0088cc; color: #ffffff;" data-share-text="{{ $quickShareAnnouncement['text'] }}">
                            {{ __('messages.open_telegram_share') }}
                        </button>
                    </div>
                </div>
                <pre class="p2-quick-share-pre">{{ $quickShareAnnouncement['text'] }}</pre>
            </div>
        @endif

        <!-- Collapsible Create Announcement Form -->
        <div id="create-announcement-card" class="card collapsible-form-card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px; margin-bottom: 1.5rem; border: 1px solid var(--stic-border); box-shadow: 0 4px 12px rgba(48, 58, 152, 0.06); {{ $errors->hasAny(['title', 'content', 'target_type', 'target_id']) ? 'display: block;' : 'display: none;' }}">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--stic-border);">
                <div>
                    <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                        ផ្សាយសេចក្តីជូនដំណឹងថ្មី (Publish Announcement)
                    </h3>
                    <p style="font-size: 0.82rem; color: var(--stic-muted); margin: 0.2rem 0 0 0;">
                        រាល់ដំណឹងដែលបានផ្សាយ នឹងបន្លឺសំឡេងរោទិ៍ និងលោតផ្ទាំង Alert លើ Browser កុំព្យូទ័រ និងទូរស័ព្ទដៃសិស្ស/គ្រូ
                    </p>
                </div>
            </div>

            <form action="{{ route('admin.announcements.store') }}" method="POST">
                @csrf
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label for="ann-title" class="form-label">{{ __('messages.announcement_title') }} *</label>
                        <input type="text" id="ann-title" name="title" class="form-control" required maxlength="255" placeholder="ឧ. សេចក្តីជូនដំណឹងស្តីពីការឈប់សម្រាកបុណ្យចូលឆ្នាំ..." value="{{ old('title') }}">
                    </div>

                    <div class="form-group">
                        <label for="ann-target-type" class="form-label">{{ __('messages.target_audience') }} *</label>
                        <select id="ann-target-type" name="target_type" class="form-control" required>
                            <option value="public" {{ old('target_type') == 'public' ? 'selected' : '' }}>សាធារណៈ (ទំព័រដើម & ទាំងអស់គ្នា)</option>
                            <option value="all_students" {{ old('target_type') == 'all_students' ? 'selected' : '' }}>សិស្ស/និស្សិតទាំងអស់ (All Students)</option>
                            <option value="all_teachers" {{ old('target_type') == 'all_teachers' ? 'selected' : '' }}>គ្រូបង្រៀនទាំងអស់ (All Teachers)</option>
                            <option value="dept_students" {{ old('target_type') == 'dept_students' ? 'selected' : '' }}>តាមដេប៉ាតឺម៉ង់ (Department)</option>
                            <option value="class" {{ old('target_type') == 'class' ? 'selected' : '' }}>តាមថ្នាក់រៀនជាក់លាក់ (Specific Class)</option>
                        </select>
                    </div>

                    <div class="form-group" id="ann-target-id-group">
                        <label for="ann-target-id" class="form-label">ជ្រើសរើស ដេប៉ាតឺម៉ង់ ឬ ថ្នាក់រៀន (Target ID)</label>
                        <select id="ann-target-id" name="target_id" class="form-control">
                            <option value="">-- ជ្រើសរើស (បើជ្រើសរើសតាមដេប៉ាតឺម៉ង់/ថ្នាក់) --</option>
                            <optgroup label="ដេប៉ាតឺម៉ង់ (Departments)">
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ old('target_id') == $dept->id ? 'selected' : '' }}>
                                        {{ $dept->code }} - {{ $dept->name_kh ?? $dept->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                            <optgroup label="ថ្នាក់រៀន (Classes)">
                                @foreach ($classes as $c)
                                    <option value="{{ $c->id }}" {{ old('target_id') == $c->id ? 'selected' : '' }}>
                                        {{ $c->name_kh ?? $c->name }} ({{ $c->department->code }})
                                    </option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 0.5rem;">
                    <label for="ann-content" class="form-label">{{ __('messages.announcement_content') }} *</label>
                    <textarea id="ann-content" name="content" class="form-control" rows="4" required placeholder="សរសេរខ្លឹមសារលម្អិតនៃសេចក្តីជូនដំណឹងនៅទីនេះ...">{{ old('content') }}</textarea>
                </div>

                <!-- Multi-Channel Alerts Notification Options -->
                <div style="background: var(--stic-surface-muted); padding: 1rem; border-radius: 8px; border: 1px solid var(--stic-border); margin-top: 1rem;">
                    <h4 style="font-size: 0.92rem; font-weight: 700; color: var(--stic-text); margin: 0 0 0.5rem 0;">
                        ជម្រើសនៃការបញ្ជូន Alerts ទៅកាន់អ្នកប្រើប្រាស់ (Alert Delivery Channels)
                    </h4>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                        <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer;">
                            <input type="checkbox" name="send_telegram" value="1" checked style="margin-top: 3px;">
                            <div>
                                <strong style="font-size: 0.88rem; color: var(--stic-text);">ផ្ញើការជូនដំណឹងបន្ទាន់ទៅកាន់ទូរស័ព្ទដៃតាម Telegram (Phone Alert)</strong>
                                <p style="font-size: 0.78rem; color: var(--stic-muted); margin: 0;">
                                    ប្រព័ន្ធនឹងបញ្ជូនដំណឹងនេះភ្លាមៗទៅកាន់ Telegram Channel/Group ផ្លូវការរបស់វិទ្យាស្ថាន ដែលនឹងបន្លឺសំឡេងរោទិ៍ Push Notification ផ្ទាល់លើទូរស័ព្ទដៃ។
                                </p>
                            </div>
                        </label>
                        <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer;">
                            <input type="checkbox" name="send_browser_alert" value="1" checked style="margin-top: 3px;">
                            <div>
                                <strong style="font-size: 0.88rem; color: var(--stic-text);">បញ្ជូនការជូនដំណឹងលើ Browser & Computer (Web Notification Alert)</strong>
                                <p style="font-size: 0.78rem; color: var(--stic-muted); margin: 0;">
                                    បន្លឺសំឡេង Harmonic Chime និងលោតផ្ទាំង Notification Alert លើ Browser របស់សិស្ស និងគ្រូដែលកំពុងបើកប្រព័ន្ធ STIC Info។
                                </p>
                            </div>
                        </label>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-top: 1.25rem;">
                    <div style="display: inline-flex; flex-wrap: wrap; gap: 0.5rem;">
                        <button type="button" id="create-ann-copy-btn" class="btn btn-sm btn-outline">
                            {{ __('messages.copy_message') }}
                        </button>
                        <button type="button" id="create-ann-telegram-btn" class="btn btn-sm" style="background: #0088cc; color: #ffffff;">
                            {{ __('messages.open_telegram_share') }}
                        </button>
                    </div>
                    <div style="display: inline-flex; flex-wrap: wrap; gap: 0.75rem;">
                        <button type="button" class="btn btn-secondary close-create-btn" data-target="create-announcement-card">
                            {{ __('messages.cancel') }}
                        </button>
                        <button type="submit" class="btn btn-primary">
                            ផ្សាយដំណឹង & បញ្ជូន Alerts
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Collapsible Edit Announcement Form -->
        <div id="edit-announcement-card" class="card collapsible-form-card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px; margin-bottom: 1.5rem; border: 1px solid rgba(245, 158, 11, 0.45); box-shadow: 0 4px 12px rgba(217, 119, 6, 0.08); display: none;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--stic-border);">
                <h3 style="font-size: 1.1rem; font-weight: 700; color: #b45309; margin: 0;">
                    {{ __('messages.edit_announcement') }}
                    <span id="edit-ann-target-label" class="edit-target-pill" style="display: none;"></span>
                </h3>
            </div>

            <form id="edit-announcement-form" action="#" method="POST">
                @csrf
                @method('PUT')
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label for="edit_ann_title" class="form-label">{{ __('messages.announcement_title') }} *</label>
                        <input type="text" id="edit_ann_title" name="title" class="form-control" required maxlength="255">
                    </div>

                    <div class="form-group">
                        <label for="edit_ann_target_type" class="form-label">{{ __('messages.target_audience') }} *</label>
                        <select id="edit_ann_target_type" name="target_type" class="form-control" required>
                            <option value="public">សាធារណៈ (ទំព័រដើម & ទាំងអស់គ្នា)</option>
                            <option value="all_students">សិស្ស/និស្សិតទាំងអស់ (All Students)</option>
                            <option value="all_teachers">គ្រូបង្រៀនទាំងអស់ (All Teachers)</option>
                            <option value="dept_students">តាមដេប៉ាតឺម៉ង់សិស្ស (Dept Students)</option>
                            <option value="dept_teachers">តាមដេប៉ាតឺម៉ង់គ្រូ (Dept Teachers)</option>
                            <option value="class">តាមថ្នាក់រៀនជាក់លាក់ (Specific Class)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_ann_target_id" class="form-label">ដេប៉ាតឺម៉ង់ ឬ ថ្នាក់រៀនគោលដៅ (Target ID)</label>
                        <select id="edit_ann_target_id" name="target_id" class="form-control">
                            <option value="">-- គ្មាន / គ្រប់គ្នា --</option>
                            <optgroup label="ដេប៉ាតឺម៉ង់ (Departments)">
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->code }} - {{ $dept->name_kh ?? $dept->name }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="ថ្នាក់រៀន (Classes)">
                                @foreach ($classes as $c)
                                    <option value="{{ $c->id }}">{{ $c->name_kh ?? $c->name }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 0.5rem;">
                    <label for="edit_ann_content" class="form-label">{{ __('messages.announcement_content') }} *</label>
                    <textarea id="edit_ann_content" name="content" class="form-control" rows="4" required></textarea>
                </div>

                <div style="margin-top: 0.75rem; padding: 0.75rem; background: var(--stic-surface-muted); border: 1px solid var(--stic-border); border-radius: 8px;">
                    <label style="display: flex; align-items: flex-start; gap: 0.5rem; cursor: pointer; margin: 0;">
                        <input type="checkbox" id="edit_ann_send_telegram" name="send_telegram" value="1" style="margin-top: 3px;">
                        <span>
                            <strong style="font-size: 0.88rem; color: var(--stic-text);">{{ __('messages.resend_telegram_announcement') }}</strong>
                            <span style="display: block; font-size: 0.78rem; color: var(--stic-muted);">{{ __('messages.resend_telegram_announcement_hint') }}</span>
                        </span>
                    </label>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1rem;">
                    <button type="button" class="btn btn-secondary" id="cancel-edit-ann-btn">
                        {{ __('messages.cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary">
                        {{ __('messages.update') }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Announcements Table (Full-Width 100%) -->
        <div class="card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px;">
            <div style="overflow-x: auto; width: 100%;">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--stic-surface-muted); border-bottom: 2px solid var(--stic-border); text-align: left;">
                            <th style="padding: 0.75rem;">ចំណងជើងដំណឹង</th>
                            <th style="padding: 0.75rem;">ទស្សនិកជនគោលដៅ</th>
                            <th style="padding: 0.75rem;">ផ្សាយដោយ</th>
                            <th style="padding: 0.75rem;">ស្ថានភាព Telegram Alert</th>
                            <th style="padding: 0.75rem;">កាលបរិច្ឆេទ</th>
                            <th style="padding: 0.75rem; text-align: right;">{{ __('messages.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($allAnnouncements as $ann)
                            @php
                                $annMeta = $recordRowMeta($ann, 'announcement');
                                $annAudience = match ($ann->target_type) {
                                    'class' => ($cObj = $classLookup->get($ann->target_id)) ? ($cObj->name_kh ?? $cObj->name) : 'តាមថ្នាក់រៀន',
                                    'dept_students' => ($dObj = $deptLookup->get($ann->target_id)) ? (($dObj->name_kh ?? $dObj->name) . ' (សិស្ស)') : 'តាមដេប៉ាតឺម៉ង់ (សិស្ស)',
                                    'dept_teachers' => ($dObj = $deptLookup->get($ann->target_id)) ? (($dObj->name_kh ?? $dObj->name) . ' (គ្រូ)') : 'តាមដេប៉ាតឺម៉ង់ (គ្រូ)',
                                    'all_students' => 'សិស្ស/និស្សិតទាំងអស់',
                                    'all_teachers' => 'គ្រូបង្រៀនទាំងអស់',
                                    default => 'សាធារណៈ (ទាំងអស់គ្នា)',
                                };
                                $annTimeStr = ($ann->updated_at ?? $ann->created_at)?->timezone('Asia/Phnom_Penh')->format('d/m/Y g:i A') ?? '';
                                $annShareText = "សេចក្ដីជូនដំណឹង — STIC Info\n"
                                    . "--------------------\n"
                                    . "ចំណងជើង៖ {$ann->title}\n"
                                    . "គោលដៅ៖ {$annAudience}\n\n"
                                    . strip_tags((string) $ann->content) . "\n\n"
                                    . "--------------------\n"
                                    . "ផ្សាយដោយ៖ " . ($ann->author ? $ann->author->name : 'Admin STIC') . ($annTimeStr !== '' ? " · {$annTimeStr}" : '');
                            @endphp
                            <tr id="row-announcement-{{ $ann->id }}" class="{{ $annMeta['rowClass'] }}" @if($annMeta['isHighlighted']) data-highlighted-row="1" @endif style="border-bottom: 1px solid var(--stic-border); font-size: 0.88rem;">
                                <td style="padding: 0.75rem; max-width: 320px;">
                                    <div style="font-weight: 700; color: var(--stic-text);">
                                        {{ $ann->title }}
                                        @if ($annMeta['isHighlighted'])
                                            <span class="badge {{ $annMeta['hlAction'] === 'created' ? 'badge-just-created' : 'badge-just-updated' }}">
                                                {{ $annMeta['hlAction'] === 'created' ? __('messages.just_created') : __('messages.just_updated') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.8rem; color: var(--stic-muted); margin-top: 2px; line-height: 1.4;">
                                        {{ Str::limit(strip_tags($ann->content), 90) }}
                                    </div>
                                </td>
                                <td style="padding: 0.75rem;">
                                    <span class="badge adm-badge-blue" style="">
                                        {{ ucfirst($ann->target_type) }}
                                    </span>
                                </td>
                                <td style="padding: 0.75rem;">
                                    {{ $ann->author ? $ann->author->name : 'Admin' }}
                                </td>
                                <td style="padding: 0.75rem;">
                                    @if ($ann->is_telegram_sent)
                                        <span class="badge adm-badge-green" style="">
                                            ផ្ញើជោគជ័យ
                                        </span>
                                    @else
                                        <span class="badge" style="background: var(--stic-surface-muted); color: var(--stic-muted);">
                                            មិនទាន់ផ្ញើ/ធម្មតា
                                        </span>
                                    @endif
                                </td>
                                <td style="padding: 0.75rem; white-space: nowrap;">
                                    <div class="row-timestamp-meta is-created" style="margin-top: 0;">
                                        {{ __('messages.created_at_short') }}: {{ $ann->created_at->timezone('Asia/Phnom_Penh')->format('d/m/Y g:i A') }}
                                    </div>
                                    @if ($annMeta['isEdited'] && $annMeta['timeFormatted'])
                                        <div style="margin-top: 3px;">
                                            <span class="row-timestamp-meta is-edited" style="margin-top: 0;">
                                                {{ __('messages.updated_at_short') }}: {{ $annMeta['timeFormatted'] }}
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 0.75rem; text-align: right; white-space: nowrap;">
                                    <button
                                        type="button"
                                        class="btn btn-sm copy-ann-btn"
                                        style="background: var(--stic-surface-muted); color: var(--stic-text); border-radius: 4px; padding: 0.3rem 0.6rem; font-size: 0.78rem; margin-right: 4px;"
                                        data-share-text="{{ $annShareText }}"
                                    >
                                        {{ __('messages.copy_message') }}
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-sm telegram-ann-btn"
                                        style="background: #0088cc; color: #ffffff; border-radius: 4px; padding: 0.3rem 0.6rem; font-size: 0.78rem; margin-right: 4px;"
                                        data-share-text="{{ $annShareText }}"
                                    >
                                        Telegram
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-sm edit-ann-btn"
                                        style="background: #f59e0b; color: #ffffff; border-radius: 4px; padding: 0.3rem 0.65rem; font-size: 0.8rem; margin-right: 4px;"
                                        data-action="{{ route('admin.announcements.update', $ann) }}"
                                        data-title="{{ $ann->title }}"
                                        data-content="{{ $ann->content }}"
                                        data-target-type="{{ $ann->target_type }}"
                                        data-target-id="{{ $ann->target_id ?? '' }}"
                                    >
                                        {{ __('messages.edit') }}
                                    </button>
                                    <form action="{{ route('admin.announcements.destroy', $ann) }}" method="POST" onsubmit="return confirm('តើអ្នកពិតជាចង់លុបសេចក្តីជូនដំណឹងនេះមែនទេ?');" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm" style="background: #ea4335; color: #ffffff; border-radius: 4px; padding: 0.3rem 0.65rem; font-size: 0.8rem;">
                                            {{ __('messages.delete') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 2.5rem; text-align: center; color: #94a3b8;">
                                    {{ __('messages.no_public_announcements') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1rem;">
                {{ $allAnnouncements->appends(array_merge(request()->query(), ['tab' => 'announcements']))->fragment('announcements')->links() }}
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAB 10: AUDIT LOGS TRAIL                   -->
    <!-- ========================================== -->
    <div id="panel-audit-logs" class="admin-panel hidden">
        <div class="card" style="background: var(--stic-surface); padding: 1.5rem; border-radius: 10px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.5rem;">
                <div>
                    <h2 style="font-size: 1.25rem; font-weight: 700; color: var(--stic-text); margin: 0;">
                        កំណត់ត្រាសវនកម្មប្រព័ន្ធ (Immutable Audit Logs Trail)
                    </h2>
                    <p style="font-size: 0.88rem; color: var(--stic-muted); margin-top: 0.2rem;">
                        កត់ត្រារាល់សកម្មភាពរដ្ឋបាលសំខាន់ៗ រក្សាទុកអចិន្ត្រៃយ៍ គ្មាន Soft Delete គ្មាន Update
                    </p>
                </div>
                <span class="badge" style="background: var(--stic-surface-muted); color: var(--stic-muted); font-size: 0.82rem;">
                    {{ $auditLogs->total() }} កំណត់ត្រាសរុប
                </span>
            </div>

            <div style="overflow-x: auto; width: 100%;">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--stic-surface-muted); border-bottom: 2px solid var(--stic-border); text-align: left;">
                            <th style="padding: 0.75rem;">កាលបរិច្ឆេទ (Phnom Penh)</th>
                            <th style="padding: 0.75rem;">Action Event</th>
                            <th style="padding: 0.75rem;">អ្នកធ្វើសកម្មភាព (Actor)</th>
                            <th style="padding: 0.75rem;">IP Address</th>
                            <th style="padding: 0.75rem;">ព័ត៌មានលម្អិត (Sanitized Details)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($auditLogs as $log)
                            <tr style="border-bottom: 1px solid var(--stic-border); font-size: 0.88rem;">
                                <td style="padding: 0.75rem; white-space: nowrap; color: var(--stic-muted);">
                                    {{ $log->created_at->timezone('Asia/Phnom_Penh')->format('d/m/Y g:i:s A') }}
                                </td>
                                <td style="padding: 0.75rem;">
                                    <span class="badge" style="background: var(--stic-surface-muted); color: var(--stic-text); font-family: monospace; font-size: 0.8rem;">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td style="padding: 0.75rem; font-weight: 600;">
                                    {{ $log->user ? $log->user->name : 'System/Guest' }}
                                </td>
                                <td style="padding: 0.75rem; font-family: monospace; font-size: 0.82rem; color: var(--stic-muted);">
                                    {{ $log->ip_address ?? '-' }}
                                </td>
                                <td style="padding: 0.75rem; font-size: 0.82rem; color: var(--stic-text);">
                                    @if ($log->details)
                                        <code>{{ json_encode($log->details, JSON_UNESCAPED_UNICODE) }}</code>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 2.5rem; text-align: center; color: #94a3b8;">
                                    {{ __('messages.empty_data') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1rem;">
                {{ $auditLogs->appends(array_merge(request()->query(), ['tab' => 'audit-logs']))->fragment('audit-logs')->links() }}
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    function markEditingRow(btn) {
        document.querySelectorAll('tr.row-editing-active').forEach(function (tr) {
            tr.classList.remove('row-editing-active');
        });
        const row = btn.closest('tr');
        if (row) {
            row.classList.add('row-editing-active');
        }
    }

    function clearEditingRow() {
        document.querySelectorAll('tr.row-editing-active').forEach(function (tr) {
            tr.classList.remove('row-editing-active');
        });
    }

    @php
        $availDayLabels = collect($days)->mapWithKeys(fn ($d) => [$d => __('messages.' . $d)])->all();
        $availShiftLabels = [
            'morning' => __('messages.shift_morning'),
            'afternoon' => __('messages.shift_afternoon'),
            'evening' => __('messages.shift_evening'),
        ];
        $availTexts = [
            'newLabel' => __('messages.teacher_status_new_unassigned'),
            'availLabel' => __('messages.teacher_status_available'),
            'busyLabel' => __('messages.teacher_status_busy'),
            'weeklyTitle' => __('messages.teacher_weekly_schedule_title'),
            'noSchedulesYet' => __('messages.teacher_no_schedules_yet'),
            'noMatching' => __('messages.teacher_no_matching_filter'),
            'otherSameDay' => __('messages.teacher_other_slots_same_day'),
            'allLabel' => __('messages.teacher_filter_all'),
        ];
    @endphp
    const teacherAvailData = {{ \Illuminate\Support\Js::from($teacherAvailabilityData) }};
    const availDayLabels = {{ \Illuminate\Support\Js::from($availDayLabels) }};
    const availShiftLabels = {{ \Illuminate\Support\Js::from($availShiftLabels) }};
    const availTexts = {{ \Illuminate\Support\Js::from($availTexts) }};

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatTime12h(hhmm) {
        if (!hhmm || !hhmm.includes(':')) {
            return hhmm || '';
        }
        const parts = hhmm.split(':');
        const h24 = parseInt(parts[0], 10);
        const m = parts[1].slice(0, 2);
        if (Number.isNaN(h24)) {
            return hhmm;
        }
        const period = h24 >= 12 ? 'PM' : 'AM';
        const h12 = (h24 % 12) || 12;
        return `${h12}:${m} ${period}`;
    }

    function formatSlotTime(slot) {
        if (slot.start_time && slot.end_time) {
            return `${formatTime12h(slot.start_time)} - ${formatTime12h(slot.end_time)}`;
        }
        return availShiftLabels[slot.shift] || slot.shift || '';
    }

    function isSlotConflict(slot, day, shift, startTime, endTime) {
        if (slot.day_of_week !== day) {
            return false;
        }
        if (startTime && endTime) {
            if (slot.start_time && slot.end_time) {
                return slot.start_time < endTime && slot.end_time > startTime;
            }
            return slot.shift === shift;
        }
        return slot.shift === shift;
    }

    function wireTeacherAvailability(cfg) {
        const termEl = document.getElementById(cfg.termId);
        const classEl = document.getElementById(cfg.classId);
        const teacherEl = document.getElementById(cfg.teacherId);
        const dayEl = document.getElementById(cfg.dayId);
        const shiftEl = document.getElementById(cfg.shiftId);
        const startEl = document.getElementById(cfg.startId);
        const endEl = document.getElementById(cfg.endId);
        const listEl = document.getElementById(cfg.listId);
        const previewEl = document.getElementById(cfg.previewId);
        const slotBadgeEl = document.getElementById(cfg.slotBadgeId);
        const sameDeptEl = document.getElementById(cfg.sameDeptId);
        const filterBtns = Array.from(document.querySelectorAll(`[${cfg.filterAttr}]`));

        if (!teacherEl || !dayEl || !shiftEl || !listEl) {
            return { refresh: function () {}, setIgnoreScheduleId: function () {} };
        }

        const defaultPlaceholder = teacherEl.options[0] && teacherEl.options[0].value === ''
            ? teacherEl.options[0].textContent
            : '-- Select Teacher --';

        let activeFilter = 'all';
        let ignoreScheduleId = null;

        const computeGroups = function () {
            const selectedTerm = termEl ? String(termEl.value || '') : '';
            const day = dayEl.value || 'monday';
            const shift = shiftEl.value || 'morning';
            const startTime = startEl ? startEl.value : '';
            const endTime = endEl ? endEl.value : '';

            const scopedSchedules = (teacherAvailData.schedules || []).filter(function (s) {
                if (ignoreScheduleId && Number(s.id) === Number(ignoreScheduleId)) {
                    return false;
                }
                if (!termEl) {
                    return true;
                }
                const slotTerm = s.academic_term_id === null || s.academic_term_id === undefined ? '' : String(s.academic_term_id);
                return slotTerm === selectedTerm;
            });

            const byTeacher = {};
            scopedSchedules.forEach(function (s) {
                if (!byTeacher[s.teacher_id]) {
                    byTeacher[s.teacher_id] = [];
                }
                byTeacher[s.teacher_id].push(s);
            });

            return (teacherAvailData.teachers || []).map(function (t) {
                const slots = byTeacher[t.id] || [];
                const conflicts = slots.filter(function (s) {
                    return isSlotConflict(s, day, shift, startTime, endTime);
                });
                const sameDayOther = slots.filter(function (s) {
                    return s.day_of_week === day && conflicts.indexOf(s) === -1;
                });

                let status = 'available';
                if (conflicts.length > 0) {
                    status = 'busy';
                } else if (slots.length === 0) {
                    status = 'new_free';
                }

                return {
                    teacher: t,
                    slots: slots,
                    conflicts: conflicts,
                    sameDayOther: sameDayOther,
                    status: status
                };
            });
        };

        const syncSelectOptions = function (items) {
            const currentVal = String(teacherEl.value || '');
            const groups = {
                new_free: items.filter(function (i) { return i.status === 'new_free'; }),
                available: items.filter(function (i) { return i.status === 'available'; }),
                busy: items.filter(function (i) { return i.status === 'busy'; })
            };

            teacherEl.innerHTML = '';
            const blank = document.createElement('option');
            blank.value = '';
            blank.textContent = defaultPlaceholder;
            teacherEl.appendChild(blank);

            [
                { key: 'new_free', label: availTexts.newLabel },
                { key: 'available', label: availTexts.availLabel },
                { key: 'busy', label: availTexts.busyLabel }
            ].forEach(function (grp) {
                if (groups[grp.key].length === 0) {
                    return;
                }
                const og = document.createElement('optgroup');
                og.label = `${grp.label} (${groups[grp.key].length})`;
                groups[grp.key].forEach(function (item) {
                    const opt = document.createElement('option');
                    opt.value = item.teacher.id;
                    const deptTxt = item.teacher.dept_code ? ` (${item.teacher.dept_code})` : '';
                    const extraTxt = item.status === 'busy'
                        ? ` — ${item.conflicts.map(function (c) { return formatSlotTime(c); }).join(', ')}`
                        : (item.slots.length === 0 ? ' — 0' : ` — ${item.slots.length}`);
                    opt.textContent = `${item.teacher.name}${deptTxt}${extraTxt}`;
                    og.appendChild(opt);
                });
                teacherEl.appendChild(og);
            });

            if (currentVal !== '') {
                teacherEl.value = currentVal;
            }
        };

        const renderPreview = function (items) {
            if (!previewEl) {
                return;
            }
            const selectedId = String(teacherEl.value || '');
            if (selectedId === '') {
                previewEl.style.display = 'none';
                previewEl.innerHTML = '';
                return;
            }
            const found = items.find(function (i) { return String(i.teacher.id) === selectedId; });
            if (!found) {
                previewEl.style.display = 'none';
                return;
            }

            const dayOrder = { monday: 1, tuesday: 2, wednesday: 3, thursday: 4, friday: 5, saturday: 6, sunday: 7 };
            const sortedSlots = found.slots.slice().sort(function (a, b) {
                const d = (dayOrder[a.day_of_week] || 9) - (dayOrder[b.day_of_week] || 9);
                return d !== 0 ? d : String(a.start_time || '').localeCompare(String(b.start_time || ''));
            });

            const conflictSet = new Set(found.conflicts.map(function (c) { return c.id; }));

            let html = `<div style="font-weight: 700; color: var(--stic-text); margin-bottom: 0.45rem;">${escHtml(availTexts.weeklyTitle)}: <span style="color: var(--stic-primary-light);">${escHtml(found.teacher.name)}</span></div>`;
            if (sortedSlots.length === 0) {
                html += `<div class="teacher-chip-status is-new" style="font-size: 0.8rem;">${escHtml(availTexts.noSchedulesYet)}</div>`;
            } else {
                html += '<div style="display: flex; flex-wrap: wrap; gap: 0.4rem;">';
                sortedSlots.forEach(function (s) {
                    const cls = conflictSet.has(s.id) ? 'teacher-slot-pill is-conflict' : 'teacher-slot-pill';
                    const dayTxt = availDayLabels[s.day_of_week] || s.day_of_week;
                    const timeTxt = formatSlotTime(s);
                    const roomTxt = s.room ? ` · ${s.room}` : '';
                    html += `<span class="${cls}"><strong>${escHtml(dayTxt)}</strong> ${escHtml(timeTxt)} · ${escHtml(s.class_name)} · ${escHtml(s.subject)}${escHtml(roomTxt)}</span>`;
                });
                html += '</div>';
            }

            previewEl.innerHTML = html;
            previewEl.style.display = 'block';
        };

        const render = function () {
            const allItems = computeGroups();
            syncSelectOptions(allItems);

            const day = dayEl.value || 'monday';
            const shift = shiftEl.value || 'morning';
            const startTime = startEl ? startEl.value : '';
            const endTime = endEl ? endEl.value : '';
            if (slotBadgeEl) {
                const tRange = (startTime && endTime) ? `${formatTime12h(startTime)} - ${formatTime12h(endTime)}` : (availShiftLabels[shift] || shift);
                slotBadgeEl.textContent = `${availDayLabels[day] || day} · ${tRange}`;
            }

            let selectedDeptId = '';
            if (classEl && classEl.selectedIndex >= 0) {
                selectedDeptId = String(classEl.options[classEl.selectedIndex].dataset.departmentId || '');
            }
            const sameDeptOnly = sameDeptEl && sameDeptEl.checked && selectedDeptId !== '';

            const deptScoped = sameDeptOnly
                ? allItems.filter(function (i) { return String(i.teacher.department_id || '') === selectedDeptId; })
                : allItems;

            const counts = {
                all: deptScoped.length,
                new_free: deptScoped.filter(function (i) { return i.status === 'new_free'; }).length,
                available: deptScoped.filter(function (i) { return i.status === 'available'; }).length,
                busy: deptScoped.filter(function (i) { return i.status === 'busy'; }).length
            };

            const btnLabels = {
                all: `${availTexts.allLabel} (${counts.all})`,
                new_free: `${availTexts.newLabel} (${counts.new_free})`,
                available: `${availTexts.availLabel} (${counts.available})`,
                busy: `${availTexts.busyLabel} (${counts.busy})`
            };
            filterBtns.forEach(function (b) {
                const f = b.getAttribute(cfg.filterAttr);
                b.textContent = btnLabels[f] || b.textContent;
                b.classList.toggle('is-active', f === activeFilter);
            });

            const filtered = activeFilter === 'all'
                ? deptScoped
                : deptScoped.filter(function (i) { return i.status === activeFilter; });

            const selectedTeacherId = String(teacherEl.value || '');
            if (filtered.length === 0) {
                listEl.innerHTML = `<div style="grid-column: 1 / -1; text-align: center; padding: 0.75rem; color: var(--stic-muted); font-size: 0.82rem;">${escHtml(availTexts.noMatching)}</div>`;
            } else {
                listEl.innerHTML = filtered.map(function (item) {
                    const t = item.teacher;
                    const chipModifier = item.status === 'new_free'
                        ? 'teacher-chip--new'
                        : (item.status === 'busy' ? 'teacher-chip--busy' : 'teacher-chip--available');
                    const isSelected = selectedTeacherId === String(t.id) ? 'is-selected' : '';
                    const deptBadge = t.dept_code
                        ? `<span class="badge adm-badge-blue" style="font-size: 0.68rem; padding: 0.1rem 0.4rem;">${escHtml(t.dept_code)}</span>`
                        : '';

                    let statusLine = '';
                    if (item.status === 'new_free') {
                        statusLine = `<div class="teacher-chip-status is-new">${escHtml(availTexts.newLabel)}${t.created_at ? ' · ' + escHtml(t.created_at) : ''}</div>`;
                    } else if (item.status === 'busy') {
                        const firstConf = item.conflicts[0];
                        statusLine = `<div class="teacher-chip-status is-busy">${escHtml(formatSlotTime(firstConf))} · ${escHtml(firstConf.class_name)}</div>`;
                    } else {
                        const sameDayNote = item.sameDayOther.length > 0
                            ? ` · ${escHtml(availTexts.otherSameDay)}: ${item.sameDayOther.map(function (s) { return escHtml(formatSlotTime(s)); }).join(', ')}`
                            : '';
                        statusLine = `<div class="teacher-chip-status is-avail">${escHtml(availTexts.availLabel)} (${item.slots.length})${sameDayNote}</div>`;
                    }

                    return `<button type="button" class="teacher-chip ${chipModifier} ${isSelected}" data-pick-teacher-id="${t.id}">
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 4px;">
                            <span style="font-weight: 700; font-size: 0.83rem; color: var(--stic-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${escHtml(t.name)}</span>
                            ${deptBadge}
                        </div>
                        ${statusLine}
                    </button>`;
                }).join('');

                listEl.querySelectorAll('[data-pick-teacher-id]').forEach(function (chipBtn) {
                    chipBtn.addEventListener('click', function () {
                        teacherEl.value = chipBtn.getAttribute('data-pick-teacher-id') || '';
                        render();
                    });
                });
            }

            renderPreview(allItems);
        };

        filterBtns.forEach(function (b) {
            b.addEventListener('click', function () {
                activeFilter = b.getAttribute(cfg.filterAttr) || 'all';
                render();
            });
        });

        [termEl, classEl, teacherEl, dayEl, shiftEl, startEl, endEl, sameDeptEl].forEach(function (el) {
            if (el) {
                el.addEventListener('change', render);
                if (el.type === 'time') {
                    el.addEventListener('input', render);
                }
            }
        });

        render();

        return {
            refresh: render,
            setIgnoreScheduleId: function (id) {
                ignoreScheduleId = id || null;
                render();
            }
        };
    }

    wireTeacherAvailability({
        termId: 'sch_term_id',
        classId: 'sch_class_id',
        teacherId: 'sch_teacher_id',
        dayId: 'sch_day',
        shiftId: 'sch_shift',
        startId: 'sch_start_time',
        endId: 'sch_end_time',
        listId: 'create-teacher-avail-list',
        previewId: 'create-teacher-schedule-preview',
        slotBadgeId: 'create-teacher-slot-badge',
        sameDeptId: 'create-avail-same-dept',
        filterAttr: 'data-create-avail-filter'
    });

    const editTeacherAvail = wireTeacherAvailability({
        termId: 'edit_sch_term_id',
        classId: 'edit_sch_class_id',
        teacherId: 'edit_sch_teacher_id',
        dayId: 'edit_sch_day',
        shiftId: 'edit_sch_shift',
        startId: 'edit_sch_start_time',
        endId: 'edit_sch_end_time',
        listId: 'edit-teacher-avail-list',
        previewId: 'edit-teacher-schedule-preview',
        slotBadgeId: 'edit-teacher-slot-badge',
        sameDeptId: 'edit-avail-same-dept',
        filterAttr: 'data-edit-avail-filter'
    });

    const editCard = document.getElementById('edit-schedule-card');
    const editForm = document.getElementById('edit-schedule-form');
    const createCard = document.getElementById('create-schedule-card');
    const editScheduleTargetLabel = document.getElementById('edit-schedule-target-label');

    if (editCard && editForm) {
        document.querySelectorAll('.edit-schedule-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                editForm.action = btn.dataset.action;
                const editTermSelect = document.getElementById('edit_sch_term_id');
                if (editTermSelect) {
                    editTermSelect.value = btn.dataset.termId || '';
                }
                document.getElementById('edit_sch_class_id').value = btn.dataset.classId || '';
                document.getElementById('edit_sch_teacher_id').value = btn.dataset.teacherId || '';
                document.getElementById('edit_sch_subject').value = btn.dataset.subject || '';
                document.getElementById('edit_sch_day').value = btn.dataset.day || 'monday';
                document.getElementById('edit_sch_shift').value = btn.dataset.shift || 'morning';
                document.getElementById('edit_sch_start_time').value = btn.dataset.startTime || '';
                document.getElementById('edit_sch_end_time').value = btn.dataset.endTime || '';
                document.getElementById('edit_sch_room_id').value = btn.dataset.roomId || '';
                document.getElementById('edit_sch_room_custom').value = btn.dataset.room || '';

                if (editScheduleTargetLabel) {
                    const labelParts = [btn.dataset.subject || '', btn.dataset.className || ''].filter(Boolean);
                    editScheduleTargetLabel.textContent = labelParts.join(' · ');
                    editScheduleTargetLabel.style.display = labelParts.length ? 'inline-block' : 'none';
                }
                markEditingRow(btn);
                editTeacherAvail.setIgnoreScheduleId(btn.dataset.scheduleId || null);

                if (createCard) {
                    createCard.style.display = 'none';
                }
                editCard.style.display = 'block';
                editCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        ['cancel-edit-schedule-btn'].forEach(function (id) {
            const closeBtn = document.getElementById(id);
            if (closeBtn) {
                closeBtn.addEventListener('click', function () {
                    editCard.style.display = 'none';
                    clearEditingRow();
                });
            }
        });
    }

    const bulkClassSelect = document.getElementById('bulk_student_class_id');
    const printStudentsBtn = document.getElementById('btn-print-class-students');
    const exportStudentsBtn = document.getElementById('btn-export-class-students');
    if (bulkClassSelect && printStudentsBtn && exportStudentsBtn) {
        bulkClassSelect.addEventListener('change', function () {
            const classId = bulkClassSelect.value;
            [printStudentsBtn, exportStudentsBtn].forEach(function (link) {
                const base = link.dataset.baseUrl;
                link.href = classId ? (base + '?class_id=' + encodeURIComponent(classId)) : base;
            });
        });
    }

    const bulkActionSelect = document.getElementById('bulk_student_action');
    const bulkTargetWrapper = document.getElementById('bulk_target_class_wrapper');
    const bulkTargetSelect = document.getElementById('bulk_target_class_id');
    if (bulkActionSelect && bulkTargetWrapper && bulkTargetSelect) {
        const togglePromoteTarget = function () {
            const isPromote = bulkActionSelect.value === 'promote';
            bulkTargetWrapper.style.display = isPromote ? 'block' : 'none';
            bulkTargetSelect.required = isPromote;
            if (!isPromote) {
                bulkTargetSelect.value = '';
            }
        };
        togglePromoteTarget();
        bulkActionSelect.addEventListener('change', togglePromoteTarget);
    }

    const transferCard = document.getElementById('transfer-student-card');
    const transferForm = document.getElementById('transfer-student-form');
    const transferNameDisplay = document.getElementById('transfer-student-name-display');
    const transferClassSelect = document.getElementById('transfer_student_class_id');
    if (transferCard && transferForm) {
        document.querySelectorAll('.transfer-student-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                transferForm.action = btn.dataset.action;
                if (transferNameDisplay) {
                    transferNameDisplay.textContent = btn.dataset.studentName || '';
                }
                if (transferClassSelect) {
                    transferClassSelect.value = btn.dataset.currentClassId || '';
                }
                transferCard.style.display = 'block';
                transferCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });
        });

        ['cancel-transfer-student-btn'].forEach(function (id) {
            const closeBtn = document.getElementById(id);
            if (closeBtn) {
                closeBtn.addEventListener('click', function () {
                    transferCard.style.display = 'none';
                });
            }
        });
    }

    function wireEditCard(config) {
        const card = document.getElementById(config.cardId);
        const form = document.getElementById(config.formId);
        const siblingCreate = config.createCardId ? document.getElementById(config.createCardId) : null;
        const targetLabelEl = config.targetLabelId ? document.getElementById(config.targetLabelId) : null;
        if (!card || !form) return;

        document.querySelectorAll(config.btnSelector).forEach(function (btn) {
            btn.addEventListener('click', function () {
                form.action = btn.dataset.action;
                config.populate(btn);
                if (targetLabelEl && typeof config.getTargetLabel === 'function') {
                    const text = config.getTargetLabel(btn) || '';
                    targetLabelEl.textContent = text;
                    targetLabelEl.style.display = text ? 'inline-block' : 'none';
                }
                markEditingRow(btn);
                if (siblingCreate) {
                    siblingCreate.style.display = 'none';
                }
                card.style.display = 'block';
                card.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });

        config.closeIds.forEach(function (id) {
            const closeBtn = document.getElementById(id);
            if (closeBtn) {
                closeBtn.addEventListener('click', function () {
                    card.style.display = 'none';
                    clearEditingRow();
                });
            }
        });
    }

    wireEditCard({
        cardId: 'edit-dept-card',
        formId: 'edit-dept-form',
        createCardId: 'create-dept-card',
        btnSelector: '.edit-dept-btn',
        closeIds: ['cancel-edit-dept-btn'],
        targetLabelId: 'edit-dept-target-label',
        getTargetLabel: function (btn) {
            const name = btn.dataset.nameKh || btn.dataset.name || '';
            return btn.dataset.code ? `${btn.dataset.code} — ${name}` : name;
        },
        populate: function (btn) {
            document.getElementById('edit_dept_code').value = btn.dataset.code || '';
            document.getElementById('edit_dept_name').value = btn.dataset.name || '';
            document.getElementById('edit_dept_name_kh').value = btn.dataset.nameKh || '';
        }
    });

    function buildClassNames(deptSelect, yearVal, semVal, shiftVal) {
        const selectedOption = deptSelect.options[deptSelect.selectedIndex];
        if (!selectedOption || !selectedOption.value) {
            return null;
        }
        const code = selectedOption.dataset.code || '';
        const nameKh = selectedOption.dataset.nameKh || code;
        const shortKh = (code === 'IT') ? 'IT' : nameKh;
        const khNums = { '1': '១', '2': '២', '3': '៣', '4': '៤', '5': '៥' };
        const shiftEnMap = { morning: 'Morning', afternoon: 'Afternoon', evening: 'Evening' };
        const shiftKhMap = { morning: 'ព្រឹក', afternoon: 'រសៀល', evening: 'យប់' };

        return {
            en: `${code} Year ${yearVal} Sem ${semVal} ${shiftEnMap[shiftVal] || ''}`.trim(),
            kh: `${shortKh} ឆ្នាំទី${khNums[yearVal] || yearVal} ឆមាស${khNums[semVal] || semVal} ${shiftKhMap[shiftVal] || ''}`.trim()
        };
    }

    function wireClassFormAutoFill(cfg) {
        const deptEl = document.getElementById(cfg.deptId);
        const yearEl = document.getElementById(cfg.yearId);
        const semEl = document.getElementById(cfg.semId);
        const shiftEl = document.getElementById(cfg.shiftId);
        const nameEl = document.getElementById(cfg.nameId);
        const nameKhEl = document.getElementById(cfg.nameKhId);
        const roomEl = document.getElementById(cfg.roomId);
        const capacityEl = document.getElementById(cfg.capacityId);
        const floorEl = cfg.floorId ? document.getElementById(cfg.floorId) : null;

        if (!deptEl || !yearEl || !semEl || !shiftEl || !nameEl || !nameKhEl) {
            return { syncBaseline: function () {} };
        }

        let lastAutoEn = '';
        let lastAutoKh = '';

        const updateNames = function () {
            const generated = buildClassNames(deptEl, yearEl.value, semEl.value, shiftEl.value);
            if (!generated) {
                return;
            }
            if (nameEl.value.trim() === '' || nameEl.value === lastAutoEn) {
                nameEl.value = generated.en;
            }
            if (nameKhEl.value.trim() === '' || nameKhEl.value === lastAutoKh) {
                nameKhEl.value = generated.kh;
            }
            lastAutoEn = generated.en;
            lastAutoKh = generated.kh;
        };

        [deptEl, yearEl, semEl, shiftEl].forEach(function (el) {
            el.addEventListener('change', updateNames);
        });

        if (roomEl) {
            roomEl.addEventListener('change', function () {
                const selectedRoom = roomEl.options[roomEl.selectedIndex];
                if (!selectedRoom || !selectedRoom.value) {
                    return;
                }
                if (capacityEl && selectedRoom.dataset.capacity) {
                    capacityEl.value = selectedRoom.dataset.capacity;
                }
                if (floorEl && selectedRoom.dataset.floor) {
                    floorEl.value = selectedRoom.dataset.floor;
                }
            });
        }

        if (cfg.initOnLoad) {
            updateNames();
        }

        return {
            syncBaseline: function () {
                const generated = buildClassNames(deptEl, yearEl.value, semEl.value, shiftEl.value);
                lastAutoEn = generated ? generated.en : '';
                lastAutoKh = generated ? generated.kh : '';
            }
        };
    }

    wireClassFormAutoFill({
        deptId: 'cls-dept',
        yearId: 'cls-year',
        semId: 'cls-semester',
        shiftId: 'cls-shift',
        nameId: 'cls-name',
        nameKhId: 'cls-name-kh',
        roomId: 'cls-room',
        capacityId: 'cls-capacity',
        initOnLoad: true
    });

    const editClassAutoFill = wireClassFormAutoFill({
        deptId: 'edit_cls_dept',
        yearId: 'edit_cls_year',
        semId: 'edit_cls_semester',
        shiftId: 'edit_cls_shift',
        nameId: 'edit_cls_name',
        nameKhId: 'edit_cls_name_kh',
        roomId: 'edit_cls_room',
        capacityId: 'edit_cls_capacity',
        floorId: 'edit_cls_floor',
        initOnLoad: false
    });

    wireEditCard({
        cardId: 'edit-class-card',
        formId: 'edit-class-form',
        createCardId: 'create-class-card',
        btnSelector: '.edit-class-btn',
        closeIds: ['cancel-edit-class-btn'],
        targetLabelId: 'edit-class-target-label',
        getTargetLabel: function (btn) {
            return btn.dataset.nameKh || btn.dataset.name || '';
        },
        populate: function (btn) {
            document.getElementById('edit_cls_dept').value = btn.dataset.departmentId || '';
            document.getElementById('edit_cls_year').value = btn.dataset.year || 1;
            document.getElementById('edit_cls_semester').value = btn.dataset.semester || 1;
            document.getElementById('edit_cls_shift').value = btn.dataset.shift || 'morning';
            document.getElementById('edit_cls_name').value = btn.dataset.name || '';
            document.getElementById('edit_cls_name_kh').value = btn.dataset.nameKh || '';

            const roomSelect = document.getElementById('edit_cls_room');
            const roomVal = btn.dataset.room || '';
            roomSelect.querySelectorAll('option[data-legacy-room="1"]').forEach(function (opt) {
                opt.remove();
            });
            if (roomVal !== '' && !Array.from(roomSelect.options).some(function (opt) { return opt.value === roomVal; })) {
                const legacyOpt = document.createElement('option');
                legacyOpt.value = roomVal;
                legacyOpt.textContent = roomVal;
                legacyOpt.setAttribute('data-legacy-room', '1');
                roomSelect.appendChild(legacyOpt);
            }
            roomSelect.value = roomVal;

            document.getElementById('edit_cls_floor').value = btn.dataset.floor || '';
            document.getElementById('edit_cls_capacity').value = btn.dataset.capacity || 35;
            editClassAutoFill.syncBaseline();
        }
    });

    wireEditCard({
        cardId: 'edit-room-card',
        formId: 'edit-room-form',
        createCardId: 'create-room-card',
        btnSelector: '.edit-room-btn',
        closeIds: ['cancel-edit-room-btn'],
        targetLabelId: 'edit-room-target-label',
        getTargetLabel: function (btn) {
            return (btn.dataset.nameKh && btn.dataset.nameKh !== btn.dataset.name)
                ? `${btn.dataset.nameKh} (${btn.dataset.name})`
                : (btn.dataset.name || '');
        },
        populate: function (btn) {
            document.getElementById('edit_room_name').value = btn.dataset.name || '';
            document.getElementById('edit_room_name_kh').value = btn.dataset.nameKh || '';
            document.getElementById('edit_room_building').value = btn.dataset.building || '';
            document.getElementById('edit_room_floor').value = btn.dataset.floor || '';
            document.getElementById('edit_room_capacity').value = btn.dataset.capacity || 35;
            document.getElementById('edit_room_type').value = btn.dataset.roomType || '';
        }
    });

    wireEditCard({
        cardId: 'edit-announcement-card',
        formId: 'edit-announcement-form',
        createCardId: 'create-announcement-card',
        btnSelector: '.edit-ann-btn',
        closeIds: ['cancel-edit-ann-btn'],
        targetLabelId: 'edit-ann-target-label',
        getTargetLabel: function (btn) {
            return btn.dataset.title || '';
        },
        populate: function (btn) {
            document.getElementById('edit_ann_title').value = btn.dataset.title || '';
            document.getElementById('edit_ann_target_type').value = btn.dataset.targetType || 'public';
            document.getElementById('edit_ann_target_id').value = btn.dataset.targetId || '';
            document.getElementById('edit_ann_content').value = btn.dataset.content || '';
            const resendCb = document.getElementById('edit_ann_send_telegram');
            if (resendCb) {
                resendCb.checked = false;
            }
        }
    });

    const annShareTexts = {
        copiedLabel: {{ \Illuminate\Support\Js::from(__('messages.copied_message')) }},
        fillFirstMsg: {{ \Illuminate\Support\Js::from(__('messages.fill_title_content_first')) }},
        shareBaseUrl: {{ \Illuminate\Support\Js::from(route('home') . '#announcements') }},
        authorName: {{ \Illuminate\Support\Js::from(auth()->user()?->name ?? 'Admin STIC') }}
    };

    function copyTextToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text).catch(function () {
                return fallbackCopyText(text);
            });
        }
        return Promise.resolve(fallbackCopyText(text));
    }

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

    function flashCopiedState(btn) {
        if (!btn) return;
        const originalText = btn.dataset.originalLabel || btn.textContent;
        btn.dataset.originalLabel = originalText;
        btn.textContent = annShareTexts.copiedLabel;
        clearTimeout(btn._copyTimer);
        btn._copyTimer = setTimeout(function () {
            btn.textContent = originalText;
        }, 1800);
    }

    function openTelegramAppWithText(text) {
        copyTextToClipboard(text);
        const shareText = text.length > 1400 ? text.slice(0, 1397) + '...' : text;
        const tgUrl = `https://t.me/share/url?url=${encodeURIComponent(annShareTexts.shareBaseUrl)}&text=${encodeURIComponent(shareText)}`;
        window.open(tgUrl, '_blank', 'noopener,noreferrer');
    }

    document.querySelectorAll('.copy-ann-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const text = btn.dataset.shareText || '';
            if (!text) return;
            copyTextToClipboard(text).then(function () {
                flashCopiedState(btn);
            });
        });
    });

    document.querySelectorAll('.telegram-ann-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const text = btn.dataset.shareText || '';
            if (!text) return;
            openTelegramAppWithText(text);
        });
    });

    function buildDraftAnnouncementShareText() {
        const titleEl = document.getElementById('ann-title');
        const contentEl = document.getElementById('ann-content');
        const typeEl = document.getElementById('ann-target-type');
        const targetIdEl = document.getElementById('ann-target-id');
        const title = titleEl ? titleEl.value.trim() : '';
        const content = contentEl ? contentEl.value.trim() : '';

        if (!title || !content) {
            alert(annShareTexts.fillFirstMsg);
            return null;
        }

        const typeVal = typeEl ? typeEl.value : 'public';
        let audience = typeEl && typeEl.selectedIndex >= 0
            ? typeEl.options[typeEl.selectedIndex].textContent.trim()
            : 'សាធារណៈ';
        if ((typeVal === 'class' || typeVal === 'dept_students' || typeVal === 'dept_teachers') && targetIdEl && targetIdEl.value && targetIdEl.selectedIndex >= 0) {
            audience = targetIdEl.options[targetIdEl.selectedIndex].textContent.trim();
        }

        return `សេចក្ដីជូនដំណឹង — STIC Info\n`
            + `--------------------\n`
            + `ចំណងជើង៖ ${title}\n`
            + `គោលដៅ៖ ${audience}\n\n`
            + `${content}\n\n`
            + `--------------------\n`
            + `ផ្សាយដោយ៖ ${annShareTexts.authorName}`;
    }

    const createAnnCopyBtn = document.getElementById('create-ann-copy-btn');
    if (createAnnCopyBtn) {
        createAnnCopyBtn.addEventListener('click', function () {
            const draft = buildDraftAnnouncementShareText();
            if (!draft) return;
            copyTextToClipboard(draft).then(function () {
                flashCopiedState(createAnnCopyBtn);
            });
        });
    }

    const createAnnTelegramBtn = document.getElementById('create-ann-telegram-btn');
    if (createAnnTelegramBtn) {
        createAnnTelegramBtn.addEventListener('click', function () {
            const draft = buildDraftAnnouncementShareText();
            if (!draft) return;
            openTelegramAppWithText(draft);
        });
    }

    const termYearEl = document.getElementById('term_academic_year');
    const termSemEl = document.getElementById('term_semester');
    const termNameEl = document.getElementById('term_name');
    const termNameKhEl = document.getElementById('term_name_kh');
    if (termYearEl && termSemEl && termNameEl && termNameKhEl) {
        let lastAutoTermEn = '';
        let lastAutoTermKh = '';
        const khSemNums = { '1': '១', '2': '២', '3': '៣' };

        const updateTermLabels = function () {
            const yr = termYearEl.value.trim();
            const sem = String(termSemEl.value || '1');
            if (!yr) return;

            const autoEn = sem === '3'
                ? `${yr} — Summer Semester`
                : `${yr} — Semester ${sem}`;
            const autoKh = `ឆ្នាំសិក្សា ${yr} — ឆមាសទី ${khSemNums[sem] || sem}`;

            if (termNameEl.value.trim() === '' || termNameEl.value === lastAutoTermEn) {
                termNameEl.value = autoEn;
            }
            if (termNameKhEl.value.trim() === '' || termNameKhEl.value === lastAutoTermKh) {
                termNameKhEl.value = autoKh;
            }
            lastAutoTermEn = autoEn;
            lastAutoTermKh = autoKh;
        };

        termYearEl.addEventListener('input', updateTermLabels);
        termSemEl.addEventListener('change', updateTermLabels);
    }

    setTimeout(function () {
        const highlightedRow = document.querySelector('tr[data-highlighted-row="1"]');
        if (highlightedRow && highlightedRow.offsetParent !== null) {
            highlightedRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }, 140);
});
</script>
@endsection