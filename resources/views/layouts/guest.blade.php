<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'CvSU Carmona LMS') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            background: url('{{ asset('images/bg.jpg') }}') no-repeat center center;
            background-size: cover;
        }

        .overlay {
            background: rgba(15, 118, 110, 0.75);
        }
    </style>
</head>

<body class="font-sans antialiased min-h-screen flex items-center justify-center relative">

    <div class="overlay absolute inset-0"></div>

    <div class="relative z-10 w-full max-w-5xl bg-white rounded-2xl shadow-2xl overflow-hidden grid grid-cols-1 md:grid-cols-2 m-4">

        <!-- LEFT: BRANDING -->
        <div class="bg-green-700 text-white p-10 flex flex-col justify-center items-center text-center">

            <img src="{{ asset('images/logo.png') }}" class="h-24 w-auto object-contain mb-6">

            <h2 class="text-2xl font-bold">
                Cavite State University
            </h2>

            <p class="text-lg font-semibold mt-2">
                Carmona Campus
            </p>

            <p class="text-sm text-green-100">
                Learning Management System
            </p>

            <div class="mt-10 border-t border-green-500 w-20"></div>

            <p class="mt-10 italic text-green-50 font-medium">
                "ASCEND with Truth, Integrity,<br>
                Excellence, and Service."
            </p>

        </div>

        <!-- RIGHT: FORM SLOT -->
        <div class="p-10">
            {{ $slot }}
        </div>

    </div>

</body>
</html>
