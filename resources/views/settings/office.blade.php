@extends('layouts.app')
@section('title','Pengaturan Lokasi Kantor')
@section('content')
<div class="max-w-2xl bg-white rounded-2xl border border-slate-200 p-6"><h3 class="font-bold mb-1">Titik lokasi absensi</h3><p class="text-sm text-slate-500 mb-5">Isi koordinat kantor dan radius maksimum karyawan dapat melakukan absensi.</p>
<form method="POST" action="{{ route('office.update') }}">@csrf @method('PUT')
<div class="space-y-4"><label class="block text-sm">Nama lokasi<input name="name" value="{{ old('name',$office->name??'Kantor Utama') }}" required class="mt-1 w-full border rounded-xl p-3"></label>
<div class="grid sm:grid-cols-2 gap-3"><label class="text-sm">Latitude<input type="number" step="any" name="latitude" value="{{ old('latitude',$office->latitude??'') }}" required class="mt-1 w-full border rounded-xl p-3"></label><label class="text-sm">Longitude<input type="number" step="any" name="longitude" value="{{ old('longitude',$office->longitude??'') }}" required class="mt-1 w-full border rounded-xl p-3"></label></div>
<label class="block text-sm">Radius absensi (meter)<input type="number" name="radius_meters" min="10" max="5000" value="{{ old('radius_meters',$office->radius_meters??100) }}" required class="mt-1 w-full border rounded-xl p-3"></label>
<p class="text-xs text-slate-400">Koordinat dapat diperoleh dari peta atau fitur lokasi perangkat saat berada di kantor.</p><button class="bg-blue-700 text-white rounded-xl px-5 py-3">Simpan Pengaturan</button></div></form></div>
@endsection
