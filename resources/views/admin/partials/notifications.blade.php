@php
    $user = auth()->user();

    $feed = [
        'items' => [],
        'total' => 0,
    ];

    if ($user && $user->hasAnyPermission(['products', 'sales', 'customers', 'suppliers'])) {
        $feed = app(\App\Services\NotificationService::class)->forUser($user);
    }
@endphp

@if($user && $user->hasAnyPermission(['products', 'sales', 'customers', 'suppliers']))
    <div class="dropdown">
        <button type="button"
                class="acp-nav-btn"
                data-bs-toggle="dropdown"
                data-bs-auto-close="outside"
                aria-expanded="false"
                aria-label="Notifications ({{ $feed['total'] }} alerts)">
            <i class="bi bi-bell-fill"></i>
            @if($feed['total'] > 0)
                <span class="acp-bell-count">{{ $feed['total'] > 99 ? '99+' : $feed['total'] }}</span>
            @endif
        </button>

        <div class="dropdown-menu dropdown-menu-end acp-notify-menu mt-2">
            <div class="acp-notify-head">
                <span><i class="bi bi-bell-fill me-1 text-warning"></i> Notifications</span>
                <span class="badge bg-warning text-dark">{{ number_format($feed['total']) }}</span>
            </div>

            @if(empty($feed['items']))
                <div class="acp-notify-empty">
                    <i class="bi bi-check2-circle"></i>
                    Sab clear hai — koi alert nahi.
                </div>
            @else
                <ul class="acp-notify-list">
                    @foreach($feed['items'] as $item)
                        <li>
                            <a class="acp-notify-item" href="{{ $item['url'] }}">
                                <span class="acp-notify-icon tone-{{ $item['tone'] }}">
                                    <i class="bi {{ $item['icon'] }}"></i>
                                </span>
                                <span class="acp-notify-text">
                                    <span class="acp-notify-title">
                                        {{ $item['label'] }}
                                        <span class="acp-notify-count">{{ number_format($item['count']) }}</span>
                                    </span>
                                    <span class="acp-notify-hint">{{ $item['hint'] }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif
