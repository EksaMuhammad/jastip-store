@php
    $items = $order->orderItems;
    $subtotalItems = $items->sum(function($item) {
        $price = $item->actual_price ?: $item->estimated_price ?: 0;
        return $price * ($item->quantity ?: 1);
    });
    $deliveryFee = (float) ($order->agreed_fare ?? $order->estimated_fare ?? 0);
    $serviceFee = 2000;
    $multiStopFee = (is_array($order->multi_stops) && count($order->multi_stops) > 1) ? (count($order->multi_stops) - 1) * 3000 : 0;
    $insuranceFee = $order->has_insurance ? (float) ($order->insurance_fee ?? 2000) : 0;
    $grandTotal = $subtotalItems + $deliveryFee + $serviceFee + $multiStopFee + $insuranceFee;
    if ($grandTotal <= 0 && $deliveryFee > 0) {
        $grandTotal = $deliveryFee + $serviceFee + $insuranceFee;
    }
    $isPaid = in_array($order->status, ['deal', 'diproses', 'barang_diambil', 'sedang_diantar', 'tiba_tujuan', 'selesai'])
        || ($latestPayment && in_array($latestPayment->status, ['settlement', 'verified', 'paid', 'lunas']));
    $paymentMethod = $order->payments->first() ? strtoupper($order->payments->first()->payment_method ?? 'SALDO E-WALLET') : 'SALDO E-WALLET';

    // Resolusi nama jastiper riil: dari relasi jastiper, atau dari tawaran yang diterima/terakhir, atau fallback
    $acceptedOffer = $order->relationLoaded('offers') 
        ? $order->offers->firstWhere('status', 'accepted')
        : $order->offers()->where('status', 'accepted')->with('jastiper')->first();

    $resolvedJastiperName = $order->jastiper?->name
        ?: $acceptedOffer?->jastiper?->name
        ?: ($order->relationLoaded('offers') ? $order->offers->first()?->jastiper?->name : null)
        ?: $order->offers()->with('jastiper')->latest()->first()?->jastiper?->name
        ?: 'Mitra JastipKuy';

    $resolvedJastiperPlate = $order->jastiper?->vehicle_plate
        ?: $acceptedOffer?->jastiper?->vehicle_plate
        ?: ($order->relationLoaded('offers') ? $order->offers->first()?->jastiper?->vehicle_plate : null)
        ?: $order->offers()->with('jastiper')->latest()->first()?->jastiper?->vehicle_plate;

    $isCancelled = in_array(strtolower($order->status), ['dibatalkan', 'cancelled', 'batal']);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nota & Struk Transaksi #ORD-{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }} - JastipKuy Official</title>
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
            transform: rotate(-5deg);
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
            body[data-print-model="faktur"] #thermal-receipt-sheet {
                display: none !important;
            }
            body[data-print-model="faktur"] #invoice-receipt-sheet {
                display: block !important;
            }
            body[data-print-model="faktur"] {
                @page {
                    size: A4;
                    margin: 10mm;
                }
            }

            /* Format 2: Struk Kasir Thermal (Ukuran 80mm / 58mm atau Rapi di Kertas Kasir) */
            body[data-print-model="struk"] #invoice-receipt-sheet {
                display: none !important;
            }
            body[data-print-model="struk"] #struk-plain-view {
                display: none !important;
            }
            body[data-print-model="struk"] #struk-graphic-view {
                display: block !important;
            }
            body[data-print-model="struk"] #thermal-receipt-sheet {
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
<body class="py-6 px-3 sm:px-6" data-print-model="{{ request('format', 'faktur') === 'struk' ? 'struk' : 'faktur' }}" data-receipt-width="{{ request('size', '58mm') === '80mm' ? '80mm' : '58mm' }}">

    <!-- Action Toolbar (Hidden in Print) -->
    @if($isCancelled)
    <!-- Banner Pemberitahuan Pesanan Dibatalkan -->
    <div class="max-w-3xl mx-auto mb-4 p-4 bg-rose-50 border-2 border-rose-300 rounded-2xl flex items-center gap-3 text-rose-900 shadow-sm no-print">
        <div class="p-2.5 bg-rose-100 rounded-xl text-rose-600 shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
        </div>
        <div>
            <div class="font-black text-sm text-rose-950 uppercase tracking-wide">Pesanan Ini Telah Dibatalkan</div>
            <div class="text-xs text-rose-700 mt-0.5 font-medium">Struk atau nota transaksi ini tidak dapat dicetak, disimpan sebagai foto, maupun disalin.</div>
        </div>
    </div>
    @endif

    <div class="max-w-3xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-3 no-print">
        <div class="flex items-center gap-2">
            @if(Auth::guard('customer')->check() && Auth::guard('customer')->id() === $order->customer_id)
                <a href="{{ route('customer.orders.show', $order->id) }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs rounded-xl border border-slate-200 transition shadow-xs">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    <span>Kembali ke Detail Pesanan</span>
                </a>
            @else
                <div class="inline-flex items-center gap-2 px-3.5 py-2 bg-white text-slate-800 font-extrabold text-xs rounded-xl border border-slate-200 shadow-xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>JastipKuy Official • Bukti Transaksi Resmi</span>
                </div>
            @endif
        </div>

        <div class="flex items-center gap-2">
            @if($isCancelled)
                <!-- Tombol Nonaktif untuk Pesanan Dibatalkan -->
                <button type="button" id="copy-plain-btn" onclick="showCancelledToast()" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-200 text-slate-400 font-extrabold text-xs rounded-xl cursor-not-allowed shadow-none transition" style="{{ request('format') === 'struk' ? 'display: inline-flex;' : 'display: none;' }}" title="Tidak dapat disalin karena pesanan telah dibatalkan">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                    <span>Salin Teks (Dibatalkan)</span>
                </button>

                <button type="button" onclick="showCancelledToast()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-200 text-slate-400 font-extrabold text-xs rounded-xl cursor-not-allowed shadow-none transition" title="Tidak dapat disimpan karena pesanan telah dibatalkan">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"></path>
                    </svg>
                    <span id="share-btn-text">{{ request('format') === 'struk' ? 'Bagikan Foto Struk (Nonaktif)' : 'Bagikan Foto Nota (Nonaktif)' }}</span>
                </button>

                <button type="button" onclick="showCancelledToast()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-200 text-slate-400 font-extrabold text-xs rounded-xl cursor-not-allowed shadow-none transition" title="Tidak dapat dicetak karena pesanan telah dibatalkan">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    <span id="print-btn-text">{{ request('format') === 'struk' ? 'Cetak Struk (Nonaktif)' : 'Cetak / PDF (Nonaktif)' }}</span>
                </button>
            @else
                <!-- Tombol Normal Aktif -->
                <button type="button" id="copy-plain-btn" onclick="copyStrukPlainText()" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-extrabold text-xs rounded-xl shadow-sm transition cursor-pointer" style="{{ request('format') === 'struk' ? 'display: inline-flex;' : 'display: none;' }}">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                    <span>Salin Teks (Thermer)</span>
                </button>

                <button type="button" onclick="shareReceipt(this)" class="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-50 active:scale-95 text-slate-700 font-extrabold text-xs rounded-xl border border-slate-200 transition shadow-xs cursor-pointer">
                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"></path>
                    </svg>
                    <span id="share-btn-text">{{ request('format') === 'struk' ? 'Bagikan Foto Struk' : 'Bagikan Foto Nota' }}</span>
                </button>

                <button type="button" onclick="printActiveReceipt()" class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-900 hover:bg-slate-800 active:scale-95 text-white font-extrabold text-xs rounded-xl transition shadow-md cursor-pointer">
                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    <span id="print-btn-text">{{ request('format') === 'struk' ? 'Cetak Struk Kasir' : 'Cetak / PDF' }}</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Pilihan 2 Model Cetak: Tab Switcher (No Print) -->
    <div class="max-w-md mx-auto mb-3 p-1.5 bg-slate-200/80 rounded-2xl flex items-center gap-1 shadow-inner no-print">
        <button type="button" id="tab-model-faktur" onclick="switchModel('faktur')"
            class="flex-1 py-2 px-3 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 cursor-pointer bg-white text-slate-900 shadow-sm">
            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            <span>Model 1: Faktur Formal (A4)</span>
        </button>
        <button type="button" id="tab-model-struk" onclick="switchModel('struk')"
            class="flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer text-slate-600 hover:text-slate-900">
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"></path></svg>
            <span>Model 2: Struk Kasir (POS)</span>
        </button>
    </div>

    <!-- Pilihan Ukuran Kertas Struk: 58mm vs 80mm (Hanya Muncul di Model Struk) -->
    <div id="struk-size-bar" class="max-w-xs mx-auto mb-5 p-1 bg-slate-100 rounded-xl flex items-center justify-between text-[11px] font-bold border border-slate-200 no-print" style="display: none;">
        <span class="text-slate-500 pl-2">Lebar Kertas:</span>
        <div class="inline-flex gap-1">
            <button type="button" id="btn-size-58" onclick="setStrukSize('58mm')"
                class="px-2.5 py-1 rounded-lg text-xs {{ request('size', '58mm') === '58mm' ? 'font-black bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }} transition cursor-pointer">
                58mm (Mini/Bluetooth)
            </button>
            <button type="button" id="btn-size-80" onclick="setStrukSize('80mm')"
                class="px-2.5 py-1 rounded-lg text-xs {{ request('size') === '80mm' ? 'font-black bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }} transition cursor-pointer">
                80mm (Standar Kasir)
            </button>
        </div>
    </div>

    <!-- Toast Notification for Copy Share -->
    <div id="share-toast" class="hidden fixed top-5 left-1/2 -translate-x-1/2 z-50 bg-slate-900/95 backdrop-blur text-white text-xs font-bold px-4 py-2.5 rounded-full shadow-2xl flex items-center gap-2 border border-slate-700 transition duration-300">
        <svg class="w-4 h-4 text-emerald-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
        <span id="share-toast-msg">Tautan nota berhasil disalin!</span>
    </div>

    <!-- CONTAINER MODEL 1: Official Invoice Document Sheet (Faktur A4) -->
    <div id="container-faktur">
        @include('customer.orders.partials.invoice-sheet', [
            'order' => $order,
            'customer' => $customer ?? $order->customer,
            'latestPayment' => $latestPayment ?? $order->payments->first()
        ])
    </div>

    <!-- CONTAINER MODEL 2: Struk Kasir / Belanja Thermal (POS Thermal Receipt) -->
    <div id="container-struk" style="display: none;">
        <!-- Sub-Tab Switcher: Mode Teks 32 Kolom (Thermer) vs Mode Gambar Struk (No Print) -->
        <div class="max-w-md mx-auto mb-4 p-1.5 bg-slate-200/90 rounded-2xl flex items-center gap-1 shadow-inner no-print">
            <button type="button" id="subtab-plain" onclick="switchStrukSubMode('plain')"
                class="flex-1 py-2 px-3 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 cursor-pointer bg-white text-emerald-900 shadow-sm">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                <span>Mode Teks 32 Kolom (Thermer)</span>
            </button>
            <button type="button" id="subtab-graphic" onclick="switchStrukSubMode('graphic')"
                class="flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer text-slate-600 hover:text-slate-900">
                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <span>Mode Gambar Struk</span>
            </button>
        </div>

        <!-- SUB-VIEW 1: Mode Teks 32 Kolom (Default - Hasil Cetak Terbaca Jelas & Pekat) -->
        <div id="struk-plain-view" class="max-w-[420px] mx-auto space-y-3">
            <!-- Tombol Salin Teks Utama -->
            <div class="no-print">
                @if($isCancelled)
                    <button type="button" onclick="showCancelledToast()" class="w-full py-3.5 px-4 bg-slate-200 text-slate-400 font-extrabold text-sm rounded-xl cursor-not-allowed flex items-center justify-center gap-2 transition" title="Pesanan telah dibatalkan">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                        <span>Struk Tidak Dapat Disalin (Pesanan Dibatalkan)</span>
                    </button>
                @else
                    <button type="button" onclick="copyStrukPlainText()" class="w-full py-3.5 px-4 bg-emerald-600 hover:bg-emerald-700 active:scale-[0.98] text-white font-extrabold text-sm rounded-xl shadow-md shadow-emerald-600/30 flex items-center justify-center gap-2 cursor-pointer transition">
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
                        Pesanan Dibatalkan
                    </div>
                </div>
                @endif
                <div class="text-[11px] font-black uppercase text-slate-400 tracking-wider mb-2 flex items-center justify-between no-print">
                    <span>Pratinjau Struk Monospace (32 Karakter)</span>
                    @if($isCancelled)
                        <span class="text-rose-600 font-bold">● Status: Dibatalkan</span>
                    @else
                        <span class="text-emerald-600 font-bold">● Siap Cetak Thermer</span>
                    @endif
                </div>
                <pre id="plain-struk-pre" class="font-mono text-[13px] sm:text-[14px] leading-tight text-black whitespace-pre overflow-x-auto {{ $isCancelled ? 'select-none pointer-events-none opacity-60' : 'select-all' }}" style="font-family: 'Courier New', Courier, monospace; letter-spacing: -0.2px;">{{ \App\Services\ReceiptFormatter::formatOrder($order) }}</pre>
            </div>
        </div>

        <!-- SUB-VIEW 2: Mode Gambar Struk (Graphic View) -->
        <div id="struk-graphic-view" style="display: none;">
            @include('customer.orders.partials.thermal-receipt-sheet', [
                'order' => $order,
                'customer' => $customer ?? $order->customer,
                'latestPayment' => $latestPayment ?? $order->payments->first()
            ])
        </div>
    </div>

    <script>
        const isCancelled = {{ $isCancelled ? 'true' : 'false' }};
        let currentModel = '{{ request('format', 'faktur') === 'struk' ? 'struk' : 'faktur' }}';
        let currentStrukSize = '{{ request('size', '58mm') === '80mm' ? '80mm' : '58mm' }}';
        let currentStrukSubMode = 'plain';

        function showCancelledToast() {
            showToast('🚫 Pesanan telah dibatalkan. Struk tidak dapat dicetak, disimpan, atau disalin.');
        }

        if (isCancelled) {
            window.addEventListener('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && (e.key === 'p' || e.key === 'P')) {
                    e.preventDefault();
                    showCancelledToast();
                    return false;
                }
            });
        }

        function switchStrukSubMode(mode) {
            currentStrukSubMode = mode;
            const tabPlain = document.getElementById('subtab-plain');
            const tabGraphic = document.getElementById('subtab-graphic');
            const plainView = document.getElementById('struk-plain-view');
            const graphicView = document.getElementById('struk-graphic-view');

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

        function setStrukSize(size) {
            currentStrukSize = size;
            document.body.setAttribute('data-receipt-width', size);
            const sheet = document.getElementById('thermal-receipt-sheet');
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

        function switchModel(model) {
            currentModel = model;
            document.body.setAttribute('data-print-model', model);

            const tabFaktur = document.getElementById('tab-model-faktur');
            const tabStruk = document.getElementById('tab-model-struk');
            const containerFaktur = document.getElementById('container-faktur');
            const containerStruk = document.getElementById('container-struk');
            const strukSizeBar = document.getElementById('struk-size-bar');
            const copyPlainBtn = document.getElementById('copy-plain-btn');
            const shareBtnText = document.getElementById('share-btn-text');
            const printBtnText = document.getElementById('print-btn-text');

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

                shareBtnText.textContent = 'Bagikan Foto Nota';
                printBtnText.textContent = 'Cetak / PDF';
            }

            // Update URL query string secara halus tanpa reload
            try {
                const url = new URL(window.location);
                url.searchParams.set('format', model);
                window.history.replaceState({}, '', url);
            } catch (e) {}
        }

        function showToast(msg) {
            const toast = document.getElementById('share-toast');
            const toastMsg = document.getElementById('share-toast-msg');
            toastMsg.textContent = msg;
            toast.classList.remove('hidden');
            setTimeout(() => {
                toast.classList.add('hidden');
            }, 3000);
        }

        // Kompatibilitas dengan test lama: shareReceipt() tetap ada
        function shareReceipt(btn) {
            shareActiveReceipt(btn);
        }

        function shareActiveReceipt(btn) {
            if (isCancelled) {
                showCancelledToast();
                return;
            }
            if (currentModel === 'struk') {
                const targetW = currentStrukSize === '58mm' ? 384 : 576;
                window.shareReceiptElementAsImage({
                    elementId: 'thermal-receipt-sheet',
                    targetWidth: targetW,
                    fileName: 'Struk-Kasir-JastipKuy-ORD-{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}.png',
                    title: 'Struk Kasir JastipKuy #{{ $order->id }}',
                    text: 'Berikut foto struk bukti belanja resmi pesanan JastipKuy #{{ $order->id }}',
                    btn: btn,
                    onToast: showToast
                });
            } else {
                window.shareReceiptElementAsImage({
                    elementId: 'invoice-receipt-sheet',
                    targetWidth: 720,
                    fileName: 'Nota-JastipKuy-ORD-{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}.png',
                    title: 'Nota Transaksi JastipKuy #{{ $order->id }}',
                    text: 'Berikut foto bukti nota transaksi resmi pesanan JastipKuy #{{ $order->id }}',
                    btn: btn,
                    onToast: showToast
                });
            }
        }

        function copyStrukPlainText() {
            if (isCancelled) {
                showCancelledToast();
                return;
            }
            const pre = document.getElementById('plain-struk-pre');
            const text = pre ? pre.innerText : `{!! addslashes(\App\Services\ReceiptFormatter::formatOrder($order)) !!}`;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => {
                    showToast('✓ Teks struk 32 kolom disalin! Buka Thermer -> Tab [Plain] -> Paste & Cetak.');
                }).catch(() => {
                    fallbackClipboardCopy(text);
                });
            } else {
                fallbackClipboardCopy(text);
            }
        }

        function fallbackClipboardCopy(text) {
            if (isCancelled) {
                showCancelledToast();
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
                showToast('✓ Teks struk 32 kolom disalin! Buka Thermer -> Tab [Plain] -> Paste & Cetak.');
            } catch (err) {
                prompt('Salin teks struk 32 kolom berikut untuk Thermer:', text);
            }
            document.body.removeChild(textarea);
        }

        function printActiveReceipt() {
            if (isCancelled) {
                showCancelledToast();
                return;
            }
            document.body.setAttribute('data-print-model', currentModel);
            document.body.setAttribute('data-receipt-width', currentStrukSize);
            window.print();
        }

        function fallbackCopy(url) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(() => {
                    showToast('Tautan nota berhasil disalin ke clipboard!');
                }).catch(() => {
                    prompt('Salin tautan nota berikut:', url);
                });
            } else {
                const textarea = document.createElement('textarea');
                textarea.value = url;
                document.body.appendChild(textarea);
                textarea.select();
                document.execCommand('copy');
                document.body.removeChild(textarea);
                showToast('Tautan nota berhasil disalin!');
            }
        }

        // Inisialisasi model awal sesuai query param
        if (currentModel === 'struk') {
            switchModel('struk');
        }
        setStrukSize(currentStrukSize);

        @if(request('print') && !$isCancelled)
        window.addEventListener('load', () => {
            setTimeout(() => printActiveReceipt(), 400);
        });
        @endif
    </script>
</body>
</html>
