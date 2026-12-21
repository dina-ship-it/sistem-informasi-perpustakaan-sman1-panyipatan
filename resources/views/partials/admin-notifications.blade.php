{{-- resources/views/partials/admin-notifications.blade.php --}}
{{-- Variabel $notifItems & $notifUnread disuplai oleh AdminNotificationComposer. --}}
@php
    $notifItems  = $notifItems  ?? collect();
    $notifUnread = $notifUnread ?? 0;
    $toneDot = [
        'rose'  => 'bg-rose-500',
        'amber' => 'bg-amber-500',
        'green' => 'bg-emerald-500',
        'blue'  => 'bg-blue-500',
    ];
@endphp

<div class="relative" id="notif-root">
    <button type="button" id="notif-toggle"
            class="relative flex h-10 w-10 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-200"
            aria-haspopup="true" aria-expanded="false" aria-label="Notifikasi">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
        </svg>
        @if ($notifUnread > 0)
            <span class="absolute -right-0.5 -top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white">
                {{ $notifUnread > 99 ? '99+' : $notifUnread }}
            </span>
        @endif
    </button>

    <div id="notif-menu"
         class="absolute right-0 z-50 mt-2 hidden w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg"
         role="menu">
        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <h3 class="text-sm font-bold text-slate-900">Notifikasi</h3>
            @if ($notifUnread > 0)
                <form method="POST" action="{{ route('admin.notifications.readAll') }}">
                    @csrf
                    <button type="submit" class="text-xs font-semibold text-blue-600 hover:text-blue-800">Tandai semua dibaca</button>
                </form>
            @endif
        </div>

        <ul class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
            @forelse ($notifItems as $n)
                @php
                    $rowClass = 'flex items-start gap-3 px-4 py-3 ' . ($n['unread'] ? 'bg-blue-50/40 ' : '') . ($n['url'] ? 'hover:bg-slate-50' : '');
                @endphp
                <li>
                    @if ($n['url'])
                        <a href="{{ $n['url'] }}" class="{{ $rowClass }}">
                            @include('partials.admin-notification-row', ['n' => $n, 'toneDot' => $toneDot])
                        </a>
                    @else
                        <div class="{{ $rowClass }}">
                            @include('partials.admin-notification-row', ['n' => $n, 'toneDot' => $toneDot])
                        </div>
                    @endif
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-slate-400">Tidak ada notifikasi.</li>
            @endforelse
        </ul>

        <div class="grid grid-cols-2 divide-x divide-slate-100 border-t border-slate-100 text-center text-xs font-semibold">
            <a href="{{ route('admin.fines') }}" class="px-3 py-2.5 text-slate-600 hover:bg-slate-50">Denda &amp; Pembayaran</a>
            <a href="{{ route('admin.whatsapp') }}" class="px-3 py-2.5 text-slate-600 hover:bg-slate-50">Log WhatsApp</a>
        </div>
    </div>
</div>

<script>
    (function () {
        var root = document.getElementById('notif-root');
        if (!root) return;
        var btn = document.getElementById('notif-toggle');
        var menu = document.getElementById('notif-menu');
        function close() { menu.classList.add('hidden'); btn.setAttribute('aria-expanded', 'false'); }
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = menu.classList.toggle('hidden') === false;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (e) { if (!root.contains(e.target)) close(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    })();
</script>