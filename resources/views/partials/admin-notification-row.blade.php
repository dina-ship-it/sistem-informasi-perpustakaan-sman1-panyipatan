{{-- resources/views/partials/admin-notification-row.blade.php --}}
<span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $toneDot[$n['tone']] ?? 'bg-slate-400' }}"></span>
<span class="min-w-0 flex-1">
    <span class="block text-sm {{ $n['unread'] ? 'font-semibold text-slate-900' : 'font-medium text-slate-700' }}">{{ $n['title'] }}</span>
    @if (!empty($n['text']))
        <span class="mt-0.5 block text-xs text-slate-500">{{ $n['text'] }}</span>
    @endif
    @if (!empty($n['at']))
        <span class="mt-0.5 block text-[11px] text-slate-400">{{ $n['at']->diffForHumans() }}</span>
    @endif
</span>