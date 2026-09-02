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
            background: url('{{ asset('images/cvsucarmona.jpeg') }}') no-repeat center center;
            background-size: cover;
        }

        .overlay {
            background: rgba(20, 83, 45, 0.75);
        }
    </style>
</head>

<body class="font-sans antialiased min-h-screen flex items-center justify-center relative">

    <div class="overlay absolute inset-0"></div>

    <div class="relative z-10 w-full max-w-5xl bg-white rounded-2xl shadow-2xl overflow-hidden grid grid-cols-1 md:grid-cols-2 m-4">

        <!-- LEFT: BRANDING -->
        <div class="bg-green-700 text-white p-10 flex flex-col justify-center items-center text-center">

            <div class="flex items-center justify-center gap-4 mb-6">
                <img src="{{ asset('images/logo.png') }}" alt="Cavite State University Seal" class="h-24 w-auto object-contain">
                <img src="{{ asset('images/clms-logo.png') }}" alt="CLMS Logo" class="h-24 w-auto object-contain">
            </div>

            <h2 class="text-2xl font-bold">
                Cavite State University
            </h2>

            <p class="text-lg font-semibold mt-2">
                Carmona Campus
            </p>

            <p class="text-sm text-green-100">
                Campus-Based Learning Management System (CLMS)
            </p>

            <div class="mt-10 border-t border-green-500 w-20"></div>

            <p class="mt-10 text-sm leading-7 text-green-100">
                A campus-based platform for course delivery, assignments, quizzes, and grading —
                built to keep faculty and students connected to their coursework in one place.
            </p>

        </div>

        <!-- RIGHT: FORM SLOT -->
        <div class="p-10">
            {{ $slot }}
        </div>

    </div>

</body>
</html>
