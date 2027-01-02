@php
    $u = auth('admin')->user();
@endphp

<aside class="sidebar" id="sidebar">

    <div class="sidebar-brand">
        <img width="38" height="38" src="{{ asset('assets/playzo/mark.png') }}" alt="">
        <span class="brand-text">Playzo</span>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-label">{{ __('messages.main') }}</div>
        <ul>
            <li class="nav-item">
                <a href="{{ route('admin.dashboard') }}"
                   class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="nav-icon bi bi-speedometer2"></i>
                    <span>{{ __('messages.dashboard') }}</span>
                </a>
            </li>
        </ul>

        <ul>
            @can('view-players')
                @foreach(['players' => 'people', 'insights' => 'bar-chart', 'reports' => 'flag'] as $tab => $icon)
                <li class="nav-item">
                    <a href="{{ route($tab === 'players' ? 'admin.players.index' : 'admin.'.$tab) }}" class="nav-link {{ request()->routeIs('admin.'.$tab.'*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-{{ $icon }}"></i><span>{{ __('activity.'.$tab) }}</span>
                    </a>
                </li>
                @endforeach
            @endcan
            @can('manage-notifications')
                <li class="nav-item">
                    <a href="{{ route('admin.notifications.index') }}" class="nav-link {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-bell"></i><span>{{ __('notices.heading') }}</span>
                    </a>
                </li>
            @endcan
            @can('manage-games')
                <li class="nav-item">
                    <a href="{{ route('admin.originals') }}" class="nav-link {{ request()->routeIs('admin.originals') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-stars"></i><span>{{ __('activity.originals') }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('admin.game-sites') }}" class="nav-link {{ request()->routeIs('admin.game-sites') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-globe"></i><span>{{ __('sites.heading') }}</span>
                    </a>
                </li>
            @endcan
            @foreach(['games' => 'controller', 'challenges' => 'trophy'] as $key => $icon)
                @can('manage-'.$key)
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.'.$key.'.*') ? 'active' : '' }}" href="{{ route('admin.'.$key.'.index') }}">
                            <i class="nav-icon bi bi-{{ $icon }}"></i><span>{{ __('playzo.'.$key) }}</span>
                        </a>
                    </li>
                @endcan
            @endforeach
        </ul>
     

        <div class="nav-label">{{ __('messages.Administration') }}</div>
        <ul>
            @can('employee-table')
            <li class="nav-item">
                <a href="{{ route('admin.employee.index') }}"
                   class="nav-link {{ request()->routeIs('admin.employee.*') ? 'active' : '' }}">
                    <i class="nav-icon bi bi-person-badge"></i>
                    <span>{{ __('messages.employees') }}</span>
                </a>
            </li>
            @endcan
            @can('role-table')
            <li class="nav-item">
                <a href="{{ route('admin.role.index') }}"
                   class="nav-link {{ request()->routeIs('admin.role.*') ? 'active' : '' }}">
                    <i class="nav-icon bi bi-shield-lock"></i>
                    <span>{{ __('messages.Roles') }}</span>
                </a>
            </li>
            @endcan
        </ul>
    </nav>

    <div class="sidebar-footer">
        <ul>
            <li class="nav-item">
                <a href="{{ route('admin.login.edit', auth('admin')->id()) }}" class="nav-link">
                    <i class="nav-icon bi bi-gear"></i>
                    <span>{{ __('messages.settings') }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="#" class="nav-link"
                   onclick="event.preventDefault(); document.getElementById('admin-logout-form').submit();">
                    <i class="nav-icon bi bi-box-arrow-right"></i>
                    <span>{{ __('messages.sign_out') }}</span>
                </a>
            </li>
        </ul>
        <button class="sidebar-collapse-btn" id="sidebarCollapseBtn" title="{{ __('messages.collapse_sidebar') }}">
            <i class="bi bi-arrow-bar-left"></i>
        </button>
    </div>

</aside>
