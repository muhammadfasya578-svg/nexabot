<footer class="mt-24 border-t border-slate-200 bg-white">

    <style>
        .nb-footer-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 40px;
        }

        @media (max-width: 768px) {
            .nb-footer-grid {
                grid-template-columns: 1fr;
                gap: 32px;
            }
        }
    </style>

    <div class="mx-auto max-w-7xl px-6 py-12">

        <div class="nb-footer-grid">

            <!-- Brand -->
            <div>
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
                    <div
                        style="display:flex; align-items:center; justify-content:center; width:40px; height:40px; border-radius:12px; background: linear-gradient(135deg, #16a34a 0%, #22c55e 100%); box-shadow: 0 4px 14px rgba(22,163,74,0.28);">
                        <img src="{{ asset('landing_page/image/logo/logo.png') }}" alt="NexaBot AI"
                            style="height:24px; width:auto; object-fit:contain; filter: brightness(0) invert(1);" />
                    </div>
                    <span style="font-size:17px; font-weight:700; color:#0f172a;">NexaBot AI</span>
                </div>

                <span
                    style="display:inline-block; margin-bottom:16px; border-radius:999px; background:#f0fdf4; padding:3px 12px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.1em; color:#16a34a;">
                    WhatsApp Automation
                </span>

                <p style="margin-bottom:20px; font-size:13.5px; line-height:1.8; color:#64748b;">
                    WhatsApp Chatbot AI dan Automation Platform untuk membantu
                    bisnis membalas customer lebih cepat, melakukan follow up
                    otomatis, mengirim broadcast WhatsApp, serta mengelola lead
                    dalam satu sistem yang terintegrasi.
                </p>

                <a href="https://wa.me/6289605309300?text=Halo%20NexaBot%20AI"
                    style="display:inline-flex; align-items:center; gap:8px; border-radius:999px; background:#16a34a; padding:10px 20px; font-size:12px; font-weight:600; color:#fff; text-decoration:none; box-shadow: 0 4px 20px rgba(22,163,74,0.25);"
                    onmouseover="this.style.background='#15803d'" onmouseout="this.style.background='#16a34a'">
                    <svg style="width:15px;height:15px;" viewBox="0 0 24 24" fill="currentColor">
                        <path
                            d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z" />
                    </svg>
                    Chat WhatsApp
                </a>
            </div>

            <!-- Menu -->
            <div>
                <h3
                    style="margin:0 0 16px 0; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.1em; color:#0f172a;">
                    Menu</h3>
                <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:12px;">
                    <li><a href="#"
                            style="display:flex; align-items:center; gap:8px; font-size:13.5px; color:#64748b; text-decoration:none;"
                            onmouseover="this.style.color='#16a34a'" onmouseout="this.style.color='#64748b'"><span
                                style="width:6px;height:6px;border-radius:50%;background:#cbd5e1;flex-shrink:0;"></span>Home</a>
                    </li>
                    <li><a href="#features"
                            style="display:flex; align-items:center; gap:8px; font-size:13.5px; color:#64748b; text-decoration:none;"
                            onmouseover="this.style.color='#16a34a'" onmouseout="this.style.color='#64748b'"><span
                                style="width:6px;height:6px;border-radius:50%;background:#cbd5e1;flex-shrink:0;"></span>Fitur</a>
                    </li>
                    <li><a href="#pricing"
                            style="display:flex; align-items:center; gap:8px; font-size:13.5px; color:#64748b; text-decoration:none;"
                            onmouseover="this.style.color='#16a34a'" onmouseout="this.style.color='#64748b'"><span
                                style="width:6px;height:6px;border-radius:50%;background:#cbd5e1;flex-shrink:0;"></span>Harga</a>
                    </li>
                    <li><a href="#faq"
                            style="display:flex; align-items:center; gap:8px; font-size:13.5px; color:#64748b; text-decoration:none;"
                            onmouseover="this.style.color='#16a34a'" onmouseout="this.style.color='#64748b'"><span
                                style="width:6px;height:6px;border-radius:50%;background:#cbd5e1;flex-shrink:0;"></span>FAQ</a>
                    </li>
                </ul>
            </div>

            <!-- Kontak -->
            <div>
                <h3
                    style="margin:0 0 16px 0; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.1em; color:#0f172a;">
                    Kontak</h3>
                <div style="display:flex; flex-direction:column; gap:16px;">

                    <div style="display:flex; align-items:flex-start; gap:12px;">
                        <div
                            style="display:flex; align-items:center; justify-content:center; width:32px; height:32px; flex-shrink:0; border-radius:8px; border:1px solid #bbf7d0; background:#f0fdf4;">
                            <i data-lucide="phone" style="width:14px; height:14px; color:#16a34a;"></i>
                        </div>
                        <div>
                            <p
                                style="margin:0 0 2px 0; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.08em; color:#94a3b8;">
                                Telepon / WhatsApp</p>
                            <a href="https://wa.me/6289605309300"
                                style="font-size:13.5px; color:#64748b; text-decoration:none;"
                                target="_blank">0896-0530-9300</a>
                        </div>
                    </div>

                    <div style="display:flex; align-items:flex-start; gap:12px;">
                        <div
                            style="display:flex; align-items:center; justify-content:center; width:32px; height:32px; flex-shrink:0; border-radius:8px; border:1px solid #bbf7d0; background:#f0fdf4;">
                            <i data-lucide="globe" style="width:14px; height:14px; color:#16a34a;"></i>
                        </div>
                        <div>
                            <p
                                style="margin:0 0 2px 0; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.08em; color:#94a3b8;">
                                Website</p>
                            <a href="https://nexabot.click" target="_blank"
                                style="font-size:13.5px; color:#64748b; text-decoration:none;">nexabot.click</a>
                        </div>
                    </div>

                    <div style="display:flex; align-items:flex-start; gap:12px;">
                        <div
                            style="display:flex; align-items:center; justify-content:center; width:32px; height:32px; flex-shrink:0; border-radius:8px; border:1px solid #bbf7d0; background:#f0fdf4;">
                            <i data-lucide="mail" style="width:14px; height:14px; color:#16a34a;"></i>
                        </div>
                        <div>
                            <p
                                style="margin:0 0 2px 0; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.08em; color:#94a3b8;">
                                Email</p>
                            <a href="https://mail.google.com/mail/?view=cm&fs=1&to=muhammadfasya578@gmail.com&su=Halo"
                                target="_blank" style="font-size:13.5px; color:#64748b; text-decoration:none;">Email
                                Kami</a>
                        </div>
                    </div>

                </div>
            </div>

        </div>

        <!-- Bottom -->
        <div
            style="margin-top:40px; padding-top:24px; border-top:1px solid #f1f5f9; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
            <p style="margin:0; font-size:12.5px; color:#94a3b8;">
                © {{ date('Y') }} <strong style="font-weight:600; color:#64748b;">NexaBot AI</strong>. All rights
                reserved.
            </p>
            <div style="display:flex; align-items:center; gap:4px;">
                <a href="#"
                    style="font-size:12.5px; color:#94a3b8; text-decoration:none; padding:4px 12px; border-radius:6px;"
                    onmouseover="this.style.background='#f0fdf4';this.style.color='#16a34a'"
                    onmouseout="this.style.background='transparent';this.style.color='#94a3b8'">Privacy Policy</a>
                <span style="color:#e2e8f0;">|</span>
                <a href="#"
                    style="font-size:12.5px; color:#94a3b8; text-decoration:none; padding:4px 12px; border-radius:6px;"
                    onmouseover="this.style.background='#f0fdf4';this.style.color='#16a34a'"
                    onmouseout="this.style.background='transparent';this.style.color='#94a3b8'">Terms of Service</a>
            </div>
        </div>

    </div>
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>lucide.createIcons();</script>
</footer>