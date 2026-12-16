/*
 * Challenge workspace: description + code editor + run/submit, in two resizable panes.
 * Loaded only by challenges/show. Everything the server sends is inserted with textContent.
 */
import { EditorView, basicSetup } from 'codemirror';
import { EditorState, Compartment, Prec } from '@codemirror/state';
import { keymap } from '@codemirror/view';
import { indentWithTab } from '@codemirror/commands';
import { HighlightStyle, syntaxHighlighting, indentUnit } from '@codemirror/language';
import { tags as t } from '@lezer/highlight';

const root = document.getElementById('ws');
const configNode = document.getElementById('ws-config');

if (root && configNode) {
    start(root, JSON.parse(configNode.textContent));
}

function start(root, cfg) {
    const T = cfg.strings;
    const $ = (id) => document.getElementById(id);
    const fmt = (text, vars) => String(text).replace(/:(\w+)/g, (match, key) => (key in vars ? vars[key] : match));
    const isPhone = () => window.matchMedia('(max-width: 1023px)').matches;

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = text;
        return node;
    }

    const store = {
        get(key) { try { return window.localStorage.getItem(key); } catch (e) { return null; } },
        set(key, value) { try { window.localStorage.setItem(key, value); } catch (e) { /* storage may be blocked */ } },
        remove(key) { try { window.localStorage.removeItem(key); } catch (e) { /* ignore */ } },
    };

    // ---- Editor theme: white, warm stone gutter, amber keywords --------------------------------------

    const warmTheme = EditorView.theme({
        '&': { height: '100%', fontSize: '13px', backgroundColor: '#ffffff', color: '#1c1917' },
        '.cm-scroller': { fontFamily: '"JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, Consolas, monospace', lineHeight: '1.65', overflow: 'auto' },
        '.cm-content': { caretColor: '#0c0a09', padding: '8px 0' },
        '.cm-cursor, .cm-dropCursor': { borderLeftColor: '#0c0a09' },
        '.cm-gutters': { backgroundColor: '#fafaf9', color: '#a8a29e', border: 'none', borderRight: '1px solid #e7e5e4' },
        '.cm-activeLine': { backgroundColor: '#fafaf9' },
        '.cm-activeLineGutter': { backgroundColor: '#f5f5f4', color: '#44403c' },
        '&.cm-focused > .cm-scroller > .cm-selectionLayer .cm-selectionBackground, .cm-selectionBackground, .cm-content ::selection': { backgroundColor: '#fde68a99' },
        '&.cm-focused .cm-matchingBracket': { backgroundColor: '#fef3c7', outline: '1px solid #fcd34d' },
        '.cm-selectionMatch': { backgroundColor: '#f5f5f4' },
        '.cm-tooltip': { border: '1px solid #e7e5e4', backgroundColor: '#ffffff' },
    }, { dark: false });

    const warmHighlight = HighlightStyle.define([
        { tag: [t.keyword, t.controlKeyword, t.operatorKeyword, t.modifier, t.definitionKeyword, t.moduleKeyword], color: '#b45309', fontWeight: '600' },
        { tag: [t.string, t.special(t.string), t.regexp], color: '#57534e' },
        { tag: [t.number, t.bool, t.null, t.atom], color: '#92400e' },
        { tag: [t.comment, t.lineComment, t.blockComment], color: '#a8a29e', fontStyle: 'italic' },
        { tag: [t.function(t.variableName), t.function(t.propertyName), t.definition(t.variableName), t.definition(t.propertyName)], color: '#0c0a09', fontWeight: '600' },
        { tag: [t.className, t.typeName, t.namespace], color: '#44403c', fontWeight: '600' },
        { tag: [t.propertyName, t.attributeName], color: '#44403c' },
        { tag: [t.operator, t.punctuation, t.bracket, t.separator], color: '#78716c' },
        { tag: [t.meta, t.processingInstruction], color: '#92400e' },
        { tag: t.invalid, color: '#b91c1c' },
    ]);

    const languageLoaders = {
        javascript: () => import('@codemirror/lang-javascript').then((m) => m.javascript()),
        python: () => import('@codemirror/lang-python').then((m) => m.python()),
        php: () => import('@codemirror/lang-php').then((m) => m.php({ plain: true })),
        java: () => import('@codemirror/lang-java').then((m) => m.java()),
        cpp: () => import('@codemirror/lang-cpp').then((m) => m.cpp()),
    };
    const languageCache = {};
    function loadLanguage(key) {
        if (! languageLoaders[key]) return Promise.resolve([]);
        languageCache[key] = languageCache[key] || languageLoaders[key]().catch(() => []);
        return languageCache[key];
    }

    // ---- Tabs ----------------------------------------------------------------------------------------

    function toggle(panel, show) {
        panel.classList.toggle('hidden', ! show);
        if (panel.dataset.display) panel.classList.toggle(panel.dataset.display, show);
    }

    function bindTabs(buttonAttr, panelAttr, onChange) {
        const buttons = [...root.querySelectorAll(`[${buttonAttr}]`)];
        const panels = [...root.querySelectorAll(`[${panelAttr}]`)];
        function select(name) {
            buttons.forEach((b) => b.setAttribute('aria-selected', b.getAttribute(buttonAttr) === name ? 'true' : 'false'));
            panels.forEach((p) => toggle(p, p.getAttribute(panelAttr) === name));
            if (onChange) onChange(name);
        }
        buttons.forEach((b) => b.addEventListener('click', () => select(b.getAttribute(buttonAttr))));
        return select;
    }

    const selectLeftTab = bindTabs('data-ltab-btn', 'data-ltab');
    const selectBottomTab = bindTabs('data-btab-btn', 'data-btab');

    let editor = null;
    const mobileButtons = [...root.querySelectorAll('[data-mtab-btn]')];
    function selectMobileTab(name) {
        root.dataset.mtab = name;
        mobileButtons.forEach((b) => b.setAttribute('aria-selected', b.dataset.mtabBtn === name ? 'true' : 'false'));
        if (editor) editor.requestMeasure();
    }
    mobileButtons.forEach((b) => b.addEventListener('click', () => selectMobileTab(b.dataset.mtabBtn)));

    // ---- Resizable panes (desktop) -------------------------------------------------------------------

    function setupSplit(handle, options) {
        if (! handle) return;
        const saved = parseFloat(store.get(options.storageKey));
        const apply = (pct) => root.style.setProperty(options.variable, `${pct}%`);
        const clamp = (pct) => Math.min(options.max, Math.max(options.min, pct));
        let current = Number.isFinite(saved) ? clamp(saved) : null;
        if (current !== null) apply(current);

        handle.addEventListener('pointerdown', (event) => {
            if (event.button !== 0) return;
            event.preventDefault();
            handle.setPointerCapture(event.pointerId);
            document.body.classList.add('ws-dragging');
            document.body.style.cursor = options.cursor;
        });
        handle.addEventListener('pointermove', (event) => {
            if (! handle.hasPointerCapture(event.pointerId)) return;
            current = clamp(options.measure(event));
            apply(current);
        });
        const finish = (event) => {
            if (! handle.hasPointerCapture(event.pointerId)) return;
            handle.releasePointerCapture(event.pointerId);
            document.body.classList.remove('ws-dragging');
            document.body.style.cursor = '';
            if (current !== null) store.set(options.storageKey, String(Math.round(current * 10) / 10));
        };
        handle.addEventListener('pointerup', finish);
        handle.addEventListener('pointercancel', finish);
        handle.addEventListener('keydown', (event) => {
            const step = { [options.keys[0]]: -2, [options.keys[1]]: 2 }[event.key];
            if (! step) return;
            event.preventDefault();
            const start = current ?? options.fallback();
            current = clamp(start + step);
            apply(current);
            store.set(options.storageKey, String(current));
        });
    }

    const body = $('ws-body');
    const rightColumn = root.querySelector('.ws-right');
    setupSplit($('ws-vsplit'), {
        variable: '--ws-left', storageKey: 'codinity:ws:left', min: 25, max: 70, cursor: 'col-resize', keys: ['ArrowLeft', 'ArrowRight'],
        fallback: () => 45,
        measure: (event) => {
            const rect = body.getBoundingClientRect();
            return ((event.clientX - rect.left - 8) / (rect.width - 16)) * 100;
        },
    });
    setupSplit($('ws-hsplit'), {
        variable: '--ws-code', storageKey: 'codinity:ws:code', min: 20, max: 80, cursor: 'row-resize', keys: ['ArrowUp', 'ArrowDown'],
        fallback: () => 60,
        measure: (event) => {
            const rect = rightColumn.getBoundingClientRect();
            return ((event.clientY - rect.top) / rect.height) * 100;
        },
    });

    // ---- Solved mark ---------------------------------------------------------------------------------

    function setSolved(solved) {
        $('ws-solved').classList.toggle('flex', solved);
        $('ws-solved').classList.toggle('hidden', ! solved);
        $('ws-unsolved').classList.toggle('hidden', solved);
        $('ws-unsolved').classList.toggle('block', ! solved);
    }

    // ---- Result rendering ----------------------------------------------------------------------------

    const resultBox = $('ws-result');
    const formatMemory = (kb) => (kb >= 1024 ? `${(kb / 1024).toFixed(1)} MB` : `${kb} KB`);
    const statusLabel = (status) => (status === 'ok' ? T.ws_status_ok : (T[`submission_status_${status}`] || status));
    const statusTone = (status) => {
        if (status === 'accepted' || status === 'ok') return 'good';
        if (status === 'pending') return 'wait';
        if (status === 'review') return 'neutral'; // old, never checked automatically
        return 'bad';
    };
    const toneText = { good: 'text-emerald-700', wait: 'text-amber-700', bad: 'text-red-700', neutral: 'text-stone-700' };
    const toneChip = { good: 'chip chip-success', wait: 'chip chip-peach', bad: 'chip chip-danger', neutral: 'chip' };

    function note(tone, text) {
        const classes = {
            good: 'rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800',
            wait: 'rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900',
            bad: 'rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800',
        };
        return el('p', classes[tone], text);
    }

    function monoBlock(label, text) {
        const wrap = el('div');
        wrap.append(el('p', 'font-mono text-[11px] uppercase tracking-wider text-stone-500', label));
        wrap.append(el('pre', 'mt-1 max-h-40 overflow-auto whitespace-pre-wrap break-words rounded-md border border-stone-200 bg-stone-50 p-2 font-mono text-[13px] leading-6 text-stone-900', text === '' ? ' ' : text));
        return wrap;
    }

    function codeBlock(label, text) {
        const wrap = el('div');
        wrap.append(el('p', 'font-mono text-[11px] uppercase tracking-wider text-stone-500', label));
        wrap.append(el('pre', 'code-panel mt-1 max-h-48 whitespace-pre !rounded-md !p-3 !leading-6', text));
        return wrap;
    }

    function header(status, extra) {
        const tone = statusTone(status);
        const row = el('div', 'flex flex-wrap items-baseline gap-x-4 gap-y-1');
        row.append(el('h3', `text-lg font-semibold ${toneText[tone]}`, statusLabel(status)));
        const meta = el('div', 'flex flex-wrap items-center gap-x-4 gap-y-1 font-mono text-xs text-stone-500');
        if (extra.total) meta.append(el('span', '', fmt(T.submission_tests_passed, { passed: extra.passed, total: extra.total })));
        if (extra.runtime !== null && extra.runtime !== undefined) meta.append(el('span', '', `${T.ws_runtime}: ${extra.runtime} ms`));
        if (extra.memory !== null && extra.memory !== undefined) meta.append(el('span', '', `${T.ws_memory}: ${formatMemory(extra.memory)}`));
        row.append(meta);
        return row;
    }

    function caseCard(result, title) {
        const tone = result.passed ? 'good' : statusTone(result.status);
        const card = el('div', 'rounded-lg border border-stone-200 p-3');
        const top = el('div', 'flex flex-wrap items-center gap-2');
        top.append(el('span', 'text-sm font-medium text-stone-950', title));
        top.append(el('span', toneChip[tone], statusLabel(result.passed ? 'accepted' : result.status)));
        if (result.runtime_ms !== null && result.runtime_ms !== undefined) top.append(el('span', 'font-mono text-xs text-stone-500', `${result.runtime_ms} ms`));
        card.append(top);
        const grid = el('div', 'mt-3 space-y-2');
        grid.append(monoBlock(T.ws_input, result.input ?? ''));
        grid.append(monoBlock(T.ws_expected, result.expected ?? ''));
        grid.append(monoBlock(T.ws_actual, result.actual ?? ''));
        if (result.stderr) grid.append(codeBlock(T.ws_stderr, result.stderr));
        card.append(grid);
        return card;
    }

    function showResult(nodes) {
        resultBox.replaceChildren(...nodes);
        selectBottomTab('result');
        if (isPhone()) selectMobileTab('result');
    }

    function showMessage(tone, text, extraNode) {
        const nodes = [note(tone, text)];
        if (extraNode) nodes.push(extraNode);
        showResult(nodes);
    }

    // A hidden test: only its number and verdict, never its data.
    function hiddenCard(result) {
        const tone = result.passed ? 'good' : statusTone(result.status);
        const card = el('div', 'flex flex-wrap items-center gap-2 rounded-lg border border-stone-200 p-3');
        card.append(el('span', 'text-sm font-medium text-stone-950', fmt(T.ws_hidden_case, { number: result.index })));
        card.append(el('span', toneChip[tone], statusLabel(result.passed ? 'accepted' : result.status)));
        if (result.runtime_ms !== null && result.runtime_ms !== undefined) card.append(el('span', 'font-mono text-xs text-stone-500', `${result.runtime_ms} ms`));
        return card;
    }

    function renderRun(data) {
        const nodes = [];
        if (data.custom) {
            nodes.push(header(data.status, { runtime: data.runtime_ms, memory: data.memory_kb }));
            if (data.compile_output) nodes.push(codeBlock(T.ws_compile_output, data.compile_output));
            nodes.push(monoBlock(T.ws_stdout, data.stdout || ''));
            if (data.stderr) nodes.push(codeBlock(T.ws_stderr, data.stderr));
        } else {
            nodes.push(header(data.status, { passed: data.passed, total: data.total, runtime: data.runtime_ms, memory: data.memory_kb }));
            if (data.all_passed) {
                nodes.push(note('good', fmt(data.already_solved ? T.ws_run_passed_solved : T.ws_run_passed, { total: data.total })));
            }
            if (data.compile_output) nodes.push(codeBlock(T.ws_compile_output, data.compile_output));
            (data.results || []).forEach((result) => nodes.push(result.hidden
                ? hiddenCard(result)
                : caseCard(result, fmt(T.ws_case, { number: result.index }))));
        }
        const wrapper = el('div', 'space-y-4');
        wrapper.append(...nodes);
        showResult([wrapper]);
    }

    function renderSubmit(data) {
        const sub = data.submission;
        const wrapper = el('div', 'space-y-4');
        wrapper.append(header(sub.status, { passed: sub.passed_tests, total: sub.total_tests, runtime: sub.runtime_ms, memory: sub.memory_kb }));

        if (sub.status === 'accepted') {
            wrapper.append(note('good', data.xp_awarded > 0 ? fmt(T.ws_xp_awarded, { xp: data.xp_awarded }) : T.ws_accepted));
        } else {
            const details = sub.details || {};
            if (details.compile_output) wrapper.append(codeBlock(T.ws_compile_output, details.compile_output));
            if (details.failed_test && details.is_sample) {
                wrapper.append(caseCard({ passed: false, status: sub.status, input: details.input, expected: details.expected, actual: details.actual, stderr: details.stderr }, fmt(T.ws_case, { number: details.failed_test })));
            } else if (details.failed_test) {
                wrapper.append(note('bad', fmt(T.ws_hidden_test_failed, { number: details.failed_test })));
                if (details.stderr) wrapper.append(codeBlock(T.ws_stderr, details.stderr));
            }
        }
        showResult([wrapper]);
    }

    function renderError(response, data) {
        if (response === null) return showMessage('bad', T.ws_network_error);
        if (response.status === 419 || response.status === 401) return showMessage('bad', T.ws_session_expired);
        if (response.status === 429) return showMessage('bad', T.ws_rate_limited);

        if (data && data.error === 'not_configured') return showMessage('wait', T.ws_not_configured);

        let text = data && data.message ? data.message : T.ws_network_error;
        if (data && data.errors) {
            const first = Object.values(data.errors)[0];
            if (Array.isArray(first) && first[0]) text = first[0];
        }
        let link = null;
        if (data && data.redirect) {
            link = el('a', 'link-arrow mt-3', data.redirect);
            link.href = data.redirect;
        }
        return showMessage('bad', text, link);
    }

    // ---- Sample cases / custom input -----------------------------------------------------------------

    const casesBox = $('ws-cases');
    const caseView = $('ws-case-view');
    const customInput = $('ws-custom-input');
    const samples = cfg.samples || [];
    let selectedCase = 0;

    function renderCases() {
        casesBox.replaceChildren();
        const labels = samples.map((sample, index) => fmt(T.ws_case, { number: index + 1 }));
        labels.push(T.ws_custom_input);
        labels.forEach((label, index) => {
            const button = el('button', '', label);
            button.type = 'button';
            button.className = index === selectedCase
                ? 'inline-flex h-8 items-center rounded-md border border-stone-900 bg-stone-900 px-3 text-xs font-medium text-stone-50'
                : 'inline-flex h-8 items-center rounded-md border border-stone-200 bg-white px-3 text-xs font-medium text-stone-700 transition hover:bg-stone-100';
            button.setAttribute('aria-pressed', index === selectedCase ? 'true' : 'false');
            button.addEventListener('click', () => { selectedCase = index; renderCases(); });
            casesBox.append(button);
        });

        const isCustom = selectedCase === samples.length;
        customInput.classList.toggle('hidden', ! isCustom);
        caseView.replaceChildren();
        if (isCustom) {
            if (samples.length === 0) caseView.append(el('p', 'text-sm text-stone-500', T.ws_no_samples));
        } else {
            caseView.append(monoBlock(T.ws_input, samples[selectedCase].input));
            caseView.append(monoBlock(T.ws_expected, samples[selectedCase].expected));
        }
    }
    renderCases();

    // ---- Code editor ---------------------------------------------------------------------------------

    const languageKeys = Object.keys(cfg.languages);
    const editorHost = $('ws-editor');
    const languageSelect = $('ws-language');
    const saveState = $('ws-save-state');
    const cursorState = $('ws-cursor');

    if (editorHost && languageKeys.length > 0) {
        const codeKey = (language) => `codinity:challenge:${cfg.challengeId}:${language}`;
        const langKey = `codinity:challenge:${cfg.challengeId}:lang`;
        const starterOf = (language) => (cfg.languages[language] ? cfg.languages[language].starter : '');
        const loadCode = (language) => {
            const saved = store.get(codeKey(language));
            return saved !== null ? saved : starterOf(language);
        };

        const storedLanguage = store.get(langKey);
        let current = languageKeys.includes(storedLanguage) ? storedLanguage : languageKeys[0];
        languageSelect.value = current;

        const languageSlot = new Compartment();
        let saveTimer = null;

        const runShortcut = (kind) => () => { send(kind); return true; };

        editor = new EditorView({
            parent: editorHost,
            state: EditorState.create({
                doc: loadCode(current),
                extensions: [
                    basicSetup,
                    indentUnit.of('    '),
                    warmTheme,
                    syntaxHighlighting(warmHighlight),
                    languageSlot.of([]),
                    Prec.highest(keymap.of([
                        { key: 'Mod-Shift-Enter', run: runShortcut('submit') },
                        { key: 'Mod-Enter', run: runShortcut('run') },
                    ])),
                    keymap.of([indentWithTab]),
                    EditorView.contentAttributes.of({ 'aria-label': 'Code', spellcheck: 'false' }),
                    EditorView.updateListener.of((update) => {
                        if (update.docChanged) scheduleSave();
                        if (update.docChanged || update.selectionSet) updateCursor(update.state);
                    }),
                ],
            }),
        });

        function applyEditorLanguage(language) {
            loadLanguage(language).then((extension) => {
                if (current === language) editor.dispatch({ effects: languageSlot.reconfigure(extension) });
            });
        }
        applyEditorLanguage(current);

        function updateCursor(state) {
            const head = state.selection.main.head;
            const line = state.doc.lineAt(head);
            cursorState.textContent = fmt(T.ws_cursor, { line: line.number, column: head - line.from + 1 });
        }

        function setSaveText(text) { saveState.textContent = text; }

        function scheduleSave() {
            setSaveText(T.ws_saving);
            window.clearTimeout(saveTimer);
            saveTimer = window.setTimeout(flushSave, 400);
        }

        function flushSave() {
            window.clearTimeout(saveTimer);
            saveTimer = null;
            const code = editor.state.doc.toString();
            if (code === starterOf(current)) store.remove(codeKey(current));
            else store.set(codeKey(current), code);
            setSaveText(T.ws_saved);
        }

        function replaceDocument(code) {
            editor.dispatch({ changes: { from: 0, to: editor.state.doc.length, insert: code }, selection: { anchor: 0 }, scrollIntoView: true });
        }

        function switchLanguage(language, code) {
            flushSave();
            current = language;
            languageSelect.value = language;
            store.set(langKey, language);
            replaceDocument(code !== undefined ? code : loadCode(language));
            flushSave();
            applyEditorLanguage(language);
        }

        languageSelect.addEventListener('change', () => switchLanguage(languageSelect.value));

        $('ws-reset').addEventListener('click', () => {
            if (! window.confirm(T.ws_reset_confirm)) return;
            store.remove(codeKey(current));
            replaceDocument(starterOf(current));
            flushSave();
            editor.focus();
        });

        window.addEventListener('pagehide', () => { if (saveTimer !== null) flushSave(); });

        editor.loadSubmission = (language, code) => {
            if (cfg.languages[language]) {
                switchLanguage(language, code);
            } else {
                replaceDocument(code);
                flushSave();
            }
            if (isPhone()) selectMobileTab('code');
            setSaveText(T.ws_loaded);
            window.setTimeout(() => setSaveText(T.ws_saved), 1800);
        };
        editor.currentLanguage = () => current;
    }

    // ---- Run / Submit --------------------------------------------------------------------------------

    const runButton = $('ws-run');
    const submitButton = $('ws-submit');
    const csrf = document.querySelector('meta[name="csrf-token"]');
    let busy = false;

    function setBusy(active, button) {
        busy = active;
        [runButton, submitButton].forEach((b) => {
            if (! b) return;
            b.disabled = active;
            b.classList.toggle('opacity-60', active);
            b.classList.toggle('pointer-events-none', active);
            const spinning = active && b === button;
            b.querySelector('[data-icon]').classList.toggle('hidden', spinning);
            b.querySelector('[data-spinner]').classList.toggle('hidden', ! spinning);
        });
    }

    async function send(kind) {
        if (busy || ! cfg.authed || ! editor) return;

        const button = kind === 'run' ? runButton : submitButton;
        const body = { language: editor.currentLanguage(), code: editor.state.doc.toString() };
        if (kind === 'run' && selectedCase === samples.length && customInput.value.trim() !== '') body.input = customInput.value;

        setBusy(true, button);
        showResult([el('p', 'flex items-center gap-2 text-sm text-stone-500', T.ws_running)]);

        let response = null;
        let data = null;
        try {
            response = await fetch(cfg.urls[kind], {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf ? csrf.content : '',
                },
                body: JSON.stringify(body),
            });
            try { data = await response.json(); } catch (e) { data = null; }
        } catch (e) {
            response = null;
        }

        try {
            if (response === null || ! response.ok && ! (data && data.ok)) {
                renderError(response, data);
            } else if (kind === 'run') {
                renderRun(data);
            } else {
                renderSubmit(data);
                addSubmission(data.submission, body.code);
                if (data.submission.status === 'accepted') setSolved(true);
            }
        } finally {
            setBusy(false);
        }
    }

    if (runButton) runButton.addEventListener('click', () => send('run'));
    if (submitButton) submitButton.addEventListener('click', () => send('submit'));

    document.addEventListener('keydown', (event) => {
        if (event.defaultPrevented || event.key !== 'Enter' || ! (event.ctrlKey || event.metaKey)) return;
        event.preventDefault();
        send(event.shiftKey ? 'submit' : 'run');
    });

    // ---- "My solutions" ------------------------------------------------------------------------------

    const submissions = new Map((cfg.submissions || []).map((item) => [item.id, item]));
    const subItems = $('ws-sub-items');
    const subList = $('ws-sub-list');
    const subDetail = $('ws-sub-detail');
    const subEmpty = $('ws-sub-empty');
    let viewer = null;
    let openedId = null;

    function toLocalDate(iso) {
        const d = new Date(iso);
        const pad = (n) => String(n).padStart(2, '0');
        return `${pad(d.getDate())}.${pad(d.getMonth() + 1)}.${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
    }

    function addSubmission(sub, code) {
        const item = {
            id: sub.id,
            version: sub.version,
            language: sub.language,
            language_label: cfg.languageLabels[sub.language] || sub.language,
            status: sub.status,
            status_label: statusLabel(sub.status),
            passed: sub.passed_tests,
            total: sub.total_tests,
            runtime_ms: sub.runtime_ms,
            memory_kb: sub.memory_kb,
            date: toLocalDate(sub.submitted_at),
            code,
        };
        submissions.set(item.id, item);

        const li = el('li');
        li.dataset.subItem = item.id;
        const button = el('button', 'flex w-full flex-wrap items-center gap-x-3 gap-y-1 px-4 py-3 text-left transition hover:bg-stone-50');
        button.type = 'button';
        button.dataset.subOpen = item.id;
        button.append(el('span', toneChip[statusTone(item.status)], item.status_label));
        button.append(el('span', 'font-mono text-xs text-stone-700', item.language_label));
        if (item.runtime_ms !== null) button.append(el('span', 'font-mono text-xs text-stone-500', `${item.runtime_ms} ms`));
        if (item.memory_kb !== null) button.append(el('span', 'font-mono text-xs text-stone-500', formatMemory(item.memory_kb)));
        button.append(el('time', 'ml-auto font-mono text-xs text-stone-500', item.date));
        li.append(button);
        subItems.prepend(li);
        subEmpty.classList.add('hidden');
    }

    const viewerSlot = new Compartment();

    function ensureViewer() {
        if (viewer) return viewer;
        viewer = new EditorView({
            parent: $('ws-sub-code'),
            state: EditorState.create({
                doc: '',
                extensions: [
                    basicSetup,
                    warmTheme,
                    syntaxHighlighting(warmHighlight),
                    viewerSlot.of([]),
                    EditorState.readOnly.of(true),
                    EditorView.editable.of(false),
                ],
            }),
        });
        return viewer;
    }

    function openSubmission(id) {
        const item = submissions.get(id);
        if (! item) return;
        openedId = id;
        toggle(subList, false);
        toggle(subDetail, true);

        $('ws-sub-title').textContent = fmt(T.submission_version, { version: item.version });
        $('ws-sub-meta').textContent = `${item.status_label} · ${item.language_label}`;

        const view = ensureViewer();
        view.dispatch({ changes: { from: 0, to: view.state.doc.length, insert: item.code || '' } });
        loadLanguage(item.language).then((extension) => {
            if (openedId === id) view.dispatch({ effects: viewerSlot.reconfigure(extension) });
        });
    }
    function closeSubmission() {
        openedId = null;
        toggle(subDetail, false);
        toggle(subList, true);
    }

    subItems.addEventListener('click', (event) => {
        const button = event.target.closest('[data-sub-open]');
        if (button) openSubmission(Number(button.dataset.subOpen));
    });
    $('ws-sub-back').addEventListener('click', closeSubmission);
    $('ws-sub-load').addEventListener('click', () => {
        const item = submissions.get(openedId);
        if (! item || ! editor) return;
        editor.loadSubmission(item.language, item.code || '');
    });
    document.querySelector('[data-ltab-btn="subs"]').addEventListener('click', closeSubmission);
}
