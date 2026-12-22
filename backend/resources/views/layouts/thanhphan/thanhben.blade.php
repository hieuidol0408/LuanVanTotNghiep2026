{{--
  Thành phần Sidebar điều hướng trái (Laravel Blade SSR).
  Công dụng: Đọc vai trò hiện tại qua `RolePermissions::currentRole()` và gọi `canAccessModule()` cho từng phân hệ.
  Chỉ hiển thị nhóm menu & mục con mà vai trò đang đăng nhập có quyền truy cập (ẩn hoàn toàn mục không đủ quyền).
--}}
@php
    $navRole = \App\Support\RolePermissions::currentRole();
    $canDashboard = \App\Support\RolePermissions::canAccessModule($navRole, 'dashboard');
    $canMeetings = \App\Support\RolePermissions::canAccessModule($navRole, 'meetings');
    $canMeetingsHistory = \App\Support\RolePermissions::canAccessModule($navRole, 'meetings.history');
    $canSubmissions = \App\Support\RolePermissions::canAccessModule($navRole, 'submissions');
    $canAgendas = \App\Support\RolePermissions::canAccessModule($navRole, 'agendas');
    $canVotes = \App\Support\RolePermissions::canAccessModule($navRole, 'votes');
    $canResolutions = \App\Support\RolePermissions::canAccessModule($navRole, 'resolutions');
    $canTasks = \App\Support\RolePermissions::canAccessModule($navRole, 'tasks');
    $canTaskReports = \App\Support\RolePermissions::canAccessModule($navRole, 'task-reports');
    $canDocuments = \App\Support\RolePermissions::canAccessModule($navRole, 'documents');
    $canMembers = \App\Support\RolePermissions::canAccessModule($navRole, 'members');
    $canUsers = \App\Support\RolePermissions::canAccessModule($navRole, 'users');
    $canDepartments = \App\Support\RolePermissions::canAccessModule($navRole, 'departments');
    $canRoles = \App\Support\RolePermissions::canAccessModule($navRole, 'roles');
@endphp

<aside class="stu-sidebar" id="stuSidebar">
    <!-- Brand / Logo -->
    <a href="{{ url('/') }}" class="stu-sidebar-brand">
        <img src="{{ asset('images/stu-logo.png') }}" alt="Logo Đại học Công nghệ Sài Gòn" onerror="this.style.display='none'">
        <div class="stu-sidebar-brand-title">
            <span class="stu-sidebar-brand-name">HỘI ĐỒNG TRƯỜNG</span>
            <span class="stu-sidebar-brand-sub">ĐH CÔNG NGHỆ SÀI GÒN</span>
        </div>
    </a>

    <!-- Navigation Menu -->
    <div class="stu-sidebar-nav">
        @if($canDashboard)
            {{-- Nhóm: Tổng quan --}}
            <div class="stu-nav-group">
                <div class="stu-nav-group-label">Tổng quan</div>
                <a href="{{ url('/dashboard') }}" class="stu-nav-link {{ request()->is('dashboard*') || request()->is('/') ? 'active' : '' }}">
                    <span class="stu-nav-icon">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    </span>
                    <span class="stu-nav-text">Bảng điều hành</span>
                </a>
            </div>
        @endif

        @if($canMeetings || $canMeetingsHistory || $canSubmissions || $canAgendas)
            @php
                $hasMeetingNav = $canMeetings || $canMeetingsHistory || $canAgendas;
                $meetingGroupLabel = ($hasMeetingNav && $canSubmissions)
                    ? 'Quản lý phiên họp & Hồ sơ trình'
                    : ($hasMeetingNav ? 'Quản lý phiên họp' : 'Hồ sơ đơn vị');
            @endphp
            {{-- Nhóm: Quản lý phiên họp & Hồ sơ trình --}}
            <div class="stu-nav-group">
                <div class="stu-nav-group-label">{{ $meetingGroupLabel }}</div>
                @if($canMeetings)
                    <a href="{{ url('/meetings') }}" class="stu-nav-link {{ (request()->is('meetings') || (request()->is('meetings/*') && !request()->is('meetings/history*'))) ? 'active' : '' }}">
                        <span class="stu-nav-icon">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </span>
                        <span class="stu-nav-text">Quản lý phiên họp</span>
                    </a>
                @endif
                @if($canMeetingsHistory)
                    <a href="{{ route('meetings.history') }}" class="stu-nav-link {{ request()->is('meetings/history*') || request()->is('lich-su-phien-hop*') ? 'active' : '' }}">
                        <span class="stu-nav-icon">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <span class="stu-nav-text">Tra cứu lịch sử phiên họp</span>
                    </a>
                @endif
                @if($canSubmissions)
                    <a href="{{ url('/submissions') }}" class="stu-nav-link {{ request()->is('submissions*') ? 'active' : '' }}">
                        <span class="stu-nav-icon">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </span>
                        <span class="stu-nav-text">Quản lý Hồ sơ trình</span>
                    </a>
                @endif
                @if($canAgendas)
                    <a href="{{ url('/agendas') }}" class="stu-nav-link {{ request()->is('agendas*') ? 'active' : '' }}">
                        <span class="stu-nav-icon">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        </span>
                        <span class="stu-nav-text">Quản lý chương trình họp</span>
                    </a>
                @endif
            </div>
        @endif

        @if($canVotes || $canResolutions)
            @php
                $voteResGroupLabel = ($canVotes && $canResolutions)
                    ? 'Quản lý Biểu quyết & Nghị quyết'
                    : ($canVotes ? 'Biểu quyết' : 'Văn bản Nghị quyết');
            @endphp
            {{-- Nhóm: Quản lý Biểu quyết & Nghị quyết --}}
            <div class="stu-nav-group">
                <div class="stu-nav-group-label">{{ $voteResGroupLabel }}</div>
                @if($canVotes)
                    <a href="{{ route('votes.index') }}" class="stu-nav-link {{ request()->is('votes*') || request()->is('voting*') || request()->routeIs('votes.*') ? 'active' : '' }}">
                        <span class="stu-nav-icon">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <span class="stu-nav-text">Quản lý Biểu quyết</span>
                    </a>
                @endif
                @if($canResolutions)
                    <a href="{{ url('/resolutions') }}" class="stu-nav-link {{ request()->is('resolutions*') ? 'active' : '' }}">
                        <span class="stu-nav-icon">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
                        </span>
                        <span class="stu-nav-text">Quản lý Nghị quyết</span>
                    </a>
                @endif
            </div>
        @endif

        @if($canTasks || $canTaskReports)
            {{-- Nhóm: Theo dõi thực hiện nghị quyết --}}
            <div class="stu-nav-group">
                <div class="stu-nav-group-label">Theo dõi thực hiện nghị quyết</div>
                @if($canTasks)
                    <a href="{{ url('/tasks') }}" class="stu-nav-link {{ request()->is('tasks*') ? 'active' : '' }}">
                        <span class="stu-nav-icon">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </span>
                        <span class="stu-nav-text">Theo dõi thực hiện nghị quyết</span>
                    </a>
                @endif
                @if($canTaskReports)
                    <a href="{{ route('task-reports.index') }}" class="stu-nav-link {{ request()->is('task-reports*') || request()->is('reports*') ? 'active' : '' }}">
                        <span class="stu-nav-icon">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        </span>
                        <span class="stu-nav-text">Báo cáo tiến độ</span>
                    </a>
                @endif
            </div>
        @endif

        @if($canDocuments)
            {{-- Nhóm: Tài liệu & Dữ liệu (tách riêng khỏi cấu hình hệ thống) --}}
            <div class="stu-nav-group">
                <div class="stu-nav-group-label">Tài liệu &amp; Dữ liệu</div>
                <a href="{{ route('documents.index') }}" class="stu-nav-link {{ request()->is('documents*') ? 'active' : '' }}">
                    <span class="stu-nav-icon">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                    </span>
                    <span class="stu-nav-text">Kho tài liệu số</span>
                </a>
            </div>
        @endif

        @if($canMembers || $canUsers || $canDepartments || $canRoles)
            @php
                $adminGroupLabel = ($canUsers || $canDepartments || $canRoles) ? 'Quản trị hệ thống' : 'Tổ chức Hội đồng';
            @endphp
            {{-- Nhóm: Quản trị hệ thống (mỗi mục gọn 1 dòng, tương ứng đúng 1 bảng ERD) --}}
            <div class="stu-nav-group">
                <div class="stu-nav-group-label">{{ $adminGroupLabel }}</div>
                @if($canMembers)
                    <a href="{{ route('members.index') }}" class="stu-nav-link {{ request()->is('members*') ? 'active' : '' }}">
                        <span class="stu-nav-icon">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </span>
                        <span class="stu-nav-text">Thành viên HĐT</span>
                    </a>
                @endif
                @if($canUsers)
                    <a href="{{ route('users.index') }}" class="stu-nav-link {{ request()->is('users*') ? 'active' : '' }}">
                        <span class="stu-nav-icon">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        </span>
                        <span class="stu-nav-text">Người dùng</span>
                    </a>
                @endif
                @if($canDepartments)
                    <a href="{{ route('departments.index') }}" class="stu-nav-link {{ request()->is('departments*') ? 'active' : '' }}">
                        <span class="stu-nav-icon">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        </span>
                        <span class="stu-nav-text">Đơn vị</span>
                    </a>
                @endif
                @if($canRoles)
                    <a href="{{ route('roles.index') }}" class="stu-nav-link {{ request()->is('roles*') ? 'active' : '' }}">
                        <span class="stu-nav-icon">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </span>
                        <span class="stu-nav-text">Vai trò</span>
                    </a>
                @endif
            </div>
        @endif
    </div>

    <!-- Sidebar Footer -->
    <div class="stu-sidebar-footer">
        <div class="stu-nav-link" style="margin: 0; cursor: default; background: var(--color-bg-subtle);">
            <span class="stu-nav-icon" style="color: var(--color-success);">
                <svg width="18" height="18" fill="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="6"/></svg>
            </span>
            <div class="stu-nav-text" style="line-height: 1.2;">
                <div style="font-size: var(--font-size-xs); font-weight: var(--font-weight-bold); color: var(--color-text-main);">Khóa IV (2020-2025)</div>
                <div style="font-size: 11px; color: var(--color-text-muted);">Trực tuyến • WampServer</div>
            </div>
        </div>
    </div>
</aside>
