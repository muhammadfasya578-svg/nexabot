@extends('dashboard.layout')

@section('content')
    <div class="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100">
        <!-- Locked Message -->
        <div class="p-6">
            <div class="max-w-2xl mx-auto">
                <div class="bg-white border-2 border-amber-200 rounded-2xl shadow-lg p-12 text-center">
                    <div class="mb-6">
                        <div class="inline-block p-6 bg-amber-100 rounded-full mb-4">
                            <span class="text-6xl">🔒</span>
                        </div>
                    </div>

                    <h2 class="text-3xl font-bold text-slate-900 mb-3">Fitur Terkunci</h2>
                    <p class="text-lg text-slate-600 mb-6">
                        Fitur Data AI / Knowledge Base memerlukan langganan paket aktif.
                    </p>

                    <div class="bg-slate-50 rounded-xl p-6 mb-8 text-left">
                        <h3 class="font-bold text-slate-900 mb-4">Paket Anda Saat Ini</h3>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-slate-700">Langganan Aktif:</span>
                            <span class="font-semibold text-slate-900">
                                {{ auth()->user()->activeSubscription()?->package->name ?? 'Belum berlangganan' }}
                            </span>
                        </div>
                        @if(auth()->user()->activeSubscription()?->expires_at)
                            <div class="flex items-center justify-between">
                                <span class="text-slate-700">Berakhir Pada:</span>
                                <span class="font-semibold text-slate-900">
                                    {{ auth()->user()->activeSubscription()->expires_at->format('d M Y') }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <!-- Plan Comparison -->
                    <div class="mb-8">
                        <h3 class="font-bold text-slate-900 mb-4 text-left">Fitur Berdasarkan Paket</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Basic Plan -->
                            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 text-left">
                                <p class="font-semibold text-slate-900 mb-3">Basic Plan</p>
                                <ul class="space-y-2 text-sm text-slate-700">
                                    <li>✓ Data AI (Max 5 Entri Q&A)</li>
                                    <li>✓ Unggah Dokumen (Max 20 file)</li>
                                    <li>✓ Manajemen FAQ</li>
                                    <li>✓ AI Training</li>
                                </ul>
                            </div>

                            <!-- Pro Plan & Above -->
                            <div class="bg-green-50 border-2 border-green-300 rounded-xl p-4 text-left">
                                <p class="font-semibold text-green-900 mb-3">Pro / Business / SmartAdmission</p>
                                <ul class="space-y-2 text-sm text-green-900">
                                    <li>✓ Data AI (200+ hingga Unlimited)</li>
                                    <li>✓ Unggah Dokumen (200+ hingga Unlimited)</li>
                                    <li>✓ Manajemen FAQ</li>
                                    <li>✓ AI Training</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Upgrade Button -->
                    <a href="{{ route('dashboard.subscription') }}"
                        class="inline-block px-8 py-3 bg-green-600 text-white font-bold rounded-lg hover:bg-green-700 transition mb-4">
                        Upgrade Your Plan
                    </a>

                    <p class="text-slate-600 text-sm">
                        Need help choosing a plan? <a href="/contact"
                            class="text-green-600 hover:text-green-700 font-medium">Contact our team</a>
                    </p>
                </div>

                <!-- Benefits Preview -->
                <div class="mt-12 grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm text-center">
                        <div class="text-4xl mb-3">📚</div>
                        <h4 class="font-bold text-slate-900 mb-2">Document Upload</h4>
                        <p class="text-slate-600 text-sm">Upload PDFs, Word docs, and text files to build your knowledge
                            base</p>
                    </div>

                    <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm text-center">
                        <div class="text-4xl mb-3">❓</div>
                        <h4 class="font-bold text-slate-900 mb-2">FAQ Management</h4>
                        <p class="text-slate-600 text-sm">Create and organize frequently asked questions for your business
                        </p>
                    </div>

                    <div class="bg-white rounded-xl p-6 border border-slate-200 shadow-sm text-center">
                        <div class="text-4xl mb-3">🧠</div>
                        <h4 class="font-bold text-slate-900 mb-2">AI Training</h4>
                        <p class="text-slate-600 text-sm">Train your AI bot with custom knowledge for better responses</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection