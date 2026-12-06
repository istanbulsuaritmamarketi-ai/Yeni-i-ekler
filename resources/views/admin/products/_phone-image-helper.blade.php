<script>
    window.preparePhoneImagesForUpload = async function (inputEl, maxDim = 1600, quality = 0.92) {
        const files = inputEl && inputEl.files ? Array.from(inputEl.files) : [];
        if (files.length === 0) {
            return [];
        }

        const dt = typeof DataTransfer !== 'undefined' ? new DataTransfer() : null;
        const entries = [];

        const supportsWebP = (() => {
            try {
                const c = document.createElement('canvas');
                return c.toDataURL('image/webp').startsWith('data:image/webp');
            } catch (e) {
                return false;
            }
        })();

        const compressSingle = async (file) => {
            const type = (file.type || '').toLowerCase();
            if (type === 'image/svg+xml' || type === 'image/gif') {
                return { file, optimized: false };
            }

            let source = null;
            let width = 0;
            let height = 0;
            let revokeUrl = null;

            try {
                if (typeof createImageBitmap === 'function') {
                    try {
                        source = await createImageBitmap(file, { imageOrientation: 'from-image' });
                    } catch (_) {
                        source = await createImageBitmap(file);
                    }
                    width = source.width;
                    height = source.height;
                } else {
                    revokeUrl = URL.createObjectURL(file);
                    source = await new Promise((resolve, reject) => {
                        const img = new Image();
                        img.onload = () => resolve(img);
                        img.onerror = reject;
                        img.src = revokeUrl;
                    });
                    width = source.naturalWidth || source.width;
                    height = source.naturalHeight || source.height;
                }

                if (!width || !height) {
                    return { file, optimized: false };
                }

                // Küçük ve ölçüsü ideal dosyaları orijinal haliyle bırak
                if (file.size <= 900 * 1024 && width <= maxDim && height <= maxDim) {
                    return { file, optimized: false };
                }

                const ratio = Math.min(maxDim / width, maxDim / height, 1);
                const targetW = Math.max(1, Math.round(width * ratio));
                const targetH = Math.max(1, Math.round(height * ratio));

                const canvas = document.createElement('canvas');
                canvas.width = targetW;
                canvas.height = targetH;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(source, 0, 0, targetW, targetH);

                const outMime = supportsWebP ? 'image/webp' : 'image/jpeg';
                const outExt = supportsWebP ? '.webp' : '.jpg';

                const blob = await new Promise((resolve) => canvas.toBlob(resolve, outMime, quality));
                if (!blob || blob.size === 0) {
                    return { file, optimized: false };
                }

                // Yeniden boyutlama yapılmadıysa ve sıkıştırma daha büyük olduysa orijinali koru
                if (ratio === 1 && blob.size >= file.size) {
                    return { file, optimized: false };
                }

                const cleanBase = (file.name || 'urun-gorseli').replace(/\.[^/.]+$/, '');
                const outFile = new File([blob], cleanBase + outExt, {
                    type: outMime,
                    lastModified: Date.now(),
                });

                return { file: outFile, optimized: true };
            } catch (e) {
                return { file, optimized: false };
            } finally {
                if (source && typeof source.close === 'function') {
                    source.close();
                }
                if (revokeUrl) {
                    URL.revokeObjectURL(revokeUrl);
                }
            }
        };

        for (const orig of files) {
            const result = await compressSingle(orig);
            if (dt) {
                dt.items.add(result.file);
            }
            entries.push({
                name: result.file.name,
                size: (result.file.size / (1024 * 1024)).toFixed(2) + ' MB' + (result.optimized ? ' (Optimize edildi)' : ''),
                url: URL.createObjectURL(result.file),
                optimized: result.optimized,
            });
        }

        if (dt) {
            try {
                inputEl.files = dt.files;
            } catch (e) {
                // Tarayıcı salt okunur FilesList kısıtı varsa orijinal seçim korunur
            }
        }

        return entries;
    };
</script>
