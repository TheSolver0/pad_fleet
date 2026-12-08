@php
    $current = request()->route()?->getName() ?? 'dashboard';

    $groups = [
        [
            'id'     => 'operations',
            'label'  => 'Opérations',
            'icon'   => 'bi bi-calendar3-week-fill',
            'routes' => ['deplacements.index', 'deplacements.analytics', 'missions.index', 'missions.analytics', 'schedules.index', 'reports.index', 'reports.vehicle-consumption', 'reports.vehicle-reform', 'vehicles.control-sheets', 'city-distances.index'],
            'items'  => [
                ['route' => 'missions.index',              'label' => 'Déplacements',  'icon' => 'bi bi-calendar3-week'],
                ['route' => 'missions.analytics',          'label' => 'Analyses déplacements', 'icon' => 'bi bi-graph-up'],
                ['route' => 'vehicles.control-sheets',     'label' => 'Fiches de contrôle', 'icon' => 'bi bi-card-checklist'],
                ['route' => 'city-distances.index',        'label' => 'Distances villes',   'icon' => 'bi bi-signpost-split'],
                ['route' => 'reports.index',               'label' => 'Rapports',           'icon' => 'bi bi-graph-up-arrow'],
                ['route' => 'reports.vehicle-consumption', 'label' => 'Consommation',       'icon' => 'bi bi-fuel-pump'],
                ['route' => 'reports.vehicle-reform',      'label' => 'Réforme',            'icon' => 'bi bi-slash-circle'],
            ],
        ],
        [
            'id'     => 'flotte',
            'label'  => 'Flotte',
            'icon'   => 'bi bi-truck-front-fill',
            'routes' => ['vehicles.index', 'motorcycles.index', 'carte-grises.index', 'brands.index', 'vehicle-models.index', 'personnes.index'],
            'items'  => [
                ['route' => 'vehicles.index',       'label' => 'Véhicules',      'icon' => 'bi bi-car-front-fill'],
                ['route' => 'motorcycles.index',    'label' => 'Motos',          'icon' => 'bi bi-bicycle'],
                ['route' => 'carte-grises.index',   'label' => 'Cartes grises',  'icon' => 'bi bi-card-checklist'],
                ['route' => 'vehicle-inspections.index',   'label' => 'Visites techniques', 'icon' => 'bi bi-clipboard-check'],
                ['route' => 'brands.index',         'label' => 'Marques',        'icon' => 'bi bi-tag-fill'],
                ['route' => 'vehicle-models.index', 'label' => 'Modèles',        'icon' => 'bi bi-card-list'],
                ['route' => 'personnes.index',      'label' => 'Personnes',      'icon' => 'bi bi-person-vcard-fill'],
            ],
        ],
        
        [
            'id'     => 'personnel',
            'label'  => 'Personnel',
            'icon'   => 'bi bi-people-fill',
            'routes' => ['drivers.index', 'drivers.driving-licenses', 'drivers.documents', 'drivers.leaves', 'drivers.dispatches', 'affectations.index', 'demandeurs.index'],
            'items'  => [
                ['route' => 'drivers.index',            'label' => 'Chauffeurs',          'icon' => 'bi bi-person-badge-fill'],
                ['route' => 'drivers.driving-licenses', 'label' => 'Permis de conduire',  'icon' => 'bi bi-card-text'],
                ['route' => 'drivers.documents',        'label' => 'Docs chauffeur',      'icon' => 'bi bi-folder2-open'],
                ['route' => 'drivers.leaves',           'label' => 'Congés / Absences',   'icon' => 'bi bi-calendar-x'],
                ['route' => 'drivers.dispatches',       'label' => 'Mise à disposition',  'icon' => 'bi bi-person-gear'],
                ['route' => 'affectations.index',       'label' => 'Affectations',        'icon' => 'bi bi-diagram-3'],
                ['route' => 'demandeurs.index',         'label' => 'Demandeurs',          'icon' => 'bi bi-person-lines-fill'],
            ],
        ],
        [
            'id'     => 'organisation',
            'label'  => 'Organisation',
            'icon'   => 'bi bi-building',
            'routes' => ['organisation.directions.index', 'organisation.departments.index', 'organisation.services.index'],
            'items'  => [
                ['route' => 'organisation.directions.index',  'label' => 'Directions',   'icon' => 'bi bi-diagram-3'],
                ['route' => 'organisation.departments.index', 'label' => 'Départements', 'icon' => 'bi bi-folder'],
                ['route' => 'organisation.services.index',    'label' => 'Services',     'icon' => 'bi bi-briefcase'],
            ],
        ],
        [
            'id'     => 'assurances',
            'label'  => 'Assurances & Risques',
            'icon'   => 'bi bi-shield-check',
            'routes' => ['assureurs.index', 'assurances.index', 'sinistres.index'],
            'items'  => [
                ['route' => 'assureurs.index',  'label' => 'Assureurs',   'icon' => 'bi bi-building'],
                ['route' => 'assurances.index', 'label' => 'Assurances',  'icon' => 'bi bi-shield-check'],
                ['route' => 'sinistres.index',  'label' => 'Sinistres',   'icon' => 'bi bi-exclamation-triangle-fill'],
            ],
        ],
        [
            'id'     => 'maintenance',
            'label'  => 'Maintenance',
            'icon'   => 'bi bi-wrench-adjustable',
            'routes' => ['garages.index', 'repairs.index', 'repairs.stock-usage', 'repairs.documents', 'mechanics.index', 'mechanics.my-work', 'diagnostics.index', 'work-orders.index'],
            'items'  => [
                ['route' => 'diagnostics.index',        'label' => 'Diagnostics',           'icon' => 'bi bi-clipboard-check'],
                ['route' => 'work-orders.index',        'label' => 'Bons de travail',       'icon' => 'bi bi-hammer'],
                ['route' => 'garages.index',            'label' => 'Garages',               'icon' => 'bi bi-gear-wide-connected'],
                ['route' => 'repairs.index',            'label' => 'Réparations',           'icon' => 'bi bi-wrench-adjustable'],
                ['route' => 'repairs.stock-usage',      'label' => 'Utilisation stock',     'icon' => 'bi bi-box-arrow-down'],
                ['route' => 'repairs.documents',        'label' => 'Documents',             'icon' => 'bi bi-file-earmark-text'],
                ['route' => 'mechanics.index',          'label' => 'Mécaniciens',           'icon' => 'bi bi-people-fill'],
                ['route' => 'mechanics.my-work',        'label' => 'Mes travaux',           'icon' => 'bi bi-tools', 'can' => 'enregistrement-interventions'],
            ],
        ],
        [
            'id'     => 'stocks',
            'label'  => 'Stocks & Achats',
            'icon'   => 'bi bi-box-seam',
            'routes' => ['stock.material-needs', 'stock.index', 'stock.articles', 'stock.categories', 'stock.entries', 'stock.purchase-orders', 'suppliers.index', 'prestataire-evaluations.index'],
            'items'  => [
                ['route' => 'stock.material-needs', 'label' => 'Besoins matériels', 'icon' => 'bi bi-tools', 'can' => 'gestion-stock'],
                ['route' => 'stock.index',                    'label' => 'Stocks',                   'icon' => 'bi bi-layers-fill'],
                ['route' => 'stock.articles',                 'label' => 'Articles',                 'icon' => 'bi bi-box'],
                ['route' => 'stock.categories',               'label' => 'Catégories',               'icon' => 'bi bi-tags-fill'],
                ['route' => 'stock.entries',                  'label' => 'Entrées',                  'icon' => 'bi bi-box-arrow-in-down'],
                ['route' => 'stock.purchase-orders',          'label' => 'Bons de commande',         'icon' => 'bi bi-cart-check'],
                ['route' => 'suppliers.index',                'label' => 'Fournisseurs',             'icon' => 'bi bi-building'],
                ['route' => 'prestataire-evaluations.index',  'label' => 'Éval. prestataires',      'icon' => 'bi bi-star'],
            ],
        ],
        [
            'id'     => 'admin',
            'label'  => 'Administration',
            'icon'   => 'bi bi-gear-fill',
            'routes' => ['audit.index', 'users.index', 'roles.index'],
            'items'  => [
                ['route' => 'audit.index', 'label' => 'Journal d\'audit', 'icon' => 'bi bi-journal-text', 'can' => 'audits'],
                ['route' => 'users.index', 'label' => 'Utilisateurs',    'icon' => 'bi bi-people-fill',  'can' => 'gestion-utilisateurs'],
                ['route' => 'roles.index', 'label' => 'Rôles & permissions', 'icon' => 'bi bi-shield-lock-fill', 'can' => 'gestion-roles'],
            ],
            'can'    => ['audits', 'gestion-utilisateurs', 'gestion-roles'],
        ],
    ];
@endphp

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <img src="{{ asset('img/logo.png') }}" alt="PAD" class="sidebar-logo-img">
        </div>
        <span class="sidebar-brand-text">{{ config('app.name') }}</span>
    </div>

    <nav class="sidebar-nav">

        {{-- Tableau de bord — seul vrai lien racine --}}
        <a class="nav-link {{ $current === 'dashboard' ? 'active' : '' }}" href="{{ route('dashboard') }}">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Tableau de bord</span>
        </a>

        {{-- Groupes --}}
        @foreach ($groups as $group)
            @if (isset($group['can']) && !Gate::any((array) $group['can']))
                @continue
            @endif

            @php
                $isOpen    = in_array($current, $group['routes'], true);
                $collapseId = 'collapse-' . $group['id'];
            @endphp

            <div class="nav-group">
                <button
                    type="button"
                    class="nav-group-trigger {{ $isOpen ? 'open' : '' }}"
                    aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                    aria-controls="{{ $collapseId }}"
                >
                    <i class="bi {{ $group['icon'] }}"></i>
                    <span>{{ $group['label'] }}</span>
                    <i class="bi bi-chevron-down nav-group-chevron"></i>
                </button>

                <div class="nav-group-collapse {{ $isOpen ? 'show' : '' }}" id="{{ $collapseId }}">
                    <div class="nav-group-sub">
                        @foreach ($group['items'] as $item)
                            @if (isset($item['can']) && !Gate::any((array) $item['can']))
                                @continue
                            @endif
                            <a
                                class="nav-link nav-link-sub {{ $current === $item['route'] ? 'active' : '' }}"
                                href="{{ route($item['route']) }}"
                            >
                                <i class="bi {{ $item['icon'] }}"></i>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach

    </nav>

    <div class="sidebar-logout-wrap">
        <form method="post" action="{{ route('logout') }}" class="d-inline">
            @csrf
            <button type="submit" class="sidebar-logout-btn w-100 text-start" title="Se déconnecter">
                <i class="bi bi-box-arrow-left"></i>
                <span>Se déconnecter</span>
            </button>
        </form>
    </div>
</aside>
<script>
    /**
 * sidebar-drawer.js
 * Gestion du drawer sidebar sur mobile/tablette (< 992px)
 * À inclure avant </body> ou dans app.js
 */

(function () {
    'use strict';

    // ── Groupes de menu (dropdowns) ─────────────────────────────────
    // Toggle géré ici explicitement (état + rendu synchronisés ensemble)
    // plutôt que via Bootstrap collapse, pour éviter tout désync entre
    // la classe "open" du bouton et la classe "show" du panneau.
    document.querySelectorAll('.nav-group-trigger').forEach(function (trigger) {
        const panelId = trigger.getAttribute('aria-controls');
        const panel = panelId ? document.getElementById(panelId) : null;
        if (!panel) return;

        trigger.addEventListener('click', function () {
            const willOpen = !panel.classList.contains('show');
            panel.classList.toggle('show', willOpen);
            trigger.classList.toggle('open', willOpen);
            trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    });

    // ── Éléments ──────────────────────────────────────────────────
    const sidebar    = document.getElementById('sidebar');
    const hamburger  = document.getElementById('sidebar-hamburger');
    const overlay    = document.getElementById('sidebar-overlay');

    if (!sidebar || !hamburger) return;

    // ── État ──────────────────────────────────────────────────────
    let isOpen = false;

    // ── Ouvrir ────────────────────────────────────────────────────
    function openDrawer() {
        isOpen = true;
        sidebar.classList.add('drawer-open');
        overlay?.classList.add('active');
        hamburger.setAttribute('aria-expanded', 'true');
        hamburger.querySelector('i').className = 'bi bi-x-lg';
        document.body.style.overflow = 'hidden';
    }

    // ── Fermer ────────────────────────────────────────────────────
    function closeDrawer() {
        isOpen = false;
        sidebar.classList.remove('drawer-open');
        overlay?.classList.remove('active');
        hamburger.setAttribute('aria-expanded', 'false');
        hamburger.querySelector('i').className = 'bi bi-list';
        document.body.style.overflow = '';
    }

    function toggleDrawer() {
        isOpen ? closeDrawer() : openDrawer();
    }

    // ── Événements ────────────────────────────────────────────────

    // Bouton hamburger
    hamburger.addEventListener('click', toggleDrawer);

    // Clic sur l'overlay
    overlay?.addEventListener('click', closeDrawer);

    // Touche Escape
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && isOpen) closeDrawer();
    });

    // Clic sur un lien dans la sidebar → ferme le drawer (navigation)
    sidebar.querySelectorAll('a.nav-link').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 992) closeDrawer();
        });
    });

    // Resize → fermer si on repasse en desktop
    window.addEventListener('resize', () => {
        if (window.innerWidth > 992 && isOpen) closeDrawer();
    });

    // ── Swipe to close (touch) ────────────────────────────────────
    let touchStartX = 0;
    let touchStartY = 0;

    sidebar.addEventListener('touchstart', e => {
        touchStartX = e.touches[0].clientX;
        touchStartY = e.touches[0].clientY;
    }, { passive: true });

    sidebar.addEventListener('touchend', e => {
        const dx = e.changedTouches[0].clientX - touchStartX;
        const dy = Math.abs(e.changedTouches[0].clientY - touchStartY);
        // Swipe gauche d'au moins 60px, pas vertical
        if (dx < -60 && dy < 40 && isOpen) closeDrawer();
    }, { passive: true });

})();
</script>
