@props(['judul' => null])
@php
    $aktif = match (true) {
        request()->routeIs('admin.antrean*') => 'antrean',
        request()->routeIs('admin.perangkat*') => 'perangkat',
        request()->routeIs('admin.master-data*') => 'rumah',
        request()->routeIs('admin.reports*') => 'laporan',
        request()->routeIs('admin.data-structures*') => 'struktur',
        default => 'dashboard',
    };
@endphp
<x-shell role="admin" :aktif="$aktif" :judul="$judul" :lebar="true">{{ $slot }}</x-shell>
