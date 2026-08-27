<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- 本地 Bootstrap CSS -->
        <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">

        <!-- 本地 Bootstrap Icons -->
        <link href="{{ asset('vendor/bootstrap/icons/bootstrap-icons.css') }}" rel="stylesheet">

        <!-- 本地 Font Awesome (可选) -->
        <!-- <link href="{{ asset('vendor/fontawesome/css/all.min.css') }}" rel="stylesheet"> -->
        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
        @stack('styles')

        <!-- Bootstrap 5 CSS -->
        <style>
            body {
                padding-top: 20px;
                background-color: #f8f9fa;
            }
            .main-container {
                max-width: 1200px;
                margin: 0 auto;
                padding: 20px;
            }
            .card {
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                transition: transform 0.2s;
            }
            .card:hover {
                transform: translateY(-5px);
            }
            .navbar-brand {
                font-weight: bold;
                font-size: 1.5rem;
            }
        </style>
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100 dark:bg-gray-900">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @if (isset($header))
                <header class="bg-white dark:bg-gray-800 shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main>

                <!-- 主要内容 -->
                <div class="main-container">
                    <x-back-button />
                    @yield('content')
                </div>

                <!-- 页脚 -->
                <footer class="mt-5 py-4 bg-light text-center">
                    <div class="container">
                        <p class="mb-0">© 2026 财务评分系统 | Laravel + Docker + ECharts</p>
                    </div>
                </footer>

                <!-- Bootstrap JS -->
                @stack('scripts')
            </main>
        </div>
    </body>
</html>
