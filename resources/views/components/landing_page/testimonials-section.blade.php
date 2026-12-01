<section id="testimonials" class="relative mt-32 border-t border-slate-100 dark:border-slate-800/60 pt-24 pb-24 overflow-hidden bg-slate-50/30 dark:bg-slate-950/10">
    {{-- High-end background glowing spots --}}
    <div class="absolute top-1/4 right-0 w-[450px] h-[450px] bg-emerald-500/5 dark:bg-emerald-500/10 rounded-full blur-[120px] pointer-events-none z-0"></div>
    <div class="absolute bottom-10 left-0 w-[350px] h-[350px] bg-teal-500/5 dark:bg-teal-500/10 rounded-full blur-[100px] pointer-events-none z-0"></div>

    <div class="relative z-10 max-w-6xl mx-auto px-4">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
            
            {{-- Left Column (Span 5): Header, Stats & Collapsible Form --}}
            <div class="lg:col-span-5 lg:sticky lg:top-24 space-y-8">
                <div>
                    <span class="inline-block px-3.5 py-1.5 bg-emerald-50 dark:bg-emerald-950/35 text-emerald-600 dark:text-emerald-400 text-[10px] font-extrabold uppercase tracking-widest rounded-full mb-4">
                        Testimoni & Kepuasan
                    </span>
                    <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-tight">
                        Apa Kata Client Kami
                    </h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-4 font-semibold leading-relaxed">
                        Dengarkan langsung dari bisnis dan institusi yang telah meningkatkan konversi chat, efisiensi CS, dan automasi sales menggunakan NexaBot AI.
                    </p>
                </div>

                {{-- Bento Stats Widget --}}
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-white/60 dark:bg-slate-900/60 backdrop-blur-md border border-slate-200/50 dark:border-slate-800/50 rounded-2xl p-4 flex items-center gap-3 shadow-sm hover:shadow transition duration-300">
                        <div class="w-10 h-10 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-500 shrink-0">
                            <svg class="w-5 h-5 fill-amber-500 text-amber-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                        </div>
                        <div>
                            <div class="text-[10px] text-slate-400 dark:text-slate-500 font-bold uppercase tracking-wider">Rating</div>
                            <div class="text-base font-extrabold text-slate-800 dark:text-slate-100">{{ $averageRating }} / 5.0</div>
                        </div>
                    </div>
                    
                    <div class="bg-white/60 dark:bg-slate-900/60 backdrop-blur-md border border-slate-200/50 dark:border-slate-800/50 rounded-2xl p-4 flex items-center gap-3 shadow-sm hover:shadow transition duration-300">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/10 flex items-center justify-center text-emerald-500 shrink-0">
                            <i data-lucide="message-square" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <div class="text-[10px] text-slate-400 dark:text-slate-500 font-bold uppercase tracking-wider">Testimoni</div>
                            <div class="text-base font-extrabold text-slate-800 dark:text-slate-100">{{ $testimonialCount }} Client</div>
                        </div>
                    </div>
                </div>

                {{-- Collapsible Submission Form Card --}}
                <div class="rounded-3xl border border-slate-200/60 dark:border-slate-800/60 bg-white/80 dark:bg-slate-900/50 backdrop-blur-md p-6 shadow-sm">
                    <button id="toggle-form-btn" class="w-full flex items-center justify-between px-4 py-3 bg-emerald-50/50 dark:bg-emerald-950/20 text-emerald-700 dark:text-emerald-400 font-extrabold text-xs uppercase tracking-wider rounded-2xl hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition duration-300 cursor-pointer outline-none">
                        <span>Bagikan Pengalaman Anda</span>
                        <svg id="toggle-form-icon" class="w-4 h-4 transition-transform duration-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                    </button>

                    <div id="form-container" class="max-h-0 overflow-hidden transition-all duration-500 ease-in-out">
                        <div class="pt-6 space-y-4">
                            @if(session('testimonial_success'))
                                <div class="rounded-2xl border border-emerald-100 bg-emerald-50 dark:bg-emerald-950/20 dark:border-emerald-900/50 p-4 text-xs font-bold text-emerald-700 dark:text-emerald-400 shadow-sm flex items-start gap-2.5">
                                    <i data-lucide="check-circle" class="w-4.5 h-4.5 text-emerald-500 shrink-0 mt-0.5"></i>
                                    <span>Terima kasih! Review Anda berhasil dikirim dan akan segera tampil setelah diverifikasi.</span>
                                </div>
                            @endif

                            @if($errors->any())
                                <div class="rounded-2xl border border-rose-100 bg-rose-50 dark:bg-rose-950/20 dark:border-rose-900/50 p-4 text-xs font-bold text-rose-700 dark:text-rose-400 shadow-sm space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <div class="flex items-center gap-1.5">
                                            <i data-lucide="alert-circle" class="w-3.5 h-3.5 text-rose-500 shrink-0"></i>
                                            <span>{{ $error }}</span>
                                        </div>
                                    @endforeach
                                    <p class="text-[10px] font-semibold text-rose-500 pt-1">Catatan: Jika sebelumnya Anda memilih Foto Profil / Logo, silakan pilih ulang file sebelum mengirim kembali.</p>
                                </div>
                            @endif

                            <form action="{{ route('testimonials.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                                @csrf

                                {{-- Name --}}
                                <div>
                                    <label class="block text-[10px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5 font-semibold">Nama Lengkap *</label>
                                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Nama Anda" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/30 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100 transition">
                                </div>

                                {{-- Position & Company --}}
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-[10px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5 font-semibold">Jabatan / Posisi</label>
                                        <input type="text" name="position" value="{{ old('position') }}" placeholder="CEO, Manager, dll" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/30 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100 transition">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5 font-semibold">Nama Perusahaan *</label>
                                        <input type="text" name="company" value="{{ old('company') }}" required placeholder="PT Bisnis Hebat" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/30 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100 transition">
                                    </div>
                                </div>

                                {{-- File Uploads (Modernized Widgets) --}}
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div class="border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl p-3 bg-slate-50/30 dark:bg-slate-950/10 hover:border-emerald-500/40 dark:hover:border-emerald-500/20 transition">
                                        <label class="block text-[10px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2 text-center">Foto Profil</label>
                                        <input type="file" name="photo" accept=".png,.jpg,.jpeg,.webp,.svg,image/png,image/jpeg,image/webp,image/svg+xml" class="w-full text-[10px] text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[10px] file:font-bold file:bg-emerald-50 file:text-emerald-700 dark:file:bg-slate-800 dark:file:text-slate-300 cursor-pointer">
                                    </div>
                                    <div class="border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl p-3 bg-slate-50/30 dark:bg-slate-950/10 hover:border-emerald-500/40 dark:hover:border-emerald-500/20 transition">
                                        <label class="block text-[10px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2 text-center">Logo Perusahaan</label>
                                        <input type="file" name="company_logo" accept=".png,.jpg,.jpeg,.webp,.svg,image/png,image/jpeg,image/webp,image/svg+xml" class="w-full text-[10px] text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[10px] file:font-bold file:bg-emerald-50 file:text-emerald-700 dark:file:bg-slate-800 dark:file:text-slate-300 cursor-pointer">
                                    </div>
                                </div>

                                {{-- Rating selector --}}
                                <div>
                                    <label class="block text-[10px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5">Rating Anda *</label>
                                    <input type="hidden" name="rating" id="rating-input" value="5">
                                    <div class="flex gap-2" id="star-rating-container">
                                        @for($i = 1; $i <= 5; $i++)
                                            <button type="button" data-value="{{ $i }}" class="star-btn outline-none focus:outline-none transition-transform active:scale-90 cursor-pointer">
                                                <svg class="w-7 h-7 text-amber-500 fill-amber-500 transition-colors duration-200" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                            </button>
                                        @endfor
                                    </div>
                                </div>

                                {{-- Testimonial --}}
                                <div>
                                    <label class="block text-[10px] font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1.5 font-semibold">Testimoni Anda * (Min. 30, Max. 300 karakter)</label>
                                    <textarea name="testimonial" id="testimonial-textarea" required minlength="30" maxlength="300" placeholder="Tulis review jujur Anda..." rows="4" class="w-full rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/30 px-4 py-2.5 text-xs font-semibold outline-none focus:border-emerald-500 text-slate-800 dark:text-slate-100 transition resize-none">{{ old('testimonial') }}</textarea>
                                    <div class="flex justify-between items-center mt-1.5 px-1">
                                        <span class="text-[10px] text-slate-400 dark:text-slate-555 font-semibold select-none">Minimal 30 karakter</span>
                                        <span id="char-counter" class="text-[10px] text-slate-400 dark:text-slate-500 font-bold">0 / 300</span>
                                    </div>
                                </div>

                                {{-- Checkboxes / Permissions --}}
                                <div class="space-y-2.5 pt-2">
                                    <label class="flex items-start gap-2.5 cursor-pointer">
                                        <input type="checkbox" name="permission_show_photo" value="1" {{ old('permission_show_photo', 1) ? 'checked' : '' }} class="mt-0.5 rounded border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 text-emerald-500 focus:ring-emerald-500">
                                        <span class="text-xs text-slate-500 dark:text-slate-400 font-semibold select-none">Tampilkan foto profil saya di public</span>
                                    </label>
                                    <label class="flex items-start gap-2.5 cursor-pointer">
                                        <input type="checkbox" name="permission_show_logo" value="1" {{ old('permission_show_logo', 1) ? 'checked' : '' }} class="mt-0.5 rounded border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/50 text-emerald-500 focus:ring-emerald-500">
                                        <span class="text-xs text-slate-500 dark:text-slate-400 font-semibold select-none">Tampilkan logo perusahaan saya di public</span>
                                    </label>
                                </div>

                                {{-- Submit --}}
                                <div class="pt-2">
                                    <button type="submit" class="btn w-full inline-flex items-center justify-center gap-2 px-5 py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white rounded-2xl text-xs font-extrabold transition shadow-md hover:shadow-lg cursor-pointer">
                                        Kirim Testimoni
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column (Span 7): Testimonial Cards List (Horizontal Scroll) --}}
            <div class="lg:col-span-7 relative">
                {{-- Left/Right Fade Masks --}}
                <div class="absolute left-0 inset-y-0 w-12 bg-gradient-to-r from-slate-50 dark:from-slate-950 to-transparent pointer-events-none z-10"></div>
                <div class="absolute right-0 inset-y-0 w-12 bg-gradient-to-l from-slate-50 dark:from-slate-950 to-transparent pointer-events-none z-10"></div>

                @if(count($testimonials) > 0)
                    <div class="flex gap-6 overflow-x-auto pb-4 items-stretch snap-x snap-mandatory scroll-smooth [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]" id="horizontal-scroll-container">
                        {{-- Spacer --}}
                        <div class="w-2 shrink-0"></div>

                        @foreach($testimonials as $t)
                            <div class="testimonial-card snap-start shrink-0 w-[300px] sm:w-[360px] flex flex-col justify-between group relative rounded-3xl border border-slate-200/60 dark:border-slate-850/80 bg-white/80 dark:bg-slate-900/60 backdrop-blur-md p-8 shadow-sm hover:shadow-lg hover:border-emerald-500/30 transition-all duration-300">

                            {{-- Hover gradient overlay --}}
                            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-emerald-500/5 to-teal-500/5 opacity-0 group-hover:opacity-100 transition-opacity duration-500 rounded-3xl"></div>

                            {{-- Floating Quote Icon in background --}}
                            <div class="absolute top-6 right-6 text-slate-100 dark:text-slate-800/30 pointer-events-none transition-colors duration-300 group-hover:text-emerald-500/10">
                                <i data-lucide="quote" class="w-12 h-12 stroke-[1.5]"></i>
                            </div>

                            {{-- Card Content --}}
                            <div class="space-y-4 flex-grow flex flex-col justify-between">
                                <div class="space-y-4 flex-grow flex flex-col justify-center">
                                    {{-- Stars Rating --}}
                                    <div class="flex items-center text-amber-500 gap-0.5">
                                        @for($i = 1; $i <= 5; $i++)
                                            @if($i <= $t->rating)
                                                <svg class="w-4 h-4 fill-amber-500 text-amber-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                            @else
                                                <svg class="w-4 h-4 text-slate-200 dark:text-slate-800" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                            @endif
                                        @endfor
                                    </div>

                                    {{-- Testimonial Quote --}}
                                    <div class="py-2 flex-grow flex items-center">
                                        <p class="text-sm md:text-base text-slate-650 dark:text-slate-300 leading-relaxed font-semibold italic">
                                            "{{ $t->testimonial }}"
                                        </p>
                                    </div>
                                </div>

                                {{-- Client Info & Meta --}}
                                <div class="flex items-center justify-between gap-4 pt-4 border-t border-slate-100 dark:border-slate-850">
                                    <div class="flex items-center gap-3">
                                        {{-- Avatar --}}
                                        @if($t->photo && $t->permission_show_photo)
                                            <div class="relative shrink-0">
                                                <img src="{{ asset('storage/' . $t->photo) }}" alt="{{ $t->name }}" class="w-11 h-11 rounded-full object-cover border-2 border-emerald-500/20 shadow-sm">
                                                <div class="absolute -bottom-0.5 -right-0.5 w-4 h-4 bg-emerald-500 border-2 border-white dark:border-slate-900 rounded-full flex items-center justify-center">
                                                    <i data-lucide="check" class="w-2.5 h-2.5 text-white stroke-[3]"></i>
                                                </div>
                                            </div>
                                        @else
                                            <div class="w-11 h-11 rounded-full bg-gradient-to-br from-emerald-500 to-teal-500 flex items-center justify-center text-sm font-extrabold text-white shadow-sm shrink-0 uppercase">
                                                {{ substr($t->name, 0, 1) }}
                                            </div>
                                        @endif

                                        <div>
                                            <h5 class="text-xs font-extrabold text-slate-800 dark:text-slate-100 tracking-tight">{{ $t->name }}</h5>
                                            <p class="text-[10px] text-slate-400 dark:text-slate-500 font-bold uppercase tracking-wide mt-0.5">
                                                {{ $t->position ?? 'Partner' }} <span class="lowercase">di</span> <span class="text-emerald-600 dark:text-emerald-450">{{ $t->company }}</span>
                                            </p>
                                        </div>
                                    </div>

                                    {{-- Company Logo --}}
                                    @if($t->company_logo && $t->permission_show_logo)
                                        <div class="bg-slate-50 dark:bg-slate-950/40 rounded-xl px-3 py-1.5 border border-slate-100 dark:border-slate-800/40 flex items-center justify-center shrink-0">
                                            <img src="{{ asset('storage/' . $t->company_logo) }}" alt="Logo {{ $t->company }}" class="max-h-7 max-w-[90px] object-contain opacity-80 dark:opacity-60 grayscale group-hover:grayscale-0 transition duration-300">
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                        {{-- Spacer --}}
                        <div class="w-2 shrink-0"></div>
                    </div>

                    {{-- Navigation buttons --}}
                    @if(count($testimonials) > 1)
                        <div class="flex items-center justify-end gap-3 mt-6 px-2">
                            <button id="prev-btn" class="w-10 h-10 rounded-full border border-slate-200 dark:border-slate-855 bg-white/90 dark:bg-slate-900/90 text-slate-600 dark:text-slate-400 hover:text-emerald-500 dark:hover:text-emerald-400 hover:border-emerald-500/20 dark:hover:border-emerald-500/20 flex items-center justify-center transition-all duration-300 shadow-sm hover:shadow-md cursor-pointer outline-none active:scale-90">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                            </button>
                            <button id="next-btn" class="w-10 h-10 rounded-full border border-slate-200 dark:border-slate-855 bg-white/90 dark:bg-slate-900/90 text-slate-600 dark:text-slate-400 hover:text-emerald-500 dark:hover:text-emerald-400 hover:border-emerald-500/20 dark:hover:border-emerald-500/20 flex items-center justify-center transition-all duration-300 shadow-sm hover:shadow-md cursor-pointer outline-none active:scale-90">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                            </button>
                        </div>
                    @endif
                @else
                    {{-- Empty State --}}
                    <div class="text-center py-16 rounded-3xl border border-dashed border-slate-200 dark:border-slate-800 bg-white/40 dark:bg-slate-900/20">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-400 mx-auto mb-3">
                            <i data-lucide="message-square" class="w-6 h-6"></i>
                        </div>
                        <p class="text-xs text-slate-400 dark:text-slate-500 font-bold uppercase tracking-wider">Belum ada testimoni terverifikasi.</p>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 font-semibold">Jadilah yang pertama untuk berbagi pengalaman Anda!</p>
                    </div>
                @endif
            </div>

        </div>
    </div>
</section>

{{-- Interactivity Javascript --}}
<script>
document.addEventListener("DOMContentLoaded", function () {
    // 1. Star Rating Selector Logic
    const starContainer = document.getElementById("star-rating-container");
    const ratingInput = document.getElementById("rating-input");
    if (starContainer && ratingInput) {
        const starButtons = starContainer.querySelectorAll(".star-btn");
        
        function updateStars(value) {
            starButtons.forEach(innerBtn => {
                const innerValue = parseInt(innerBtn.getAttribute("data-value"));
                const svg = innerBtn.querySelector("svg");
                if (innerValue <= value) {
                    svg.setAttribute("fill", "currentColor");
                    svg.classList.remove("text-slate-300", "dark:text-slate-700");
                    svg.classList.add("text-amber-500");
                } else {
                    svg.setAttribute("fill", "none");
                    svg.classList.remove("text-amber-500");
                    svg.classList.add("text-slate-300", "dark:text-slate-700");
                }
            });
        }

        starButtons.forEach(btn => {
            btn.addEventListener("click", function () {
                const value = parseInt(this.getAttribute("data-value"));
                ratingInput.value = value;
                updateStars(value);
            });

            btn.addEventListener("mouseenter", function () {
                const value = parseInt(this.getAttribute("data-value"));
                updateStars(value);
            });
        });

        starContainer.addEventListener("mouseleave", function () {
            const currentValue = parseInt(ratingInput.value);
            updateStars(currentValue);
        });
    }

    // 2. Collapsible Form Accordion Logic
    const toggleFormBtn = document.getElementById('toggle-form-btn');
    const formContainer = document.getElementById('form-container');
    const toggleFormIcon = document.getElementById('toggle-form-icon');

    if (toggleFormBtn && formContainer) {
        toggleFormBtn.addEventListener('click', function() {
            const isOpen = formContainer.style.maxHeight && formContainer.style.maxHeight !== '0px';
            if (isOpen) {
                formContainer.style.maxHeight = '0px';
                toggleFormIcon.style.transform = 'rotate(0deg)';
            } else {
                formContainer.style.maxHeight = formContainer.scrollHeight + 'px';
                toggleFormIcon.style.transform = 'rotate(180deg)';
            }
        });

        // Open automatically if validation fails or success message is active
        @if(session('testimonial_success') || $errors->any())
            setTimeout(() => {
                formContainer.style.maxHeight = formContainer.scrollHeight + 'px';
                toggleFormIcon.style.transform = 'rotate(180deg)';

                // Scroll smoothly to the testimonials section
                const section = document.getElementById('testimonials');
                if (section) {
                    section.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }, 150);
        @endif
    }

    // 3. Real-time Character Counter Logic
    const testimonialTextarea = document.getElementById('testimonial-textarea');
    const charCounter = document.getElementById('char-counter');
    if (testimonialTextarea && charCounter) {
        const updateCounter = () => {
            if (testimonialTextarea.value.length > 300) {
                testimonialTextarea.value = testimonialTextarea.value.substring(0, 300);
            }
            const currentLen = testimonialTextarea.value.length;
            charCounter.textContent = `${currentLen} / 300`;
            
            if (currentLen < 30) {
                charCounter.classList.remove('text-emerald-500');
                charCounter.classList.add('text-slate-400', 'dark:text-slate-500');
            } else {
                charCounter.classList.remove('text-slate-400', 'dark:text-slate-500');
                charCounter.classList.add('text-emerald-500');
            }
        };

        // Initialize on load
        updateCounter();

        // Update on input
        testimonialTextarea.addEventListener('input', updateCounter);
    }

    // 4. Horizontal Scroll Buttons Logic
    const container = document.getElementById('horizontal-scroll-container');
    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');

    if (container && prevBtn && nextBtn) {
        prevBtn.addEventListener('click', () => {
            const cardWidth = container.querySelector('.testimonial-card')?.offsetWidth || 350;
            container.scrollBy({ left: -(cardWidth + 24), behavior: 'smooth' });
        });
        nextBtn.addEventListener('click', () => {
            const cardWidth = container.querySelector('.testimonial-card')?.offsetWidth || 350;
            container.scrollBy({ left: cardWidth + 24, behavior: 'smooth' });
        });
    }
});
</script>
