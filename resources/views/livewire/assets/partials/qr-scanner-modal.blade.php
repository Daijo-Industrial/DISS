<!-- Global ITAM QR Scanner Modal -->
<div id="itam-qr-modal" class="fixed inset-0 z-[70] hidden" role="dialog" aria-modal="true" aria-labelledby="itam-qr-modal-title">
    <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-[1px]" onclick="window.closeItamQrScanner()"></div>
    <div class="relative z-10 flex min-h-full items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-2xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                <div class="flex items-center gap-2">
                    <i class="bi bi-qr-code-scan text-indigo-600"></i>
                    <h3 id="itam-qr-modal-title" class="text-sm font-semibold text-slate-900">Scan Asset QR Sticker</h3>
                </div>
                <button type="button" onclick="window.closeItamQrScanner()" class="text-slate-400 hover:text-slate-700 p-1 rounded cursor-pointer" aria-label="Close">
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>

            <div class="p-5 space-y-4">
                <div id="itam-qr-reader" class="w-full rounded-lg overflow-hidden bg-slate-100 border border-slate-200 min-h-[220px] flex items-center justify-center text-xs text-slate-500">
                    Camera preview will start automatically when opened.
                </div>

                <p id="itam-qr-status" class="text-xs text-slate-500 text-center hidden"></p>

                <div class="border-t border-slate-200 pt-4">
                    <label for="itam-qr-manual-tag" class="block text-xs font-medium text-slate-600 mb-1.5">Or enter / scan Asset Tag manually</label>
                    <form id="itam-qr-manual-form" class="flex gap-2">
                        <input
                            id="itam-qr-manual-tag"
                            type="text"
                            placeholder="e.g. IT-LAP-2026-001"
                            class="flex-1 px-3 py-2 text-sm font-mono bg-white border border-slate-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
                        >
                        <button
                            type="submit"
                            class="px-3.5 py-2 text-xs font-semibold text-white bg-indigo-600 rounded-md hover:bg-indigo-700 transition cursor-pointer"
                        >
                            Open
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        let html5QrInstance = null;
        let isScanning = false;

        function goToTag(rawTag) {
            const tag = (rawTag || '').trim();
            if (!tag) return;
            window.closeItamQrScanner();
            const base = @json(url('/assets/scan'));
            window.location.href = base + '/' + encodeURIComponent(tag);
        }

        function setStatus(message, isError = false) {
            const el = document.getElementById('itam-qr-status');
            if (!el) return;
            el.textContent = message;
            el.classList.remove('hidden', 'text-slate-500', 'text-rose-600');
            el.classList.add(isError ? 'text-rose-600' : 'text-slate-500');
        }

        window.openItamQrScanner = function () {
            const modal = document.getElementById('itam-qr-modal');
            if (!modal) return;
            modal.classList.remove('hidden');

            setTimeout(() => {
                const input = document.getElementById('itam-qr-manual-tag');
                if (input) input.focus();
            }, 100);

            if (typeof window.Html5Qrcode === 'undefined') {
                setStatus('Camera scanner unavailable in this browser context. Use manual tag entry below.', true);
                return;
            }

            const reader = document.getElementById('itam-qr-reader');
            if (!reader || isScanning) return;

            try {
                html5QrInstance = new window.Html5Qrcode('itam-qr-reader');
                isScanning = true;
                setStatus('Point your camera at an asset QR sticker...');
                html5QrInstance.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 200, height: 200 } },
                    (decodedText) => goToTag(decodedText),
                    () => {}
                ).catch(() => {
                    isScanning = false;
                    setStatus('Camera permission denied or unavailable. Enter the tag manually below.', true);
                });
            } catch (e) {
                isScanning = false;
                setStatus('Could not start camera scanner. Enter the tag manually below.', true);
            }
        };

        window.closeItamQrScanner = function () {
            const modal = document.getElementById('itam-qr-modal');
            if (modal) modal.classList.add('hidden');

            if (html5QrInstance && isScanning) {
                html5QrInstance.stop().then(() => {
                    html5QrInstance.clear();
                    isScanning = false;
                }).catch(() => {
                    isScanning = false;
                });
            }
        };

        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('itam-qr-manual-form');
            if (form) {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    const input = document.getElementById('itam-qr-manual-tag');
                    goToTag(input ? input.value : '');
                });
            }
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') window.closeItamQrScanner();
            });
        });
    })();
</script>
