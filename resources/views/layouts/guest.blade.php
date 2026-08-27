<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>翔达企业有限公司</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased">
        <div class="relative min-h-screen overflow-hidden bg-[radial-gradient(circle_at_top,_rgba(14,165,233,0.12),_transparent_38%),linear-gradient(180deg,_#f8fafc_0%,_#eef2ff_100%)]">
            <div class="pointer-events-none absolute inset-0">
                <div class="absolute -top-24 right-[-6rem] h-72 w-72 rounded-full bg-sky-400/20 blur-3xl"></div>
                <div class="absolute bottom-[-5rem] left-[-4rem] h-72 w-72 rounded-full bg-indigo-400/20 blur-3xl"></div>
            </div>

            <div class="relative mx-auto flex min-h-screen max-w-6xl items-center px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid w-full gap-10 lg:grid-cols-[1.05fr_0.95fr] lg:items-center">
                    <div class="hidden lg:block lg:pr-12">
                        <div class="inline-flex items-center gap-3 rounded-full border border-white/70 bg-white/75 px-4 py-2 text-sm font-medium text-slate-600 shadow-sm backdrop-blur">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            内部管理系统
                        </div>

                        <h1 class="mt-6 text-4xl font-semibold tracking-tight text-slate-900">
                            翔达企业有限公司
                        </h1>
                        <p class="mt-4 max-w-xl text-lg leading-8 text-slate-600">
                            统一登录入口，用于访问公司内部业务系统与数据管理模块。
                        </p>
                    </div>

                    <div class="mx-auto w-full max-w-md">
                        <div class="overflow-hidden rounded-3xl border border-white/70 bg-white/85 shadow-[0_20px_60px_rgba(15,23,42,0.12)] backdrop-blur">
                            <div class="h-1 bg-gradient-to-r from-sky-500 via-indigo-500 to-cyan-400"></div>
                            <div class="px-6 py-8 sm:px-8">
                                {{ $slot }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>
