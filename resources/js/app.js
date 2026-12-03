import { Html5Qrcode } from 'html5-qrcode';

document.addEventListener('DOMContentLoaded', () => {
    const scannerRoot = document.getElementById('qr-scanner-root');
    if (!scannerRoot) {
        return;
    }

    const startBtn = document.getElementById('btn-start-scan');
    const stopBtn = document.getElementById('btn-stop-scan');
    const readerWrap = document.getElementById('qr-reader-wrap');
    const statusBox = document.getElementById('qr-scan-status');
    const errorBox = document.getElementById('qr-scan-error');
    const errorText = document.getElementById('qr-scan-error-text');
    const fileInput = document.getElementById('qr-file-input');
    const secureWarning = document.getElementById('qr-https-warning');
    const scanUrl = scannerRoot.dataset.scanUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let html5QrCode = null;
    let isScanning = false;
    let isSubmitting = false;

    const isCameraApiAvailable = () =>
        Boolean(window.isSecureContext && navigator.mediaDevices && navigator.mediaDevices.getUserMedia);

    // Tampilkan petunjuk otomatis jika halaman dibuka via HTTP non-localhost (misal IP LAN di HP)
    if (!window.isSecureContext && secureWarning) {
        secureWarning.classList.remove('hidden');
    }

    const showError = (msg) => {
        if (!errorBox || !errorText) return;
        errorText.textContent = msg;
        errorBox.classList.remove('hidden');
    };

    const hideError = () => {
        if (!errorBox) return;
        errorBox.classList.add('hidden');
    };

    const setStatus = (msg) => {
        if (!statusBox) return;
        if (!msg) {
            statusBox.classList.add('hidden');
            statusBox.textContent = '';
            return;
        }
        statusBox.textContent = msg;
        statusBox.classList.remove('hidden');
    };

    const stopScanner = async () => {
        if (html5QrCode) {
            if (isScanning) {
                try {
                    await html5QrCode.stop();
                } catch {
                    // ignore stop errors
                }
            }
            try {
                html5QrCode.clear();
            } catch {
                // ignore clear errors
            }
            html5QrCode = null;
        }
        isScanning = false;
        readerWrap?.classList.add('hidden');
        stopBtn?.classList.add('hidden');
        startBtn?.classList.remove('hidden');
    };

    const formatCameraError = (err) => {
        const raw = typeof err === 'string'
            ? err
            : `${err?.name || ''} ${err?.message || ''}`.trim();

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            return 'Browser memblokir kamera live karena halaman dibuka lewat HTTP (bukan HTTPS/localhost). Gunakan HTTPS untuk kamera live, atau klik tombol "Foto QR (Kamera HP / Galeri)" di bawah yang tetap berjalan tanpa HTTPS.';
        }
        if (/NotAllowedError|PermissionDeniedError|Permission dismissed/i.test(raw)) {
            return 'Izin kamera ditolak oleh browser/perangkat. Klik ikon gembok/kamera di address bar browser untuk mengizinkan (Allow) akses kamera, lalu coba lagi.';
        }
        if (/NotFoundError|DevicesNotFoundError|Kamera tidak ditemukan/i.test(raw)) {
            return 'Kamera tidak ditemukan pada perangkat ini. Anda dapat menggunakan "Foto QR / Pilih Gambar" atau input manual kode kelas di bawah.';
        }
        if (/NotReadableError|TrackStartError/i.test(raw)) {
            return 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi lain yang memakai kamera lalu coba lagi.';
        }

        return `Tidak dapat membuka kamera live (${raw || 'kesalahan tidak diketahui'}). Gunakan tombol "Foto QR (Kamera HP / Galeri)" atau input manual di bawah.`;
    };

    const submitScannedCode = async (decodedText) => {
        if (isSubmitting) return;
        isSubmitting = true;
        hideError();
        setStatus('Memvalidasi QR Code kelas...');

        await stopScanner();

        try {
            const response = await fetch(scanUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ class_code: decodedText.trim() }),
            });

            const data = await response.json().catch(() => ({}));

            if (response.ok && data.ok) {
                setStatus('Berhasil! Membuka Queue Card Anda...');
                window.location.href = data.redirect || window.location.href;
                return;
            }

            const message =
                data?.errors?.class_code?.[0] ||
                data?.message ||
                'Salah kelas — silakan scan QR code kelas yang sesuai';

            setStatus('');
            showError(message);
        } catch {
            setStatus('');
            showError('Gagal terhubung ke server. Silakan coba lagi atau gunakan input manual.');
        } finally {
            isSubmitting = false;
        }
    };

    startBtn?.addEventListener('click', async () => {
        hideError();

        if (!isCameraApiAvailable()) {
            showError(formatCameraError(new Error('InsecureContext')));
            return;
        }

        setStatus('Meminta izin akses kamera...');
        readerWrap?.classList.remove('hidden');
        startBtn?.classList.add('hidden');
        stopBtn?.classList.remove('hidden');

        try {
            // 1. Pancing dialog izin kamera browser secara eksplisit (kompatibel Android, iOS Safari, & Laptop)
            const probeStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            probeStream.getTracks().forEach((track) => track.stop());

            // 2. Deteksi kamera tersedia (pilih kamera belakang di HP, atau webcam utama di laptop)
            let cameraSource = { facingMode: 'environment' };
            try {
                const cameras = await Html5Qrcode.getCameras();
                if (cameras && cameras.length > 0) {
                    const backCam = cameras.find((cam) =>
                        /back|rear|belakang|environment/i.test(cam.label || '')
                    );
                    cameraSource = backCam ? backCam.id : cameras[0].id;
                }
            } catch {
                // fallback ke facingMode ideal
                cameraSource = { facingMode: { ideal: 'environment' } };
            }

            // 3. Jalankan scanner dengan instance baru yang bersih
            html5QrCode = new Html5Qrcode('qr-reader');
            const config = {
                fps: 10,
                qrbox: { width: 240, height: 240 },
            };

            await html5QrCode.start(
                cameraSource,
                config,
                (decodedText) => submitScannedCode(decodedText),
                () => {}
            );

            isScanning = true;
            setStatus('Arahkan kamera ke QR Code kelas yang tertempel di ruang kelas.');
        } catch (err) {
            await stopScanner();
            setStatus('');
            showError(formatCameraError(err));
        }
    });

    stopBtn?.addEventListener('click', async () => {
        await stopScanner();
        setStatus('');
    });

    // Fallback: Scan QR dari Foto Kamera HP / File Gambar (berjalan di HTTP maupun HTTPS!)
    fileInput?.addEventListener('change', async (event) => {
        const file = event.target.files?.[0];
        if (!file) return;

        hideError();
        await stopScanner();
        setStatus('Membaca QR Code dari foto...');

        const fileScanner = new Html5Qrcode('qr-file-decoder');
        try {
            const decodedText = await fileScanner.scanFile(file, false);
            try {
                fileScanner.clear();
            } catch {
                // ignore
            }
            await submitScannedCode(decodedText);
        } catch {
            try {
                fileScanner.clear();
            } catch {
                // ignore
            }
            setStatus('');
            showError('QR Code tidak terbaca pada foto. Pastikan foto QR Code jelas, terang, dan tidak terpotong.');
        } finally {
            fileInput.value = '';
        }
    });
});
