import re

file_path = '/home/blehkenzz/Docker/nexabot/resources/views/dashboard/automation/builder.blade.php'

with open(file_path, 'r', encoding='utf-8') as f:
    content = f.read()

# Locate the start of the section to replace: "<!-- Direction arrow -->" just before "<!-- IF Condition Container -->"
# Locate the end of the section to replace: "</div>" that ends the THEN Actions Container
start_idx = content.find('<!-- Direction arrow -->\n            <div class="flex justify-center">\n                <div class="h-8 w-0.5 bg-slate-200 relative">')
if start_idx == -1:
    start_idx = content.find('<!-- Direction arrow -->')

# Find the end: we know after the webhook template, there is a </div>\n                    </div>\n                </template>\n            </div>'
# Let's search from start_idx for the THEN container closing tag
end_marker = '</template>\n            </div>'
end_search_idx = content.find('<!-- THEN Actions Container -->', start_idx)
if end_search_idx == -1:
    end_search_idx = start_idx

end_idx = content.find(end_marker, end_search_idx)
if end_idx != -1:
    end_idx += len(end_marker)

if start_idx != -1 and end_idx != -1:
    print(f"Replacing from {start_idx} to {end_idx}")
    
    new_timeline_html = """<!-- Direction arrow -->
            <div class="flex justify-center">
                <div class="h-8 w-0.5 bg-slate-200 relative">
                    <div class="absolute bottom-0 -left-1 w-2.5 h-2.5 border-b-2 border-r-2 border-slate-300 transform rotate-45"></div>
                </div>
            </div>

            <!-- Unified Workflow Steps Timeline -->
            <div class="space-y-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-extrabold text-slate-900">Alur Kerja Berurutan (Workflow Steps)</h4>
                        <p class="text-slate-400 text-[10px] mt-0.5 font-medium">Langkah-langkah yang akan dijalankan secara berurutan dari atas ke bawah.</p>
                    </div>
                    <span class="text-[9px] font-bold text-slate-400 bg-slate-100 px-3 py-1 rounded-full uppercase tracking-wider" 
                          x-text="'Jumlah Aksi: ' + steps.filter(s => ['send_message', 'generate_ai_reply', 'delay', 'add_tag', 'sheets_write', 'webhook'].includes(s.type)).length + (packageSlug === 'business' ? ' / Tanpa Batas' : (packageSlug === 'basic' ? ' / 3' : ' / 5'))"></span>
                </div>

                <!-- Empty State Placeholder -->
                <div class="bg-white border border-slate-100 p-10 rounded-3xl text-center" x-show="steps.length === 0">
                    <div class="w-12 h-12 bg-slate-50 rounded-2xl flex items-center justify-center mx-auto mb-3 text-slate-400">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h4 class="text-xs font-bold text-slate-700">Belum Ada Langkah Alur Kerja</h4>
                    <p class="text-slate-400 text-[10px] mt-1 max-w-xs mx-auto font-medium">Pilih modul filter kondisi (IF) atau tindakan aksi (THEN) di panel sebelah kiri untuk mulai membangun alur kerja visual Anda.</p>
                </div>

                <!-- Draggable Steps Timeline -->
                <div class="space-y-0" x-show="steps.length > 0">
                    <template x-for="(step, index) in steps" :key="step.id">
                        <div class="flex flex-col">
                            <!-- Card Container -->
                            <!-- Condition Step style vs Action Step style -->
                            <div class="bg-white border rounded-3xl p-6 shadow-sm relative space-y-4 transition duration-200"
                                 :class="['contains_text', 'has_tag'].includes(step.type) ? 'border-l-4 border-l-amber-500 border-slate-100' : 'border-l-4 border-l-emerald-500 border-slate-100'"
                                 draggable="true"
                                 @dragstart="draggedStepIndex = index; $el.classList.add('opacity-40', 'border-slate-300')"
                                 @dragend="draggedStepIndex = null; $el.classList.remove('opacity-40', 'border-slate-300')"
                                 @dragover.prevent
                                 @dragenter.prevent
                                 @drop="moveStep(draggedStepIndex, index)">
                                
                                <div class="flex items-start justify-between">
                                    <div class="flex items-center gap-3">
                                        <!-- Grip Vertical Handle -->
                                        <div class="cursor-grab active:cursor-grabbing text-slate-300 hover:text-slate-400 shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 8h16M4 16h16"/>
                                            </svg>
                                        </div>
                                        
                                        <!-- Step Badge -->
                                        <span class="text-[9px] font-extrabold px-2.5 py-0.5 rounded-full text-white" 
                                              :class="['contains_text', 'has_tag'].includes(step.type) ? 'bg-amber-500' : 'bg-emerald-500'"
                                              x-text="['contains_text', 'has_tag'].includes(step.type) ? 'IF (KONDISI)' : 'THEN (AKSI)'"></span>
                                        
                                        <h4 class="text-xs font-extrabold text-slate-800" x-text="(index + 1) + '. ' + step.name"></h4>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <!-- Reorder buttons -->
                                        <button @click="if (index > 0) moveStep(index, index - 1)" :disabled="index === 0" class="p-1 hover:bg-slate-50 rounded-lg text-slate-400 disabled:opacity-30 transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/></svg>
                                        </button>
                                        <button @click="if (index < steps.length - 1) moveStep(index, index + 1)" :disabled="index === steps.length - 1" class="p-1 hover:bg-slate-50 rounded-lg text-slate-400 disabled:opacity-30 transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                        <!-- Delete step -->
                                        <button @click="removeStep(index)" class="p-1 hover:bg-rose-50 rounded-lg text-rose-500 transition">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- Step Body Configs -->
                                <div class="pt-4 border-t border-slate-50 text-xs text-slate-650">
                                    <!-- Contains Text Config -->
                                    <template x-if="step.type === 'contains_text'">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Tipe Kondisi</label>
                                                <span class="block text-xs font-semibold text-slate-600">Pesan Mengandung Kata</span>
                                            </div>
                                            <div>
                                                <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Kata Kunci (Mengandung Kata)</label>
                                                <input type="text" x-model="step.config.keyword" placeholder="Contoh: harga, info, PPDB"
                                                       class="w-full bg-white border border-slate-150 rounded-xl px-3.5 py-2 text-xs font-semibold text-slate-800 focus:outline-none focus:border-emerald-500 shadow-sm">
                                                
                                                <div class="mt-2 text-[10px] font-semibold leading-relaxed">
                                                    <template x-if="packageSlug === 'basic'">
                                                        <p class="text-amber-600 flex items-center gap-1">
                                                            <span>⚠️ <strong>Paket Basic:</strong> Maksimal 1 kata kunci. Penggunaan koma tidak didukung.</span>
                                                        </p>
                                                    </template>
                                                    <template x-if="packageSlug === 'pro'">
                                                        <p class="text-slate-500 flex items-center gap-1">
                                                            <span>ℹ️ <strong>Paket Pro:</strong> Maksimal 5 kata kunci (pisahkan dengan koma).</span>
                                                        </p>
                                                    </template>
                                                    <template x-if="packageSlug === 'business' || !packageSlug">
                                                        <p class="text-slate-500 flex items-center gap-1">
                                                            <span>✨ <strong>Paket Business:</strong> Kata kunci tak terbatas (pisahkan dengan koma).</span>
                                                        </p>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Has Tag Config -->
                                    <template x-if="step.type === 'has_tag'">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Tipe Kondisi</label>
                                                <span class="block text-xs font-semibold text-slate-600">Memiliki Tag Kontak</span>
                                            </div>
                                            <div>
                                                <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Nama Tag</label>
                                                <select x-model="step.config.tag" class="w-full bg-white border border-slate-150 rounded-xl px-3.5 py-2.5 text-xs font-semibold text-slate-800 focus:outline-none focus:border-emerald-500 shadow-inner">
                                                    <option value="">-- Pilih Tag Kontak --</option>
                                                    @foreach($tags as $t)
                                                        <option value="{{ $t->name }}">{{ $t->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Send Message Config -->
                                    <template x-if="step.type === 'send_message'">
                                        <div class="space-y-3">
                                            <div>
                                                <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Kirim Melalui Device</label>
                                                <select x-model="step.config.device_id" class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-850 focus:outline-none">
                                                    <option value="">-- Gunakan Device Penerima --</option>
                                                    @foreach($devices as $d)
                                                        <option value="{{ $d->id }}">{{ $d->name }} ({{ $d->phone_number }})</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <div class="flex justify-between items-center mb-1.5 flex-wrap gap-1">
                                                    <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest">Isi Pesan WhatsApp</label>
                                                    <span class="text-[9px] text-slate-400 font-medium">💡 Ketik <code class="bg-slate-100 text-emerald-600 px-1 py-0.5 rounded font-mono font-bold">@name</code>, <code class="bg-slate-100 text-emerald-600 px-1 py-0.5 rounded font-mono font-bold">@phone</code>, atau <code class="bg-slate-100 text-purple-600 px-1 py-0.5 rounded font-mono font-bold">@ai_reply</code> untuk mempersonalisasi pesan secara otomatis.</span>
                                                </div>
                                                <div class="relative w-full h-32 bg-white border border-slate-100 hover:border-slate-200 focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500/20 rounded-xl shadow-sm transition"
                                                     x-data="{ 
                                                         showDropdown: false,
                                                         getHighlighted(text) {
                                                             if (!text) return '<span class=\'text-slate-400\'>Ketik pesan Anda di sini. Gunakan @ untuk memanggil variabel personalisasi.</span>';
                                                             let escaped = text
                                                                 .replace(/&/g, '&amp;')
                                                                 .replace(/</g, '&lt;')
                                                                 .replace(/>/g, '&gt;');
                                                             return escaped
                                                                 .replace(/@name\b/g, '<span class=\'bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-xs\'>@name</span>')
                                                                 .replace(/@phone\b/g, '<span class=\'bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-xs\'>@phone</span>')
                                                                 .replace(/@tag\b/g, '<span class=\'bg-emerald-50 border border-emerald-200 text-emerald-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-xs\'>@tag</span>')
                                                                 .replace(/@ai_reply\b/g, '<span class=\'bg-purple-50 border border-purple-200 text-purple-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-xs\'>@ai_reply</span>')
                                                                 .replace(/@incoming_message\b/g, '<span class=\'bg-blue-50 border border-blue-200 text-blue-600 font-sans px-[2px] -mx-[3px] rounded font-normal text-xs\'>@incoming_message</span>');
                                                         }
                                                     }">
                                                    <!-- Backdrop for highlighting -->
                                                    <div class="absolute inset-0 px-3.5 py-2.5 text-xs text-slate-800 whitespace-pre-wrap break-words pointer-events-none overflow-y-auto overflow-x-hidden font-sans" 
                                                         x-html="getHighlighted(step.config.message)"
                                                         style="line-height: 1.6; margin: 0; box-sizing: border-box; border: 0;"></div>

                                                    <!-- Raw Textarea on top -->
                                                    <textarea x-model="step.config.message" 
                                                              @input="
                                                                  const text = $event.target.value;
                                                                  const cursor = $event.target.selectionStart;
                                                                  const before = text.substring(0, cursor);
                                                                  const lastAt = before.lastIndexOf('@');
                                                                  if (lastAt !== -1 && !before.substring(lastAt).includes(' ')) {
                                                                      showDropdown = true;
                                                                  } else {
                                                                      showDropdown = false;
                                                                  }
                                                                  $el.previousElementSibling.scrollTop = $el.scrollTop;
                                                              "
                                                              @scroll="$el.previousElementSibling.scrollTop = $el.scrollTop"
                                                              @keydown.escape="showDropdown = false"
                                                              @click.away="showDropdown = false"
                                                              class="absolute inset-0 w-full h-full px-3.5 py-2.5 bg-transparent border-0 text-transparent caret-slate-800 focus:outline-none focus:ring-0 text-xs whitespace-pre-wrap break-words resize-none overflow-y-auto overflow-x-hidden font-sans"
                                                              style="line-height: 1.6; margin: 0; box-sizing: border-box; border: 0; outline: none; -webkit-text-fill-color: transparent;"></textarea>

                                                    <!-- Autocomplete Dropdown -->
                                                    <div x-show="showDropdown" 
                                                         class="absolute left-4 bottom-full z-[150] bg-white border border-slate-200 rounded-2xl shadow-xl w-48 overflow-hidden mb-2 transition-all duration-150"
                                                         style="display: none;">
                                                        <div class="p-2.5 border-b border-slate-100 bg-slate-50 text-[9px] font-bold text-slate-400 uppercase tracking-widest">Pilih Variabel</div>
                                                        <div class="p-1.5 space-y-0.5">
                                                            <button type="button" @click="
                                                                const val = '@name';
                                                                const text = step.config.message || '';
                                                                const textarea = $el.closest('.relative').querySelector('textarea');
                                                                const cursor = textarea.selectionStart;
                                                                const before = text.substring(0, cursor);
                                                                const lastAt = before.lastIndexOf('@');
                                                                if (lastAt !== -1) {
                                                                    const after = text.substring(cursor);
                                                                    step.config.message = before.substring(0, lastAt) + val + ' ' + after;
                                                                    const newPos = lastAt + val.length + 1;
                                                                    $nextTick(() => {
                                                                        textarea.focus();
                                                                        textarea.setSelectionRange(newPos, newPos);
                                                                    });
                                                                }
                                                                showDropdown = false;
                                                            " class="w-full text-left px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 rounded-xl flex items-center gap-2.5 transition">
                                                                <span class="text-xs">👤</span> @name
                                                            </button>
                                                            <button type="button" @click="
                                                                const val = '@phone';
                                                                const text = step.config.message || '';
                                                                const textarea = $el.closest('.relative').querySelector('textarea');
                                                                const cursor = textarea.selectionStart;
                                                                const before = text.substring(0, cursor);
                                                                const lastAt = before.lastIndexOf('@');
                                                                if (lastAt !== -1) {
                                                                    const after = text.substring(cursor);
                                                                    step.config.message = before.substring(0, lastAt) + val + ' ' + after;
                                                                    const newPos = lastAt + val.length + 1;
                                                                    $nextTick(() => {
                                                                        textarea.focus();
                                                                        textarea.setSelectionRange(newPos, newPos);
                                                                    });
                                                                }
                                                                showDropdown = false;
                                                            " class="w-full text-left px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 rounded-xl flex items-center gap-2.5 transition">
                                                                <span class="text-xs">📞</span> @phone
                                                            </button>
                                                            <button type="button" @click="
                                                                const val = '@tag';
                                                                const text = step.config.message || '';
                                                                const textarea = $el.closest('.relative').querySelector('textarea');
                                                                const cursor = textarea.selectionStart;
                                                                const before = text.substring(0, cursor);
                                                                const lastAt = before.lastIndexOf('@');
                                                                if (lastAt !== -1) {
                                                                    const after = text.substring(cursor);
                                                                    step.config.message = before.substring(0, lastAt) + val + ' ' + after;
                                                                    const newPos = lastAt + val.length + 1;
                                                                    $nextTick(() => {
                                                                        textarea.focus();
                                                                        textarea.setSelectionRange(newPos, newPos);
                                                                    });
                                                                }
                                                                showDropdown = false;
                                                            " class="w-full text-left px-3 py-2 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-bold text-slate-700 rounded-xl flex items-center gap-2.5 transition">
                                                                <span class="text-xs">🏷️</span> @tag
                                                            </button>
                                                            <button type="button" @click="
                                                                const val = '@ai_reply';
                                                                const text = step.config.message || '';
                                                                const textarea = $el.closest('.relative').querySelector('textarea');
                                                                const cursor = textarea.selectionStart;
                                                                const before = text.substring(0, cursor);
                                                                const lastAt = before.lastIndexOf('@');
                                                                if (lastAt !== -1) {
                                                                    const after = text.substring(cursor);
                                                                    step.config.message = before.substring(0, lastAt) + val + ' ' + after;
                                                                    const newPos = lastAt + val.length + 1;
                                                                    $nextTick(() => {
                                                                        textarea.focus();
                                                                        textarea.setSelectionRange(newPos, newPos);
                                                                    });
                                                                }
                                                                showDropdown = false;
                                                            " class="w-full text-left px-3 py-2 hover:bg-purple-50 hover:text-purple-700 text-xs font-bold text-slate-700 rounded-xl flex items-center gap-2.5 transition">
                                                                <span class="text-xs">✨</span> @ai_reply
                                                            </button>
                                                            <button type="button" @click="
                                                                const val = '@incoming_message';
                                                                const text = step.config.message || '';
                                                                const textarea = $el.closest('.relative').querySelector('textarea');
                                                                const cursor = textarea.selectionStart;
                                                                const before = text.substring(0, cursor);
                                                                const lastAt = before.lastIndexOf('@');
                                                                if (lastAt !== -1) {
                                                                    const after = text.substring(cursor);
                                                                    step.config.message = before.substring(0, lastAt) + val + ' ' + after;
                                                                    const newPos = lastAt + val.length + 1;
                                                                    $nextTick(() => {
                                                                        textarea.focus();
                                                                        textarea.setSelectionRange(newPos, newPos);
                                                                    });
                                                                }
                                                                showDropdown = false;
                                                            " class="w-full text-left px-3 py-2 hover:bg-blue-50 hover:text-blue-700 text-xs font-bold text-slate-700 rounded-xl flex items-center gap-2.5 transition">
                                                                <span class="text-xs">💬</span> @incoming_message
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Generate AI Reply Config -->
                                    <template x-if="step.type === 'generate_ai_reply'">
                                        <div class="space-y-3">
                                            <div>
                                                <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Prompt Sistem AI (System Prompt)</label>
                                                <textarea x-model="step.config.system_prompt" rows="3" placeholder="Contoh: Anda adalah asisten PPDB Sekolah NexaBot. Jawab dengan ramah mengenai pendaftaran."
                                                          class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2.5 text-xs font-medium focus:outline-none focus:border-emerald-500 leading-relaxed"></textarea>
                                            </div>
                                            <div class="grid grid-cols-2 gap-4">
                                                <div>
                                                    <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Kreativitas AI (Temperature)</label>
                                                    <input type="number" step="0.1" min="0" max="1" x-model="step.config.temperature"
                                                           class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2 text-xs font-bold text-slate-800 focus:outline-none">
                                                </div>
                                                <div>
                                                    <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Max Tokens</label>
                                                    <input type="number" step="50" min="50" max="1000" x-model="step.config.max_tokens"
                                                           class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2 text-xs font-bold text-slate-800 focus:outline-none">
                                                </div>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Delay Config -->
                                    <template x-if="step.type === 'delay'">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Jeda Waktu (Detik)</label>
                                                <input type="number" min="5" max="86400" x-model="step.config.delay_seconds"
                                                       class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-850 focus:outline-none focus:border-emerald-500">
                                            </div>
                                            <div class="flex items-end">
                                                <span class="text-[10px] text-slate-400 font-medium mb-3">Menunda proses alur kerja sebelum melanjutkan ke langkah berikutnya.</span>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Add Tag Config -->
                                    <template x-if="step.type === 'add_tag'">
                                        <div>
                                            <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Tag yang Akan Ditambahkan</label>
                                            <input type="text" x-model="step.config.tag" placeholder="Contoh: Prospek Baru, Siswa Daftar"
                                                   class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-850 focus:outline-none">
                                        </div>
                                    </template>

                                     <!-- Sheets Write Config -->
                                     <template x-if="step.type === 'sheets_write'">
                                         <div class="space-y-3" x-data="{ isNewSheet: step.config.sheet_name ? !existingSheets.includes(step.config.sheet_name) : false }">
                                             <div>
                                                 <div class="flex justify-between items-center mb-1.5">
                                                     <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest">Nama Data</label>
                                                     <button type="button" @click="isNewSheet = !isNewSheet" class="text-[9px] text-emerald-600 hover:text-emerald-700 font-bold transition">
                                                         <span x-show="!isNewSheet">+ Buat Baru</span>
                                                         <span x-show="isNewSheet" style="display: none;">&larr; Pilih Eksisting</span>
                                                     </button>
                                                 </div>
          
                                                 <!-- Dropdown Select mode -->
                                                 <div x-show="!isNewSheet">
                                                     <select x-model="step.config.sheet_name" class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-850 focus:outline-none focus:border-emerald-500 shadow-inner">
                                                         <option value="">-- Pilih Nama Data --</option>
                                                         @foreach($mockSheets as $s)
                                                             <option value="{{ $s->name }}">{{ $s->name }}</option>
                                                         @endforeach
                                                     </select>
                                                 </div>
          
                                                 <!-- Text Input mode to create new sheet -->
                                                 <div x-show="isNewSheet" style="display: none;">
                                                     <input type="text" x-model="step.config.sheet_name" placeholder="Contoh: Calon Mahasiswa, Data Pelanggan..."
                                                            class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2.5 text-xs font-bold text-slate-850 focus:outline-none focus:border-emerald-500 shadow-inner">
                                                 </div>
                                             </div>
                                             
                                             <!-- Dynamic Columns -->
                                             <div class="mt-4">
                                                 <div class="flex justify-between items-center mb-2">
                                                     <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest">Struktur Kolom & Nilai</label>
                                                     <button type="button" @click="step.config.columns = step.config.columns || []; step.config.columns.push({key: '', value: ''})" class="text-[9px] text-emerald-600 hover:text-emerald-700 font-bold transition flex items-center gap-1">
                                                         <span>+ Tambah Kolom</span>
                                                     </button>
                                                 </div>
                                                 <div class="space-y-3">
                                                      <template x-for="(col, index) in (step.config.columns || [])" :key="index">
                                                          <div class="flex flex-col sm:flex-row sm:items-center gap-2 bg-slate-50/50 sm:bg-transparent p-2.5 sm:p-0 rounded-xl border border-slate-100 sm:border-0">
                                                              <div class="flex-1 grid grid-cols-2 gap-2">
                                                                  <input type="text" x-model="col.key" placeholder="Kolom (Nama)"
                                                                         class="w-full bg-white border border-slate-100 rounded-xl px-2.5 py-1.5 text-xs font-bold text-slate-850 focus:outline-none focus:border-emerald-500 shadow-inner">
                                                                  <input type="text" x-model="col.value" placeholder="Nilai (@{{name}})"
                                                                         class="w-full bg-white border border-slate-100 rounded-xl px-2.5 py-1.5 text-xs font-bold text-slate-850 focus:outline-none focus:border-emerald-500 shadow-inner">
                                                              </div>
                                                              <button type="button" @click="step.config.columns.splice(index, 1)" class="w-full sm:w-auto flex justify-center items-center gap-1.5 py-1.5 sm:p-1.5 text-rose-500 hover:bg-rose-50 rounded-xl sm:rounded-lg transition shrink-0 border border-rose-100 sm:border-0">
                                                                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                                  <span class="sm:hidden text-xs font-bold">Hapus Kolom</span>
                                                                </button>
                                                          </div>
                                                      </template>
                                                  </div>
                                                  <div class="mt-3.5 bg-slate-50/80 border border-slate-100/80 rounded-2xl p-3.5 shadow-sm">
                                                      <span class="block text-[9px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">💡 Variabel yang Didukung (Klik untuk menyalin)</span>
                                                      <p class="text-[10px] text-slate-500 leading-relaxed mb-3">
                                                          Anda dapat menyalin data otomatis di bawah ini dengan sekali klik, lalu menempelkannya (paste) ke kolom <strong>Nilai</strong>:
                                                      </p>
                                                      <div class="flex flex-wrap gap-2">
                                                          <button type="button" onclick="navigator.clipboard.writeText('@{{name}}'); alert('Variabel Nama Customer berhasil disalin! Tempel (paste) ke input Nilai.')" 
                                                                  class="px-3 py-1.5 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-[10px] font-bold transition flex items-center gap-1.5 shadow-sm active:scale-95">
                                                              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                              <span>Nama Customer</span>
                                                              <code class="text-[8.5px] text-slate-400 font-mono font-normal bg-slate-50 px-1 py-0.2 rounded">@{{name}}</code>
                                                          </button>
                                                          <button type="button" onclick="navigator.clipboard.writeText('@{{phone}}'); alert('Variabel Nomor WhatsApp berhasil disalin! Tempel (paste) ke input Nilai.')" 
                                                                  class="px-3 py-1.5 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-[10px] font-bold transition flex items-center gap-1.5 shadow-sm active:scale-95">
                                                              <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                              <span>No. WhatsApp</span>
                                                              <code class="text-[8.5px] text-slate-400 font-mono font-normal bg-slate-50 px-1 py-0.2 rounded">@{{phone}}</code>
                                                          </button>
                                                          <button type="button" onclick="navigator.clipboard.writeText('@{{incoming_message}}'); alert('Variabel Pesan Masuk berhasil disalin! Tempel (paste) ke input Nilai.')" 
                                                                  class="px-3 py-1.5 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-[10px] font-bold transition flex items-center gap-1.5 shadow-sm active:scale-95">
                                                              <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                                                              <span>Pesan Masuk</span>
                                                              <code class="text-[8.5px] text-slate-400 font-mono font-normal bg-slate-50 px-1 py-0.2 rounded">@{{incoming_message}}</code>
                                                          </button>
                                                          <button type="button" onclick="navigator.clipboard.writeText('@{{ai_reply}}'); alert('Variabel Balasan AI berhasil disalin! Tempel (paste) ke input Nilai.')" 
                                                                  class="px-3 py-1.5 bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-[10px] font-bold transition flex items-center gap-1.5 shadow-sm active:scale-95">
                                                              <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                                              <span>Balasan AI</span>
                                                              <code class="text-[8.5px] text-slate-400 font-mono font-normal bg-slate-50 px-1 py-0.2 rounded">@{{ai_reply}}</code>
                                                          </button>
                                                      </div>
                                                  </div>
                                              </div>
                                          </div>
                                     </template>

                                    <!-- Webhook Config -->
                                    <template x-if="step.type === 'webhook'">
                                        <div class="space-y-3">
                                            <div class="grid grid-cols-3 gap-3">
                                                <div class="col-span-1">
                                                    <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Metode HTTP</label>
                                                    <select x-model="step.config.method" class="w-full bg-white border border-slate-100 rounded-xl px-3 py-2 text-xs font-bold focus:outline-none">
                                                        <option value="POST">POST</option>
                                                        <option value="GET">GET</option>
                                                    </select>
                                                </div>
                                                <div class="col-span-2">
                                                    <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">URL Target Webhook</label>
                                                    <input type="url" x-model="step.config.url" placeholder="https://api.bisnis.com/leads"
                                                           class="w-full bg-white border border-slate-100 rounded-xl px-3 py-2 text-xs font-bold focus:outline-none">
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Custom Payload (JSON - Opsional)</label>
                                                <textarea x-model="step.config.payload" rows="2" placeholder='{"lead_id": "@{{name}}", "status": "qualified"}'
                                                          class="w-full bg-white border border-slate-100 rounded-xl px-3.5 py-2 text-xs font-mono focus:outline-none leading-relaxed"></textarea>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Direction arrow between steps -->
                            <template x-if="index < steps.length - 1">
                                <div class="flex justify-center my-4">
                                    <div class="h-6 w-0.5 bg-slate-200 relative">
                                        <div class="absolute bottom-0 -left-1 w-2.5 h-2.5 border-b-2 border-r-2 border-slate-300 transform rotate-45"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>"""

    content = content[:start_idx] + new_timeline_html + content[end_idx:]
    with open(file_path, 'w', encoding='utf-8') as f:
        f.write(content)
    print("Replacement successful!")
else:
    print(f"Error: start_idx={start_idx}, end_idx={end_idx}")
