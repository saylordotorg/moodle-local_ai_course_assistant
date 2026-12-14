// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Images in chat (8.7.0, issue #384): attach or paste one image, preview it, remove it before sending.
 *
 * Present only when the server rendered the composer block (site and course switches on, not a quiz page). The
 * image is held in memory until it is sent with the next message and is never written to localStorage or any other
 * store. The checks here are for the learner's benefit; the server checks everything again (type by magic bytes,
 * size, pixels, decodes) and refuses on its own. All text comes pre-rendered in data attributes, so this module
 * fetches no strings.
 *
 * @module     local_ai_course_assistant/image_input
 * @copyright  2026 Tom Caswell / Saylor University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {

    /** Types the server accepts. */
    const ALLOWED = ['image/png', 'image/jpeg', 'image/webp'];

    /**
     * The type from the file's own first bytes, or '' when it is not a PNG, JPEG or WebP.
     *
     * @param {Uint8Array} b
     * @returns {string}
     */
    const sniff = function(b) {
        if (!b || b.length < 12) {
            return '';
        }
        if (b[0] === 0x89 && b[1] === 0x50 && b[2] === 0x4E && b[3] === 0x47
                && b[4] === 0x0D && b[5] === 0x0A && b[6] === 0x1A && b[7] === 0x0A) {
            return 'image/png';
        }
        if (b[0] === 0xFF && b[1] === 0xD8 && b[2] === 0xFF) {
            return 'image/jpeg';
        }
        if (b[0] === 0x52 && b[1] === 0x49 && b[2] === 0x46 && b[3] === 0x46
                && b[8] === 0x57 && b[9] === 0x45 && b[10] === 0x42 && b[11] === 0x50) {
            return 'image/webp';
        }
        return '';
    };

    /**
     * Quick checks before reading a file: its declared type and its size.
     *
     * @param {{type: string, size: number}} file
     * @param {number} maxBytes
     * @returns {string} '' when it may be read, else 'type' or 'toolarge'
     */
    const checkFile = function(file, maxBytes) {
        if (!file || ALLOWED.indexOf(String(file.type || '').toLowerCase()) === -1) {
            return 'type';
        }
        if (!(file.size > 0) || file.size > maxBytes) {
            return 'toolarge';
        }
        return '';
    };

    /**
     * Does a pixel size fit the cap?
     *
     * @param {number} width
     * @param {number} height
     * @param {number} maxPx
     * @returns {string} '' or 'dimensions' or 'unreadable'
     */
    const checkDimensions = function(width, height, maxPx) {
        if (!(width > 0) || !(height > 0)) {
            return 'unreadable';
        }
        return (width > maxPx || height > maxPx) ? 'dimensions' : '';
    };

    /**
     * Base64 of some bytes, built in slices so a large image does not overflow the argument list.
     *
     * @param {Uint8Array} bytes
     * @returns {string}
     */
    const toBase64 = function(bytes) {
        let bin = '';
        const step = 0x8000;
        for (let i = 0; i < bytes.length; i += step) {
            bin += String.fromCharCode.apply(null, bytes.subarray(i, i + step));
        }
        return window.btoa(bin);
    };

    /**
     * The image file in a paste, or null. A paste that also carries plain text is left to paste as text.
     *
     * @param {DataTransfer|null} data
     * @returns {File|null}
     */
    const imageFromPaste = function(data) {
        if (!data || !data.items) {
            return null;
        }
        let file = null;
        let hasText = false;
        for (let i = 0; i < data.items.length; i++) {
            const item = data.items[i];
            if (item.kind === 'string' && item.type === 'text/plain') {
                hasText = true;
            } else if (!file && item.kind === 'file' && /^image\//.test(item.type || '')) {
                file = item.getAsFile();
            }
        }
        return hasText ? null : file;
    };

    /**
     * Bind the composer block. Returns null when the block is absent (image input off here).
     *
     * @param {HTMLElement} root Widget root.
     * @param {{input: HTMLElement|null}} opts The message textarea, for paste and to return focus.
     * @returns {Object|null}
     */
    const init = function(root, opts) {
        const wrap = root ? root.querySelector('.local-ai-course-assistant__img') : null;
        if (!wrap) {
            return null;
        }
        const ds = wrap.dataset;
        const maxBytes = parseInt(ds.maxbytes, 10) || 0;
        const maxPx = parseInt(ds.maxpx, 10) || 0;
        const modelOk = ds.modelok === '1';
        const button = root.querySelector('.local-ai-course-assistant__btn-image');
        const fileInput = wrap.querySelector('.local-ai-course-assistant__img-file');
        const preview = wrap.querySelector('.local-ai-course-assistant__img-preview');
        const thumb = wrap.querySelector('.local-ai-course-assistant__img-thumb');
        const removeBtn = wrap.querySelector('.local-ai-course-assistant__img-remove');
        const errorEl = wrap.querySelector('.local-ai-course-assistant__img-error');
        const statusEl = wrap.querySelector('.local-ai-course-assistant__img-status');
        const input = opts && opts.input ? opts.input : null;
        const errors = {
            type: ds.errtype || '',
            toolarge: ds.errtoolarge || '',
            dimensions: ds.errdimensions || '',
            unreadable: ds.errunreadable || '',
            one: ds.errone || '',
        };

        // The one image waiting to be sent: {base64, mime}. Memory only.
        let current = null;
        let objectUrl = '';
        let busy = false;

        const announce = function(text) {
            if (statusEl) {
                statusEl.textContent = '';
                // A fresh node text so screen readers repeat a message they already heard.
                window.setTimeout(function() {
                    statusEl.textContent = text || '';
                }, 30);
            }
        };
        const showError = function(code) {
            const text = errors[code] || errors.unreadable;
            if (errorEl) {
                errorEl.textContent = text;
                errorEl.hidden = false;
            }
        };
        const hideError = function() {
            if (errorEl) {
                errorEl.textContent = '';
                errorEl.hidden = true;
            }
        };
        const clear = function(announceIt) {
            current = null;
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = '';
            }
            if (thumb) {
                thumb.removeAttribute('src');
            }
            if (preview) {
                preview.hidden = true;
            }
            if (fileInput) {
                fileInput.value = '';
            }
            if (announceIt) {
                announce(ds.removed || '');
            }
        };

        const accept = function(file) {
            if (!modelOk || busy) {
                return;
            }
            hideError();
            if (current) {
                showError('one');
                return;
            }
            const quick = checkFile(file, maxBytes);
            if (quick) {
                showError(quick);
                return;
            }
            busy = true;
            file.arrayBuffer().then(function(buf) {
                const bytes = new Uint8Array(buf);
                const mime = sniff(bytes);
                if (!mime) {
                    throw new Error('type');
                }
                return new Promise(function(resolve, reject) {
                    const url = URL.createObjectURL(file);
                    const probe = new Image();
                    probe.onload = function() {
                        const dim = checkDimensions(probe.naturalWidth, probe.naturalHeight, maxPx);
                        if (dim) {
                            URL.revokeObjectURL(url);
                            reject(new Error(dim));
                            return;
                        }
                        resolve({url: url, base64: toBase64(bytes), mime: mime});
                    };
                    probe.onerror = function() {
                        URL.revokeObjectURL(url);
                        reject(new Error('unreadable'));
                    };
                    probe.src = url;
                });
            }).then(function(img) {
                busy = false;
                current = {base64: img.base64, mime: img.mime};
                objectUrl = img.url;
                if (thumb) {
                    thumb.src = img.url;
                }
                if (preview) {
                    preview.hidden = false;
                }
                announce(ds.added || '');
                return img;
            }).catch(function(err) {
                busy = false;
                const code = err && errors[err.message] !== undefined ? err.message : 'unreadable';
                showError(code);
            });
        };

        if (button && fileInput) {
            button.addEventListener('click', function() {
                if (!modelOk) {
                    return;
                }
                if (current) {
                    showError('one');
                    return;
                }
                fileInput.click();
            });
            fileInput.addEventListener('change', function() {
                const file = fileInput.files && fileInput.files[0];
                if (file) {
                    accept(file);
                }
                fileInput.value = '';
            });
        }
        if (removeBtn) {
            removeBtn.addEventListener('click', function() {
                clear(true);
                hideError();
                if (input) {
                    input.focus();
                }
            });
        }
        if (input && modelOk) {
            input.addEventListener('paste', function(e) {
                const file = imageFromPaste(e.clipboardData || null);
                if (file) {
                    e.preventDefault();
                    accept(file);
                }
            });
        }

        return {
            /**
             * The image waiting to be sent, or null.
             *
             * @returns {{base64: string, mime: string}|null}
             */
            take: function() {
                return current;
            },
            /**
             * Drop the image (after it was sent, or when the learner removes it).
             *
             * @param {boolean} announceIt Say "Image removed." in the live region.
             */
            clear: function(announceIt) {
                clear(!!announceIt);
                hideError();
            },
            /**
             * The plain message for an image that could not be used once sent.
             *
             * @returns {string}
             */
            failedText: function() {
                return ds.failed || '';
            },
        };
    };

    return {
        init: init,
        sniff: sniff,
        checkFile: checkFile,
        checkDimensions: checkDimensions,
        imageFromPaste: imageFromPaste,
        ALLOWED: ALLOWED,
    };
});
