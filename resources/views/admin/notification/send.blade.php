@extends('admin.layouts.admin')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-1"><i class="fas fa-bell text-warning me-2"></i>Test FCM Notification Center</h2>
            <p class="text-muted mb-0">Dispatch test Firebase Cloud Messaging push notifications to Astro Setu or Pandit Setu devices.</p>
        </div>
        <span class="badge bg-dark">Super Admin Only</span>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Validation Error:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('fcm_result'))
        @php($res = session('fcm_result'))
        <div class="card mb-4 border-{{ $res['success'] ? 'success' : 'danger' }}">
            <div class="card-header bg-{{ $res['success'] ? 'success' : 'danger' }} text-white d-flex justify-content-between align-items-center">
                <span>
                    <i class="fas {{ $res['success'] ? 'fa-check-circle' : 'fa-exclamation-triangle' }} me-2"></i>
                    {{ $res['success'] ? 'FCM Dispatch Succeeded' : 'FCM Dispatch Failed' }}
                </span>
                <span class="badge bg-light text-dark">{{ $res['app_target'] === 'pandit_setu' ? 'Pandit Setu' : 'Astro Setu' }}</span>
            </div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-3">Recipient</dt>
                    <dd class="col-sm-9">{{ $res['recipient_label'] ?? 'N/A' }}</dd>

                    @if (!empty($res['token_preview']))
                        <dt class="col-sm-3">Token Preview</dt>
                        <dd class="col-sm-9"><code>{{ $res['token_preview'] }}</code></dd>
                    @endif

                    @if ($res['success'])
                        <dt class="col-sm-3">FCM Message ID</dt>
                        <dd class="col-sm-9"><code>{{ $res['message_id'] ?? 'dispatched' }}</code></dd>
                    @else
                        <dt class="col-sm-3">Error Reason</dt>
                        <dd class="col-sm-9 text-danger">{{ $res['error'] ?? 'Unknown FCM error' }}</dd>
                        @if (!empty($res['unregistered']))
                            <dt class="col-sm-3">Token Status</dt>
                            <dd class="col-sm-9"><span class="badge bg-warning text-dark">UNREGISTERED / STALE TOKEN</span></dd>
                        @endif
                    @endif
                </dl>
            </div>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('fcm.send') }}" id="fcm-test-form">
                @csrf

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="app_target" class="form-label fw-semibold">Target App</label>
                        <select name="app_target" id="app_target" class="form-select" required>
                            <option value="pandit_setu" {{ old('app_target', 'pandit_setu') === 'pandit_setu' ? 'selected' : '' }}>
                                Pandit Setu (Astrologers / Admins)
                            </option>
                            <option value="astro_setu" {{ old('app_target') === 'astro_setu' ? 'selected' : '' }}>
                                Astro Setu (End Users)
                            </option>
                        </select>
                    </div>

                    <div class="col-md-8">
                        <label for="recipient_id" class="form-label fw-semibold">Recipient</label>
                        <select name="recipient_id" id="recipient_id" class="form-select">
                            <option value="">-- Select a recipient --</option>
                        </select>
                        <small class="text-muted">Shows name, email, and whether an FCM token is currently registered.</small>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="token" class="form-label fw-semibold">Raw FCM Token Override (Optional)</label>
                    <input
                        type="text"
                        name="token"
                        id="token"
                        class="form-control"
                        value="{{ old('token') }}"
                        placeholder="Paste a raw device FCM token to override the selected recipient..."
                    >
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label fw-semibold">Notification Title</label>
                        <input
                            type="text"
                            name="title"
                            id="title"
                            class="form-control"
                            value="{{ old('title', 'Test Notification') }}"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="data_json" class="form-label fw-semibold">Custom Data Payload (Optional JSON)</label>
                        <input
                            type="text"
                            name="data_json"
                            id="data_json"
                            class="form-control font-monospace"
                            value="{{ old('data_json', '{"type":"test_notification"}') }}"
                            placeholder='{"type":"test_notification","session_id":"123"}'
                        >
                    </div>
                </div>

                <div class="mb-4">
                    <label for="body" class="form-label fw-semibold">Notification Body</label>
                    <textarea
                        name="body"
                        id="body"
                        rows="3"
                        class="form-control"
                        required
                    >{{ old('body', 'This is a test push notification from Astro Setu Super Admin.') }}</textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane me-1"></i> Send Test Notification
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const recipientsByApp = {
            astro_setu: @json($astroSetuRecipients ?? []),
            pandit_setu: @json($panditSetuRecipients ?? [])
        };
        const oldRecipientId = @json(old('recipient_id'));
        const appSelect = document.getElementById('app_target');
        const recipientSelect = document.getElementById('recipient_id');

        function renderRecipients() {
            const app = appSelect.value;
            const list = recipientsByApp[app] || [];
            recipientSelect.innerHTML = '<option value="">-- Select a recipient --</option>';

            list.forEach(function (item) {
                const opt = document.createElement('option');
                opt.value = item.id;
                const badge = item.has_token ? '[FCM Token Registered]' : '[No Token]';
                opt.textContent = item.name + ' (' + item.email + ') ' + badge;
                if (oldRecipientId && String(oldRecipientId) === String(item.id)) {
                    opt.selected = true;
                }
                recipientSelect.appendChild(opt);
            });
        }

        appSelect.addEventListener('change', renderRecipients);
        renderRecipients();
    })();
</script>
@endsection
