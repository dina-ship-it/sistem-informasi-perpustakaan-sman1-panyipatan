@extends('layouts.admin')

@section('title', $title)

@section('content')
    <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center shadow-sm">
        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-royal">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085"/>
            </svg>
        </span>
        <h2 class="mt-4 text-lg font-bold text-slate-900">{{ $title }}</h2>
        <p class="mt-1 text-sm text-slate-500">Halaman ini sedang dalam pengembangan.</p>
    </div>
@endsection