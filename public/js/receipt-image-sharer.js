/**
 * JastipKuy Receipt Image Sharer
 * Mengonversi nota/faktur transaksi menjadi foto (PNG) beresolusi tinggi (2x Retina)
 * dan membagikannya langsung sebagai file FOTO ke WhatsApp / media sosial via Web Share API
 * atau mengunduhnya otomatis sebagai fallback.
 */

window.ensureHtml2Canvas = function () {
    if (window.html2canvas) {
        return Promise.resolve(window.html2canvas);
    }
    return new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js';
        s.async = true;
        s.onload = () => {
            if (window.html2canvas) resolve(window.html2canvas);
            else reject(new Error('html2canvas failed to initialize'));
        };
        s.onerror = () => {
            const fallback = document.createElement('script');
            fallback.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js';
            fallback.async = true;
            fallback.onload = () => {
                if (window.html2canvas) resolve(window.html2canvas);
                else reject(new Error('Fallback html2canvas failed'));
            };
            fallback.onerror = () => reject(new Error('Gagal memuat library pembuat foto nota'));
            document.head.appendChild(fallback);
        };
        document.head.appendChild(s);
    });
};

window.shareReceiptElementAsImage = async function (options) {
    const {
        elementId = 'invoice-receipt-sheet',
        fileName = 'Nota-JastipKuy.png',
        title = 'Nota Transaksi JastipKuy',
        text = 'Berikut foto bukti nota transaksi resmi JastipKuy',
        btn = null,
        onToast = null
    } = (options || {});

    const originalBtnHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `
            <svg class="animate-spin w-4 h-4 text-current inline-block mr-1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
            </svg>
            <span>Menyiapkan Foto...</span>
        `;
    }

    const showToastMsg = (msg) => {
        if (typeof onToast === 'function') {
            onToast(msg);
        } else if (typeof window.showToast === 'function') {
            window.showToast(msg);
        } else {
            let toastEl = document.getElementById('receipt-image-toast');
            if (!toastEl) {
                toastEl = document.createElement('div');
                toastEl.id = 'receipt-image-toast';
                toastEl.className = 'fixed top-5 left-1/2 -translate-x-1/2 z-[9999] bg-slate-900/95 backdrop-blur text-white text-xs font-bold px-4 py-2.5 rounded-full shadow-2xl flex items-center gap-2 border border-slate-700 transition duration-300 pointer-events-none';
                document.body.appendChild(toastEl);
            }
            toastEl.innerHTML = `<svg class="w-4 h-4 text-emerald-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg> <span>${msg}</span>`;
            toastEl.classList.remove('hidden');
            clearTimeout(window._receiptToastTimer);
            window._receiptToastTimer = setTimeout(() => {
                toastEl.classList.add('hidden');
            }, 3500);
        }
    };

    try {
        await window.ensureHtml2Canvas();

        if (document.fonts && document.fonts.ready) {
            await document.fonts.ready;
        }

        const sourceEl = document.getElementById(elementId);
        if (!sourceEl) {
            throw new Error('Elemen nota tidak ditemukan');
        }

        // Kloning elemen nota secara off-screen dengan lebar standar
        // (720px untuk faktur A4, atau 400px untuk model struk thermal)
        // agar foto nota/struk tampil proporsional, rapi, dan tajam (seperti bukti transfer bank / struk kasir)
        // terlepas dari apakah customer membuka dari HP layar kecil atau laptop.
        // Lebar target rendering:
        // Untuk model struk thermal kasir gunakan 576px (standar lebar printer POS) agar Thermer
        // otomatis mencetak edge-to-edge memenuhi seluruh lebar kertas 58mm maupun 80mm tanpa margin samping kosong.
        const isStruk = (elementId === 'thermal-receipt-sheet' || elementId === 'topup-thermal-receipt-sheet');
        const defaultWidth = isStruk ? 384 : 720;
        const targetWidth = (options && options.targetWidth)
            ? options.targetWidth
            : defaultWidth;

        const clone = sourceEl.cloneNode(true);
        clone.id = 'receipt-render-clone';
        clone.style.width = targetWidth + 'px';
        clone.style.maxWidth = targetWidth + 'px';
        clone.style.minWidth = targetWidth + 'px';
        clone.style.position = 'fixed';
        clone.style.top = '-99999px';
        clone.style.left = '0';
        clone.style.zIndex = '-99999';
        clone.style.margin = '0';
        clone.style.boxSizing = 'border-box';
        clone.style.boxShadow = 'none';
        clone.style.transform = 'none';
        clone.style.backgroundColor = '#ffffff';
        clone.style.border = 'none';
        clone.style.outline = 'none';

        // Buka batasan overflow agar seluruh tabel rincian terlihat penuh
        clone.querySelectorAll('.overflow-x-auto, .overflow-y-auto').forEach(el => {
            el.style.overflow = 'visible';
            el.style.maxHeight = 'none';
        });

        // Hilangkan efek blur dekoratif agar tidak muncul artefak pada canvas
        clone.querySelectorAll('.blur-3xl, .blur-2xl').forEach(el => {
            el.style.display = 'none';
        });

        document.body.appendChild(clone);

        // Beri waktu browser untuk merender layout clone
        await new Promise(r => setTimeout(r, 80));

        // Untuk struk thermal, gunakan scale: 1 agar resolusi 1:1 sesuai dot head printer (384 dots untuk 58mm / 576 dots untuk 80mm)
        // tanpa artefak blur / downsampling dari aplikasi printer thermal iOS seperti Thermer.
        const renderScale = (options && options.scale)
            ? options.scale
            : (isStruk ? 1 : 2);

        const canvas = await window.html2canvas(clone, {
            scale: renderScale,
            useCORS: true,
            logging: false,
            backgroundColor: '#ffffff',
            windowWidth: targetWidth,
            scrollX: 0,
            scrollY: 0
        });

        document.body.removeChild(clone);

        // Ambang batas monokrom murni (1-bit Thresholding):
        // Mengubah semua piksel antialiased abu-abu menjadi HITAM PEKAT MURNI (#000000).
        // Ini memastikan teks tidak berbintik pudar saat dicetak dari Thermer / RawBT / Bluetooth POS.
        if (isStruk) {
            try {
                const ctx = canvas.getContext('2d');
                if (ctx) {
                    const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const d = imgData.data;
                    for (let i = 0; i < d.length; i += 4) {
                        const lum = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
                        const val = lum < 160 ? 0 : 255;
                        d[i] = val;
                        d[i + 1] = val;
                        d[i + 2] = val;
                        d[i + 3] = 255;
                    }
                    ctx.putImageData(imgData, 0, 0);
                }
            } catch (err) {
                console.warn('Thermal thresholding fallback:', err);
            }
        }

        const blob = await new Promise((resolve, reject) => {
            canvas.toBlob((b) => {
                if (b) resolve(b);
                else reject(new Error('Gagal mengonversi nota ke format foto'));
            }, 'image/png', 0.95);
        });

        const file = new File([blob], fileName, { type: 'image/png' });

        // Cek dukungan Web Share API untuk sharing file FOTO
        let canShareFile = false;
        try {
            if (typeof navigator.canShare === 'function') {
                canShareFile = navigator.canShare({ files: [file] });
            }
        } catch (e) {
            canShareFile = false;
        }

        if (canShareFile && navigator.share) {
            try {
                await navigator.share({
                    files: [file],
                    title: title,
                    text: text
                });
                return;
            } catch (shareErr) {
                if (shareErr.name === 'AbortError') {
                    // Pengguna menutup dialog share secara sengaja
                    return;
                }
                console.warn('Native file share failed, falling back to download:', shareErr);
            }
        }

        // Fallback: Unduh file foto PNG & salin ke clipboard untuk paste langsung (WhatsApp Web / Telegram)
        const downloadUrl = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = downloadUrl;
        a.download = fileName;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(() => URL.revokeObjectURL(downloadUrl), 1000);

        try {
            if (navigator.clipboard && window.ClipboardItem) {
                await navigator.clipboard.write([
                    new ClipboardItem({ 'image/png': blob })
                ]);
                showToastMsg('✓ Foto nota berhasil dibuat & disalin! Siap di-paste ke WhatsApp.');
            } else {
                showToastMsg('✓ Foto nota berhasil diunduh! Siap dikirim ke WhatsApp / aplikasi lain.');
            }
        } catch (clipErr) {
            showToastMsg('✓ Foto nota berhasil diunduh! Siap dikirim ke WhatsApp.');
        }

    } catch (err) {
        console.error('Share receipt as image error:', err);
        showToastMsg('Gagal membuat foto nota: ' + (err.message || 'Terjadi kendala'));
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalBtnHtml;
        }
    }
};

