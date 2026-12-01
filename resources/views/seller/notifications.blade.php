@extends('layouts.seller')
@section('title','Notifications')
@section('page-title','Notifications')
@section('content')
<div class="seller-inbox">
    <header class="seller-inbox-heading">
        <div class="flex items-center gap-3">
            <span class="suki-tint grid h-11 w-11 shrink-0 place-items-center rounded-full bg-[#E8F5EF] text-[#1F6F5B]" aria-hidden="true"><i data-lucide="bell" class="h-5 w-5"></i></span>
            <div><h2>Notifications</h2><p><span data-seller-unread-total>{{ auth()->user()->unreadNotifications()->count() }}</span> unread</p></div>
        </div>
        <form method="POST" action="{{ route('seller.notifications.read-all') }}">@csrf @if(isset($criteria['filter']))<input type="hidden" name="filter" value="{{ $criteria['filter'] }}">@endif<button type="submit" class="inline-flex items-center gap-2"><i data-lucide="check-check" aria-hidden="true" class="h-3.5 w-3.5"></i>Mark all as read</button></form>
    </header>
    @if(session('success'))<p class="seller-inbox-success" role="status">{{ session('success') }}</p>@endif
    @if($errors->any())<div class="seller-inbox-errors" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <nav class="seller-inbox-tabs" aria-label="Notification filter"><a href="{{ route('seller.notifications.index') }}" @if(!isset($criteria['filter'])) aria-current="page" @endif>All Notifications</a><a href="{{ route('seller.notifications.index',['filter'=>'unread']) }}" @if(isset($criteria['filter'])) aria-current="page" @endif>Unread</a></nav>
    <section class="seller-inbox-list" aria-label="Your notifications">
        @forelse($rows as $notice)
            <article class="seller-inbox-item {{ $notice['unread'] ? 'is-unread' : '' }}">
                <div class="flex items-start gap-3">
                    <span @class(['suki-tint mt-0.5 grid h-9 w-9 shrink-0 place-items-center rounded-full', 'bg-[#E8F5EF] text-[#1F6F5B]' => $notice['unread'], 'bg-slate-100 text-slate-500' => ! $notice['unread']]) aria-hidden="true"><i data-lucide="{{ $notice['unread'] ? 'bell-ring' : 'bell' }}" class="h-4 w-4"></i></span>
                    <div class="min-w-0 flex-1">
                        <div class="seller-inbox-item-heading"><h3>{{ $notice['title'] }}</h3><div class="shrink-0"><x-ui.status-badge :tone="$notice['unread'] ? 'success' : 'neutral'" :icon="$notice['unread'] ? 'circle-dot' : 'check'" size="sm">{{ $notice['unread'] ? 'Unread' : 'Read' }}</x-ui.status-badge></div></div>
                        <p class="seller-inbox-message">{{ $notice['message'] }}</p>
                        @if($notice['date'])<time datetime="{{ $notice['date']->toIso8601String() }}" class="inline-flex items-center gap-1"><i data-lucide="clock" aria-hidden="true" class="h-3 w-3"></i>{{ \App\Support\ManilaTime::format($notice['date']) }}</time>@endif
                        <div class="seller-inbox-actions">
                            @if($notice['destination'])<form method="POST" action="{{ $notice['open_url'] }}">@csrf<button type="submit" class="inline-flex items-center gap-1.5"><i data-lucide="arrow-up-right" aria-hidden="true" class="h-3.5 w-3.5"></i>Open notification</button></form>@endif
                            @if($notice['unread'])<form method="POST" action="{{ route('seller.notifications.read',$notice['id']) }}">@csrf @if(isset($criteria['filter']))<input type="hidden" name="filter" value="{{ $criteria['filter'] }}">@endif<button type="submit" class="seller-inbox-secondary inline-flex items-center gap-1.5"><i data-lucide="check" aria-hidden="true" class="h-3.5 w-3.5"></i>Mark as read</button></form>@endif
                        </div>
                    </div>
                </div>
            </article>
        @empty<div class="seller-inbox-empty flex flex-col items-center gap-3 py-10 text-center"><span class="suki-tint grid h-14 w-14 place-items-center rounded-full bg-[#E8F5EF] text-[#1F6F5B]" aria-hidden="true"><i data-lucide="bell-off" class="h-7 w-7"></i></span><p>{{ isset($criteria['filter']) ? 'No unread notifications.' : 'No notifications yet.' }}</p></div>@endforelse
    </section>
    <div class="seller-inbox-pagination">{{ $notifications->links() }}</div>
</div>
@endsection
