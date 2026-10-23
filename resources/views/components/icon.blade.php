@props(['name', 'title' => null])
@php
    $paths = [
        'menu' => 'M3 6h18M3 12h18M3 18h18',
        'logout' => 'M9 3H4v18h5M9 12h13m-5-5 5 5-5 5',
        'layers' => 'm12 3 10 5-10 5L2 8Zm-10 9 10 5 10-5M2 16l10 5 10-5',
        'home' => 'M3 10 12 3l9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1Z',
        'package' => 'm3 7 9-4 9 4v10l-9 4-9-4Zm0 0 9 4 9-4M12 11v10M7.5 5l9 4',
        'chart' => 'M4 3v17h17M8 16v-5M13 16V7M18 16V4',
        'wallet' => 'M20 8V5a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15v12H5a2 2 0 0 1-2-2V6M20 12h-5v4h5',
        'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M16 3a4 4 0 0 1 0 8M22 21v-2a4 4 0 0 0-3-3.87M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
        'archive' => 'M3 3h18v4H3ZM5 7v14h14V7M10 11h4',
        'user' => 'M20 21v-2a6 6 0 0 0-6-6h-4a6 6 0 0 0-6 6v2M16 6a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
        'search' => 'M21 21l-5-5M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0',
        'eye' => 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12ZM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
        'eye-off' => 'm3 3 18 18M10.6 5.1 12 5c6.5 0 10 7 10 7a18 18 0 0 1-3 3.8M6.2 6.2A19 19 0 0 0 2 12s3.5 7 10 7a12 12 0 0 0 5.8-1.8M9.9 9.9a3 3 0 0 0 4.2 4.2',
        'chevron-down' => 'm6 9 6 6 6-6',
        'alert' => 'm12 3 10 18H2ZM12 9v4M12 17h.01',
        'trending-up' => 'm3 17 6-6 4 4 8-12M15 3h6v6',
        'cart' => 'M2 3h3l3 12h11l3-8H6M10 20h.01M18 20h.01',
        'file' => 'M14 2H5v20h14V7ZM14 2v5h5M8 12h8M8 16h8',
        'arrow-left' => 'M20 12H4m6-6-6 6 6 6',
        'bell' => 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4',
        'crown' => 'm3 5 4 5 5-7 5 7 4-5-2 13H5ZM5 21h14',
    ];
@endphp
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" @if($title) role="img" @else aria-hidden="true" @endif focusable="false" {{ $attributes->class(['app-icon'])->style(['display: inline-block', 'vertical-align: middle', 'flex-shrink: 0']) }}>
    @if($title)<title>{{ $title }}</title>@endif
    <path d="{{ $paths[$name] }}" />
</svg>
