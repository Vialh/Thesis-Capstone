@php
    $headerNow = now('Asia/Manila');
    $productActivities = collect();
    $readActivityIds = collect();
    $unreadProductActivityCount = 0;
    if (auth()->user()?->isAdmin()) {
        $productActivities = \App\Models\ProductActivity::latest()->take(8)->get();
        $readActivityIds = \Illuminate\Support\Facades\DB::table('product_activity_reads')->where('user_id', auth()->id())
            ->whereIn('product_activity_id', $productActivities->pluck('id'))->pluck('product_activity_id');
        $unreadProductActivityCount = \App\Models\ProductActivity::where('id', '>', auth()->user()->product_activity_last_seen_id ?? 0)
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')->from('product_activity_reads')
                    ->whereColumn('product_activity_reads.product_activity_id', 'product_activities.id')
                    ->where('user_id', auth()->id());
            })->count();
    }
    $privateNotifications = auth()->user()->notifications()->latest()->take(8)->get();
    $privateUnreadCount = auth()->user()->unreadNotifications()->count();
    $notificationCount = $unreadProductActivityCount + $privateUnreadCount;
@endphp
<time class="workspace-header-clock" data-dashboard-clock data-time-zone="{{ $headerNow->timezoneName }}" datetime="{{ $headerNow->toIso8601String() }}">
    <span data-dashboard-date>{{ $headerNow->format('F j, Y') }}</span>
    <strong data-dashboard-time>{{ $headerNow->format('g:i:s A') }}</strong>
</time>
<script src="{{ asset('js/dashboard-clock.js') }}" defer></script>
<div class="top-right workspace-header-actions">
                    <div class="notification-wrap" id="notificationMenu">
                        <button class="notification-toggle" id="notificationToggle" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notificationPanel" data-read-url="{{ route('admin.product-activities.read') }}" data-csrf-token="{{ csrf_token() }}">
                            <x-icon name="bell" style="font-size: 1.375rem;" />
                            @if($notificationCount > 0)
                                <span class="notification-count">{{ $notificationCount }}</span>
                            @endif
                        </button>
                        <div class="notification-panel" id="notificationPanel" role="region" aria-label="Notifications">
                            <div class="notification-list">
                            <div class="notification-heading">Your account</div>
                            @forelse($privateNotifications as $notification)
                                <div class="notification-item {{ $notification->read_at ? '' : 'unread' }}">
                                    <div class="notification-message">{{ $notification->data['message'] }}</div>
                                    @if(auth()->user()->isAdmin() && !empty($notification->data['url']))<a href="{{ route('admin.password-recovery.index') }}">Review recovery requests</a>@endif
                                    <div class="notification-meta">{{ $notification->created_at->timezone('Asia/Manila')->format('M d, Y g:i A') }}</div>
                                </div>
                            @empty
                                <div class="notification-empty">No account notifications yet.</div>
                            @endforelse
                            @if(auth()->user()->isAdmin())
                            <div class="notification-heading">Recent item activity</div>
                            @forelse($productActivities as $activity)
                                <a class="notification-item {{ $activity->id > (auth()->user()->product_activity_last_seen_id ?? 0) && !$readActivityIds->contains($activity->id) ? 'unread' : '' }}" href="{{ route('admin.product-activities.open', $activity) }}">
                                    <div class="notification-message">{{ $activity->message }}</div>
                                    <div class="notification-meta">{{ $activity->actor_name }} · {{ $activity->created_at->diffForHumans() }}</div>
                                </a>
                            @empty
                                <div class="notification-empty">No item activity yet.</div>
                            @endforelse
                            @endif
                            </div>
                            <form method="POST" action="{{ route('notifications.read') }}" class="mark-all-read">
                                @csrf
                                <button type="submit" class="notification-read-link" @disabled($notificationCount === 0)>Mark all as read</button>
                                <span class="notification-read-status" role="status" aria-live="polite"></span>
                            </form>
                        </div>
                    </div>

            <details class="account-menu">
                <summary class="user-summary" aria-label="Account menu"><span class="admin-avatar"><x-icon name="user" /></span><span>{{ auth()->user()?->name }}<small>{{ ucwords(str_replace('_', ' ', auth()->user()?->role ?? '')) }}</small></span><x-icon name="chevron-down" /></summary>
                <div class="account-menu-panel">
                    @if(auth()->user()->isSuperAdmin())
                    <a class="super-admin-settings-link" href="{{ route('super-admin.settings') }}">Super Admin Settings</a>
                    @elseif(auth()->user()->role === 'admin')
                    <a class="super-admin-settings-link" href="{{ route('admin.settings') }}">Admin Settings</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit"><x-icon name="logout" /> Sign out</button></form>
                </div>
            </details>
</div>
