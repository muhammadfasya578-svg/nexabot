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
                    Platform AI WhatsApp Automation terintegrasi untuk membantu
                    bisnis membalas customer lebih cepat, melakukan follow up
                    otomatis, mengirim broadcast WhatsApp, serta mengelola lead
                    dan performa bisnis dalam satu dashboard mandiri.
                </p>

                <a href="{{ route('register') }}"
                    style="display:inline-flex; align-items:center; gap:8px; border-radius:999px; background:#16a34a; padding:10px 20px; font-size:12px; font-weight:600; color:#fff; text-decoration:none; box-shadow: 0 4px 20px rgba(22,163,74,0.25);"
                    onmouseover="this.style.background='#15803d'" onmouseout="this.style.background='#16a34a'">
                    <svg style="width:15px;height:15px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    Mulai Sekarang
                </a>

                <!-- Social Media Section -->
                <div style="margin-top: 24px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <!-- LinkedIn -->
                    <a href="https://www.linkedin.com/in/nexabot-ai" 
                       target="_blank" 
                       rel="noopener noreferrer" 
                       style="display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%; border: 1px solid #e2e8f0; color: #64748b; background: #fff; transition: all 0.3s; text-decoration: none;" 
                       onmouseover="this.style.borderColor='#16a34a'; this.style.color='#16a34a'; this.style.transform='translateY(-2px)'" 
                       onmouseout="this.style.borderColor='#e2e8f0'; this.style.color='#64748b'; this.style.transform='translateY(0)'" 
                       title="LinkedIn">
                        <svg style="width: 16px; height: 16px;" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M22.23 0H1.77C.8 0 0 .77 0 1.72v20.56C0 23.23.8 24 1.77 24h20.46c.98 0 1.77-.77 1.77-1.72V1.72C24 .77 23.2 0 22.23 0zM7.12 20.45H3.56V9h3.56v11.45zM5.34 7.43c-1.14 0-2.06-.92-2.06-2.06 0-1.14.92-2.06 2.06-2.06 1.14 0 2.06.92 2.06 2.06 0 1.14-.92 2.06-2.06 2.06zm15.11 13.02h-3.56v-5.6c0-1.34-.03-3.05-1.86-3.05-1.86 0-2.14 1.45-2.14 2.95v5.7H9.33V9h3.42v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.45v6.29z"/>
                        </svg>
                    </a>
                    <!-- TikTok -->
                    <a href="https://www.tiktok.com/@nexabotclick" 
                       target="_blank" 
                       rel="noopener noreferrer" 
                       style="display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%; border: 1px solid #e2e8f0; color: #64748b; background: #fff; transition: all 0.3s; text-decoration: none;" 
                       onmouseover="this.style.borderColor='#16a34a'; this.style.color='#16a34a'; this.style.transform='translateY(-2px)'" 
                       onmouseout="this.style.borderColor='#e2e8f0'; this.style.color='#64748b'; this.style.transform='translateY(0)'" 
                       title="TikTok">
                        <svg style="width: 16px; height: 16px;" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.01 1.62 4.14.98 1.1 2.3 1.8 3.75 1.99v3.85c-1.77-.02-3.47-.6-4.88-1.63-.12-.09-.23-.19-.35-.29v6.52c-.04 2.37-.87 4.67-2.39 6.43-1.61 1.86-3.96 2.95-6.43 3.03-2.6.08-5.18-.94-6.9-2.88C-.07 18.25-.38 15.22.84 12.72c1.07-2.19 3.23-3.72 5.66-4.02 1.08-.14 2.17-.03 3.21.32V13c-.85-.43-1.8-.6-2.74-.47-1.42.2-2.67 1.15-3.26 2.45-.66 1.44-.45 3.2.51 4.43.91 1.18 2.4 1.83 3.89 1.7 1.52-.1 2.87-1.07 3.39-2.51.19-.52.27-1.07.28-1.62V.02h.005z"/>
                        </svg>
                    </a>
                    <!-- Instagram -->
                    <a href="https://www.instagram.com/nexabot.click/" 
                       target="_blank" 
                       rel="noopener noreferrer" 
                       style="display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%; border: 1px solid #e2e8f0; color: #64748b; background: #fff; transition: all 0.3s; text-decoration: none;" 
                       onmouseover="this.style.borderColor='#16a34a'; this.style.color='#16a34a'; this.style.transform='translateY(-2px)'" 
                       onmouseout="this.style.borderColor='#e2e8f0'; this.style.color='#64748b'; this.style.transform='translateY(0)'" 
                       title="Instagram">
                        <svg style="width: 16px; height: 16px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                            <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                        </svg>
                    </a>
                    <!-- Threads -->
                    <a href="https://www.threads.com/@nexabot.click" 
                       target="_blank" 
                       rel="noopener noreferrer" 
                       style="display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%; border: 1px solid #e2e8f0; color: #64748b; background: #fff; transition: all 0.3s; text-decoration: none;" 
                       onmouseover="this.style.borderColor='#16a34a'; this.style.color='#16a34a'; this.style.transform='translateY(-2px)'" 
                       onmouseout="this.style.borderColor='#e2e8f0'; this.style.color='#64748b'; this.style.transform='translateY(0)'" 
                       title="Threads">
                        <svg style="width: 16px; height: 16px;" viewBox="0 0 192 192" fill="currentColor">
                            <path d="M141.537 88.9883C140.71 88.5919 139.87 88.2104 139.019 87.8451C137.537 60.5382 122.616 44.905 97.5619 44.745C97.4484 44.7443 97.3355 44.7443 97.222 44.7443C82.2364 44.7443 69.7731 51.1409 62.102 62.7807L75.881 72.2328C81.6116 63.5383 90.6052 61.6848 97.2286 61.6848C97.3051 61.6848 97.3819 61.6848 97.4576 61.6855C105.707 61.7381 111.932 64.1366 115.961 68.814C118.893 72.2193 120.854 76.925 121.825 82.8638C114.511 81.6207 106.601 81.2385 98.145 81.7233C74.3247 83.0954 59.0111 96.9879 60.0396 116.292C60.5615 126.084 65.4397 134.508 73.775 140.011C80.8224 144.663 89.899 146.938 99.3323 146.423C111.79 145.74 121.563 140.987 128.381 132.296C133.559 125.696 136.834 117.143 138.28 106.366C144.217 109.949 148.617 114.664 151.047 120.332C155.179 129.967 155.42 145.8 142.501 158.708C131.182 170.016 117.576 174.908 97.0135 175.059C74.2042 174.89 56.9538 167.575 45.7381 153.317C35.2355 139.966 29.8077 120.682 29.6052 96C29.8077 71.3178 35.2355 52.0336 45.7381 38.6827C56.9538 24.4249 74.2039 17.11 97.0132 16.9405C119.988 17.1113 137.539 24.4614 149.184 38.788C154.894 45.8136 159.199 54.6488 162.037 64.9503L178.184 60.6422C174.744 47.9622 169.331 37.0357 161.965 27.974C147.036 9.60668 125.202 0.195148 97.0695 0H96.9569C68.8816 0.19447 47.2921 9.6418 32.7883 28.0793C19.8819 44.4864 13.2244 67.3157 13.0007 95.9325L13 96L13.0007 96.0675C13.2244 124.684 19.8819 147.514 32.7883 163.921C47.2921 182.358 68.8816 191.806 96.9569 192H97.0695C122.03 191.827 139.624 185.292 154.118 170.811C173.081 151.866 172.51 128.119 166.26 113.541C161.776 103.087 153.227 94.5962 141.537 88.9883ZM98.4405 129.507C88.0005 130.095 77.1544 125.409 76.6196 115.372C76.2232 107.93 81.9158 99.626 99.0812 98.6368C101.047 98.5234 102.976 98.468 104.871 98.468C111.106 98.468 116.939 99.0737 122.242 100.233C120.264 124.935 108.662 128.946 98.4405 129.507Z"/>
                        </svg>
                    </a>
                    <!-- Facebook -->
                    <a href="https://www.facebook.com/profile.php?id=61590719675139" 
                       target="_blank" 
                       rel="noopener noreferrer" 
                       style="display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%; border: 1px solid #e2e8f0; color: #64748b; background: #fff; transition: all 0.3s; text-decoration: none;" 
                       onmouseover="this.style.borderColor='#16a34a'; this.style.color='#16a34a'; this.style.transform='translateY(-2px)'" 
                       onmouseout="this.style.borderColor='#e2e8f0'; this.style.color='#64748b'; this.style.transform='translateY(0)'" 
                       title="Facebook">
                        <svg style="width: 16px; height: 16px;" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Menu -->
            <div>
                <h3
                    style="margin:0 0 16px 0; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.1em; color:#0f172a;">
                    Menu</h3>
                <ul style="list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:12px;">
                    <li><a href="{{ url('/') }}"
                            style="display:flex; align-items:center; gap:8px; font-size:13.5px; color:#64748b; text-decoration:none;"
                            onmouseover="this.style.color='#16a34a'" onmouseout="this.style.color='#64748b'"><span
                                style="width:6px;height:6px;border-radius:50%;background:#cbd5e1;flex-shrink:0;"></span>Home</a>
                    </li>
                    <li><a href="{{ url('/#features') }}"
                            style="display:flex; align-items:center; gap:8px; font-size:13.5px; color:#64748b; text-decoration:none;"
                            onmouseover="this.style.color='#16a34a'" onmouseout="this.style.color='#64748b'"><span
                                style="width:6px;height:6px;border-radius:50%;background:#cbd5e1;flex-shrink:0;"></span>Fitur</a>
                    </li>
                    <li><a href="{{ url('/#testimonials') }}"
                            style="display:flex; align-items:center; gap:8px; font-size:13.5px; color:#64748b; text-decoration:none;"
                            onmouseover="this.style.color='#16a34a'" onmouseout="this.style.color='#64748b'"><span
                                style="width:6px;height:6px;border-radius:50%;background:#cbd5e1;flex-shrink:0;"></span>Testimoni</a>
                    </li>
                    <li><a href="{{ url('/#pricing') }}"
                            style="display:flex; align-items:center; gap:8px; font-size:13.5px; color:#64748b; text-decoration:none;"
                            onmouseover="this.style.color='#16a34a'" onmouseout="this.style.color='#64748b'"><span
                                style="width:6px;height:6px;border-radius:50%;background:#cbd5e1;flex-shrink:0;"></span>Harga</a>
                    </li>
                    <li><a href="{{ url('/#faq') }}"
                            style="display:flex; align-items:center; gap:8px; font-size:13.5px; color:#64748b; text-decoration:none;"
                            onmouseover="this.style.color='#16a34a'" onmouseout="this.style.color='#64748b'"><span
                                style="width:6px;height:6px;border-radius:50%;background:#cbd5e1;flex-shrink:0;"></span>FAQ</a>
                    </li>
                    <li><a href="{{ route('login') }}"
                            style="display:flex; align-items:center; gap:8px; font-size:13.5px; color:#64748b; text-decoration:none;"
                            onmouseover="this.style.color='#16a34a'" onmouseout="this.style.color='#64748b'"><span
                                style="width:6px;height:6px;border-radius:50%;background:#cbd5e1;flex-shrink:0;"></span>Masuk Dashboard</a>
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
                            <a href="https://wa.me/628132024295"
                                style="font-size:13.5px; color:#64748b; text-decoration:none;"
                                target="_blank">0813-2024-295</a>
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
                            <a href="mailto:nexabot.click@gmail.com"
                                style="font-size:13.5px; color:#64748b; text-decoration:none;">nexabot.click@gmail.com</a>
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
