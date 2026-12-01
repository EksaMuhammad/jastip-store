<!-- Model 2: Struk Kasir / Bukti Top-Up Thermal (Authentic POS Monospace 384px & Font-Weight 700) -->
<div id="topup-thermal-receipt-sheet" 
     class="w-full max-w-[384px] mx-auto bg-white px-1 pt-2 pb-6 shadow-none border-0 print-shadow-none text-black select-text relative"
     style="font-family: 'Courier New', Courier, monospace; font-variant-numeric: tabular-nums; color: #000000; background-color: #ffffff; font-weight: 700; line-height: 1.25; -webkit-font-smoothing: antialiased; text-rendering: optimizeLegibility;">

    <!-- Feed Header / Top Blank Margin -->
    <div class="h-2"></div>

    <!-- Header Struk Kasir (Logo Monokrom 1-Bit & Identitas Bisnis) -->
    <div class="border-b-[3px] border-dashed border-black pb-2.5 mb-2.5 text-center">
        <!-- Logo Badge Monokrom Besar Khas Kasir -->
        <div class="inline-block px-8 py-2 bg-black text-white font-bold text-[32px] tracking-widest uppercase mb-1">
            JASTIPKUY
        </div>
        <div class="text-[28px] font-bold uppercase tracking-wider text-black mt-1">
            STRUK BUKTI TOP-UP KASIR RESMI
        </div>
        <div class="text-[24px] font-bold text-black tracking-tight mt-0.5">
            PT JASTIPKUY SOLUSI INDONESIA
        </div>
        <div class="text-[20px] font-bold text-black mt-1 leading-snug">
            Grand Slipi Tower Lt. 9, Palmerah, Jakbar<br>
            NPWP: 31.892.415.2-045.000 | Divisi Escrow
        </div>
    </div>

    <!-- Metadata Transaksi Top-Up (Rapi & Jelas) -->
    <div class="space-y-2 pb-2.5 mb-2.5 border-b-[3px] border-dashed border-black text-[22px]">
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">NO. STRUK:</span>
            <span class="font-bold text-black text-[24px]">TOPUP-{{ str_pad($topup->id, 5, '0', STR_PAD_LEFT) }}</span>
        </div>
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">WAKTU:</span>
            <span class="font-bold text-black text-[22px]">{{ $topup->created_at->format('d/m/Y H:i') }} WIB</span>
        </div>
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">PELANGGAN:</span>
            <span class="font-bold text-black text-[24px]">{{ Str::limit($customer->name ?? 'Customer', 17) }}</span>
        </div>
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">ID AKUN:</span>
            <span class="font-bold text-black text-[22px]">#CUST-{{ str_pad($customer->id, 4, '0', STR_PAD_LEFT) }}</span>
        </div>
        @if(!empty($customer->phone_number))
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">NO. TELEPON:</span>
            <span class="font-bold text-black text-[22px]">{{ $customer->phone_number }}</span>
        </div>
        @endif
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">METODE / VIA:</span>
            <span class="font-bold text-black text-[22px] uppercase">{{ Str::limit($topup->channel ?: ($topup->method ?: 'TRANSFER / VA'), 17) }}</span>
        </div>
        @if(!empty($topup->va_number))
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">NO. REK / VA:</span>
            <span class="font-bold text-black text-[22px]">{{ $topup->va_number }}</span>
        </div>
        @endif
        @if(!empty($topup->gateway_reference))
        <div class="flex justify-between items-baseline">
            <span class="font-bold text-black">REF. GATEWAY:</span>
            <span class="font-bold text-black text-[22px]">{{ Str::limit($topup->gateway_reference, 17) }}</span>
        </div>
        @endif
        <div class="flex justify-between items-baseline pt-1 border-t-2 border-dotted border-black">
            <span class="font-bold text-black">VERIFIKASI:</span>
            <span class="font-bold text-black text-[22px]">{{ $topup->verified_at ? $topup->verified_at->format('d/m/Y H:i') : 'OTOMATIS SISTEM' }}</span>
        </div>
    </div>

    <!-- Header Tabel Transaksi -->
    <div class="flex justify-between text-[24px] font-bold text-black uppercase border-b-[3px] border-black pb-1 mb-2">
        <span>KETERANGAN TRANSAKSI</span>
        <span class="text-right">JUMLAH</span>
    </div>

    <!-- Rincian Dana Top-Up -->
    <div class="space-y-2.5 pb-2.5 mb-2.5 border-b-[3px] border-dashed border-black">
        <div class="pb-2 border-b-2 border-dotted border-black/60">
            <div class="font-bold text-black uppercase text-[24px] leading-tight">
                PENGISIAN SALDO E-WALLET
            </div>
            <div class="text-[20px] font-bold text-black mt-0.5">
                Top-up dana transaksi belanja
            </div>
            <div class="flex justify-between items-center text-[22px] text-black mt-1">
                <span class="font-bold">1 x Kredit Saldo</span>
                <span class="font-bold text-[24px] text-black">Rp{{ number_format($topup->amount, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="flex justify-between text-[22px] text-black">
            <span class="font-bold">BIAYA ADMIN & LAYANAN:</span>
            <span class="font-bold text-black text-[22px]">Rp 0 (GRATIS)</span>
        </div>
    </div>

    <!-- Ringkasan Finansial Grand Total -->
    <div class="space-y-2 pb-2 mb-2 border-b-[3px] border-dashed border-black text-[22px]">
        <div class="flex justify-between items-center text-black border-t-[4px] border-black pt-2">
            <span class="text-[26px] font-bold uppercase">TOTAL MASUK:</span>
            <span class="text-[38px] font-bold tracking-tight">Rp{{ number_format($topup->amount, 0, ',', '.') }}</span>
        </div>
        <div class="flex justify-between text-[22px] text-black pt-1">
            <span class="font-bold">STATUS SALDO:</span>
            <span class="font-bold">AKTIF & SIAP PAKAI</span>
        </div>
    </div>

    <!-- Kotak Status Lunas / Settled -->
    <div class="my-2 p-2.5 bg-black text-white text-center font-bold text-[22px] uppercase tracking-wider">
        *** TOP-UP BERHASIL / DITERIMA ***<br>
        <span class="text-[18px] font-bold tracking-normal">DANA RESMI TERCATAT DI SISTEM ESCROW</span>
    </div>

    <!-- Barcode Otentikasi Struk -->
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
            *TOPUP{{ str_pad($topup->id, 5, '0', STR_PAD_LEFT) }}-{{ $topup->created_at->format('Ymd') }}*
        </div>
    </div>

    <!-- Footer Penutup Struk Kasir (Ringkas & Bersih) -->
    <div class="border-t-[3px] border-dashed border-black pt-2 text-center text-[20px] text-black leading-snug space-y-1">
        <div class="font-bold text-[24px] uppercase tracking-wider">
            *** BUKTI TOP-UP KASIR SAH ***
        </div>
        <div class="text-[19px] font-bold text-black pt-0.5">
            Diterbitkan: {{ now()->format('d/m/Y H:i') }} WIB | CS: 0812-1999-9820
        </div>
        <p class="font-bold text-black text-[24px] pt-0.5">
            === TERIMA KASIH ATAS TRANSAKSI ANDA ===
        </p>
    </div>

    <!-- Feed Footer / Bottom Blank Margin (24px) -->
    <div class="h-6"></div>

</div>
