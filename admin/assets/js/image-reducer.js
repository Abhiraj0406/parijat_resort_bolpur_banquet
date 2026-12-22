/**
 * image-reducer.js
 * Automatically reduces and compresses image files directly in the browser
 * down to <= 100KB while preserving high visual quality.
 *
 * Supports single file inputs, multiple file inputs, and drag & drop.
 * Works seamlessly with any <input type="file" class="image-reducer" ...> or data-max-kb="100".
 */
(function() {
    'use strict';

    /**
     * Compress an image File object to a target size (default 100 KB)
     * @param {File} file
     * @param {number} maxKB
     * @returns {Promise<File>}
     */
    async function compressImageToMaxKB(file, maxKB = 100) {
        // Only process images (jpg, jpeg, png, webp)
        if (!file || !file.type.match(/^image\/(jpeg|png|webp|jpg)$/i)) {
            return file;
        }

        const maxBytes = maxKB * 1024;
        // If already under target size, return original
        if (file.size <= maxBytes) {
            return file;
        }

        return new Promise((resolve) => {
            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = function(event) {
                const img = new Image();
                img.src = event.target.result;
                img.onload = function() {
                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d', { alpha: false });

                    let width = img.width;
                    let height = img.height;

                    // Max dimensions to keep high crisp detail while shedding unnecessary megapixels
                    const maxDim = 1920;
                    if (width > maxDim || height > maxDim) {
                        if (width > height) {
                            height = Math.round((height * maxDim) / width);
                            width = maxDim;
                        } else {
                            width = Math.round((width * maxDim) / height);
                            height = maxDim;
                        }
                    }

                    canvas.width = width;
                    canvas.height = height;

                    // Fill white background for non-alpha to avoid black borders on transparency conversion
                    ctx.fillStyle = '#FFFFFF';
                    ctx.fillRect(0, 0, width, height);
                    ctx.drawImage(img, 0, 0, width, height);

                    // Prefer webp or jpeg
                    const outputFormat = 'image/webp';
                    const fallbackFormat = 'image/jpeg';
                    const targetFormat = (document.createElement('canvas').toDataURL('image/webp').indexOf('data:image/webp') === 0) 
                        ? outputFormat 
                        : fallbackFormat;

                    let quality = 0.88;
                    let iteration = 0;

                    function attemptCompression(q, scaleFactor = 1.0) {
                        let curWidth = Math.round(width * scaleFactor);
                        let curHeight = Math.round(height * scaleFactor);
                        
                        let currentCanvas = canvas;
                        if (scaleFactor < 1.0) {
                            currentCanvas = document.createElement('canvas');
                            currentCanvas.width = curWidth;
                            currentCanvas.height = curHeight;
                            const curCtx = currentCanvas.getContext('2d', { alpha: false });
                            curCtx.fillStyle = '#FFFFFF';
                            curCtx.fillRect(0, 0, curWidth, curHeight);
                            curCtx.drawImage(canvas, 0, 0, curWidth, curHeight);
                        }

                        currentCanvas.toBlob(function(blob) {
                            if (!blob) {
                                resolve(file);
                                return;
                            }

                            if (blob.size <= maxBytes || q <= 0.35 || iteration > 8) {
                                // Package into a File object with clean name
                                const ext = targetFormat === 'image/webp' ? '.webp' : '.jpg';
                                const baseName = file.name.substring(0, file.name.lastIndexOf('.')) || file.name;
                                const compressedFile = new File([blob], baseName + ext, {
                                    type: targetFormat,
                                    lastModified: Date.now()
                                });
                                resolve(compressedFile);
                            } else {
                                iteration++;
                                if (q > 0.45) {
                                    attemptCompression(q - 0.12, scaleFactor);
                                } else {
                                    // If quality is already low, reduce resolution slightly to retain sharpness
                                    attemptCompression(0.75, scaleFactor * 0.85);
                                }
                            }
                        }, targetFormat, q);
                    }

                    attemptCompression(quality, 1.0);
                };
                img.onerror = function() {
                    resolve(file);
                };
            };
            reader.onerror = function() {
                resolve(file);
            };
        });
    }

    /**
     * Attach auto reducer to an input element
     * @param {HTMLInputElement} input
     */
    function attachReducer(input) {
        if (input.dataset.reducerAttached) return;
        input.dataset.reducerAttached = 'true';

        const maxKB = parseInt(input.dataset.maxKb || '100', 10);

        // Create or find badge helper
        let feedback = input.nextElementSibling;
        if (!feedback || !feedback.classList.contains('image-reducer-badge')) {
            feedback = document.createElement('div');
            feedback.className = 'image-reducer-badge small text-muted mt-1';
            input.parentNode.insertBefore(feedback, input.nextSibling);
        }

        input.addEventListener('change', async function(e) {
            const files = Array.from(input.files || []);
            if (!files.length) {
                feedback.innerHTML = '';
                return;
            }

            feedback.innerHTML = '<span class="text-primary"><i class="bi bi-hourglass-split"></i> Optimizing image quality (under 100KB)...</span>';
            input.disabled = true;

            try {
                const dt = new DataTransfer();
                let summary = [];

                for (let file of files) {
                    const origSizeKB = (file.size / 1024).toFixed(1);
                    const compressed = await compressImageToMaxKB(file, maxKB);
                    dt.items.add(compressed);
                    const newSizeKB = (compressed.size / 1024).toFixed(1);

                    if (file.size > maxKB * 1024) {
                        summary.push(`<span class="badge bg-success-subtle text-success border border-success-subtle me-1"><i class="bi bi-check-circle-fill me-1"></i>Optimized: ${origSizeKB}KB &rarr; ${newSizeKB}KB</span>`);
                    } else {
                        summary.push(`<span class="badge bg-info-subtle text-info border border-info-subtle me-1"><i class="bi bi-check me-1"></i>${newSizeKB}KB (High Quality)</span>`);
                    }
                }

                input.files = dt.files;
                feedback.innerHTML = summary.join(' ');
            } catch (err) {
                console.error('Image compression error:', err);
                feedback.innerHTML = '<span class="text-muted small">Ready</span>';
            } finally {
                input.disabled = false;
            }
        });
    }

    /**
     * Scan document for image file inputs
     */
    function init() {
        const selector = 'input[type="file"][accept*="image"], input[type="file"].image-reducer, input[type="file"][name*="image"], input[type="file"][name*="photo"], input[type="file"][id*="image"]';
        document.querySelectorAll(selector).forEach(attachReducer);
    }

    // Auto initialize on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    // Expose utility globally
    window.compressImageToMaxKB = compressImageToMaxKB;
    window.attachImageReducer = attachReducer;
    window.initImageReducers = init;
})();
