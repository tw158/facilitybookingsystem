<li @class(['menu-item', 'active' => request()->routeIs($activeRoutes ?? $routeName)])>
    <a href="{{ route($routeName) }}" class="menu-link" @if(request()->routeIs($routeName)) aria-current="page" @endif>
        <i class="menu-icon tf-icons bx bx-{{ $icon }}" aria-hidden="true"></i>
        <span>{{ $label }}</span>
        @if(($badgeCount ?? 0) > 0)
            <span class="badge bg-danger rounded-pill ms-auto" aria-label="{{ $badgeCount }} unread notifications">{{ $badgeCount }}</span>
        @endif
    </a>
</li>
