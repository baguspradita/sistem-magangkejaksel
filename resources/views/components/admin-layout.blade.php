@props(['title' => null, 'breadcrumb' => 'Dashboard'])

@include('admin.layouts.app', [
    'title' => $title,
    'breadcrumb' => $breadcrumb,
    'slot' => $slot,
])
