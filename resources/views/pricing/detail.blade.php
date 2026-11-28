@php
    $entitlementService = app(\App\Services\EntitlementService::class);
    $isAiPage = ($packageKey ?? '') === 'ai-subscription';
    $titleName = $isAiPage ? 'AI Add-on' : ($package->name ?? 'Paket');
    $descriptionText = $isAiPage
        ? 'Aktifkan kecerdasan buatan untuk NexaBot Anda secara terpisah dari paket platform.'
        : ($package->description ?? '');
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Paket {{ $titleName }} — NexaBot AI</title>
    <meta name="description" content="{{ $descriptionText }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link rel="icon" type="image/png" href="{{ asset('landing_page/image/logo/favicon-192.png?v=3') }}" />
    @vite(['resources/css/app.css'])
</head>

<body class="min-h-screen bg-[#f8fafc] text-[#0f172a]">
    <div class="sticky top-0 z-50 border-b border-slate-200/80 bg-white/75 backdrop-blur-xl">
        <div class="mx-auto flex max-w-[1400px] items-center justify-between px-6 py-4 lg:px-10 xl:px-16">
            <a href="/" class="flex items-center gap-3 text-base font-semibold tracking-tight text-[#0f172a]">
                <img src="{{ asset('landing_page/image/logo/logo.png') }}" class="h-9 w-auto object-contain" alt="NexaBot AI Logo" />
                <span>NexaBot AI</span>
            </a>
            <a href="/#pricing" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 transition hover:text-[#16a34a]">
                Kembali
            </a>
        </div>
    </div>

    <main class="mx-auto w-full max-w-[1400px] px-6 pb-24 pt-12 lg:px-12 xl:px-20">
        <section class="text-center max-w-4xl mx-auto space-y-6">
            <span class="inline-flex rounded-full bg-[#ecfdf5] px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.2em] text-[#16a34a] border border-[#16a34a]/10">
                {{ $isAiPage ? 'AI Add-on Subscription' : $package->name . ' Package' }}
            </span>
            <h1 class="text-4xl font-bold tracking-tight text-[#0f172a] sm:text-5xl">
                Paket {{ $titleName }}
            </h1>
            <p class="max-w-2xl mx-auto text-base sm:text-lg text-slate-600 leading-8">
                {{ $descriptionText }}
            </p>

            @if(!$isAiPage && $package)
                <div class="inline-block rounded-3xl bg-white border border-slate-200/80 p-6 shadow-sm mt-4">
                    <p class="text-xs uppercase tracking-[0.2em] text-slate-400 font-semibold">Harga Investasi</p>
                    <div class="mt-2 flex flex-col items-center justify-center">
                        @if(!empty($package->original_price) && $package->original_price > $package->price)
                            <span class="text-sm line-through text-slate-400 font-medium mb-1">Rp{{ number_format($package->original_price, 0, ',', '.') }}/bulan</span>
                        @endif
                        <div class="flex items-baseline justify-center gap-1">
                            @if($package->is_enterprise)
                                <span class="text-4xl font-bold text-[#0f172a]">Custom</span>
                            @elseif((int) $package->price === 0)
                                <span class="text-4xl font-bold text-[#0f172a]">Gratis</span>
                                <span class="text-sm font-semibold text-slate-500">/bulan</span>
                            @else
                                <span class="text-4xl font-bold text-[#0f172a]">Rp{{ number_format($package->price, 0, ',', '.') }}</span>
                                <span class="text-sm font-semibold text-slate-500">/bulan</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-4 justify-center items-center pt-4">
                    @if($package->is_enterprise || ((int) $package->price === 0 && $package->slug !== 'basic'))
                        @if($salesWaUrl)
                            <a href="{{ $salesWaUrl }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex w-full sm:w-auto items-center justify-center rounded-full bg-slate-900 px-8 py-4 text-sm font-semibold uppercase tracking-[0.18em] text-white transition hover:bg-slate-700">
                                Hubungi Sales
                            </a>
                        @else
                            <button type="button" disabled
                                class="inline-flex w-full sm:w-auto items-center justify-center rounded-full bg-slate-200 px-8 py-4 text-sm font-semibold uppercase tracking-[0.18em] text-slate-500 cursor-not-allowed">
                                Hubungi kami
                            </button>
                        @endif
                    @else
                        <a href="{{ route('checkout', ['package' => $package->slug]) }}"
                            class="inline-flex w-full sm:w-auto items-center justify-center rounded-full bg-[#16a34a] px-8 py-4 text-sm font-semibold uppercase tracking-[0.18em] text-white transition hover:bg-[#22c55e]">
                            Pilih Paket Sekarang
                        </a>
                        @if($salesWaUrl)
                            <a href="{{ $salesWaUrl }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex w-full sm:w-auto items-center justify-center rounded-full border border-slate-300 bg-white px-8 py-4 text-sm font-semibold uppercase tracking-[0.18em] text-slate-700 transition hover:border-[#16a34a] hover:text-[#16a34a]">
                                Konsultasi &amp; Demo
                            </a>
                        @else
                            <button type="button" disabled
                                class="inline-flex w-full sm:w-auto items-center justify-center rounded-full border border-slate-200 bg-slate-100 px-8 py-4 text-sm font-semibold uppercase tracking-[0.18em] text-slate-400 cursor-not-allowed">
                                Hubungi kami
                            </button>
                        @endif
                    @endif
                </div>
            @endif
        </section>

        @if($isAiPage)
            <section class="mt-16 grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-4">
                @foreach($aiPlans as $ai)
                    @continue($ai->slug === 'ai-enterprise' || $ai->is_enterprise)
                    <div class="rounded-[2rem] border border-purple-100 bg-white p-6 shadow-sm flex flex-col justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.15em] text-purple-600">{{ $ai->name }}</p>
                            <p class="mt-2 text-xs text-slate-500">{{ $ai->description }}</p>
                            <p class="mt-3 text-2xl font-bold text-[#0f172a]">
                                @if($ai->status === 'coming_soon')
                                    Coming Soon
                                @else
                                    Rp{{ number_format($ai->price, 0, ',', '.') }}<span class="text-sm font-medium text-slate-500">/bulan</span>
                                @endif
                            </p>
                            <ul class="mt-4 space-y-2 text-xs text-slate-600">
                                @foreach($entitlementService->formatAiPlanFeatures($ai) as $feat)
                                    <li class="flex items-start gap-2">
                                        <span class="text-purple-600 font-bold">✓</span>
                                        <span>{{ $feat }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="mt-6">
                            @if($ai->status === 'coming_soon')
                                <button disabled class="w-full rounded-full bg-amber-100 px-5 py-3 text-xs font-bold uppercase text-amber-700 cursor-not-allowed">Coming Soon</button>
                            @elseif($ai->is_enterprise)
                                @php $aiSalesUrl = $entitlementService->salesWaUrl('Halo NexaBot saya tertarik ' . $ai->name); @endphp
                                @if($aiSalesUrl)
                                    <a href="{{ $aiSalesUrl }}" target="_blank" rel="noopener noreferrer" class="block w-full text-center rounded-full bg-slate-900 px-5 py-3 text-xs font-bold uppercase text-white">Hubungi Sales</a>
                                @else
                                    <button type="button" disabled class="block w-full text-center rounded-full bg-slate-200 px-5 py-3 text-xs font-bold uppercase text-slate-500 cursor-not-allowed">Hubungi kami</button>
                                @endif
                            @else
                                <a href="{{ route('ai.checkout', ['aiPlan' => $ai->slug]) }}" class="block w-full text-center rounded-full bg-purple-600 px-5 py-3 text-xs font-bold uppercase text-white">Aktifkan AI</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </section>
        @elseif($package)
            <section class="mt-16 max-w-3xl mx-auto">
                <div class="rounded-[2rem] border border-slate-200/80 bg-white p-8 shadow-sm">
                    <h2 class="text-xl font-bold text-[#0f172a]">Fitur &amp; Kapasitas Paket {{ $package->name }}</h2>
                    <ul class="mt-6 space-y-3.5">
                        @foreach($formattedFeatures['included'] as $feature)
                            <li class="flex items-start gap-3 text-sm sm:text-base text-slate-700 font-medium">
                                <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#f0fdf4] text-[#16a34a] font-bold text-xs">✓</span>
                                <span>{{ $feature }}</span>
                            </li>
                        @endforeach
                        @foreach($formattedFeatures['excluded'] as $feature)
                            <li class="flex items-start gap-3 text-sm sm:text-base text-slate-400 line-through opacity-70">
                                <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-400 font-bold text-xs">✕</span>
                                <span>{{ $feature }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
    </main>
</body>

</html>
