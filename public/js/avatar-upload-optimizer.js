(function () {
    if (window.__avatarUploadOptimizerInitialized) {
        return;
    }

    window.__avatarUploadOptimizerInitialized = true;

    const DEFAULT_MAX_DIMENSION = 640;
    const DEFAULT_TARGET_BYTES = 220 * 1024;
    const DEFAULT_QUALITY = 0.82;

    const canOptimizeFile = () => {
        return typeof window.File === 'function'
            && typeof window.DataTransfer === 'function'
            && typeof document.createElement('canvas').toBlob === 'function';
    };

    const loadImageFromFile = (file) => {
        return new Promise((resolve, reject) => {
            const previewUrl = URL.createObjectURL(file);
            const image = new Image();

            image.onload = function () {
                URL.revokeObjectURL(previewUrl);
                resolve(image);
            };

            image.onerror = function () {
                URL.revokeObjectURL(previewUrl);
                reject(new Error('Unable to load image.'));
            };

            image.src = previewUrl;
        });
    };

    const canvasToBlob = (canvas, type, quality) => {
        return new Promise((resolve) => {
            canvas.toBlob(resolve, type, quality);
        });
    };

    const buildOptimizedFile = async (file, maxDimension, quality) => {
        if (!file || !file.type || !file.type.startsWith('image/') || file.type === 'image/gif') {
            return file;
        }

        const image = await loadImageFromFile(file);
        const longestSide = Math.max(image.width, image.height);
        const shouldResize = longestSide > maxDimension;

        if (!shouldResize) {
            return file;
        }

        const scale = maxDimension / longestSide;
        const width = Math.max(1, Math.round(image.width * scale));
        const height = Math.max(1, Math.round(image.height * scale));
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d', { alpha: true });

        if (!context) {
            return file;
        }

        canvas.width = width;
        canvas.height = height;
        context.drawImage(image, 0, 0, width, height);

        let blob = await canvasToBlob(canvas, 'image/webp', quality);

        if (!blob) {
            blob = await canvasToBlob(canvas, file.type === 'image/png' ? 'image/png' : 'image/jpeg', quality);
        }

        if (!blob) {
            return file;
        }

        const outputType = blob.type || file.type;
        const originalName = file.name.replace(/\.[^.]+$/, '');
        const extension = outputType === 'image/webp'
            ? 'webp'
            : (outputType === 'image/png' ? 'png' : 'jpg');

        if (blob.size >= file.size && !shouldResize) {
            return file;
        }

        return new File([blob], `${originalName}.${extension}`, {
            type: outputType,
            lastModified: Date.now(),
        });
    };

    const updateInputFiles = (input, file) => {
        const transfer = new DataTransfer();
        transfer.items.add(file);
        input.files = transfer.files;
    };

    const formatSize = (bytes) => {
        if (!Number.isFinite(bytes) || bytes <= 0) {
            return '0 KB';
        }

        if (bytes >= 1024 * 1024) {
            return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
        }

        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    };

    const initAvatarUploadForm = (form) => {
        const input = form.querySelector('input[type="file"][name="avatar"]');
        if (!input) {
            return;
        }

        const maxDimension = Number(form.dataset.avatarMaxDimension || DEFAULT_MAX_DIMENSION);
        const targetBytes = Number(form.dataset.avatarTargetBytes || DEFAULT_TARGET_BYTES);
        const quality = Number(form.dataset.avatarQuality || DEFAULT_QUALITY);
        const processingText = form.dataset.avatarProcessingText || 'Optimizing image...';
        const optimizedSuffix = form.dataset.avatarOptimizedSuffix || '';
        const submitButton = form.querySelector('button[type="submit"]');
        const submitButtonHtml = submitButton ? submitButton.innerHTML : '';
        const previewSelector = form.dataset.avatarPreviewSelector || '';
        const previewTarget = previewSelector ? document.querySelector(previewSelector) : null;
        const fileNameLabel = form.querySelector('.profile-file-picker__name');
        const emptyFileName = fileNameLabel ? fileNameLabel.textContent.trim() : '';
        let previewUrl = null;
        let processing = false;

        const setSubmitState = (isProcessing) => {
            if (!submitButton) {
                return;
            }

            submitButton.disabled = isProcessing;
            submitButton.innerHTML = isProcessing
                ? `<i class="fas fa-spinner fa-spin me-2"></i>${processingText}`
                : submitButtonHtml;
        };

        const setFileName = (text) => {
            if (fileNameLabel) {
                fileNameLabel.textContent = text || emptyFileName;
            }
        };

        const updatePreview = (file) => {
            if (!previewTarget || !file || !file.type.startsWith('image/')) {
                return;
            }

            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }

            previewUrl = URL.createObjectURL(file);
            previewTarget.innerHTML = '';

            const previewImage = document.createElement('img');
            previewImage.src = previewUrl;
            previewImage.alt = input.getAttribute('aria-label') || input.name || 'Avatar preview';
            previewImage.decoding = 'async';
            previewTarget.appendChild(previewImage);
        };

        input.addEventListener('change', async function () {
            const file = input.files && input.files[0];

            if (!file) {
                setFileName(emptyFileName);
                return;
            }

            setFileName(file.name);
            updatePreview(file);

            if (!canOptimizeFile()) {
                return;
            }

            processing = true;
            setSubmitState(true);

            try {
                const optimizedFile = await buildOptimizedFile(file, maxDimension, quality);

                if (optimizedFile !== file || optimizedFile.size > targetBytes || optimizedFile.size < file.size) {
                    updateInputFiles(input, optimizedFile);
                    setFileName(`${optimizedFile.name}${optimizedSuffix ? ` ${optimizedSuffix}` : ''} • ${formatSize(optimizedFile.size)}`);
                    updatePreview(optimizedFile);
                } else {
                    setFileName(`${file.name} • ${formatSize(file.size)}`);
                }
            } catch (error) {
                setFileName(file.name);
            } finally {
                processing = false;
                setSubmitState(false);
            }
        });

        form.addEventListener('submit', function (event) {
            if (processing) {
                event.preventDefault();
            }
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-avatar-upload-form]').forEach(initAvatarUploadForm);
    });
})();
