@extends('dashboard.layout')

@section('content')
<div class="min-h-screen bg-slate-50 p-4 md:p-8">
    <div class="max-w-xl mx-auto">
        <!-- Breadcrumbs -->
        <nav class="flex text-xs font-bold text-slate-450 text-slate-400 mb-6 gap-1.5 uppercase tracking-wider">
            <a href="{{ route('dashboard.automation.index') }}" class="hover:text-slate-800 transition">Automation</a>
            <span class="text-slate-300">/</span>
            <span class="text-slate-800">New Workflow</span>
        </nav>

        <div class="bg-white border border-slate-100 rounded-2xl p-8 shadow-sm">
            <h1 class="text-2xl font-extrabold text-slate-900 mb-2 tracking-tight">Create New Workflow</h1>
            <p class="text-slate-500 text-sm mb-6">Create a canvas-based automation sequence. You can configure your triggers, custom conditions, delays, and bot actions in the visual canvas editor.</p>

            <form action="{{ route('dashboard.automation.store') }}" method="POST">
                @csrf
                
                <div class="mb-6">
                    <label for="name" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">Workflow Name</label>
                    <input type="text" name="name" id="name" required placeholder="e.g., WhatsApp Leads Autopilot"
                           class="w-full bg-white border border-slate-200 hover:border-slate-300 rounded-xl px-4 py-3 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm">
                    @error('name')
                        <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-8">
                    <label for="description" class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2.5">Description (Optional)</label>
                    <textarea name="description" id="description" rows="3" placeholder="Describe the purpose of this workflow..."
                              class="w-full bg-white border border-slate-200 hover:border-slate-300 rounded-xl px-4 py-3 text-slate-800 placeholder-slate-400 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500/20 text-sm transition shadow-sm"></textarea>
                    @error('description')
                        <p class="text-rose-600 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('dashboard.automation.index') }}" 
                       class="px-5 py-2.5 border border-slate-200 hover:bg-slate-50 text-slate-600 rounded-xl font-bold text-xs transition duration-200">
                        Cancel
                    </a>
                    <button type="submit" 
                            class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs transition duration-200 shadow-md shadow-emerald-500/10">
                        Create & Open Canvas
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
