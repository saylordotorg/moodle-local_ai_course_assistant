/**
 * Suggested next steps in the practice-quiz summary (8.6.0, issue #382).
 *
 * The server (quiz_next_steps) picks the suggestions and sends plain text. This check pins the client half:
 *
 *   1. the REAL renderNextSteps() and isSafeUrl() from amd/src/quiz.js, lifted and run against a minimal DOM stand-in:
 *      every label, reason and activity name is set as text (never HTML), a link is added only for an http(s) or
 *      root-relative address, the add and dismiss buttons carry aria labels naming the activity, dismiss removes the
 *      card and moves focus, add reports through a live region, the general option has no add or dismiss button, and
 *      nothing renders when the server returns nothing;
 *   2. quiz.js asks for suggestions only when chat.js passes the hooks (a retake passes none), and chat.js and
 *      repository.js call the two web services;
 *   3. the changes are present in amd/build, because Moodle serves the built bundles (CLAUDE.md, Build Process);
 *   4. a planted defect (the reason written with innerHTML) is caught, so the text checks can fail.
 *
 * Run: node tests/js/next-steps-check.js
 * Exits non-zero on failure so it can gate a release.
 */
'use strict';

const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..', '..');
const read = (...p) => fs.readFileSync(path.join(root, ...p), 'utf8');
const quizSrc = read('amd', 'src', 'quiz.js');
const quizBuild = read('amd', 'build', 'quiz.min.js');
const chatSrc = read('amd', 'src', 'chat.js');
const chatBuild = read('amd', 'build', 'chat.min.js');
const repoSrc = read('amd', 'src', 'repository.js');
const repoBuild = read('amd', 'build', 'repository.min.js');
const uiSrc = read('amd', 'src', 'ui.js');
const uiBuild = read('amd', 'build', 'ui.min.js');

let failures = 0;
const check = (name, ok, detail) => {
    if (ok) {
        console.log('  ok    ' + name);
    } else {
        failures += 1;
        console.log('  FAIL  ' + name + (detail ? '  -> ' + detail : ''));
    }
};

// ---- a minimal DOM: just what renderNextSteps touches ------------------------
let focused = null;
class El {
    constructor(tag) {
        this.tag = tag;
        this.className = '';
        this.children = [];
        this.attrs = {};
        this.listeners = {};
        this.parent = null;
        this.htmlWrites = 0;
        this.disabled = false;
        this.ownText = '';
    }
    get textContent() {
        return this.ownText + this.children.map((c) => c.textContent).join('');
    }
    set textContent(v) {
        this.children = [];
        this.ownText = String(v);
    }
    set innerHTML(v) {
        this.htmlWrites += 1;
        this.textContent = String(v);
    }
    get childNodes() {
        return this.children;
    }
    setAttribute(k, v) {
        this.attrs[k] = String(v);
    }
    appendChild(c) {
        c.parent = this;
        this.children.push(c);
        return c;
    }
    remove() {
        if (this.parent) {
            this.parent.children = this.parent.children.filter((c) => c !== this);
            this.parent = null;
        }
    }
    get nextElementSibling() {
        if (!this.parent) {
            return null;
        }
        const i = this.parent.children.indexOf(this);
        return this.parent.children[i + 1] || null;
    }
    addEventListener(type, fn) {
        this.listeners[type] = fn;
    }
    click() {
        if (!this.disabled && this.listeners.click) {
            this.listeners.click();
        }
    }
    focus() {
        focused = this;
    }
    all() {
        return this.children.reduce((acc, c) => acc.concat([c], c.all()), []);
    }
    querySelector(sel) {
        const tags = sel.split(',').map((s) => s.trim());
        return this.all().find((c) => tags.includes(c.tag)) || null;
    }
    byClass(cls) {
        return this.all().filter((c) => c.className.split(/\s+/).includes(cls));
    }
}
const document = {
    createElement: (tag) => new El(tag),
    createTextNode: (text) => {
        const el = new El('#text');
        el.ownText = String(text);
        return el;
    },
};

const strings = {
    heading: 'Suggested next steps', why: 'Why this:', add: 'Add to my study plan',
    'add_aria': 'Add to my study plan: {$a}', added: 'Added to your study plan.', dismiss: 'Dismiss',
    'dismiss_aria': 'Dismiss suggestion: {$a}', dismissed: 'Suggestion dismissed. Your study plan has not changed.',
    failed: 'Could not save that. Please try again.', practice: 'New practice quiz',
};
const evilName = '<img src=x onerror=alert(1)>Confidence intervals';
const data = {
    enabled: true,
    canaddtoplan: true,
    actions: [
        {kind: 'activity', label: 'Review ' + evilName, reason: 'In this quiz you missed 2 of 3 on "<b>CI</b>".',
            url: 'https://example.invalid/mod/page/view.php?id=7', objectiveid: 3, cmid: 7, token: 'abc',
            activityname: evilName},
        {kind: 'activity', label: 'Review Bad link', reason: 'r', url: 'javascript:alert(1)', objectiveid: 4, cmid: 8,
            token: 'def', activityname: 'Bad link'},
        {kind: 'activity', label: 'Review Proto', reason: 'r', url: '//evil.invalid/x', objectiveid: 5, cmid: 9,
            token: 'ghi', activityname: 'Proto'},
    ],
};
const general = {enabled: true, canaddtoplan: true, actions: [
    {kind: 'general', general: 'thin', label: 'General review', reason: 'This quiz is too short.', url: '',
        objectiveid: 0, cmid: 0, token: '', activityname: ''},
]};

/**
 * Lift the real functions from a quiz.js source.
 *
 * @param {string} src
 * @returns {Function|null}
 */
const lift = (src) => {
    const r = src.match(/\n( {4})const renderNextSteps = function\([\s\S]*?\n\1\};\n/);
    const u = src.match(/\n( {4})const isSafeUrl = function\([\s\S]*?\n\1\};\n/);
    if (!r || !u) {
        return null;
    }
    // eslint-disable-next-line no-new-func
    return new Function('document', u[0] + r[0] + '\nreturn renderNextSteps;')(document);
};

/**
 * Run the text and safety checks against one lifted renderer; returns the number of failed checks.
 *
 * @param {Function} render
 * @param {Function} report check() or a silent counter
 * @returns {void}
 */
const textChecks = (render, report) => {
    const slot = new El('div');
    const calls = [];
    render(slot, data, strings, {respond: (a, r) => {
        calls.push([a.cmid, r]);
        return Promise.resolve({success: true, added: r === 'add'});
    }});
    const all = slot.all();
    report('nothing is written as HTML', all.every((e) => e.htmlWrites === 0));
    const links = all.filter((e) => e.tag === 'a');
    report('only the http(s) suggestion is a link', links.length === 1
        && links[0].href === 'https://example.invalid/mod/page/view.php?id=7', links.map((l) => l.href).join(','));
    report('the activity name is the link text, as text', links[0] && links[0].textContent === 'Review ' + evilName);
    report('the reason is text, after the "Why this:" label',
        slot.byClass('aica-quiz__next-step-reason')[0].textContent === 'Why this: In this quiz you missed 2 of 3 on "<b>CI</b>".');
    return {slot, calls};
};

// ---- 1. the real renderer -----------------------------------------------------
const render = lift(quizSrc);
check('renderNextSteps and isSafeUrl are defined in amd/src/quiz.js', !!render);
if (render) {
    const {slot, calls} = textChecks(render, check);
    const section = slot.children[0];
    check('a labelled section with a heading', section && section.tag === 'section'
        && section.attrs['aria-labelledby'] === slot.byClass('aica-quiz__next-steps-heading')[0].id);
    const status = slot.byClass('aica-quiz__next-steps-status')[0];
    check('a polite live region for results', status && status.attrs.role === 'status'
        && status.attrs['aria-live'] === 'polite');
    const adds = slot.byClass('aica-quiz__next-step-add');
    const dismisses = slot.byClass('aica-quiz__next-step-dismiss');
    check('every suggestion has add and dismiss buttons', adds.length === 3 && dismisses.length === 3);
    check('buttons are real buttons', adds.concat(dismisses).every((b) => b.tag === 'button' && b.type === 'button'));
    check('the add button names the activity for screen readers',
        adds[0].attrs['aria-label'] === 'Add to my study plan: ' + evilName);
    check('the dismiss button names the activity', dismisses[1].attrs['aria-label'] === 'Dismiss suggestion: Bad link');

    adds[0].click();
    dismisses[1].click();
    setTimeout(() => {
        check('add and dismiss go to the server with the right response',
            JSON.stringify(calls) === JSON.stringify([[7, 'add'], [8, 'dismiss']]), JSON.stringify(calls));
        check('add is acknowledged and not repeatable', adds[0].disabled && adds[0].textContent === strings.added);
        check('dismiss removes the card', slot.byClass('aica-quiz__next-step').length === 2);
        check('focus moves to the next suggestion', !!focused
            && focused === slot.byClass('aica-quiz__next-step')[1].querySelector('a, button'), focused && focused.className);
        check('the live region says the plan has not changed', status.textContent === strings.dismissed);

        // Planning off: no add button; dismiss stays.
        const noplan = new El('div');
        render(noplan, Object.assign({}, data, {canaddtoplan: false}), strings,
            {respond: () => Promise.resolve({})});
        check('no add button when study planning is off', noplan.byClass('aica-quiz__next-step-add').length === 0
            && noplan.byClass('aica-quiz__next-step-dismiss').length === 3);

        // The general option: labelled, no link, no add or dismiss; a practice button when offered.
        const gen = new El('div');
        let practiced = 0;
        render(gen, general, strings, {respond: () => Promise.resolve({}), onPractice: () => {
            practiced += 1;
        }});
        check('the general option is labelled as such', gen.byClass('aica-quiz__next-step-title')[0].textContent
            === 'General review');
        check('the general option has no link, add or dismiss', gen.all().every((e) => e.tag !== 'a')
            && gen.byClass('aica-quiz__next-step-add').length === 0
            && gen.byClass('aica-quiz__next-step-dismiss').length === 0);
        const practice = gen.byClass('aica-quiz__next-step-practice')[0];
        if (practice) {
            practice.click();
        }
        check('the general option offers another practice quiz', practice && practiced === 1);

        // Nothing to show.
        const empty = new El('div');
        check('nothing renders for no actions', render(empty, {enabled: true, actions: []}, strings, {}) === null
            && empty.children.length === 0);
        check('nothing renders when disabled', render(empty, {enabled: false, actions: data.actions}, strings, {}) === null
            && empty.children.length === 0);

        finish();
    }, 0);
} else {
    finish();
}

/**
 * Wiring, bundles, the planted defect, and the exit code.
 *
 * @returns {void}
 */
function finish() {
    // ---- 2. wiring ----------------------------------------------------------------
    check('the summary asks for suggestions only when the hooks are passed',
        /if \(nextSteps && typeof nextSteps\.fetch === 'function'\)/.test(quizSrc));
    check('a retake passes no hooks', /init\(container, state\.questions, topic, null, onExit\);/.test(quizSrc));
    check('only objective ids and right or wrong are sent',
        /out\.push\(\{\s*objectiveid: [^\n]+\n\s*correct: state\.answers\[i\] === q\.correct,\s*\}\);/.test(quizSrc));
    check('ui.js passes the hooks through', /Quiz\.init\(messagesContainer, questions, topic, onFinish, onExit, onAnswer, nextSteps\)/
        .test(uiSrc));
    check('chat.js passes the hooks to the first run', /\}, onQuizAnswer, quizNextSteps\);/.test(chatSrc)
        && /Repo\.getQuizNextSteps\(courseId, results\)/.test(chatSrc)
        && /Repo\.respondQuizNextStep\(courseId, action, response\)/.test(chatSrc));
    check('repository.js calls both web services',
        repoSrc.includes("methodname: 'local_ai_course_assistant_get_quiz_next_steps'")
        && repoSrc.includes("methodname: 'local_ai_course_assistant_respond_quiz_next_step'"));

    // ---- 3. built bundles ---------------------------------------------------------
    check('amd/build/quiz.min.js renders the section', quizBuild.includes('aica-quiz__next-steps')
        && quizBuild.includes('renderNextSteps'));
    check('amd/build/chat.min.js wires the hooks', chatBuild.includes('getQuizNextSteps')
        && chatBuild.includes('respondQuizNextStep'));
    check('amd/build/repository.min.js calls both services',
        repoBuild.includes('local_ai_course_assistant_get_quiz_next_steps')
        && repoBuild.includes('local_ai_course_assistant_respond_quiz_next_step'));
    check('amd/build/ui.min.js passes the hooks through', /\.init\([^)]*,[^)]*,[^)]*,[^)]*,[^)]*,[^)]*,[^)]*\)/
        .test(uiBuild));

    // ---- 4. a planted defect is caught ----------------------------------------------
    const planted = quizSrc.replace('reason.appendChild(document.createTextNode(action.reason));',
        'reason.innerHTML = action.reason;');
    let caught = 0;
    const plantedRender = planted !== quizSrc ? lift(planted) : null;
    if (plantedRender) {
        textChecks(plantedRender, (name, ok) => {
            if (!ok) {
                caught += 1;
            }
        });
    }
    check('planted defect is caught (reason written with innerHTML)', caught > 0);

    if (failures) {
        console.log('\n' + failures + ' check(s) failed');
        process.exit(1);
    }
    console.log('\nall next-steps checks passed');
}
