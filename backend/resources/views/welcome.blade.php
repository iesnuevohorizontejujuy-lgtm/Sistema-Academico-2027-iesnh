<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SGA - IESNH</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,600&display=swap" rel="stylesheet" />

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        /* Personalización de colores IESNH */
        .bg-iesnh-blue {
            background-color: #0b2e42;
        }

        .text-iesnh-blue {
            color: #0b2e42;
        }

        .bg-iesnh-cyan {
            background-color: #00b4d8;
        }

        .hover-iesnh-cyan:hover {
            background-color: #0096c7;
        }
    </style>
</head>

<body class="antialiased bg-gray-50 text-gray-800 h-screen flex flex-col justify-between">

    <div class="fixed inset-0 -z-10">
        <div class="absolute inset-0 bg-gradient-to-br from-gray-100 to-gray-200"></div>
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(#0b2e42 1px, transparent 1px); background-size: 20px 20px;"></div>
    </div>

    <main class="flex-1 flex flex-col items-center justify-center p-6">

        <div class="w-full max-w-md bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden transform transition-all hover:scale-[1.01] duration-300">

            <div class="bg-iesnh-blue p-8 text-center relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-full bg-white/5 skew-y-6 transform origin-bottom-left"></div>

                <div class="relative w-24 h-24 mx-auto bg-white rounded-full p-1 shadow-lg mb-4 flex items-center justify-center">
                    <img src="{{ asset('IsnhLogo.png') }}" alt="IESNH Logo" class="w-full h-full object-cover rounded-full">
                </div>

                <h1 class="text-2xl font-bold text-white tracking-wide">SGA</h1>
                <p class="text-sky-200 text-xs font-semibold uppercase tracking-widest mt-1">Sistema de Gestión Académica</p>
            </div>

            <div class="p-8 space-y-6">

                <div class="text-center space-y-2">
                    <h2 class="text-lg font-semibold text-gray-800">Panel de Administración</h2>
                    <p class="text-sm text-gray-500">Acceso exclusivo para personal directivo y administrativo.</p>
                </div>

                <a href="/admin/login" class="group relative flex w-full justify-center rounded-lg border border-transparent bg-iesnh-blue py-3 px-4 text-sm font-bold text-white hover:bg-[#154660] focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2 transition-all duration-200 shadow-md hover:shadow-lg">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                        <svg class="h-5 w-5 text-sky-300 group-hover:text-white transition-colors" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                    </span>
                    INGRESAR AL SISTEMA
                </a>

                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-gray-200"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="bg-white px-2 text-gray-500">o</span>
                    </div>
                </div>

                <a href="{{ config('app.frontend_url') }}" target="_blank" rel="noopener noreferrer" class="flex w-full justify-center rounded-lg border border-gray-300 bg-white py-2.5 px-4 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2 transition-all">
                    Volver al Sitio Web Público
                </a>

            </div>

            <div class="bg-gray-50 px-8 py-4 border-t border-gray-100 text-center">
                <p class="text-xs text-gray-400">
                    &copy; {{ date('Y') }} Nuevo Horizonte. Acceso Restringido.
                </p>
            </div>
        </div>

    </main>

    <footer class="py-4 text-center text-xs text-gray-400">
    
    </footer>

</body>

</html>
