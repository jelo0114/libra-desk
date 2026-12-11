<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title inertia>{{ config('app.name', 'Libra Desk') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @inertiaHead
    </head>
    <body class="bg-[#F8F5EE] text-[#1F2937] antialiased selection:bg-[#D8F3DC] selection:text-[#1B4332]">
        @inertia
    </body>
</html>
