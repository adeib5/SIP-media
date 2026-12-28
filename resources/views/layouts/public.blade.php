<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#064a69">
        <meta name="description" content="Sistem Informasi Pendaftaran dan Kerja Sama Media Massa Kota Bandar Lampung.">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'SIP MEDIA') · SIP MEDIA</title>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        @yield('content')
    </body>
</html>
