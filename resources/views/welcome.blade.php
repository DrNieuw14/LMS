<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CvSU Carmona LMS</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        .hero-bg {
            background: url('{{ asset('images/cvsucarmona.jpeg') }}') no-repeat center center;
            background-size: cover;
        }

        .overlay {
            background: rgba(20, 83, 45, 0.75);
        }
    </style>
</head>

<body class="font-sans antialiased bg-gray-100">

    <!-- NAVBAR -->
    <nav class="bg-white/90 backdrop-blur-md shadow-md fixed w-full z-50">
        <div class="max-w-7xl mx-auto px-6 py-3 flex justify-between items-center">

            <div class="flex items-center space-x-3">
                <img src="{{ asset('images/logo.png') }}" alt="Cavite State University Seal" class="h-10 w-auto object-contain">
                <img src="{{ asset('images/clms-logo.png') }}" alt="CLMS Logo" class="h-10 w-auto object-contain">
                <h1 class="text-lg font-bold text-gray-800">
                    CvSU Carmona LMS
                </h1>
            </div>

            <div class="space-x-4">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="px-5 py-2 bg-green-700 text-white rounded-lg shadow hover:bg-green-800 transition">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="text-sm font-medium text-gray-700 hover:text-green-700">
                        Login
                    </a>

                    <a href="{{ route('register') }}"
                       class="px-5 py-2 bg-green-700 text-white rounded-lg shadow hover:bg-green-800 transition">
                        Register
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <!-- HERO -->
    <section class="hero-bg min-h-screen flex items-center justify-center relative">

        <div class="overlay absolute inset-0"></div>

        <div class="relative z-10 text-center text-white px-6 max-w-3xl">

            <div class="flex justify-center items-center gap-6 mb-6">
                <img src="{{ asset('images/logo.png') }}" alt="Cavite State University Seal" class="h-32 w-auto object-contain drop-shadow-lg">
                <div class="h-24 w-px bg-white/30"></div>
                <img src="{{ asset('images/clms-logo.png') }}" alt="CLMS Logo" class="h-32 w-auto object-contain drop-shadow-lg">
            </div>

            <h1 class="text-5xl font-extrabold mb-4">
                CLMS
            </h1>

            <p class="text-lg text-gray-100">
                Cavite State University
            </p>
            <p class="text-lg font-semibold text-gray-100">
                Carmona Campus
            </p>
            <p class="text-base text-green-100 mt-1">
                Campus-Based Learning Management System
            </p>

            <div class="w-24 h-1 bg-yellow-400 rounded-full mx-auto my-6"></div>

            <p class="text-gray-100 leading-relaxed mt-2">
                A campus-based platform for course delivery, assignments, quizzes, and grading —
                built to keep faculty and students connected to their coursework in one place.
            </p>

            <p class="text-sm italic text-green-100 mt-4">
                ASCEND: Advancing Sustained Change and Excellence for National Development.
            </p>

            <div class="flex justify-center gap-4 mt-8">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="px-6 py-3 bg-white text-green-700 font-semibold rounded-lg shadow hover:bg-gray-200 transition">
                        Go to Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="px-6 py-3 bg-white text-green-700 font-semibold rounded-lg shadow hover:bg-gray-200 transition">
                        Login
                    </a>

                    <a href="{{ route('register') }}"
                       class="px-6 py-3 bg-green-700 text-white font-semibold rounded-lg shadow hover:bg-green-800 transition border border-white/30">
                        Register
                    </a>
                @endauth
            </div>

        </div>

    </section>

    <!-- HIGHLIGHTS STRIP -->
    @php
        $highlights = [
            [
                'title' => 'Secure Access',
                'body' => 'Protected and reliable authentication',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M12 3c2.755 0 5.455.232 8.083.678.484.083.917.494.917 1.036v6.286c0 5.207-3.376 9.62-8.166 11.174a1.24 1.24 0 0 1-.834 0C7.376 20.62 4 16.207 4 11.001V4.714c0-.542.433-.953.917-1.036A48.68 48.68 0 0 1 12 3Z" />',
            ],
            [
                'title' => 'Smart Learning',
                'body' => 'Access courses, materials, and activities anytime',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="m4.26 10.147 7.401-3.585a.75.75 0 0 1 .678 0l7.4 3.585a.75.75 0 0 1 0 1.354l-7.4 3.585a.75.75 0 0 1-.678 0l-7.4-3.585a.75.75 0 0 1 0-1.354Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M6 12.5v4.5c0 .621 2.686 2.25 6 2.25s6-1.629 6-2.25v-4.5M21 11v6" />',
            ],
            [
                'title' => 'Engaged Community',
                'body' => 'Connect, collaborate, and grow together',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />',
            ],
            [
                'title' => 'Track Progress',
                'body' => 'Monitor performance and achievements',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />',
            ],
        ];
    @endphp

    <section class="py-10 px-6" style="background: rgba(20, 83, 45, 0.95);">

        <div class="max-w-6xl mx-auto grid sm:grid-cols-2 lg:grid-cols-4 gap-8">
            @foreach($highlights as $highlight)
                <div class="flex items-start gap-3 text-white">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8 shrink-0 text-yellow-400">
                        {!! $highlight['icon'] !!}
                    </svg>
                    <div>
                        <p class="font-semibold">{{ $highlight['title'] }}</p>
                        <p class="text-sm text-green-100 leading-snug">{{ $highlight['body'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

    </section>

    <!-- WHAT CLMS OFFERS -->
    @php
        $features = [
            ['title' => 'Course Delivery', 'body' => 'Faculty organize course content, materials, and announcements in one place for every section they teach.'],
            ['title' => 'Assignments & Quizzes', 'body' => 'Students submit work and take quizzes online, with due dates, attempts, and scoring tracked automatically.'],
            ['title' => 'Grading & Feedback', 'body' => 'Faculty grade submissions and quiz attempts, and students see scores and feedback as soon as they post.'],
            ['title' => 'Progress Tracking', 'body' => 'Dashboards for faculty and students surface what needs attention: pending grading, due dates, and recent grades.'],
        ];
    @endphp

    <section class="bg-white py-16 px-6">

        <div class="max-w-6xl mx-auto text-center">

            <h2 class="text-3xl font-extrabold text-gray-800 mb-2">What CLMS Offers</h2>
            <p class="text-gray-500 mb-10">Everything faculty and students need for day-to-day coursework at CvSU Carmona.</p>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 text-left">
                @foreach($features as $feature)
                    <div class="border rounded-xl shadow-sm hover:shadow-md transition p-5">
                        <p class="font-semibold text-gray-800 mb-1">{{ $feature['title'] }}</p>
                        <p class="text-sm text-gray-500 leading-relaxed">{{ $feature['body'] }}</p>
                    </div>
                @endforeach
            </div>

        </div>

    </section>

</body>
</html>
