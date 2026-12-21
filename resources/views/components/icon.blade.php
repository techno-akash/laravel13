@props(['name'])

<svg {{ $attributes->class(['ui-icon']) }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
    fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"
    aria-hidden="true" focusable="false">
    @switch($name)
        @case('cart')
            <path d="M2.5 3.5h2.2l2.4 11.1a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 2-1.5l1.7-7.2H5.6" />
            <circle cx="9.5" cy="20" r="1.25" />
            <circle cx="17.5" cy="20" r="1.25" />
            @break
        @case('search')
            <circle cx="10.8" cy="10.8" r="6.2" />
            <path d="m15.2 15.2 4.5 4.5" />
            @break
        @case('back')
            <path d="M20 12H4m7-7-7 7 7 7" />
            @break
        @case('forward')
            <path d="M4 12h16m-7-7 7 7-7 7" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16" />
            @break
        @case('sidebar')
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="M9 5v14m6-10-3 3 3 3" />
            @break
        @case('close')
            <path d="m6 6 12 12M18 6 6 18" />
            @break
        @case('edit')
            <path d="m4 16-.5 4.5 4.5-.5L20 8l-4-4L4 16Zm9.5-9.5 4 4" />
            @break
        @case('trash')
            <path d="M4 6h16M9 6V3.5h6V6m3 0-.8 14H6.8L6 6m4 4v6m4-6v6" />
            @break
        @case('check')
            <path d="m5 12 4 4L19 6" />
            @break
        @case('refresh')
            <path d="M20 5v5h-5m4.5-.5A8 8 0 1 0 20 14" />
            @break
        @case('login')
            <path d="M11 4h8a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-8M3 12h12m-4-4 4 4-4 4" />
            @break
        @case('logout')
            <path d="M12 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h7m-2-8h11m-4-4 4 4-4 4" />
            @break
        @case('receipt')
            <path d="M6 3.5v17l3-2 3 2 3-2 3 2v-17l-3 2-3-2-3 2-3-2Zm3 5.5h6m-6 4h6" />
            @break
        @case('message')
            <path d="M20 5H4v12h4v3l4-3h8V5ZM8 9h8m-8 4h5" />
            @break
        @case('megaphone')
            <path d="M4 9v6h5l9 4V5L9 9H4Zm5 0v6l2 5m9-9h2m-2 4 1 1m-1-9 1-1" />
            @break
        @case('terminal')
            <rect x="3" y="5" width="18" height="14" rx="2" />
            <path d="m7 9 3 3-3 3m6 0h4" />
            @break
        @case('package')
            <path d="M4 8.5 12 4l8 4.5v7L12 20l-8-4.5v-7Zm0 0 8 4.5 8-4.5M12 13v7m-4-13.75 8 4.5" />
            @break
        @case('grid')
            <rect x="4" y="4" width="6" height="6" rx="1" />
            <rect x="14" y="4" width="6" height="6" rx="1" />
            <rect x="4" y="14" width="6" height="6" rx="1" />
            <rect x="14" y="14" width="6" height="6" rx="1" />
            @break
        @case('layers')
            <path d="m3 8 9-5 9 5-9 5-9-5Zm0 4 9 5 9-5M3 16l9 5 9-5" />
            @break
        @case('document')
            <path d="M6 3h8l4 4v14H6V3Zm8 0v4h4m-9 5h6m-6 4h6" />
            @break
        @case('tag')
            <path d="M4 4h7l9 9-7 7-9-9V4Z" />
            <circle cx="8" cy="8" r="1" />
            @break
        @case('sliders')
            <path d="M4 6h7m4 0h5M4 12h3m4 0h9M4 18h10m4 0h2m-9-14v4m-4 2v4m11 2v4" />
            @break
        @case('store')
            <path d="M3 9h18l-2-5H5L3 9Zm1 0v11h16V9M9 20v-6h6v6" />
            @break
        @case('filter')
            <path d="M3.5 5h17l-6.5 7.5v5l-4 2v-7L3.5 5Z" />
            @break
        @case('image')
            <rect x="3.5" y="4" width="17" height="16" rx="2" />
            <circle cx="8.5" cy="9" r="1.1" />
            <path d="m4 17 4.5-4 3 2.5 3.7-4.5 4.9 5" />
            @break
        @case('user')
            <circle cx="12" cy="8" r="4" />
            <path d="M4.5 20a7.5 7.5 0 0 1 15 0" />
            @break
        @case('heart')
            <path d="M12 20s-7.5-4.4-7.5-10A4.5 4.5 0 0 1 12 7a4.5 4.5 0 0 1 7.5 3c0 5.6-7.5 10-7.5 10Z" />
            @break
        @case('printer')
            <path d="M7 9V4h10v5M7 17H4V9h16v8h-3M7 14h10v6H7v-6Z" />
            @break
    @endswitch
</svg>
