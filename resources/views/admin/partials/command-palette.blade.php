@php
    use Illuminate\Support\Facades\Route;

    $groupIcons = [
        'Quick Actions' => 'bi-lightning-charge-fill',
        'Pages'         => 'bi-collection-fill',
        'Finance'       => 'bi-cash-coin',
        'Reports'       => 'bi-bar-chart-fill',
        'Settings'      => 'bi-gear-fill',
    ];

    $user = auth()->user();
    $paletteGroups = [];

    foreach (config('acp-nav.groups', []) as $groupLabel => $items) {
        $visible = [];

        foreach ($items as $item) {
            $name = $item['route'] ?? null;

            if (! $name || ! Route::has($name)) {
                continue;
            }

            $permission = $item['permission'] ?? null;

            if ($permission && (! $user || ! $user->hasPermission($permission))) {
                continue;
            }

            $visible[] = [
                'label'    => $item['label'],
                'icon'     => $item['icon'] ?? 'bi-dot',
                'url'      => route($name),
                'keywords' => $item['keywords'] ?? '',
            ];
        }

        if (! empty($visible)) {
            $paletteGroups[] = [
                'label' => $groupLabel,
                'icon'  => $groupIcons[$groupLabel] ?? 'bi-collection',
                'items' => $visible,
            ];
        }
    }
@endphp

<div class="acp-palette"
     id="acpPalette"
     hidden
     role="dialog"
     aria-modal="true"
     aria-label="Command palette"
     data-endpoint="{{ Route::has('admin.quick-search') ? route('admin.quick-search') : '' }}">
    <div class="acp-palette-backdrop" data-acp-palette-close></div>

    <div class="acp-palette-panel" role="document">
        <div class="acp-palette-search">
            <i class="bi bi-search"></i>
            <input type="text"
                   id="acpPaletteInput"
                   placeholder="Search pages, products, customers, invoices…"
                   autocomplete="off"
                   autocapitalize="off"
                   spellcheck="false"
                   aria-label="Search pages, products, customers and invoices"
                   aria-controls="acpPaletteResults">
            <span class="acp-esc">ESC</span>
        </div>

        <div class="acp-palette-body"
             id="acpPaletteResults"
             role="listbox"
             aria-label="Search results"></div>

        <div class="acp-palette-foot">
            <span><kbd>↑</kbd> <kbd>↓</kbd> navigate</span>
            <span><kbd>↵</kbd> open</span>
            <span class="ms-auto"><i class="bi bi-stars me-1"></i> Ctrl + K</span>
        </div>
    </div>
</div>

<script type="application/json" id="acpPaletteData">{!! json_encode($paletteGroups, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
