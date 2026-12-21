@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-5 border-b flex items-center justify-between"><div><h2 class="font-bold text-slate-900">Pemberitahuan</h2><p class="text-sm text-slate-500">Informasi terbaru terkait absensi dan pengajuan.</p></div><form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">Tandai semua dibaca</button></form></div>
    <div class="divide-y divide-slate-100">
        @forelse($notifications as $notification)
            <a href="{{ route('notifications.read', $notification->id) }}" class="flex gap-3 p-4 hover:bg-slate-50 {{ $notification->read_at ? '' : 'bg-emerald-50/50' }}"><span class="mt-1 h-2.5 w-2.5 rounded-full {{ $notification->read_at ? 'bg-slate-300' : 'bg-emerald-500' }}"></span><span class="min-w-0 flex-1"><strong class="block text-sm text-slate-900">{{ $notification->data['title'] ?? 'Notifikasi' }}</strong><span class="block text-sm text-slate-600 mt-1">{{ $notification->data['message'] ?? '' }}</span><small class="block text-xs text-slate-400 mt-2">{{ $notification->created_at->diffForHumans() }}</small></span></a>
        @empty
            <div class="p-10 text-center text-sm text-slate-500">Belum ada notifikasi.</div>
        @endforelse
    </div>
    <div class="p-4">{{ $notifications->links() }}</div>
</div>
@endsection
