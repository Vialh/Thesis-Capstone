<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v={{ filemtime(public_path('favicon.svg')) }}">
<script src="{{ asset('js/request-errors.js') }}?v={{ filemtime(public_path('js/request-errors.js')) }}" defer></script>
<script src="{{ asset('js/product-images.js') }}?v={{ filemtime(public_path('js/product-images.js')) }}" defer></script>
@if(session('request_retry'))<meta name="request-retry" content="{{ json_encode(session('request_retry')) }}">@endif
<link rel="stylesheet" href="{{ asset('css/print-studio.css') }}?v={{ filemtime(public_path('css/print-studio.css')) }}">
<script src="{{ asset('js/workspace.js') }}?v={{ filemtime(public_path('js/workspace.js')) }}" defer></script>
<script src="{{ asset('js/flash-feedback.js') }}?v={{ filemtime(public_path('js/flash-feedback.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/floating-descriptions.css') }}?v={{ filemtime(public_path('css/floating-descriptions.css')) }}">
<script src="{{ asset('js/floating-descriptions.js') }}?v={{ filemtime(public_path('js/floating-descriptions.js')) }}" defer></script>
<script src="{{ asset('js/confirmation-dialog.js') }}?v={{ filemtime(public_path('js/confirmation-dialog.js')) }}" defer></script>
<script src="{{ asset('js/workspace-refresh.js') }}?v={{ filemtime(public_path('js/workspace-refresh.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/loading-feedback.css') }}?v={{ filemtime(public_path('css/loading-feedback.css')) }}">
<script src="{{ asset('js/loading-feedback.js') }}?v={{ filemtime(public_path('js/loading-feedback.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/dashboard-design.css') }}?v={{ filemtime(public_path('css/dashboard-design.css')) }}">

<script src="{{ asset('js/stock-adjustments.js') }}?v={{ filemtime(public_path('js/stock-adjustments.js')) }}" defer></script>
<script src="{{ asset('js/material-stock-dialog.js') }}?v={{ filemtime(public_path('js/material-stock-dialog.js')) }}" defer></script>

<link rel="stylesheet" href="{{ asset('css/workspace-layout.css') }}?v={{ filemtime(public_path('css/workspace-layout.css')) }}">
<link rel="stylesheet" href="{{ asset('css/settings-popup.css') }}?v={{ filemtime(public_path('css/settings-popup.css')) }}">
<script src="{{ asset('js/settings-popup.js') }}?v={{ filemtime(public_path('js/settings-popup.js')) }}" defer></script>
<link rel="stylesheet" href="{{ asset('css/secret-inputs.css') }}?v={{ filemtime(public_path('css/secret-inputs.css')) }}">
<script src="{{ asset('js/secret-inputs.js') }}?v={{ filemtime(public_path('js/secret-inputs.js')) }}" defer></script>

<script src="{{ asset('js/account-header.js') }}?v={{ filemtime(public_path('js/account-header.js')) }}" defer></script>
@auth
<script src="{{ asset('js/idle-session.js') }}?v={{ filemtime(public_path('js/idle-session.js')) }}"
    data-activity-url="{{ route('session.activity') }}" data-logout-url="{{ route('logout') }}"
    data-login-url="{{ route(auth()->user()->isAdmin() ? 'login.admin' : 'login') }}"
    data-session-key="{{ session('login_log_id', auth()->id()) }}" data-csrf="{{ csrf_token() }}"
    data-idle-seconds="{{ max(0, now()->timestamp - (int) session('user_last_activity', now()->timestamp)) }}" defer></script>
@endauth
<script>
window.materialUsesWholeQuantities = unit => @json(\App\Services\MaterialQuantity::WHOLE_UNITS).includes(String(unit).trim().toLowerCase());
</script>
