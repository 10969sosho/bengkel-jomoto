(() => {
    const maxBytes = 450 * 1024;
    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

    async function preparePhoto(file) {
        if (file.size <= maxBytes && allowedTypes.includes(file.type)) {
            return file;
        }

        const source = URL.createObjectURL(file);
        try {
            const image = new Image();
            await new Promise((resolve, reject) => {
                image.onload = resolve;
                image.onerror = reject;
                image.src = source;
            });

            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');
            for (const dimension of [1600, 1280, 960, 720]) {
                const scale = Math.min(1, dimension / Math.max(image.naturalWidth, image.naturalHeight));
                canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
                canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
                context.fillStyle = '#fff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.drawImage(image, 0, 0, canvas.width, canvas.height);

                const jpeg = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', .8));
                if (jpeg && jpeg.size <= maxBytes) {
                    return new File([jpeg], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
                }
            }
            throw new Error('Ukuran foto melebihi batas.');
        } finally {
            URL.revokeObjectURL(source);
        }
    }

    document.querySelectorAll('form[data-prepare-photos]').forEach((form) => {
        const uploads = new Map();

        form.querySelectorAll('input[type="file"][name]').forEach((input) => {
            const feedback = document.createElement('p');
            feedback.className = 'text-xs font-semibold text-slate-600';
            feedback.setAttribute('aria-live', 'polite');
            const container = input.closest('[data-photo-group]');
            (container || input).after(feedback);

            input.addEventListener('change', async () => {
                const files = Array.from(input.files);
                const upload = { pending: true, error: '' };
                uploads.set(input, upload);
                input.setCustomValidity('');
                const maxFiles = Number(input.dataset.maxPhotos || 1);

                if (files.length > maxFiles) {
                    upload.error = 'Pilih maksimal ' + maxFiles + ' foto di bagian ini.';
                } else if (files.some((file) => file.size > maxBytes || !allowedTypes.includes(file.type))) {
                    feedback.textContent = 'Menyiapkan foto…';
                    try {
                        const prepared = new DataTransfer();
                        for (const file of files) {
                            prepared.items.add(await preparePhoto(file));
                            if (uploads.get(input) !== upload) return;
                        }
                        input.files = prepared.files;
                    } catch {
                        upload.error = 'Foto gagal diproses. Pilih ulang foto dalam format JPG, PNG, atau WebP.';
                    }
                }

                if (uploads.get(input) !== upload) return;
                upload.pending = false;
                input.setCustomValidity(upload.error);
                feedback.textContent = upload.error || (files.length ? files.length + ' foto siap diunggah' : '');
                feedback.classList.toggle('text-rose-700', Boolean(upload.error));
                input.dispatchEvent(new Event('photos-prepared'));
            });
        });

        form.addEventListener('submit', (event) => {
            const states = [...uploads.values()];
            const problem = states.find((upload) => upload.error || upload.pending);
            if (problem) {
                event.preventDefault();
                event.stopImmediatePropagation();
                alert(problem.error || 'Foto sedang diproses. Tunggu sebentar, lalu coba simpan lagi.');
            }
        }, true);
    });
})();
