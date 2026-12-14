/**
 * Saved-personalization note and pause toggle check (8.5.0, issue #383).
 *
 * sse.php adds a `personalization` object to the done event when the per-chat pause control is available:
 * {paused, used, note, manageurl, managelabel}. The note is already localized and names the kind of saved
 * information only. This check pins the client half:
 *
 *   1. the REAL markMessagePersonalized() from amd/src/ui.js, lifted and run against a minimal DOM stand-in: the
 *      note lands between the answer and its footer, is set as text (never HTML), carries a manage link only for an
 *      http(s) or root-relative address, is added once, and nothing is added without a note;
 *   2. chat.js calls it from onDone, sends the toggle through the web service, and resets the toggle after a clear;
 *   3. the changes are present in amd/build, because Moodle serves the built bundles (CLAUDE.md, Build Process).
 *
 * Run: node tests/js/personalization-check.js
 * Exits non-zero on failure so it can gate a release.
 */
'use strict';

const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..', '..');
const uiSrc = fs.readFileSync(path.join(root, 'amd', 'src', 'ui.js'), 'utf8');
const uiBuild = fs.readFileSync(path.join(root, 'amd', 'build', 'ui.min.js'), 'utf8');
const chatSrc = fs.readFileSync(path.join(root, 'amd', 'src', 'chat.js'), 'utf8');
const chatBuild = fs.readFileSync(path.join(root, 'amd', 'build', 'chat.min.js'), 'utf8');
const repoSrc = fs.readFileSync(path.join(root, 'amd', 'src', 'repository.js'), 'utf8');
const repoBuild = fs.readFileSync(path.join(root, 'amd', 'build', 'repository.min.js'), 'utf8');

let failures = 0;
const check = (name, ok, detail) => {
    if (ok) {
        console.log('  ok    ' + name);
    } else {
        failures += 1;
        console.log('  FAIL  ' + name + (detail ? '  -> ' + detail : ''));
    }
};

// ---- a minimal DOM: just what markMessageTruncated touches --------------------
class El {
    constructor(className) {
        this.className = className || '';
        this.children = [];
        this.attrs = {};
        this.textContent = '';
        this.htmlWrites = 0;
    }
    set innerHTML(v) {
        this.htmlWrites += 1;
        this.textContent = String(v);
    }
    setAttribute(k, v) {
        this.attrs[k] = v;
    }
    appendChild(c) {
        this.children.push(c);
        return c;
    }
    insertBefore(c, ref) {
        const i = this.children.indexOf(ref);
        if (i < 0) {
            throw new Error('insertBefore: reference is not a child');
        }
        this.children.splice(i, 0, c);
        return c;
    }
    querySelector(sel) {
        // Supports '.cls' (any depth) and ':scope > .cls' (direct child).
        const direct = sel.startsWith(':scope > ');
        const cls = sel.replace(':scope > ', '').replace(/^\./, '');
        const walk = (node, depth) => {
            for (const c of node.children) {
                if (c.className.split(/\s+/).includes(cls)) {
                    return c;
                }
                if (!direct) {
                    const hit = walk(c, depth + 1);
                    if (hit) {
                        return hit;
                    }
                }
            }
            return null;
        };
        return walk(this, 0);
    }
}
const document = {
    createElement: (tag) => {
        const el = new El();
        el.tag = tag;
        return el;
    },
    createTextNode: (text) => {
        const el = new El();
        el.tag = '#text';
        el.textContent = text;
        return el;
    },
};

// ---- 1. lift the REAL function out of amd/src/ui.js ---------------------------
const m = uiSrc.match(/\n( {4})const markMessagePersonalized = function\([\s\S]*?\n\1\};\n/);
check('markMessagePersonalized is defined in amd/src/ui.js', !!m);
if (m) {
    // eslint-disable-next-line no-new-func
    const mark = new Function('document', m[0] + '\nreturn markMessagePersonalized;')(document);
    const info = {
        note: 'This reply used your saved learning goals.',
        manageurl: 'https://example.invalid/local/ai_course_assistant/settings_user.php?courseid=2',
        managelabel: 'Manage saved information',
    };

    const msg = new El('local-ai-course-assistant__message--assistant');
    const content = msg.appendChild(new El('local-ai-course-assistant__message-content'));
    const footer = msg.appendChild(new El('local-ai-course-assistant__msg-footer'));
    const note = mark(msg, info);
    check('a note is returned', !!note);
    check('the note sits between the answer and its footer',
        msg.children[0] === content && msg.children[1] === note && msg.children[2] === footer,
        msg.children.map((c) => c.className).join(' | '));
    check('the note carries the server text as text', note && note.textContent === info.note && note.htmlWrites === 0);
    check('the note is announced as a note', note && note.attrs.role === 'note');
    const link = note ? note.children.find((c) => c.tag === 'a') : null;
    check('the note links to the management page', link && link.href === info.manageurl
        && link.textContent === info.managelabel && link.rel === 'noopener' && link.htmlWrites === 0);

    mark(msg, info);
    check('a repeated done event adds one note, not two', msg.children.length === 3);

    const evil = new El('local-ai-course-assistant__message--assistant');
    const evilnote = mark(evil, {note: 'x', manageurl: 'javascript:alert(1)', managelabel: 'Manage'});
    check('a javascript: address gets no link', evilnote && !evilnote.children.some((c) => c.tag === 'a'));
    const proto = new El('local-ai-course-assistant__message--assistant');
    const protonote = mark(proto, {note: 'x', manageurl: '//evil.invalid/', managelabel: 'Manage'});
    check('a protocol-relative address gets no link', protonote && !protonote.children.some((c) => c.tag === 'a'));

    const bare = new El('local-ai-course-assistant__message--assistant');
    check('no note without text', mark(bare, {note: ''}) === null && bare.children.length === 0);
    check('no note without the object', mark(bare, null) === null && bare.children.length === 0);
    check('no crash without a message element', mark(null, info) === null);
}

// ---- 2. chat.js and repository.js wiring -----------------------------------------
check('onDone applies the personalization object',
    /applyPersonalizationDone\(doneData \? doneData\.personalization : null\);/.test(chatSrc));
check('a reply gets a note only when it used saved data (the server sends no note for a paused turn)',
    /if \(info\.note\) \{\s*UI\.markMessagePersonalized\(/.test(chatSrc));
check('the toggle goes through the web service', /Repo\.setPersonalizationPause\(courseId, want\)/.test(chatSrc));
check('the toggle shows what the server reports back',
    /UI\.setPersonalizationPaused\(wrap, !!\(result && result\.paused\)\)/.test(chatSrc));
check('clearing the chat shows personalization on again',
    /Repo\.clearHistory\(courseId\)\.then\(function\(\) \{[\s\S]{0,400}?setPersonalizationPaused\([^;]*, false\)/.test(chatSrc));
check('repository.js calls the pause web service',
    repoSrc.includes("methodname: 'local_ai_course_assistant_set_personalization_pause'"));
check('ui.js exports both helpers',
    /markMessagePersonalized: markMessagePersonalized,/.test(uiSrc)
        && /setPersonalizationPaused: setPersonalizationPaused,/.test(uiSrc));

// ---- 3. the built bundles Moodle actually serves -------------------------------
check('amd/build/ui.min.js carries the note class', uiBuild.includes('local-ai-course-assistant__msg-personalized'));
check('amd/build/ui.min.js exports both helpers',
    uiBuild.includes('markMessagePersonalized') && uiBuild.includes('setPersonalizationPaused'));
check('amd/build/chat.min.js reads the personalization object', chatBuild.includes('.personalization'));
check('amd/build/chat.min.js binds the toggle', chatBuild.includes('local-ai-course-assistant__pers-toggle'));
check('amd/build/repository.min.js calls the web service',
    repoBuild.includes('local_ai_course_assistant_set_personalization_pause'));

if (failures) {
    console.log('\n' + failures + ' check(s) failed');
    process.exit(1);
}
console.log('\nall personalization checks passed');
