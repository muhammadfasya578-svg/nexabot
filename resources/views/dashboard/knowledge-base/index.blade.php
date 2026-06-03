@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50">
    <!-- Header -->
    <div class="bg-white border-b border-slate-200 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-4xl font-bold text-slate-900 mb-1">Knowledge Base</h1>
                <p class="text-slate-600">Train AI with your business data</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="px-4 py-2 rounded-full bg-blue-100 text-blue-700 text-sm font-semibold">
                    {{ $stats['total_documents'] }} / {{ $stats['documents_limit'] }} Docs
                </span>
                <a href="{{ route('dashboard.knowledge-base.documents') }}" class="px-4 py-2 bg-green-600 text-white rounded-lg font-medium hover:bg-green-700 transition">
                    Upload Document
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="p-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Main Stats -->
            <div class="lg:col-span-2">
                <!-- Overview Cards -->
                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                        <p class="text-slate-600 text-sm mb-2">Documents</p>
                        <p class="text-3xl font-bold text-slate-900">{{ $stats['total_documents'] }}</p>
                        <p class="text-xs text-slate-500 mt-2">{{ $stats['remaining_slots'] }} slots remaining</p>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                        <p class="text-slate-600 text-sm mb-2">Chunks Created</p>
                        <p class="text-3xl font-bold text-slate-900">{{ $stats['total_chunks'] }}</p>
                        <p class="text-xs text-slate-500 mt-2">Content pieces indexed</p>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                        <p class="text-slate-600 text-sm mb-2">Storage</p>
                        <div class="flex items-baseline gap-2">
                            <p class="text-2xl font-bold text-slate-900">
                                {{ number_format($stats['storage_used'] / (1024 * 1024), 1) }}
                            </p>
                            <p class="text-sm text-slate-500">/ {{ number_format($stats['storage_limit'] / (1024 * 1024), 0) }} MB</p>
                        </div>
                        <div class="w-full bg-slate-200 rounded-full h-2 mt-3">
                            <div class="bg-green-600 h-2 rounded-full" style="width: {{ ($stats['storage_used'] / $stats['storage_limit']) * 100 }}%"></div>
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm">
                        <p class="text-slate-600 text-sm mb-2">Last Trained</p>
                        <p class="text-lg font-bold text-slate-900">
                            {{ $stats['last_trained'] ? $stats['last_trained']->diffForHumans() : 'Never' }}
                        </p>
                        <p class="text-xs text-slate-500 mt-2">Knowledge updated</p>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Quick Actions</h3>
                    <div class="grid grid-cols-3 gap-4">
                        <a href="{{ route('dashboard.knowledge-base.documents') }}" class="text-center p-4 bg-blue-50 hover:bg-blue-100 rounded-lg transition border border-blue-100">
                            <div class="text-2xl mb-2">📄</div>
                            <p class="text-sm font-medium text-slate-900">Upload Docs</p>
                        </a>

                        <a href="{{ route('dashboard.knowledge-base.faq') }}" class="text-center p-4 bg-purple-50 hover:bg-purple-100 rounded-lg transition border border-purple-100">
                            <div class="text-2xl mb-2">❓</div>
                            <p class="text-sm font-medium text-slate-900">Manage FAQ</p>
                        </a>

                        <a href="{{ route('dashboard.knowledge-base.search') }}" class="text-center p-4 bg-green-50 hover:bg-green-100 rounded-lg transition border border-green-100">
                            <div class="text-2xl mb-2">🔍</div>
                            <p class="text-sm font-medium text-slate-900">Test Search</p>
                        </a>
                    </div>
                </div>

                <!-- Recent Documents -->
                <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm mt-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-bold text-slate-900">Recent Documents</h3>
                        <a href="{{ route('dashboard.knowledge-base.documents') }}" class="text-sm text-green-600 hover:text-green-700 font-medium">View All →</a>
                    </div>

                    @if($documents->count() > 0)
                        <div class="space-y-3">
                            @foreach($documents as $doc)
                                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-lg hover:bg-slate-100 transition">
                                    <div class="flex-1">
                                        <p class="font-medium text-slate-900">{{ $doc->file_name }}</p>
                                        <p class="text-xs text-slate-500">{{ $doc->getFileTypeLabel() }} • {{ $doc->getFormattedFileSize() }}</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="inline-block px-2 py-1 rounded text-xs font-semibold
                                            @if($doc->status === 'completed') bg-green-100 text-green-700
                                            @elseif($doc->status === 'processing') bg-blue-100 text-blue-700
                                            @elseif($doc->status === 'failed') bg-red-100 text-red-700
                                            @else bg-amber-100 text-amber-700
                                            @endif
                                        ">
                                            {{ ucfirst($doc->status) }}
                                        </span>
                                        <p class="text-xs text-slate-500 mt-1">{{ $doc->created_at->format('M d, Y') }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-center text-slate-500 py-6">No documents yet</p>
                    @endif
                </div>
            </div>

            <!-- Right Sidebar -->
            <div class="lg:col-span-1">
                <!-- Package Info -->
                <div class="bg-gradient-to-br from-green-50 to-blue-50 border border-green-200 rounded-xl p-5 shadow-sm mb-6">
                    <h4 class="font-bold text-slate-900 mb-3">Your Plan</h4>
                    <p class="text-sm text-slate-700 mb-4">{{ auth()->user()->activeSubscription()?->package->name ?? 'No Active Plan' }}</p>
                    <div class="space-y-2 text-sm text-slate-600">
                        <p>✓ {{ $stats['documents_limit'] }} documents maximum</p>
                        <p>✓ {{ number_format($stats['storage_limit'] / (1024 * 1024), 0) }} MB storage</p>
                        <p>✓ Full-text search</p>
                        <p>✓ AI integration ready</p>
                    </div>
                </div>

                <!-- Supported Formats -->
                <div class="bg-white border border-slate-200 rounded-xl p-5 shadow-sm mb-6">
                    <h4 class="font-bold text-slate-900 mb-3">Supported Formats</h4>
                    <div class="space-y-2 text-sm text-slate-600">
                        <p>📄 PDF Documents</p>
                        <p>📝 Word (.docx)</p>
                        <p>📋 Text Files (.txt)</p>
                        <p>🌐 Website URLs</p>
                        <p>❓ FAQ Entries</p>
                        <p>✍️ Manual Content</p>
                    </div>
                </div>

                <!-- Tips -->
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-5 shadow-sm">
                    <h4 class="font-bold text-slate-900 mb-3">💡 Tips</h4>
                    <ul class="text-sm text-slate-700 space-y-2">
                        <li>✓ Start with important documents</li>
                        <li>✓ Keep files under 20 MB</li>
                        <li>✓ Test search regularly</li>
                        <li>✓ Update knowledge often</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
