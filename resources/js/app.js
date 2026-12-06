import { Html5Qrcode } from 'html5-qrcode';

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const passwordInput = document.getElementById(toggle.getAttribute('aria-controls'));
        const showIcon = toggle.querySelector('[data-password-icon="show"]');
        const hideIcon = toggle.querySelector('[data-password-icon="hide"]');
        const toggleText = toggle.querySelector('[data-password-toggle-text]');

        if (!(passwordInput instanceof HTMLInputElement)) {
            return;
        }

        toggle.addEventListener('click', () => {
            const isVisible = passwordInput.type === 'text';
            passwordInput.type = isVisible ? 'password' : 'text';
            toggle.setAttribute('aria-pressed', String(!isVisible));
            toggle.setAttribute('aria-label', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
            showIcon?.classList.toggle('hidden', !isVisible);
            hideIcon?.classList.toggle('hidden', isVisible);

            if (toggleText) {
                toggleText.textContent = isVisible ? 'Tampilkan password' : 'Sembunyikan password';
            }
        });
    });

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

            if ((response.status === 503 || response.status === 401) && data.redirect) {
                window.location.href = data.redirect;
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

// Interactive 3D Slide Toggle Switch di Admin Dashboard (mendukung klik & drag/geser kiri-kanan)
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('service-switch-form');
    const switchBtn = document.getElementById('service-toggle-switch');
    const knob = document.getElementById('service-switch-knob');
    if (!form || !switchBtn || !knob) {
        return;
    }

    const card = document.getElementById('service-control-card');
    const badge = document.getElementById('service-status-badge');
    const dot = document.getElementById('service-status-dot');
    const statusLabel = document.getElementById('service-status-label');
    const descOn = document.getElementById('service-desc-on');
    const descOff = document.getElementById('service-desc-off');
    const iconOn = document.getElementById('service-icon-on');
    const iconOff = document.getElementById('service-icon-off');
    const labelOff = document.getElementById('service-label-off');
    const labelOn = document.getElementById('service-label-on');
    const hiddenInput = document.getElementById('service-enabled-input');
    const feedback = document.getElementById('service-live-feedback');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const MAX_SLIDE_PX = 40;
    let enabled = form.dataset.enabled === '1';
    let isSaving = false;
    let isDragging = false;
    let didDrag = false;
    let suppressNextClick = false;
    let startX = 0;
    let baseOffset = enabled ? MAX_SLIDE_PX : 0;
    let currentOffset = baseOffset;

    const applyTrackVisual = (visualOn) => {
        switchBtn.classList.toggle('from-emerald-500', visualOn);
        switchBtn.classList.toggle('to-green-500', visualOn);
        switchBtn.classList.toggle('border-emerald-600/30', visualOn);
        switchBtn.classList.toggle('focus:ring-emerald-500', visualOn);

        switchBtn.classList.toggle('from-rose-500', !visualOn);
        switchBtn.classList.toggle('to-pink-500', !visualOn);
        switchBtn.classList.toggle('border-rose-600/30', !visualOn);
        switchBtn.classList.toggle('focus:ring-rose-500', !visualOn);

        iconOn?.classList.toggle('opacity-100', visualOn);
        iconOn?.classList.toggle('opacity-0', !visualOn);
        iconOff?.classList.toggle('opacity-0', visualOn);
        iconOff?.classList.toggle('opacity-100', !visualOn);

        labelOn?.classList.toggle('text-emerald-600', visualOn);
        labelOn?.classList.toggle('text-slate-400', !visualOn);
        labelOff?.classList.toggle('text-slate-400', visualOn);
        labelOff?.classList.toggle('text-rose-600', !visualOn);
    };

    const applyFullState = (state) => {
        enabled = state;
        form.dataset.enabled = state ? '1' : '0';
        if (hiddenInput) {
            hiddenInput.value = state ? '0' : '1';
        }
        switchBtn.setAttribute('aria-checked', state ? 'true' : 'false');
        switchBtn.setAttribute('aria-label', state ? 'Matikan layanan PHQrueue' : 'Aktifkan layanan PHQrueue');

        knob.style.transition = '';
        knob.style.transform = `translateX(${state ? MAX_SLIDE_PX : 0}px)`;
        applyTrackVisual(state);

        if (card) {
            card.classList.toggle('bg-white', state);
            card.classList.toggle('border-emerald-200', state);
            card.classList.toggle('bg-rose-50/70', !state);
            card.classList.toggle('border-rose-300', !state);
        }

        if (badge) {
            badge.classList.toggle('bg-emerald-100', state);
            badge.classList.toggle('text-emerald-800', state);
            badge.classList.toggle('border-emerald-200', state);
            badge.classList.toggle('bg-rose-100', !state);
            badge.classList.toggle('text-rose-800', !state);
            badge.classList.toggle('border-rose-200', !state);
        }

        if (dot) {
            dot.classList.toggle('bg-emerald-500', state);
            dot.classList.toggle('animate-pulse', state);
            dot.classList.toggle('bg-rose-600', !state);
        }

        if (statusLabel) {
            statusLabel.textContent = state ? 'Layanan Aktif (ON)' : 'Layanan Dimatikan (OFF)';
        }

        descOn?.classList.toggle('hidden', !state);
        descOff?.classList.toggle('hidden', state);
    };

    const showFeedback = (message, isError = false) => {
        if (!feedback) return;
        feedback.textContent = message;
        feedback.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'bg-rose-100', 'border-rose-300', 'text-rose-900', 'bg-red-50', 'border-red-300', 'text-red-800');
        if (isError) {
            feedback.classList.add('bg-red-50', 'border-red-300', 'text-red-800');
        } else if (enabled) {
            feedback.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
        } else {
            feedback.classList.add('bg-rose-100', 'border-rose-300', 'text-rose-900');
        }
    };

    const commitToggle = async (nextState) => {
        if (isSaving || nextState === enabled) {
            applyFullState(enabled);
            return;
        }

        const prevState = enabled;
        isSaving = true;
        switchBtn.disabled = true;
        applyFullState(nextState);

        try {
            const response = await fetch(form.action, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ enabled: nextState ? 1 : 0 }),
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.ok) {
                throw new Error(data?.message || 'Gagal memperbarui status layanan.');
            }

            applyFullState(Boolean(data.enabled));
            if (data.message) {
                showFeedback(data.message, false);
            }
        } catch (err) {
            applyFullState(prevState);
            showFeedback(err?.message || 'Gagal terhubung ke server. Silakan coba lagi.', true);
        } finally {
            isSaving = false;
            switchBtn.disabled = false;
        }
    };

    // Drag / geser kiri-kanan dengan mouse maupun sentuhan layar HP
    switchBtn.addEventListener('pointerdown', (event) => {
        if (isSaving || (event.pointerType === 'mouse' && event.button !== 0)) {
            return;
        }
        isDragging = true;
        didDrag = false;
        startX = event.clientX;
        baseOffset = enabled ? MAX_SLIDE_PX : 0;
        currentOffset = baseOffset;
        knob.style.transition = 'none';
        switchBtn.setPointerCapture?.(event.pointerId);
    });

    switchBtn.addEventListener('pointermove', (event) => {
        if (!isDragging) return;
        const dx = event.clientX - startX;
        if (Math.abs(dx) > 4) {
            didDrag = true;
        }
        currentOffset = Math.max(0, Math.min(MAX_SLIDE_PX, baseOffset + dx));
        knob.style.transform = `translateX(${currentOffset}px)`;
        applyTrackVisual(currentOffset >= MAX_SLIDE_PX / 2);
    });

    const finishPointer = (event) => {
        if (!isDragging) return;
        isDragging = false;
        knob.style.transition = '';
        if (switchBtn.hasPointerCapture?.(event.pointerId)) {
            switchBtn.releasePointerCapture(event.pointerId);
        }

        suppressNextClick = true;
        setTimeout(() => {
            suppressNextClick = false;
        }, 50);

        const targetState = didDrag ? currentOffset >= MAX_SLIDE_PX / 2 : !enabled;
        commitToggle(targetState);
    };

    switchBtn.addEventListener('pointerup', finishPointer);
    switchBtn.addEventListener('pointercancel', () => {
        if (!isDragging) return;
        isDragging = false;
        applyFullState(enabled);
    });

    // Klik label OFF / ON langsung memindahkan switch ke kiri / kanan
    labelOff?.addEventListener('click', () => {
        if (!isSaving && enabled) {
            commitToggle(false);
        }
    });
    labelOff?.classList.add('cursor-pointer');

    labelOn?.addEventListener('click', () => {
        if (!isSaving && !enabled) {
            commitToggle(true);
        }
    });
    labelOn?.classList.add('cursor-pointer');

    // Keyboard submit (Enter/Space) tetap berjalan mulus tanpa reload penuh
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (suppressNextClick || isSaving) {
            return;
        }
        commitToggle(!enabled);
    });
});
