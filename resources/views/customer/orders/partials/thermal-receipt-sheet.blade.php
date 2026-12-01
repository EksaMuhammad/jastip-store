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
@endphp

<!-- Model 2: Struk Kasir / Belanja Thermal (Authentic POS Monospace 384px & Font-Weight 700) -->
<div id="thermal-receipt-sheet" 
     class="w-full max-w-[384px] mx-auto bg-white px-1 pt-2 pb-6 shadow-none border-0 print-shadow-none text-black select-text relative"
     style="font-family: 'Courier New', Courier, monospace; font-variant-numeric: tabular-nums; color: #000000; background-color: #ffffff; font-weight: 700; line-height: 1.25; -webkit-font-smoothing: antialiased; text-rendering: optimizeLegibility;">

    <!-- Feed Header / Top Blank Margin -->
    <div class="h-2"></div>

    <!-- Header Struk Kasir (Logo Monokrom 1-Bit & Identitas Toko/Perusahaan) -->
    <div class="border-b-[3px] border-dashed border-black pb-2.5 mb-2.5 text-center">
        <!-- Logo Badge Monokrom Besar Khas Kasir -->
        <div class="inline-block px-8 py-2 bg-black text-white font-bold text-[32px] tracking-widest uppercase mb-1">
            JASTIPKUY
        </div>
        <div class="text-[28px] font-bold uppercase tracking-wider text-black mt-1">
            STRUK BELANJA KASIR RESMI
        </div>
        <div class="text-[24px] font-bold text-black tracking-tight mt-0.5">
            PT JASTIPKUY SOLUSI INDONESIA
        </div>
        <div class="text-[20px] font-bold text-black mt-1 leading-snug">
            Grand Slipi Tower Lt. 9, Palmerah, Jakbar<br>
            NPWP: 31.892.415.2-045.000 | jastipkuy.com
        </div>
    </div>

    <!-- Metadata Transaksi (Monospace Rapi 22-24px) -->
    <div class="space-y-2 pb-2.5 mb-2.5 border-b-[3px] border-dashed border-black text-[22px]">
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">NO. STRUK:</span>
            <span class="font-bold text-black text-[24px]">ORD-{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}</span>
        </div>
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">WAKTU:</span>
            <span class="font-bold text-black text-[22px]">{{ $order->created_at->format('d/m/Y H:i') }} WIB</span>
        </div>
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">KURIR:</span>
            <span class="font-bold text-black text-[24px]">{{ Str::limit($resolvedJastiperName, 17) }}</span>
        </div>
        @if(!empty($resolvedJastiperPlate))
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">PLAT NOMOR:</span>
            <span class="font-bold text-black text-[22px]">{{ $resolvedJastiperPlate }}</span>
        </div>
        @endif
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">PELANGGAN:</span>
            <span class="font-bold text-black text-[24px]">{{ Str::limit($order->customer->name ?? 'Customer', 17) }}</span>
        </div>
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">PENERIMA:</span>
            <span class="font-bold text-black text-[24px]">{{ Str::limit($order->recipient_name ?: ($order->customer->name ?? '-'), 17) }}</span>
        </div>
        <div class="pt-1 text-[20px] text-black leading-snug border-t-2 border-dotted border-black">
            <span class="font-bold">ALAMAT TUJUAN:</span><br>
            <span class="font-bold text-black">{{ Str::limit($order->destination_address ?? '-', 75) }}</span>
        </div>
    </div>

    <!-- Header Tabel Item Struk -->
    <div class="flex justify-between text-[24px] font-bold text-black uppercase border-b-[3px] border-black pb-1 mb-2">
        <span>ITEM / JUMLAH</span>
        <span class="text-right">TOTAL</span>
    </div>

    <!-- Daftar Belanjaan (Monospace 22-24px) -->
    <div class="space-y-2.5 pb-2.5 mb-2.5 border-b-[3px] border-dashed border-black">
        @forelse($items as $it)
            @php
                $unitPrice = $it->actual_price ?: $it->estimated_price ?: 0;
                $rowTotal = $unitPrice * ($it->quantity ?: 1);
            @endphp
            <div class="border-b-2 border-dotted border-black/60 pb-2">
                <div class="font-bold text-black break-words uppercase text-[24px] leading-tight">
                    {{ $it->clean_name }}
                </div>
                <div class="flex justify-between items-center text-[22px] text-black mt-1">
                    <span class="font-bold">{{ $it->quantity ?: 1 }} x Rp{{ number_format($unitPrice, 0, ',', '.') }}</span>
                    <span class="font-bold text-[24px] text-black">Rp{{ number_format($rowTotal, 0, ',', '.') }}</span>
                </div>
                @if($it->merchant_name || ($order->merchant && $order->merchant->name))
                    <div class="text-[20px] font-bold text-black mt-0.5">
                        [Toko: {{ $it->merchant_name ?: $order->merchant->name }}]
                    </div>
                @endif
                @if($it->notes)
                    <div class="text-[20px] font-bold text-black italic mt-0.5">
                        * Catatan: {{ $it->notes }}
                    </div>
                @endif
            </div>
        @empty
            <div class="pb-2 border-b-2 border-dotted border-black/60">
                <div class="font-bold text-black break-words uppercase text-[24px] leading-tight">
                    {{ $order->description }}
                </div>
                <div class="flex justify-between items-center text-[22px] text-black mt-1">
                    <span class="font-bold">1 x Rp{{ number_format($order->downpayment_amount ?? 0, 0, ',', '.') }}</span>
                    <span class="font-bold text-[24px]">Rp{{ number_format($order->downpayment_amount ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>
        @endforelse

        <!-- Addons Titip Tambahan -->
        @if($order->addons && $order->addons->isNotEmpty())
            @foreach($order->addons as $addon)
                @if($addon->status === 'paid' || $addon->status === 'disetujui')
                <div class="pt-1 border-t-2 border-dotted border-black">
                    <div class="font-bold text-black uppercase text-[22px]">
                        [+] TAMBAHAN: {{ $addon->description }}
                    </div>
                    <div class="flex justify-between items-center text-[22px] text-black mt-0.5">
                        <span class="font-bold">1 x Rp{{ number_format($addon->price, 0, ',', '.') }}</span>
                        <span class="font-bold text-[24px]">Rp{{ number_format($addon->price, 0, ',', '.') }}</span>
                    </div>
                </div>
                @endif
            @endforeach
        @endif
    </div>

    <!-- Perhitungan Biaya & Rincian Struk -->
    <div class="space-y-2 pb-2 mb-2 border-b-[3px] border-dashed border-black text-[22px]">
        <div class="flex justify-between text-black">
            <span class="font-bold">SUBTOTAL BARANG</span>
            <span class="font-bold text-black text-[24px]">Rp{{ number_format($subtotalItems, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between text-black">
            <span class="font-bold">ONGKIR JASTIP (KURIR)</span>
            <span class="font-bold text-black text-[24px]">Rp{{ number_format($deliveryFee, 0, ',', '.') }}</span>
        </div>
        @if($multiStopFee > 0)
        <div class="flex justify-between text-black">
            <span class="font-bold">BIAYA MULTI-TOKO ({{ count($order->multi_stops) }} TOKO)</span>
            <span class="font-bold text-black text-[24px]">Rp{{ number_format($multiStopFee, 0, ',', '.') }}</span>
        </div>
        @endif
        <div class="flex justify-between text-black">
            <span class="font-bold">BIAYA LAYANAN APLIKASI</span>
            <span class="font-bold text-black text-[24px]">Rp{{ number_format($serviceFee, 0, ',', '.') }}</span>
        </div>
        @if($insuranceFee > 0)
        <div class="flex justify-between text-black">
            <span class="font-bold">PROTEKSI ASURANSI JASTIP</span>
            <span class="font-bold text-black text-[24px]">Rp{{ number_format($insuranceFee, 0, ',', '.') }}</span>
        </div>
        @endif
        
        <!-- Total Akhir Struk (Besar & Menonjol: 38px) -->
        <div class="pt-2 mt-1 border-t-[4px] border-black flex justify-between items-center text-black">
            <span class="text-[26px] font-bold uppercase">TOTAL BAYAR:</span>
            <span class="text-[38px] font-bold tracking-tight">Rp{{ number_format($grandTotal, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between text-[22px] text-black pt-1">
            <span class="font-bold">METODE BAYAR:</span>
            <span class="font-bold text-black">{{ $paymentMethod }}</span>
        </div>
        <div class="flex justify-between items-center text-[22px] text-black pt-0.5">
            <span class="font-bold">STATUS BAYAR:</span>
            @if($isPaid)
                <span class="font-bold bg-black text-white px-3 py-1 tracking-wider uppercase text-[22px]">
                    *** LUNAS / SETTLED ***
                </span>
            @else
                <span class="font-bold border-2 border-black px-2.5 py-0.5 uppercase text-[22px]">
                    {{ strtoupper($order->status) }}
                </span>
            @endif
        </div>
    </div>

    <!-- Barcode Otentikasi Struk (Rapat Di Bawah Status Bayar) -->
    <div class="my-1 py-1 text-center">
        <div class="inline-flex items-center justify-center gap-[2.5px] h-10 mx-auto bg-white px-0.5">
            <div class="w-[5px] h-10 bg-black"></div>
            <div class="w-[2px] h-10 bg-black"></div>
            <div class="w-[6px] h-10 bg-black"></div>
            <div class="w-[3px] h-10 bg-black"></div>
            <div class="w-[2px] h-10 bg-black"></div>
            <div class="w-[5px] h-10 bg-black"></div>
            <div class="w-[7px] h-10 bg-black"></div>
            <div class="w-[3px] h-10 bg-black"></div>
            <div class="w-[2px] h-10 bg-black"></div>
            <div class="w-[6px] h-10 bg-black"></div>
            <div class="w-[4px] h-10 bg-black"></div>
            <div class="w-[8px] h-10 bg-black"></div>
            <div class="w-[3px] h-10 bg-black"></div>
            <div class="w-[5px] h-10 bg-black"></div>
            <div class="w-[6px] h-10 bg-black"></div>
            <div class="w-[3px] h-10 bg-black"></div>
            <div class="w-[2px] h-10 bg-black"></div>
            <div class="w-[7px] h-10 bg-black"></div>
            <div class="w-[4px] h-10 bg-black"></div>
            <div class="w-[5px] h-10 bg-black"></div>
            <div class="w-[3px] h-10 bg-black"></div>
            <div class="w-[6px] h-10 bg-black"></div>
            <div class="w-[8px] h-10 bg-black"></div>
            <div class="w-[4px] h-10 bg-black"></div>
            <div class="w-[3px] h-10 bg-black"></div>
            <div class="w-[5px] h-10 bg-black"></div>
            <div class="w-[7px] h-10 bg-black"></div>
            <div class="w-[4px] h-10 bg-black"></div>
            <div class="w-[6px] h-10 bg-black"></div>
            <div class="w-[3px] h-10 bg-black"></div>
        </div>
        <div class="text-[22px] tracking-widest font-bold text-black mt-1">
            *ORD{{ str_pad($order->id, 6, '0', STR_PAD_LEFT) }}-{{ $order->created_at->format('Ymd') }}*
        </div>
    </div>

    <!-- Footer Penutup Struk Kasir (Ringkas & Bersih) -->
    <div class="border-t-[3px] border-dashed border-black pt-2 text-center space-y-1 text-black">
        <p class="font-bold text-black text-[24px] uppercase tracking-wider">
            *** BUKTI TRANSAKSI KASIR SAH ***
        </p>
        <p class="text-[19px] font-bold text-black leading-snug">
            Diterbitkan elektronik oleh Platform JastipKuy<br>
            Bantuan CS: 0812-1999-9820 | support@jastipkuy.com
        </p>
        <p class="font-bold text-black text-[24px] pt-0.5">
            === TERIMA KASIH ATAS KUNJUNGAN ANDA ===
        </p>
    </div>

    <!-- Feed Footer / Bottom Blank Margin (24px) -->
    <div class="h-6"></div>

</div>
