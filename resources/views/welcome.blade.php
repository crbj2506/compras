<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#FF6A00">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="Compras">
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <title>Fluxo de Compras</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&display=swap" rel="stylesheet">

        @vite(['resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-[#2C2C2C] bg-[radial-gradient(circle_at_20%_10%,#ffd8b4_0%,#fff1e2_40%,#f5f5f5_100%)]">
        <div class="relative min-h-screen overflow-hidden">
            <div class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-[#FF6A00]/20 blur-3xl"></div>
            <div class="pointer-events-none absolute bottom-10 -left-24 h-72 w-72 rounded-full bg-[#2C2C2C]/10 blur-3xl"></div>

            <header class="relative z-10 mx-auto flex w-full max-w-7xl items-center justify-between px-6 py-6">
                <a href="{{ url('/') }}" class="flex items-center gap-3" wire:navigate>
                    <x-application-logo class="h-12 w-auto drop-shadow-md" />
                    <div>
                        <p class="text-sm font-bold tracking-wide">Fluxo de Compras</p>
                        <p class="text-[11px] uppercase tracking-[0.14em] text-[#FF6A00]">Controle de requisições</p>
                    </div>
                </a>

                <nav class="flex items-center gap-2">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="rounded-xl bg-[#FF6A00] px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-[#e55f00]" wire:navigate>
                            Abrir Mesa
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-xl border border-orange-200 bg-white px-4 py-2 text-sm font-semibold text-[#2C2C2C] hover:bg-orange-50" wire:navigate>
                            Entrar
                        </a>
                    @endauth
                </nav>
            </header>

            <main class="relative z-10 mx-auto grid w-full max-w-7xl gap-10 px-6 pb-24 pt-8 md:grid-cols-2 md:items-center md:pt-14">
                <section>
                    <p class="inline-flex rounded-full border border-orange-200 bg-white px-3 py-1 text-xs font-semibold uppercase tracking-[0.14em] text-[#FF6A00]">Compras corporativas</p>
                    <h1 class="mt-5 text-4xl font-extrabold leading-tight md:text-5xl">
                        Uma esteira única para
                        <span class="text-[#FF6A00]">solicitar, cotar e receber</span>
                        materiais.
                    </h1>
                    <p class="mt-5 max-w-xl text-sm leading-relaxed text-gray-600 md:text-base">
                        Organize o fluxo por perfis, acompanhe cada etapa com histórico e mantenha o time alinhado do solicitante ao almoxarifado.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        @auth
                            <a href="{{ route('dashboard') }}" class="rounded-xl bg-[#2C2C2C] px-5 py-3 text-sm font-semibold text-white hover:bg-black" wire:navigate>
                                Ir para Mesa de Trabalho
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="rounded-xl bg-[#FF6A00] px-5 py-3 text-sm font-semibold text-white hover:bg-[#e55f00]" wire:navigate>
                                Acessar Sistema
                            </a>
                        @endauth
                    </div>
                </section>

                <section class="rounded-3xl border border-orange-100 bg-white/90 p-6 shadow-2xl shadow-orange-100/40 backdrop-blur md:p-8">
                    <h2 class="text-lg font-bold">Etapas do fluxo</h2>
                    <div class="mt-6 space-y-3">
                        <div class="flex items-start gap-3 rounded-xl bg-orange-50 p-3">
                            <span class="mt-0.5 inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#FF6A00] text-xs font-bold text-white">1</span>
                            <p class="text-sm text-gray-700">Solicitante abre requisição com especificação, quantidade e referência.</p>
                        </div>
                        <div class="flex items-start gap-3 rounded-xl bg-orange-50 p-3">
                            <span class="mt-0.5 inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#FF6A00] text-xs font-bold text-white">2</span>
                            <p class="text-sm text-gray-700">Assistente e orçamentista validam e registram cotações.</p>
                        </div>
                        <div class="flex items-start gap-3 rounded-xl bg-orange-50 p-3">
                            <span class="mt-0.5 inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#FF6A00] text-xs font-bold text-white">3</span>
                            <p class="text-sm text-gray-700">SSA aprova, comprador registra compra e almoxarifado confirma recebimento.</p>
                        </div>
                        <div class="flex items-start gap-3 rounded-xl bg-orange-50 p-3">
                            <span class="mt-0.5 inline-flex h-6 w-6 items-center justify-center rounded-full bg-[#FF6A00] text-xs font-bold text-white">4</span>
                            <p class="text-sm text-gray-700">Solicitante retira material e ciclo é concluído com rastreabilidade.</p>
                        </div>
                    </div>
                </section>
            </main>
        </div>

        <x-app-footer />
    </body>
</html>
