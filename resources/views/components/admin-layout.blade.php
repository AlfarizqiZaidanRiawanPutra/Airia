@props(['judul' => null])
@php
    $aktif = match (true) {
        request()->routeIs('admin.antrean*') => 'antrean',
        request()->routeIs('admin.data-structures*') => 'struktur',
        request()->routeIs('admin.reports*') => 'laporan',
        request()->routeIs('admin.master-data*') => 'master',
        default => 'dasbor',
    };
@endphp
<x-shell role="admin" :aktif="$aktif" :judul="$judul" :lebar="true">{{ $slot }}</x-shell>