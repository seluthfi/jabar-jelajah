<div id="jj-chat-root" class="fixed bottom-4 right-4 sm:bottom-6 sm:right-6 z-50 flex items-end gap-4">
    <section
        id="jj-chat-panel"
        role="dialog"
        aria-modal="true"
        aria-label="Asisten Jelajah Jabar"
        data-endpoint="{{ url('/api/chat') }}"
        hidden
        class="jj-chat-panel-anim jj-chat-panel-closed fixed inset-0 sm:static w-full h-full sm:w-[380px] sm:h-[560px] flex flex-col bg-surface-container-lowest rounded-none sm:rounded-2xl shadow-xl border border-outline-variant/50 overflow-hidden z-50"
    >
        <!-- Header -->
        <header class="bg-primary-container px-4 py-3.5 flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="relative shrink-0">
                    <div class="w-10 h-10 rounded-full bg-surface-container-lowest flex items-center justify-center shadow-sm">
                        <svg class="w-6 h-6" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                            <circle cx="23" cy="9" r="3.5" fill="#fea541"></circle>
                            <path d="M4 23L12.5 11.5L18.5 19L22.5 14L28 23H4Z" fill="#096444"></path>
                            <path d="M4 25.5C9.5 23.5 15 23.5 28 25.5" stroke="#2e7d5b" stroke-width="2" stroke-linecap="round"></path>
                        </svg>
                    </div>
                    <span title="Online" class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-primary-fixed border-2 border-primary-container"></span>
                </div>

                <div class="flex flex-col min-w-0">
                    <h2 class="font-title text-title text-on-primary leading-tight truncate">Asisten Jelajah Jabar</h2>
                    <p class="font-body-sm text-body-sm text-on-primary-container truncate">Tanya seputar wisata Jawa Barat</p>
                </div>
            </div>

            <div class="flex items-center gap-1 shrink-0">
                <button
                    id="jj-chat-refresh"
                    type="button"
                    aria-label="Mulai ulang percakapan"
                    class="inline-flex items-center justify-center w-11 h-11 rounded-full text-on-primary hover:bg-primary/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-fixed transition-colors cursor-pointer"
                >
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">refresh</span>
                </button>
                <button
                    id="jj-chat-close"
                    type="button"
                    aria-label="Tutup asisten"
                    class="inline-flex items-center justify-center w-11 h-11 rounded-full text-on-primary hover:bg-primary/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-fixed transition-colors cursor-pointer"
                >
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                </button>
            </div>
        </header>

        <!-- Daftar Pesan -->
        <div id="jj-chat-messages" aria-live="polite" class="flex-1 bg-surface p-4 overflow-y-auto overflow-x-hidden flex flex-col gap-3.5">
            <!-- Sambutan Awal -->
            <div data-jj-welcome class="flex items-start gap-2">
                <div class="w-7 h-7 rounded-full bg-surface-container-lowest border border-outline-variant/60 flex items-center justify-center shadow-sm shrink-0 mt-0.5">
                    <svg class="w-4 h-4" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <circle cx="23" cy="9" r="3.5" fill="#fea541"></circle>
                        <path d="M4 23L12.5 11.5L18.5 19L22.5 14L28 23H4Z" fill="#096444"></path>
                    </svg>
                </div>
                <div class="bg-surface-container-lowest border border-outline-variant/50 rounded-xl rounded-tl-sm px-4 py-3 shadow-sm max-w-[88%]">
                    <p class="font-body-md text-body-md text-on-surface text-pretty">
                        Halo! Saya asisten Jelajah Jabar. Mau cari pantai, gunung, atau wisata keluarga?
                    </p>
                </div>
            </div>

            <!-- 4 Chip Pertanyaan -->
            <div id="jj-chat-chips" data-jj-welcome class="flex flex-wrap gap-2">
                <button type="button" class="jj-chat-chip inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-full bg-surface-container-lowest border border-primary text-primary hover:bg-primary-fixed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary transition-colors cursor-pointer">
                    <span class="font-label-md text-label-md">Wisata murah di Bandung</span>
                </button>
                <button type="button" class="jj-chat-chip inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-full bg-surface-container-lowest border border-primary text-primary hover:bg-primary-fixed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary transition-colors cursor-pointer">
                    <span class="font-label-md text-label-md">Pantai terbaik</span>
                </button>
                <button type="button" class="jj-chat-chip inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-full bg-surface-container-lowest border border-primary text-primary hover:bg-primary-fixed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary transition-colors cursor-pointer">
                    <span class="font-label-md text-label-md">Tempat sejuk untuk keluarga</span>
                </button>
                <button type="button" class="jj-chat-chip inline-flex items-center justify-center min-h-[44px] px-3.5 py-2 rounded-full bg-surface-container-lowest border border-primary text-primary hover:bg-primary-fixed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary transition-colors cursor-pointer">
                    <span class="font-label-md text-label-md">Apa itu VIKOR?</span>
                </button>
            </div>
        </div>

        <!-- Bar Notice Batas Pesan (429) -->
        <div id="jj-chat-limit-notice" role="alert" hidden class="bg-secondary-fixed border-t border-secondary-fixed-dim px-4 py-2 flex items-center gap-2 shrink-0">
            <span class="material-symbols-outlined text-[16px] text-on-secondary-fixed-variant shrink-0" aria-hidden="true">schedule</span>
            <p id="jj-chat-limit-text" class="font-label-md text-label-md text-on-secondary-fixed">
                Terlalu banyak pesan. Tunggu sebentar.
            </p>
        </div>

        <!-- Footer Form & Disclaimer -->
        <footer class="bg-surface-container-lowest border-t border-outline-variant/50 px-4 pt-3.5 pb-3 flex flex-col gap-2 shrink-0">
            <form id="jj-chat-form" class="flex items-center gap-2">
                <input
                    id="jj-chat-input"
                    type="text"
                    maxlength="500"
                    placeholder="Tulis pertanyaanmu..."
                    aria-label="Tulis pertanyaanmu"
                    class="flex-1 min-w-0 px-4 py-2.5 rounded-full bg-surface text-on-surface font-body-md text-body-md border border-outline-variant placeholder:text-on-surface-variant focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none disabled:bg-surface-variant/70 disabled:text-on-surface-variant disabled:cursor-not-allowed transition-colors"
                />
                <button
                    id="jj-chat-submit"
                    type="submit"
                    aria-label="Kirim pertanyaan"
                    class="inline-flex items-center justify-center w-11 h-11 rounded-full bg-secondary-container text-on-secondary-container shadow-sm hover:bg-secondary-fixed-dim focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary disabled:bg-surface-variant disabled:text-on-surface-variant disabled:cursor-not-allowed transition-colors shrink-0 cursor-pointer"
                >
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">send</span>
                </button>
            </form>

            <p class="font-body-sm text-body-sm text-on-surface-variant text-center">
                Jawaban berdasarkan data destinasi di Jelajah Jabar. Cek ulang tiket dan jam buka.
            </p>
        </footer>
    </section>

    <!-- Tombol Melayang Kanan Bawah -->
    <button
        id="jj-chat-toggle"
        type="button"
        aria-label="Buka asisten"
        aria-expanded="false"
        aria-controls="jj-chat-panel"
        class="jj-toggle-pulse relative inline-flex items-center justify-center w-14 h-14 rounded-full bg-primary text-on-primary shadow-xl hover:bg-primary-container focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 transition-colors shrink-0 cursor-pointer"
    >
        <span class="material-symbols-outlined text-[26px]" style="font-variation-settings: 'FILL' 1;" aria-hidden="true">chat_bubble</span>
        <span aria-hidden="true" class="absolute top-0.5 right-0.5 w-3.5 h-3.5 rounded-full bg-secondary-container border-2 border-surface-container-lowest"></span>
    </button>

    <!-- Template Gelembung Pesan Pengguna -->
    <template id="jj-tpl-user">
        <div class="anim-panel flex flex-col items-end gap-1">
            <div class="bg-primary-container text-on-primary rounded-xl rounded-tr-sm px-3.5 py-2.5 shadow-sm max-w-[84%]">
                <p data-jj-text class="font-body-md text-body-md text-on-primary text-pretty whitespace-pre-line"></p>
            </div>
        </div>
    </template>

    <!-- Template Gelembung Pesan Bot -->
    <template id="jj-tpl-bot">
        <div class="anim-panel flex items-start gap-2">
            <div class="w-7 h-7 rounded-full bg-surface-container-lowest border border-outline-variant/60 flex items-center justify-center shadow-sm shrink-0 mt-0.5">
                <svg class="w-4 h-4" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                    <circle cx="23" cy="9" r="3.5" fill="#fea541"></circle>
                    <path d="M4 23L12.5 11.5L18.5 19L22.5 14L28 23H4Z" fill="#096444"></path>
                </svg>
            </div>
            <div class="flex flex-col items-start gap-2 flex-1 min-w-0 max-w-[88%]">
                <div class="bg-surface-container-lowest border border-outline-variant/60 rounded-xl rounded-tl-sm p-3.5 shadow-sm w-full flex flex-col gap-2.5">
                    <p data-jj-text class="font-body-md text-body-md text-on-surface text-pretty whitespace-pre-line"></p>
                    <div data-jj-rujukan-list hidden class="flex flex-col gap-2"></div>
                </div>
            </div>
        </div>
    </template>

    <!-- Template Indikator Mengetik -->
    <template id="jj-tpl-typing">
        <div class="anim-panel flex items-start gap-2">
            <div class="w-7 h-7 rounded-full bg-surface-container-lowest border border-outline-variant/60 flex items-center justify-center shadow-sm shrink-0 mt-0.5">
                <svg class="w-4 h-4" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                    <circle cx="23" cy="9" r="3.5" fill="#fea541"></circle>
                    <path d="M4 23L12.5 11.5L18.5 19L22.5 14L28 23H4Z" fill="#096444"></path>
                </svg>
            </div>
            <div class="flex flex-col items-start gap-1">
                <div role="status" aria-label="Asisten sedang mengetik" class="bg-surface-container-lowest border border-outline-variant/60 rounded-xl rounded-tl-sm px-4 py-3.5 shadow-sm inline-flex items-center gap-1.5">
                    <span class="jj-typing-dot w-2 h-2 rounded-full bg-primary"></span>
                    <span class="jj-typing-dot jj-typing-dot-2 w-2 h-2 rounded-full bg-primary"></span>
                    <span class="jj-typing-dot jj-typing-dot-3 w-2 h-2 rounded-full bg-primary"></span>
                </div>
                <span class="font-body-sm text-body-sm text-on-surface-variant">Sedang mencari rekomendasi...</span>
            </div>
        </div>
    </template>

    <!-- Template Kartu Rujukan -->
    <template id="jj-tpl-rujukan">
        <article class="bg-surface rounded-lg border border-outline-variant/50 px-3 py-2 flex items-center justify-between gap-2.5">
            <h3 data-jj-nama class="font-label-md text-label-md text-on-surface leading-tight truncate min-w-0"></h3>
            <a
                data-jj-url
                href="#"
                class="inline-flex items-center gap-1 min-h-[44px] px-3 py-2 rounded-full border border-primary text-primary hover:bg-primary-fixed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary transition-colors shrink-0"
            >
                <span class="font-label-sm text-label-sm">Lihat Detail</span>
                <span class="material-symbols-outlined text-[13px]" aria-hidden="true">arrow_forward</span>
            </a>
        </article>
    </template>

    <!-- Template Gelembung Galat -->
    <template id="jj-tpl-error">
        <div class="anim-panel flex items-start gap-2">
            <div class="w-7 h-7 rounded-full bg-surface-container-lowest border border-outline-variant/60 flex items-center justify-center shadow-sm shrink-0 mt-0.5">
                <svg class="w-4 h-4" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                    <circle cx="23" cy="9" r="3.5" fill="#fea541"></circle>
                    <path d="M4 23L12.5 11.5L18.5 19L22.5 14L28 23H4Z" fill="#096444"></path>
                </svg>
            </div>
            <div class="flex flex-col items-start gap-1 max-w-[86%]">
                <div class="bg-surface-container-lowest border border-error/40 rounded-xl rounded-tl-sm p-3.5 shadow-sm flex flex-col items-start gap-2.5">
                    <div class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-[18px] text-error shrink-0 mt-0.5" aria-hidden="true">error_outline</span>
                        <p data-jj-error-text class="font-body-md text-body-md text-on-surface text-pretty"></p>
                    </div>
                    <button
                        data-jj-retry
                        type="button"
                        class="inline-flex items-center gap-1.5 min-h-[44px] px-3.5 py-2 rounded-full border border-primary text-primary hover:bg-primary-fixed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary transition-colors cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">refresh</span>
                        <span class="font-label-md text-label-md">Coba lagi</span>
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>
