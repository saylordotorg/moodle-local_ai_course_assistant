/**
 * Images in chat check (8.7.0, issue #384).
 *
 * Pins the browser half of image input:
 *
 *   1. the REAL amd/src/image_input.js, loaded through a stand-in define() and run against a minimal DOM: type by
 *      magic bytes, the size and pixel limits, paste (an image alone is attached, a paste with text is left as
 *      text), preview and remove (with live-region messages), one image per message, and nothing kept after
 *      clear(); nothing is written to localStorage or sessionStorage;
 *   2. chat.js sends the image with the message only, clears it from the composer, and on any failure puts the
 *      question back in the box and says how to continue in text; sse_client.js hands the whole error event over;
 *   3. the template shows the limits and the retention line, and labels the controls;
 *   4. the changes are present in amd/build, because Moodle serves the built bundles (CLAUDE.md, Build Process).
 *
 * Run: node tests/js/image-input-check.js
 * Exits non-zero on failure so it can gate a release.
 */
'use strict';

const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..', '..');
const read = (p) => fs.readFileSync(path.join(root, p), 'utf8');
const modSrc = read('amd/src/image_input.js');
const modBuild = read('amd/build/image_input.min.js');
const chatSrc = read('amd/src/chat.js');
const chatBuild = read('amd/build/chat.min.js');
const sseSrc = read('amd/src/sse_client.js');
const sseBuild = read('amd/build/sse_client.min.js');
const tpl = read('templates/chat_widget.mustache');
const rollup = read('cdn/rollup.config.mjs');

let failures = 0;
const check = (name, ok, detail) => {
    if (ok) {
        console.log('  ok    ' + name);
    } else {
        failures += 1;
        console.log('  FAIL  ' + name + (detail ? '  -> ' + detail : ''));
    }
};

// ---- a minimal DOM ----------------------------------------------------------------------------------------
class El {
    constructor(className, attrs) {
        this.className = className || '';
        this.children = [];
        this.listeners = {};
        this.dataset = {};
        this.hidden = false;
        this.textContent = '';
        this.value = '';
        this.attrs = Object.assign({}, attrs || {});
        this.focused = false;
        this.files = null;
        this.clicks = 0;
    }
    add(c) {
        this.children.push(c);
        return c;
    }
    addEventListener(type, fn) {
        (this.listeners[type] = this.listeners[type] || []).push(fn);
    }
    fire(type, ev) {
        (this.listeners[type] || []).forEach((fn) => fn(ev || {}));
    }
    querySelector(sel) {
        const cls = sel.replace(/^\./, '');
        const walk = (node) => {
            for (const c of node.children) {
                if (c.className.split(/\s+/).includes(cls)) {
                    return c;
                }
                const hit = walk(c);
                if (hit) {
                    return hit;
                }
            }
            return null;
        };
        return walk(this);
    }
    removeAttribute(k) {
        delete this.attrs[k];
        if (k === 'src') {
            delete this.src;
        }
    }
    focus() {
        this.focused = true;
    }
    click() {
        this.clicks += 1;
    }
}

const P = 'local-ai-course-assistant__';
const build = (modelok) => {
    const rootEl = new El('root');
    const wrap = rootEl.add(new El(P + 'img'));
    Object.assign(wrap.dataset, {
        maxbytes: '1000', maxpx: '100', modelok: modelok ? '1' : '0',
        errtype: 'ERR-TYPE', errtoolarge: 'ERR-BIG', errdimensions: 'ERR-DIM', errunreadable: 'ERR-READ',
        errone: 'ERR-ONE', failed: 'FAILED-HINT', added: 'ADDED', removed: 'REMOVED',
    });
    const parts = {
        root: rootEl, wrap: wrap,
        file: wrap.add(new El(P + 'img-file')),
        preview: wrap.add(new El(P + 'img-preview')),
        error: wrap.add(new El(P + 'img-error')),
        status: wrap.add(new El(P + 'img-status')),
        button: rootEl.add(new El(P + 'btn-image')),
        input: new El(P + 'input'),
    };
    parts.preview.hidden = true;
    parts.error.hidden = true;
    parts.thumb = parts.preview.add(new El(P + 'img-thumb'));
    parts.remove = parts.preview.add(new El(P + 'img-remove'));
    return parts;
};

// Browser globals the module touches.
const storageWrites = [];
const store = {setItem: (k) => storageWrites.push(k), getItem: () => null, removeItem: () => null};
let nextDims = [50, 40];
let nextImageFails = false;
const revoked = [];
global.window = {
    btoa: (bin) => Buffer.from(bin, 'binary').toString('base64'),
    setTimeout: (fn) => fn(),
    localStorage: store,
    sessionStorage: store,
};
global.localStorage = store;
global.sessionStorage = store;
global.URL = {createObjectURL: () => 'blob:x' + Math.random(), revokeObjectURL: (u) => revoked.push(u)};
global.Image = class {
    set src(v) {
        this._src = v;
        if (nextImageFails) {
            this.onerror();
        } else {
            this.naturalWidth = nextDims[0];
            this.naturalHeight = nextDims[1];
            this.onload();
        }
    }
};

// ---- 1. load the REAL module -----------------------------------------------------------------------------
let factory = null;
// eslint-disable-next-line no-new-func
new Function('define', modSrc)((deps, f) => {
    factory = f;
});
check('amd/src/image_input.js defines a module', typeof factory === 'function');
const M = factory();

const png = Uint8Array.from([0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A, 0, 0, 0, 13, 1, 2, 3]);
const jpg = Uint8Array.from([0xFF, 0xD8, 0xFF, 0xE0, 0, 16, 0x4A, 0x46, 0x49, 0x46, 0, 1]);
const webp = Uint8Array.from(Buffer.from('RIFF\x10\x00\x00\x00WEBPVP8 ', 'binary'));
const gif = Uint8Array.from(Buffer.from('GIF89a\x01\x00\x01\x00\x00\x00', 'binary'));
const svg = Uint8Array.from(Buffer.from('<svg xmlns="http://www.w3.org/2000/svg"/>', 'utf8'));
check('PNG, JPEG and WebP are recognised from their bytes',
    M.sniff(png) === 'image/png' && M.sniff(jpg) === 'image/jpeg' && M.sniff(webp) === 'image/webp');
check('GIF and SVG bytes are not images here', M.sniff(gif) === '' && M.sniff(svg) === '');
check('a declared GIF or SVG type is refused before reading',
    M.checkFile({type: 'image/gif', size: 10}, 1000) === 'type'
        && M.checkFile({type: 'image/svg+xml', size: 10}, 1000) === 'type');
check('a file over the size limit is refused', M.checkFile({type: 'image/png', size: 1001}, 1000) === 'toolarge');
check('an empty file is refused', M.checkFile({type: 'image/png', size: 0}, 1000) === 'toolarge');
check('a PNG within the limit may be read', M.checkFile({type: 'image/png', size: 1000}, 1000) === '');
check('pixel limits', M.checkDimensions(100, 100, 100) === '' && M.checkDimensions(101, 5, 100) === 'dimensions'
    && M.checkDimensions(5, 101, 100) === 'dimensions' && M.checkDimensions(0, 5, 100) === 'unreadable');

const fileOf = (bytes, type) => ({
    type: type, size: bytes.length,
    arrayBuffer: () => Promise.resolve(bytes.buffer.slice(bytes.byteOffset, bytes.byteOffset + bytes.length)),
});
const pasteOf = (items) => ({items: items});
const imgItem = (file) => ({kind: 'file', type: file.type, getAsFile: () => file});
const textItem = {kind: 'string', type: 'text/plain'};
check('a pasted image alone is taken', M.imageFromPaste(pasteOf([imgItem(fileOf(png, 'image/png'))])) !== null);
check('a paste that carries text is left to paste as text',
    M.imageFromPaste(pasteOf([textItem, imgItem(fileOf(png, 'image/png'))])) === null);
check('a paste with no image is ignored', M.imageFromPaste(pasteOf([textItem])) === null
    && M.imageFromPaste(null) === null);

const tick = () => new Promise((r) => setImmediate(r));

(async() => {
    // Controller: absent block.
    check('no block, no controller', M.init(new El('root'), {}) === null);

    // Choose a file: preview, status, take, remove.
    let d = build(true);
    let ctl = M.init(d.root, {input: d.input});
    d.button.fire('click');
    check('the button opens the file picker', d.file.clicks === 1);
    d.file.files = [fileOf(png, 'image/png')];
    d.file.fire('change');
    await tick();
    await tick();
    check('a chosen image is previewed', d.preview.hidden === false && !!d.thumb.src);
    check('the live region says it was attached', d.status.textContent === 'ADDED');
    const taken = ctl.take();
    check('take() gives the base64 and the sniffed type',
        taken && taken.mime === 'image/png' && taken.base64 === Buffer.from(png).toString('base64'));
    d.button.fire('click');
    check('a second image is refused with a message', d.error.hidden === false && d.error.textContent === 'ERR-ONE'
        && d.file.clicks === 1);
    d.remove.fire('click');
    check('remove clears the preview and the image', d.preview.hidden === true && ctl.take() === null
        && !d.thumb.src);
    check('remove is announced and focus returns to the message box',
        d.status.textContent === 'REMOVED' && d.input.focused === true);
    check('the preview URL is released', revoked.length >= 1);

    // Paste.
    d.input.fire('paste', {clipboardData: pasteOf([imgItem(fileOf(jpg, 'image/jpeg'))]), preventDefault: () => {
        d.pastePrevented = true;
    }});
    await tick();
    await tick();
    check('a pasted screenshot is attached', ctl.take() && ctl.take().mime === 'image/jpeg' && d.pastePrevented);
    ctl.clear(false);
    check('clear() leaves nothing behind', ctl.take() === null && d.preview.hidden === true);

    // Limits shown as errors.
    d.file.files = [fileOf(gif, 'image/png')];
    d.file.fire('change');
    await tick();
    await tick();
    check('a GIF renamed .png is refused by its bytes', d.error.textContent === 'ERR-TYPE' && ctl.take() === null);
    d.file.files = [{type: 'image/png', size: 5000}];
    d.file.fire('change');
    await tick();
    check('too large', d.error.textContent === 'ERR-BIG' && ctl.take() === null);
    nextDims = [500, 20];
    d.file.files = [fileOf(png, 'image/png')];
    d.file.fire('change');
    await tick();
    await tick();
    check('too many pixels', d.error.textContent === 'ERR-DIM' && ctl.take() === null);
    nextDims = [50, 40];
    nextImageFails = true;
    d.file.files = [fileOf(png, 'image/png')];
    d.file.fire('change');
    await tick();
    await tick();
    check('an image the browser cannot open', d.error.textContent === 'ERR-READ' && ctl.take() === null);
    nextImageFails = false;
    check('the failure hint is available to chat.js', ctl.failedText() === 'FAILED-HINT');

    // A model that cannot read images: the button does nothing and paste is not intercepted.
    d = build(false);
    ctl = M.init(d.root, {input: d.input});
    d.button.fire('click');
    check('model off: the button does nothing', d.file.clicks === 0);
    check('model off: paste is left alone', !(d.input.listeners.paste || []).length);

    check('nothing is written to browser storage', storageWrites.length === 0
        && !/(localStorage|sessionStorage|indexedDB)\s*[.\[]/.test(modSrc));

    // ---- 2. chat.js and sse_client.js wiring ------------------------------------------------------------
    check('chat.js loads the module', /'local_ai_course_assistant\/image_input',\s*\], function\([^)]*ImageInput\)/
        .test(chatSrc));
    check('the image goes with this message only',
        /const sentImage = resend \? resendImage : \(imageCtl \? imageCtl\.take\(\) : null\);\s*resendImage = null;/
            .test(chatSrc) && /postData\.image = sentImage\.base64;/.test(chatSrc));
    check('the composer is cleared once the image is sent',
        /if \(sentImage && !resend\) \{\s*imageCtl\.clear\(false\);/.test(chatSrc));
    check('the resend after the language question carries the same image',
        /if \(parsed\.langAsked\) \{[\s\S]{0,120}?resendImage = sentImage;/.test(chatSrc));
    check('the bubble shows the same placeholder the server stores', chatSrc.includes("text + '\\n\\n[image attached]'"));
    check('a refused image shows the server\'s plain reason', /errorData && errorData\.imagerefused/.test(chatSrc));
    check('on failure the question goes back in the box',
        /if \(sentImage\) \{[\s\S]{0,600}?UI\.setInputValue\(text\);/.test(chatSrc));
    check('on any other failure the learner is told how to continue in text',
        /imageCtl\.failedText\(\)\) \{\s*addAssistantMsg\(imageCtl\.failedText\(\)\);/.test(chatSrc));
    check('sse_client passes the whole error event', /callbacks\.onError\(data\.error, data\);/.test(sseSrc));
    check('the CDN bundle includes the module before chat', /'image_input', 'chat'/.test(rollup));

    // ---- 3. template ------------------------------------------------------------------------------------
    check('the composer block renders only when allowed', /\{\{#imageinput\}\}[\s\S]*__img"/.test(tpl));
    check('the retention line is shown in the preview before sending',
        /__img-retention">\{\{#str\}\}imageinput:retention/.test(tpl));
    check('the limits are shown in the preview', /__img-limits">\{\{imagelimits\}\}/.test(tpl));
    check('the button is labelled and described', /__btn-image"[\s\S]{0,200}aria-label="\{\{#str\}\}imageinput:attach/.test(tpl)
        && /aria-describedby="local-ai-course-assistant-img-hint"/.test(tpl));
    check('the remove button is labelled', /__img-remove"[\s\S]{0,120}aria-label="\{\{#str\}\}imageinput:remove/.test(tpl));
    check('a polite live region and an alert for errors',
        /__img-status [^"]*" role="status" aria-live="polite"/.test(tpl) && /__img-error" role="alert"/.test(tpl));
    check('a model that cannot read images disables the button with the reason',
        /\{\{\^imagemodelok\}\}title="\{\{imageunavailable\}\}" disabled\{\{\/imagemodelok\}\}/.test(tpl));
    check('only PNG, JPEG and WebP are offered by the picker', /accept="image\/png,image\/jpeg,image\/webp"/.test(tpl));

    // ---- 4. built bundles -------------------------------------------------------------------------------
    check('amd/build/image_input.min.js is built from the current source',
        modBuild.includes('local-ai-course-assistant__img-preview') && modBuild.includes('imageFromPaste'));
    check('amd/build/chat.min.js sends the image and restores the text',
        chatBuild.includes('local_ai_course_assistant/image_input') && chatBuild.includes('imagerefused')
            && chatBuild.includes('[image attached]'));
    check('amd/build/sse_client.min.js passes the error event', /onError\(\w+\.error,\w+\)/.test(sseBuild));

    if (failures) {
        console.log('\n' + failures + ' check(s) failed');
        process.exit(1);
    }
    console.log('\nall image input checks passed');
})();
