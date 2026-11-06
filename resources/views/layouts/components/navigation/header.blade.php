@php
    $user = auth()->user();
    $userName = $user?->name ?? 'Utilisateur';
    $userInitials = '??';
    if ($user && $user->name) {
        $parts = preg_split('/\s+/', trim($user->name), 2);
        $userInitials = count($parts) >= 2
            ? strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1))
            : strtoupper(mb_substr($user->name, 0, 2));
    }
    $userMeta = trim(($user?->matricule ? 'Mat. ' . $user->matricule : '') . ($user?->occupation ? ' · ' . $user->occupation : ''));
    $notifications = $user ? $user->notifications()->latest()->limit(6)->get() : collect();
    $unreadNotifications = $user ? $user->unreadNotifications()->count() : 0;
@endphp
<header class="topbar">
    <div class="topbar-left">
        <button
    id="sidebar-hamburger"
    class="topbar-hamburger"
    aria-label="Ouvrir le menu"
    aria-expanded="false"
    aria-controls="sidebar"
>
    <i class="bi bi-list"></i>
</button>
        <button type="button" class="topbar-sidebar-toggle" id="sidebarToggle" title="Réduire / Ouvrir le menu">
            <i class="bi bi-layout-sidebar-inset-reverse"></i>
        </button>
        {{-- <img src="{{ asset('img/logo.png') }}" alt="PAD" class="topbar-logo"> --}}
        <h1>@yield('title', $title ?? 'Tableau de bord')</h1>
    </div>
    <div class="topbar-actions">
        <button type="button" class="topbar-btn position-relative" id="fullscreenBtn" title="Plein écran">
            <i class="bi bi-fullscreen"></i>
        </button>

        <div class="dropdown">
            <button class="topbar-btn dropdown-toggle dropdown-toggle-no-caret" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Langue">
                <i class="bi bi-translate"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><button class="lang-option active" type="button" data-lang="fr"><i class="bi bi-check-lg me-2"></i> Français</button></li>
                <li><button class="lang-option" type="button" data-lang="en"><i class="bi bi-check-lg me-2"></i> English</button></li>
            </ul>
        </div>

        <div class="dropdown">
            <button class="topbar-btn position-relative dropdown-toggle dropdown-toggle-no-caret" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifications">
                <i class="bi bi-bell"></i>
                @if ($unreadNotifications)
                    <span class="badge notif-badge">{{ $unreadNotifications }}</span>
                @endif
            </button>
            <ul class="dropdown-menu dropdown-menu-end" style="min-width: 320px; max-width: 360px;">
                <li class="dropdown-header d-flex align-items-center justify-content-between">
                    <span>Notifications</span>
                    @if ($unreadNotifications)
                        <form method="post" action="{{ route('notifications.read-all') }}">
                            @csrf
                            <button type="submit" class="btn btn-link p-0 border-0 small">Tout lire</button>
                        </form>
                    @endif
                </li>
                @forelse ($notifications as $notification)
                    @php
                        $data = $notification->data ?? [];
                        $level = in_array($data['level'] ?? 'info', ['success', 'warning', 'danger', 'info'], true)
                            ? $data['level']
                            : 'info';
                    @endphp
                    <li>
                        <form method="post" action="{{ route('notifications.read', $notification) }}">
                            @csrf
                            <button class="notif-item {{ is_null($notification->read_at) ? 'unread' : '' }}" type="submit">
                                <span class="notif-dot {{ $level }}"></span>
                                <div>
                                    <div>{{ $data['title'] ?? 'Notification' }}</div>
                                    <small class="text-muted">{{ $notification->created_at?->diffForHumans() }}</small>
                                </div>
                            </button>
                        </form>
                    </li>
                @empty
                    <li><span class="dropdown-item-text text-muted small">Aucune notification.</span></li>
                @endforelse
            </ul>
        </div>

        <div class="dropdown">
            <button class="user-trigger dropdown-toggle dropdown-toggle-no-caret" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Profil">
                <div class="avatar">{{ $userInitials }}</div>
                <div class="user-badge">
                    <span class="user-name">{{ $userName }}</span>
                    <span class="user-meta">{{ $userMeta ?: '—' }}</span>
                </div>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header">Mon compte</li>
                <li><a class="dropdown-item" href="#"><i class="bi bi-person"></i> Mon profil</a></li>
                <li><a class="dropdown-item" href="#"><i class="bi bi-gear"></i> Paramètres</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="post" action="{{ route('logout') }}" class="d-inline">
                        @csrf
                        <button type="submit" class="dropdown-item logout border-0 bg-transparent w-100 text-start">
                            <i class="bi bi-box-arrow-right"></i> Se déconnecter
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
