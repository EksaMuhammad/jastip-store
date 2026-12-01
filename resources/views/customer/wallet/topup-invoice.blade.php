@php
    $isCancelled = in_array(strtolower($topup->status), ['batal', 'dibatalkan', 'cancelled', 'gagal', 'failed', 'expired']);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti Top-Up #TOPUP-{{ str_pad($topup->id, 5, '0', STR_PAD_LEFT) }} - JastipKuy Official</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script src="/js/receipt-image-sharer.js"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
        }
        .stamp-lunas {
            border: 3px double #059669;
            color: #059669;
            background-color: rgba(16, 185, 129, 0.06);
            transform: rotate(-7deg);
        }
        @media print {
            @if($isCancelled)
            body {
                display: none !important;
            }
            @endif
            body {
                background-color: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .print-shadow-none {
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
            }
            /* Format 1: Faktur Formal A4 */
            body[data-print-model="faktur"] #topup-thermal-receipt-sheet {
                display: none !important;
            }
            body[data-print-model="faktur"] #topup-receipt-sheet {
                display: block !important;
            }
            body[data-print-model="faktur"] {
                @page {
                    size: A4;
                    margin: 10mm;
                }
            }

            /* Format 2: Struk Kasir Thermal (Ukuran 80mm / 58mm atau Continuous Roll) */
            body[data-print-model="struk"] #topup-receipt-sheet {
                display: none !important;
            }
            body[data-print-model="struk"] #topup-struk-plain-view {
                display: none !important;
            }
            body[data-print-model="struk"] #topup-struk-graphic-view {
                display: block !important;
            }
            body[data-print-model="struk"] #topup-thermal-receipt-sheet {
                display: block !important;
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 auto !important;
                padding: 3mm !important;
                box-shadow: none !important;
                border: none !important;
            }
            body[data-print-model="struk"] {
                width: 100% !important;
                max-width: 80mm !important;
                margin: 0 auto !important;
                @page {
                    size: 80mm auto;
                    margin: 2mm;
                }
            }
            body[data-print-model="struk"][data-receipt-width="58mm"] {
                width: 58mm !important;
                max-width: 58mm !important;
                @page {
                    size: 58mm auto;
                    margin: 1.5mm;
                }
            }
            body[data-print-model="struk"][data-receipt-width="80mm"] {
                width: 80mm !important;
                max-width: 80mm !important;
                @page {
                    size: 80mm auto;
                    margin: 2mm;
                }
            }
        }
    </style>
</head>
<body class="py-6 px-3 sm:px-6" data-print-model="{{ request('format', 'faktur') === 'struk' ? 'struk' : 'faktur' }}" data-receipt-width="{{ request('size', '80mm') === '58mm' ? '58mm' : '80mm' }}">

    <!-- Action Toolbar (Hidden in Print) -->
    @if($isCancelled)
    <!-- Banner Pemberitahuan Top-Up Dibatalkan / Gagal -->
    <div class="max-w-2xl mx-auto mb-4 p-4 bg-rose-50 border-2 border-rose-300 rounded-2xl flex items-center gap-3 text-rose-900 shadow-sm no-print">
        <div class="p-2.5 bg-rose-100 rounded-xl text-rose-600 shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
        </div>
        <div>
            <div class="font-black text-sm text-rose-950 uppercase tracking-wide">Top-Up Dibatalkan / Gagal</div>
            <div class="text-xs text-rose-700 mt-0.5 font-medium">Transaksi top-up ini tidak berhasil sehingga bukti atau struk tidak dapat dicetak, disimpan sebagai foto, maupun disalin.</div>
        </div>
    </div>
    @endif

    <div class="max-w-2xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3 no-print">
        <a href="{{ route('customer.wallet') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs rounded-xl border border-slate-200 transition shadow-xs">
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            <span>Kembali ke E-Wallet</span>
        </a>

        <div class="flex items-center gap-2">
            @if($isCancelled)
                <!-- Tombol Nonaktif untuk Top-up Dibatalkan -->
                <button type="button" id="copy-plain-btn" onclick="showTopupCancelledToast()" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-200 text-slate-400 font-extrabold text-xs rounded-xl cursor-not-allowed shadow-none transition" style="{{ request('format') === 'struk' ? 'display: inline-flex;' : 'display: none;' }}" title="Tidak dapat disalin karena top-up telah dibatalkan">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                    <span>Salin Teks (Dibatalkan)</span>
                </button>

                <button type="button" onclick="showTopupCancelledToast()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-200 text-slate-400 font-extrabold text-xs rounded-xl cursor-not-allowed shadow-none transition" title="Tidak dapat disimpan karena top-up telah dibatalkan">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"></path>
                    </svg>
                    <span id="topup-share-btn-text">{{ request('format') === 'struk' ? 'Bagikan Foto Struk (Nonaktif)' : 'Bagikan Foto Bukti (Nonaktif)' }}</span>
                </button>

                <button type="button" onclick="showTopupCancelledToast()" class="inline-flex items-center gap-2 px-5 py-2.5 bg-slate-200 text-slate-400 font-extrabold text-xs rounded-xl cursor-not-allowed shadow-none transition" title="Tidak dapat dicetak karena top-up telah dibatalkan">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    <span id="topup-print-btn-text">{{ request('format') === 'struk' ? 'Cetak Struk (Nonaktif)' : 'Cetak / Unduh (Nonaktif)' }}</span>
                </button>
            @else
                <!-- Tombol Normal Aktif -->
                <button type="button" id="copy-plain-btn" onclick="copyTopupStrukPlainText()" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-extrabold text-xs rounded-xl shadow-sm transition cursor-pointer" style="{{ request('format') === 'struk' ? 'display: inline-flex;' : 'display: none;' }}">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                    <span>Salin Teks (Thermer)</span>
                </button>

                <button type="button" onclick="shareTopupReceipt(this)" class="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 active:scale-95 text-slate-700 font-extrabold text-xs rounded-xl border border-slate-200 transition shadow-xs cursor-pointer">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"></path>
                    </svg>
                    <span id="topup-share-btn-text">{{ request('format') === 'struk' ? 'Bagikan Foto Struk' : 'Bagikan Foto Bukti' }}</span>
                </button>

                <button type="button" onclick="printActiveTopupReceipt()" class="inline-flex items-center gap-2 px-5 py-2.5 bg-slate-900 hover:bg-slate-800 active:scale-95 text-white font-extrabold text-xs rounded-xl transition shadow-md cursor-pointer">
                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    <span id="topup-print-btn-text">{{ request('format') === 'struk' ? 'Cetak Struk Kasir' : 'Cetak / Unduh Bukti Top-Up' }}</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Pilihan 2 Model Cetak: Tab Switcher (No Print) -->
    <div class="max-w-md mx-auto mb-3 p-1.5 bg-slate-200/80 rounded-2xl flex items-center gap-1 shadow-inner no-print">
        <button type="button" id="tab-model-faktur" onclick="switchTopupModel('faktur')"
            class="flex-1 py-2 px-3 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 cursor-pointer {{ request('format') === 'struk' ? 'text-slate-600 hover:text-slate-900' : 'bg-white text-slate-900 shadow-sm' }}">
            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            <span>Model 1: Faktur Formal (A4)</span>
        </button>
        <button type="button" id="tab-model-struk" onclick="switchTopupModel('struk')"
            class="flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer {{ request('format') === 'struk' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"></path></svg>
            <span>Model 2: Struk Kasir (POS)</span>
        </button>
    </div>

    <!-- Pilihan Ukuran Kertas Struk: 58mm vs 80mm (Hanya Muncul di Model Struk) -->
    <div id="struk-size-bar" class="max-w-xs mx-auto mb-5 p-1 bg-slate-100 rounded-xl flex items-center justify-between text-[11px] font-bold border border-slate-200 no-print" style="{{ request('format') === 'struk' ? 'display: flex;' : 'display: none;' }}">
        <span class="text-slate-500 pl-2">Lebar Kertas:</span>
        <div class="inline-flex gap-1">
            <button type="button" id="btn-size-58" onclick="setTopupStrukSize('58mm')"
                class="px-2.5 py-1 rounded-lg text-xs transition cursor-pointer {{ request('size', '58mm') === '58mm' ? 'bg-white text-slate-900 shadow-xs font-black' : 'text-slate-600 hover:text-slate-900' }}">
                58mm (Mini/Bluetooth)
            </button>
            <button type="button" id="btn-size-80" onclick="setTopupStrukSize('80mm')"
                class="px-2.5 py-1 rounded-lg text-xs transition cursor-pointer {{ request('size') === '80mm' ? 'bg-white text-slate-900 shadow-xs font-black' : 'text-slate-600 hover:text-slate-900' }}">
                80mm (Standar Kasir)
            </button>
        </div>
    </div>

    <!-- CONTAINER MODEL 1: Official Topup Receipt Document Sheet (Faktur A4) -->
    <div id="container-faktur" style="{{ request('format') === 'struk' ? 'display: none;' : 'display: block;' }}">
        @include('customer.wallet.partials.topup-invoice-sheet', [
            'customer' => $customer,
            'topup' => $topup
        ])
    </div>

    <!-- CONTAINER MODEL 2: Struk Kasir / Bukti Top-Up Thermal (POS Thermal Receipt) -->
    <div id="container-struk" style="{{ request('format') === 'struk' ? 'display: block;' : 'display: none;' }}">
        <!-- Sub-Tab Switcher: Mode Teks 32 Kolom (Thermer) vs Mode Gambar Struk (No Print) -->
        <div class="max-w-md mx-auto mb-4 p-1.5 bg-slate-200/90 rounded-2xl flex items-center gap-1 shadow-inner no-print">
            <button type="button" id="subtab-topup-plain" onclick="switchTopupStrukSubMode('plain')"
                class="flex-1 py-2 px-3 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 cursor-pointer bg-white text-emerald-900 shadow-sm">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                <span>Mode Teks 32 Kolom (Thermer)</span>
            </button>
            <button type="button" id="subtab-topup-graphic" onclick="switchTopupStrukSubMode('graphic')"
                class="flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer text-slate-600 hover:text-slate-900">
                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <span>Mode Gambar Struk</span>
            </button>
        </div>

        <!-- SUB-VIEW 1: Mode Teks 32 Kolom (Default - Hasil Cetak Terbaca Jelas & Pekat) -->
        <div id="topup-struk-plain-view" class="max-w-[420px] mx-auto space-y-3">
            <!-- Tombol Salin Teks Utama -->
            <div class="no-print">
                @if($isCancelled)
                    <button type="button" onclick="showTopupCancelledToast()" class="w-full py-3.5 px-4 bg-slate-200 text-slate-400 font-extrabold text-sm rounded-xl cursor-not-allowed flex items-center justify-center gap-2 transition" title="Top-up telah dibatalkan">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                        <span>Struk Tidak Dapat Disalin (Top-Up Dibatalkan)</span>
                    </button>
                @else
                    <button type="button" onclick="copyTopupStrukPlainText()" class="w-full py-3.5 px-4 bg-emerald-600 hover:bg-emerald-700 active:scale-[0.98] text-white font-extrabold text-sm rounded-xl shadow-md shadow-emerald-600/30 flex items-center justify-center gap-2 cursor-pointer transition">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                        <span>Salin Teks (Thermer)</span>
                    </button>
                @endif
            </div>

            <!-- Preview Kertas Struk Monospace 32 Kolom -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border-2 {{ $isCancelled ? 'border-rose-400 bg-rose-50/20' : 'border-slate-900' }} shadow-md relative">
                @if($isCancelled)
                <div class="absolute inset-0 bg-white/60 backdrop-blur-[1px] rounded-2xl flex items-center justify-center pointer-events-none z-10">
                    <div class="px-4 py-2 bg-rose-600 text-white font-black text-sm uppercase tracking-widest rounded-xl shadow-lg border border-rose-700 rotate-[-8deg]">
                        Top-Up Dibatalkan
                    </div>
                </div>
                @endif
                <div class="text-[11px] font-black uppercase text-slate-400 tracking-wider mb-2 flex items-center justify-between no-print">
                    <span>Pratinjau Struk Monospace (32 Karakter)</span>
                    @if($isCancelled)
                        <span class="text-rose-600 font-bold">● Status: Dibatalkan / Gagal</span>
                    @else
                        <span class="text-emerald-600 font-bold">● Siap Cetak Thermer</span>
                    @endif
                </div>
                <pre id="plain-topup-struk-pre" class="font-mono text-[13px] sm:text-[14px] leading-tight text-black whitespace-pre overflow-x-auto {{ $isCancelled ? 'select-none pointer-events-none opacity-60' : 'select-all' }}" style="font-family: 'Courier New', Courier, monospace; letter-spacing: -0.2px;">{{ \App\Services\ReceiptFormatter::formatTopup($topup, $customer) }}</pre>
            </div>
        </div>

        <!-- SUB-VIEW 2: Mode Gambar Struk (Graphic View) -->
        <div id="topup-struk-graphic-view" style="display: none;">
            @include('customer.wallet.partials.topup-thermal-receipt-sheet', [
                'customer' => $customer,
                'topup' => $topup
            ])
        </div>
    </div>

    <script>
        const isCancelled = {{ $isCancelled ? 'true' : 'false' }};
        let currentModel = '{{ request('format', 'faktur') === 'struk' ? 'struk' : 'faktur' }}';
        let currentStrukSize = '{{ request('size', '58mm') === '80mm' ? '80mm' : '58mm' }}';
        let currentTopupStrukSubMode = 'plain';

        function showTopupCancelledToast() {
            showTopupToast('🚫 Top-up telah dibatalkan / gagal. Struk tidak dapat dicetak, disimpan, atau disalin.');
        }

        if (isCancelled) {
            window.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && (e.key === 'p' || e.key === 'P')) {
                    e.preventDefault();
                    showTopupCancelledToast();
                    return false;
                }
            });
        }

        function switchTopupStrukSubMode(mode) {
            currentTopupStrukSubMode = mode;
            const tabPlain = document.getElementById('subtab-topup-plain');
            const tabGraphic = document.getElementById('subtab-topup-graphic');
            const plainView = document.getElementById('topup-struk-plain-view');
            const graphicView = document.getElementById('topup-struk-graphic-view');

            if (mode === 'plain') {
                if (plainView) plainView.style.display = 'block';
                if (graphicView) graphicView.style.display = 'none';
                if (tabPlain) tabPlain.className = 'flex-1 py-2 px-3 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 cursor-pointer bg-white text-emerald-900 shadow-sm';
                if (tabGraphic) tabGraphic.className = 'flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer text-slate-600 hover:text-slate-900';
            } else {
                if (plainView) plainView.style.display = 'none';
                if (graphicView) graphicView.style.display = 'block';
                if (tabGraphic) tabGraphic.className = 'flex-1 py-2 px-3 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 cursor-pointer bg-white text-slate-900 shadow-sm';
                if (tabPlain) tabPlain.className = 'flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer text-slate-600 hover:text-slate-900';
            }
        }

        function setTopupStrukSize(size) {
            currentStrukSize = size;
            document.body.setAttribute('data-receipt-width', size);
            const sheet = document.getElementById('topup-thermal-receipt-sheet');
            const btn58 = document.getElementById('btn-size-58');
            const btn80 = document.getElementById('btn-size-80');

            if (size === '58mm') {
                if (sheet) {
                    sheet.style.maxWidth = '384px';
                    sheet.style.width = '100%';
                }
                if (btn58) btn58.className = 'px-2.5 py-1 rounded-lg text-xs font-black transition cursor-pointer bg-white text-slate-900 shadow-xs';
                if (btn80) btn80.className = 'px-2.5 py-1 rounded-lg text-xs transition cursor-pointer text-slate-600 hover:text-slate-900';
            } else {
                if (sheet) {
                    sheet.style.maxWidth = '576px';
                    sheet.style.width = '100%';
                }
                if (btn80) btn80.className = 'px-2.5 py-1 rounded-lg text-xs font-black transition cursor-pointer bg-white text-slate-900 shadow-xs';
                if (btn58) btn58.className = 'px-2.5 py-1 rounded-lg text-xs transition cursor-pointer text-slate-600 hover:text-slate-900';
            }
        }

        function switchTopupModel(model) {
            currentModel = model;
            document.body.setAttribute('data-print-model', model);

            const tabFaktur = document.getElementById('tab-model-faktur');
            const tabStruk = document.getElementById('tab-model-struk');
            const containerFaktur = document.getElementById('container-faktur');
            const containerStruk = document.getElementById('container-struk');
            const strukSizeBar = document.getElementById('struk-size-bar');
            const copyPlainBtn = document.getElementById('copy-plain-btn');
            const shareBtnText = document.getElementById('topup-share-btn-text');
            const printBtnText = document.getElementById('topup-print-btn-text');

            if (model === 'struk') {
                containerFaktur.style.display = 'none';
                containerStruk.style.display = 'block';
                if (strukSizeBar) strukSizeBar.style.display = 'flex';
                if (copyPlainBtn) copyPlainBtn.style.display = 'inline-flex';

                tabStruk.className = 'flex-1 py-2 px-3 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 cursor-pointer bg-white text-slate-900 shadow-sm';
                tabFaktur.className = 'flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer text-slate-600 hover:text-slate-900';

                shareBtnText.textContent = 'Bagikan Foto Struk';
                printBtnText.textContent = 'Cetak Struk Kasir';
            } else {
                containerStruk.style.display = 'none';
                containerFaktur.style.display = 'block';
                if (strukSizeBar) strukSizeBar.style.display = 'none';
                if (copyPlainBtn) copyPlainBtn.style.display = 'none';

                tabFaktur.className = 'flex-1 py-2 px-3 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 cursor-pointer bg-white text-slate-900 shadow-sm';
                tabStruk.className = 'flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer text-slate-600 hover:text-slate-900';

                shareBtnText.textContent = 'Bagikan Foto Bukti';
                printBtnText.textContent = 'Cetak / Unduh Bukti Top-Up';
            }

            try {
                const url = new URL(window.location);
                url.searchParams.set('format', model);
                window.history.replaceState({}, '', url);
            } catch (e) {}
        }

        function printActiveTopupReceipt() {
            if (isCancelled) {
                showTopupCancelledToast();
                return;
            }
            window.print();
        }

        function shareTopupReceipt(btn) {
            if (isCancelled) {
                showTopupCancelledToast();
                return;
            }
            const isStruk = currentModel === 'struk';
            const elementId = isStruk ? 'topup-thermal-receipt-sheet' : 'topup-receipt-sheet';
            const fileName = isStruk
                ? 'Struk-Kasir-TopUp-TOPUP-{{ str_pad($topup->id, 5, '0', STR_PAD_LEFT) }}.png'
                : 'Bukti-TopUp-TOPUP-{{ str_pad($topup->id, 5, '0', STR_PAD_LEFT) }}.png';
            const targetWidth = isStruk ? (currentStrukSize === '58mm' ? 384 : 576) : 720;

            window.shareReceiptElementAsImage({
                elementId: elementId,
                fileName: fileName,
                title: isStruk ? 'Struk Kasir Top-Up JastipKuy #{{ $topup->id }}' : 'Bukti Resmi Top-Up JastipKuy #{{ $topup->id }}',
                text: 'Berikut foto bukti transaksi penerimaan dana top-up saldo JastipKuy #TOPUP-{{ str_pad($topup->id, 5, '0', STR_PAD_LEFT) }}',
                btn: btn,
                targetWidth: targetWidth
            });
        }

        function showTopupToast(msg) {
            let toast = document.getElementById('receipt-image-toast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'receipt-image-toast';
                toast.className = 'fixed top-5 left-1/2 -translate-x-1/2 z-[9999] bg-slate-900/95 backdrop-blur text-white text-xs font-bold px-4 py-2.5 rounded-full shadow-2xl flex items-center gap-2 border border-slate-700 transition duration-300 pointer-events-none';
                document.body.appendChild(toast);
            }
            toast.innerHTML = `<svg class="w-4 h-4 text-emerald-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg> <span>${msg}</span>`;
            toast.classList.remove('hidden');
            clearTimeout(window._topupToastTimer);
            window._topupToastTimer = setTimeout(() => {
                toast.classList.add('hidden');
            }, 3500);
        }

        function copyTopupStrukPlainText() {
            if (isCancelled) {
                showTopupCancelledToast();
                return;
            }
            const pre = document.getElementById('plain-topup-struk-pre');
            const text = pre ? pre.innerText : `{!! addslashes(\App\Services\ReceiptFormatter::formatTopup($topup, $customer)) !!}`;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => {
                    showTopupToast('✓ Teks struk 32 kolom disalin! Buka Thermer -> Tab [Plain] -> Paste & Cetak.');
                }).catch(() => {
                    fallbackTopupClipboardCopy(text);
                });
            } else {
                fallbackTopupClipboardCopy(text);
            }
        }

        function fallbackTopupClipboardCopy(text) {
            if (isCancelled) {
                showTopupCancelledToast();
                return;
            }
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'absolute';
            textarea.style.left = '-9999px';
            document.body.appendChild(textarea);
            textarea.select();
            try {
                document.execCommand('copy');
                showTopupToast('✓ Teks struk 32 kolom disalin! Buka Thermer -> Tab [Plain] -> Paste & Cetak.');
            } catch (err) {
                prompt('Salin teks struk 32 kolom berikut untuk Thermer:', text);
            }
            document.body.removeChild(textarea);
        }

        // Initialize sizing on page load
        if (currentModel === 'struk') {
            switchTopupModel('struk');
        }
        setTopupStrukSize(currentStrukSize);
    </script>
</body>
</html>
