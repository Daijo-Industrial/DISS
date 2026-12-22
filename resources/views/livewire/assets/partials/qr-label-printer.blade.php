<script>
    function printAssetQrLabels(labels) {
        if (!Array.isArray(labels) || labels.length === 0) {
            alert('No asset labels to print.');
            return;
        }

        const escapeHtml = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

        let frame = document.getElementById('asset-qr-print-frame');
        if (!frame) {
            frame = document.createElement('iframe');
            frame.id = 'asset-qr-print-frame';
            frame.style.position = 'fixed';
            frame.style.right = '0';
            frame.style.bottom = '0';
            frame.style.width = '0';
            frame.style.height = '0';
            frame.style.border = '0';
            document.body.appendChild(frame);
        }

        const labelMarkup = labels
            .filter((item) => item && item.qr)
            .map((item) => {
                const safeTag = escapeHtml(item.tag);
                const safeName = escapeHtml(item.name);

                return [
                    '  \x3Cdiv class="label"\x3E',
                    '    \x3Cdiv class="header"\x3EPT DAIJO INDUSTRIAL\x3C/div\x3E',
                    '    \x3Cdiv class="body"\x3E',
                    '      \x3Cimg src="data:image/png;base64,' + item.qr + '" class="qr" alt="QR Code"\x3E',
                    '      \x3Cdiv class="info"\x3E',
                    '        \x3Cdiv class="tag"\x3E' + safeTag + '\x3C/div\x3E',
                    '        \x3Cdiv class="name"\x3E' + safeName + '\x3C/div\x3E',
                    '      \x3C/div\x3E',
                    '    \x3C/div\x3E',
                    '  \x3C/div\x3E'
                ].join('\n');
            })
            .join('\n');

        if (!labelMarkup) {
            alert('QR Code data is not available for the selected assets.');
            return;
        }

        const title = labels.length === 1
            ? 'Asset Label - ' + escapeHtml(labels[0].tag)
            : 'Asset Labels (' + labels.length + ')';

        const frameDoc = frame.contentWindow.document;
        frameDoc.open();
        frameDoc.write([
            '\x3C!DOCTYPE html\x3E',
            '\x3Chtml\x3E',
            '\x3Chead\x3E',
            '  \x3Cmeta charset="utf-8"\x3E',
            '  \x3Ctitle\x3E' + title + '\x3C/title\x3E',
            '  \x3Cstyle\x3E',
            '    @page { size: 30mm 20mm; margin: 0; }',
            '    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }',
            '    html, body { width: 30mm; background: #ffffff; color: #000000; font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }',
            '    .label { width: 30mm; height: 20mm; max-height: 20mm; padding: 1mm 1.2mm; display: flex; flex-direction: column; overflow: hidden; page-break-inside: avoid; break-inside: avoid; page-break-after: always; break-after: page; }',
            '    .label:last-child { page-break-after: auto; break-after: auto; }',
            '    .header { font-size: 4.5pt; font-weight: 800; letter-spacing: 0.04em; text-align: center; text-transform: uppercase; line-height: 1.1; padding-bottom: 0.5mm; margin-bottom: 0.8mm; border-bottom: 0.25mm solid #000000; white-space: nowrap; overflow: hidden; }',
            '    .body { display: flex; align-items: center; gap: 1.2mm; flex: 1; min-height: 0; }',
            '    .qr { width: 14mm; height: 14mm; object-fit: contain; image-rendering: pixelated; flex-shrink: 0; }',
            '    .info { flex: 1; min-width: 0; display: flex; flex-direction: column; justify-content: center; gap: 0.6mm; overflow: hidden; }',
            '    .tag { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 5.5pt; font-weight: 800; line-height: 1.1; word-break: break-all; }',
            '    .name { font-size: 4.4pt; font-weight: 600; line-height: 1.15; word-break: break-word; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }',
            '  \x3C/style\x3E',
            '\x3C/head\x3E',
            '\x3Cbody\x3E',
            labelMarkup,
            '\x3C/body\x3E',
            '\x3C/html\x3E'
        ].join('\n'));
        frameDoc.close();

        let printed = false;
        const triggerPrint = () => {
            if (printed) return;
            printed = true;
            frame.contentWindow.focus();
            frame.contentWindow.print();
        };

        const images = Array.from(frameDoc.querySelectorAll('img'));
        const pending = images.filter((img) => !img.complete);

        if (pending.length === 0) {
            setTimeout(triggerPrint, 100);
            return;
        }

        let remaining = pending.length;
        const onSettled = () => {
            remaining -= 1;
            if (remaining <= 0) {
                triggerPrint();
            }
        };

        pending.forEach((img) => {
            img.addEventListener('load', onSettled, { once: true });
            img.addEventListener('error', onSettled, { once: true });
        });

        setTimeout(triggerPrint, 500);
    }

    function printAssetQrLabel(qrBase64, assetTag, assetName) {
        if (!qrBase64) {
            alert('QR Code data is not available.');
            return;
        }

        printAssetQrLabels([{ qr: qrBase64, tag: assetTag, name: assetName }]);
    }

    if (!window.__assetQrLabelListenerBound) {
        window.__assetQrLabelListenerBound = true;
        window.addEventListener('print-asset-labels', (event) => {
            const labels = event.detail?.labels || event.detail?.[0]?.labels || [];
            printAssetQrLabels(labels);
        });
    }
</script>
