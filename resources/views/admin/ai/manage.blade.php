@extends('admin.layouts.app')

@section('title', 'AI Assistant Permissions')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-stars text-primary me-2"></i>AI Assistant Management
            </h4>
            <p class="text-muted mb-0 small">
                Control what data the AI assistant can read, which actions it can propose, and which roles can use it.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if($config['enabled'])
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                    <i class="bi bi-check-circle-fill me-1"></i> AI Enabled
                </span>
            @else
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2">
                    <i class="bi bi-slash-circle-fill me-1"></i> AI Disabled
                </span>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ route('admin.ai.manage.update') }}" method="POST">
        @csrf

        {{-- 1. Master Switch & Role Access --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-power me-2 text-primary"></i>General Access &amp; Availability</h6>
                <div class="form-check form-switch m-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="aiMasterEnabled" name="enabled" value="1"
                        {{ $config['enabled'] ? 'checked' : '' }} style="width: 2.6em; height: 1.35em; cursor: pointer;">
                    <label class="form-check-label fw-semibold ms-2" for="aiMasterEnabled">Enable AI Assistant</label>
                </div>
            </div>
            <div class="card-body">
                <label class="form-label fw-semibold small text-uppercase text-muted mb-2">
                    Allowed Roles (leave all unchecked to allow every role; Admin always has access)
                </label>
                <div class="row g-2">
                    @foreach($roles as $role)
                        <div class="col-6 col-md-3 col-lg-2">
                            <div class="form-check border rounded px-3 py-2 bg-light-subtle">
                                <input class="form-check-input" type="checkbox"
                                    name="allowed_roles[]"
                                    value="{{ $role->id }}"
                                    id="global_role_{{ $role->id }}"
                                    {{ in_array($role->id, $config['allowed_roles'] ?? [], true) ? 'checked' : '' }}>
                                <label class="form-check-label small fw-semibold" for="global_role_{{ $role->id }}">
                                    {{ $role->name }}
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 2. Read Permissions --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="fw-bold mb-0"><i class="bi bi-eye-fill me-2 text-info"></i>Read Permissions (What AI Can See)</h6>
                    <small class="text-muted">Turn OFF any section to hide that data completely from the AI assistant.</small>
                </div>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-primary" onclick="toggleGroup('.ai-read-toggle', true)">Allow All</button>
                    <button type="button" class="btn btn-outline-secondary" onclick="toggleGroup('.ai-read-toggle', false)">Block All</button>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach($readScopes as $scopeKey => $meta)
                        @php $isChecked = (bool) ($config['read'][$scopeKey] ?? false); @endphp
                        <div class="col-md-6 col-xl-4">
                            <div class="border rounded-3 p-3 h-100 d-flex justify-content-between align-items-start gap-3 {{ $isChecked ? 'bg-white' : 'bg-light' }}">
                                <div>
                                    <div class="fw-semibold mb-1">
                                        <i class="bi {{ $meta['icon'] }} me-1 text-primary"></i>
                                        {{ $meta['label'] }}
                                    </div>
                                    <div class="text-muted small">{{ $meta['description'] }}</div>
                                </div>
                                <div class="form-check form-switch m-0 flex-shrink-0">
                                    <input class="form-check-input ai-read-toggle" type="checkbox" role="switch"
                                        id="read_{{ $scopeKey }}"
                                        name="read[{{ $scopeKey }}]"
                                        value="1"
                                        {{ $isChecked ? 'checked' : '' }}
                                        style="width: 2.3em; height: 1.2em; cursor: pointer;">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 3. Action Permissions --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="fw-bold mb-0"><i class="bi bi-lightning-charge-fill me-2 text-warning"></i>Action Permissions (What AI Can Do)</h6>
                    <small class="text-muted">Every write action still requires the user to press Confirm on the chat card, plus their own module permission.</small>
                </div>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-primary" onclick="toggleGroup('.ai-action-toggle', true)">Enable All</button>
                    <button type="button" class="btn btn-outline-secondary" onclick="toggleGroup('.ai-action-toggle', false)">Disable All</button>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach($actionDefs as $actionKey => $meta)
                        @php
                            $actionCfg = $config['actions'][$actionKey] ?? ['enabled' => false, 'max_amount' => null, 'roles' => []];
                        @endphp
                        <div class="col-lg-6">
                            <div class="border rounded-3 p-3 h-100">
                                <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                                    <div>
                                        <div class="fw-semibold">
                                            <i class="bi {{ $meta['icon'] }} me-1 text-warning"></i>
                                            {{ $meta['label'] }}
                                        </div>
                                        <div class="text-muted small">{{ $meta['description'] }}</div>
                                    </div>
                                    <div class="form-check form-switch m-0 flex-shrink-0">
                                        <input class="form-check-input ai-action-toggle" type="checkbox" role="switch"
                                            id="action_enabled_{{ $actionKey }}"
                                            name="actions[{{ $actionKey }}][enabled]"
                                            value="1"
                                            {{ !empty($actionCfg['enabled']) ? 'checked' : '' }}
                                            style="width: 2.3em; height: 1.2em; cursor: pointer;">
                                    </div>
                                </div>

                                @if(!empty($meta['has_limit']))
                                    <div class="mt-3">
                                        <label class="form-label small fw-semibold mb-1" for="action_limit_{{ $actionKey }}">
                                            Max Amount Limit per Action ({{ $currency }}) <span class="text-muted fw-normal">(optional)</span>
                                        </label>
                                        <input type="number" step="0.01" min="0"
                                            class="form-control form-control-sm"
                                            id="action_limit_{{ $actionKey }}"
                                            name="actions[{{ $actionKey }}][max_amount]"
                                            value="{{ $actionCfg['max_amount'] ?? '' }}"
                                            placeholder="No limit">
                                    </div>
                                @endif

                                <div class="mt-3">
                                    <div class="small fw-semibold mb-1">Restrict to Roles <span class="text-muted fw-normal">(empty = all allowed roles)</span></div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach($roles as $role)
                                            <div class="form-check form-check-inline m-0">
                                                <input class="form-check-input" type="checkbox"
                                                    name="actions[{{ $actionKey }}][roles][]"
                                                    value="{{ $role->id }}"
                                                    id="action_{{ $actionKey }}_role_{{ $role->id }}"
                                                    {{ in_array($role->id, $actionCfg['roles'] ?? [], true) ? 'checked' : '' }}>
                                                <label class="form-check-label small" for="action_{{ $actionKey }}_role_{{ $role->id }}">
                                                    {{ $role->name }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mb-4">
            <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                <i class="bi bi-save me-1"></i> Save AI Permissions
            </button>
        </div>
    </form>

    {{-- 4. Recent AI Action Activity --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-secondary"></i>Recent AI Action Proposals</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Status</th>
                            <th>Result / Summary</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentLogs as $log)
                            <tr>
                                <td>{{ $log->id }}</td>
                                <td class="fw-semibold">{{ $log->user->name ?? 'User #' . $log->user_id }}</td>
                                <td><code>{{ $log->type }}</code></td>
                                <td>
                                    @php
                                        $badge = match($log->status) {
                                            'confirmed' => 'success',
                                            'cancelled' => 'secondary',
                                            'expired'   => 'warning',
                                            default     => 'info',
                                        };
                                    @endphp
                                    <span class="badge bg-{{ $badge }}">{{ ucfirst($log->status) }}</span>
                                </td>
                                <td class="text-muted">
                                    {{ $log->result['message'] ?? json_encode($log->payload) }}
                                </td>
                                <td class="text-nowrap">{{ $log->created_at?->format('d M Y, h:i A') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No AI action proposals recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function toggleGroup(selector, state) {
    document.querySelectorAll(selector).forEach(function (el) {
        el.checked = state;
    });
}
</script>
@endsection
