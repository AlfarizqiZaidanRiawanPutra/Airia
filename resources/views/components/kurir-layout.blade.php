@props(['aktif' => 'tugas'])
<x-shell role="kurir" :aktif="$aktif">{{ $slot }}</x-shell>