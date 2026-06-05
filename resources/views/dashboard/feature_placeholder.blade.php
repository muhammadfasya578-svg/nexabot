@extends('dashboard.layout')

@section('title', $title)
@section('page_title', $title)

@section('content')
<div class="max-w-5xl mx-auto py-12 px-4 animate-fadeIn">
    <div class="bg-white border border-slate-100 rounded-3xl shadow-[0_15px_40px_rgba(15,23,42,0.04)] overflow-hidden p-8 md:p-12">
        <div class="max-w-2xl mx-auto text-center">
            <div class="w-20 h-20 bg-amber-50 text-amber-600 rounded-full flex items-center justify-center mx-auto mb-6 shadow-sm">
                <i data-lucide="lock" class="w-8 h-8"></i>
            </div>

            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mb-3">Feature Locked</h1>
            <p class="text-slate-500 text-sm mb-6">{{ $description }}</p>
            @php
                $lower = strtolower($title ?? '');
                $isBroadcast = str_contains($lower, 'broadcast');
                $isAutomation = str_contains($lower, 'automation');
            @endphp
            @if($isAutomation)
                <p class="text-xs text-amber-600 font-semibold mb-4">Catatan: Modul Automation tersedia untuk paket <strong>Basic</strong>, <strong>Pro</strong>, dan <strong>Business</strong>.</p>
            @elseif($isBroadcast)
                <p class="text-xs text-amber-600 font-semibold mb-4">Catatan: Modul Broadcast tersedia pada paket <strong>Pro</strong> dan <strong>Business</strong>.</p>
            @endif

            <div class="bg-slate-50 border border-amber-100 rounded-2xl p-6 text-left mb-6">
                <div class="relative">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <p class="text-xs text-slate-500">Paket Anda Saat Ini</p>
                            <p class="font-bold text-slate-800">{{ $user->activeSubscription()?->package?->name ?? 'Basic' }}</p>
                        </div>
                        <div class="text-sm text-slate-600">
                            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white border border-slate-100">
                                {{ $user->activeSubscription()?->package?->slug ?? 'basic' }}
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 {{ $isAutomation ? 'md:grid-cols-2' : 'md:grid-cols-3' }} gap-4">
                        <div class="p-4 bg-white rounded-xl border border-slate-100">
                            <h4 class="font-bold text-sm mb-3">Basic Plan</h4>
                            <ul class="text-sm text-slate-600 space-y-2">
                                <li>{{ $isBroadcast || $isAutomation ? '- Knowledge Base (tidak termasuk)' : '- Knowledge Base (tidak termasuk)' }}</li>
                                <li>- Document Upload</li>
                                <li>- FAQ Management</li>
                                <li>- AI Training</li>
                            </ul>
                        </div>

                        @unless($isAutomation)
                        <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-100">
                            <h4 class="font-bold text-sm mb-3">Pro</h4>
                            <ul class="text-sm text-emerald-700 space-y-2">
                                <li>{!! $isBroadcast ? '&#10003; Knowledge Base' : '&#10007; Knowledge Base' !!}</li>
                                <li>✓ Document Upload</li>
                                <li>✓ FAQ Management</li>
                                <li>✓ AI Training</li>
                            </ul>
                        </div>
                        @endunless

                        <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-100 md:col-span-1 lg:col-span-1">
                            <h4 class="font-bold text-sm mb-3">Business</h4>
                            <ul class="text-sm text-emerald-700 space-y-2">
                                <li>✓ Knowledge Base</li>
                                <li>✓ Document Upload</li>
                                <li>✓ FAQ Management</li>
                                <li>✓ AI Training</li>
                            </ul>
                        </div>
                    </div>

                    <div class="mt-6 text-center">
                        <a href="{{ route('dashboard.subscription') }}" class="inline-flex items-center gap-2 px-5 py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-extrabold text-xs shadow-md">
                            Upgrade Paket
                        </a>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-8">
                <div class="p-6 bg-white rounded-2xl border border-slate-100 text-center">
                    <i data-lucide="file-text" class="w-6 h-6 mx-auto text-slate-600 mb-3"></i>
                    <h5 class="font-bold text-sm mb-1">Document Upload</h5>
                    <p class="text-xs text-slate-500">Upload PDFs, Word docs, and text files to build your knowledge base.</p>
                </div>

                <div class="p-6 bg-white rounded-2xl border border-slate-100 text-center">
                    <i data-lucide="help-circle" class="w-6 h-6 mx-auto text-slate-600 mb-3"></i>
                    <h5 class="font-bold text-sm mb-1">FAQ Management</h5>
                    <p class="text-xs text-slate-500">Create and organize frequently asked questions for your business.</p>
                </div>

                <div class="p-6 bg-white rounded-2xl border border-slate-100 text-center">
                    <i data-lucide="cpu" class="w-6 h-6 mx-auto text-slate-600 mb-3"></i>
                    <h5 class="font-bold text-sm mb-1">AI Training</h5>
                    <p class="text-xs text-slate-500">Train your AI bot with custom knowledge for better responses.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
