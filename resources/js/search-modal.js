// Global search modal: live results from /search/suggest. All text goes through textContent / DOM nodes (no innerHTML).
const modal = document.getElementById('search-modal');

if (modal) {
    const input = document.getElementById('search-modal-input');
    const status = document.getElementById('search-modal-status');
    const results = document.getElementById('search-modal-results');
    const body = document.getElementById('search-modal-body');
    const MIN = 2;
    const DELAY = 250;

    let timer = null;
    let controller = null;
    let lastFocus = null;
    let active = -1;
    let items = [];

    const isOpen = () => !modal.hidden;

    const setStatus = (text) => {
        status.textContent = text;
        status.hidden = text === '';
    };

    const clearResults = () => {
        results.replaceChildren();
        items = [];
        active = -1;
        input.removeAttribute('aria-activedescendant');
    };

    const cancel = () => {
        clearTimeout(timer);
        if (controller) controller.abort();
        controller = null;
    };

    const setActive = (index) => {
        if (items.length === 0) return;
        active = (index + items.length) % items.length;
        items.forEach((el, i) => {
            const on = i === active;
            el.setAttribute('aria-selected', on ? 'true' : 'false');
            el.classList.toggle('bg-stone-100', on);
        });
        input.setAttribute('aria-activedescendant', items[active].id);
        items[active].scrollIntoView({ block: 'nearest' });
    };

    // Wraps the matched part of the text in <mark>, building nodes so nothing is parsed as HTML.
    const highlight = (parent, text, term) => {
        const lower = text.toLowerCase();
        const needle = term.toLowerCase();
        let from = 0;
        let at = needle ? lower.indexOf(needle, from) : -1;
        while (at !== -1) {
            if (at > from) parent.append(document.createTextNode(text.slice(from, at)));
            const mark = document.createElement('mark');
            mark.className = 'rounded-sm bg-amber-100 px-0.5 text-stone-900';
            mark.textContent = text.slice(at, at + needle.length);
            parent.append(mark);
            from = at + needle.length;
            at = lower.indexOf(needle, from);
        }
        if (from < text.length) parent.append(document.createTextNode(text.slice(from)));
    };

    const render = (groups, term) => {
        clearResults();
        let n = 0;
        groups.forEach((group) => {
            const heading = document.createElement('p');
            heading.className = 'px-2.5 pb-1 pt-3 font-mono text-[11px] uppercase tracking-wider text-stone-500';
            heading.setAttribute('role', 'presentation');
            heading.textContent = group.label;
            results.append(heading);

            group.items.forEach((item) => {
                const link = document.createElement('a');
                link.href = item.url;
                link.id = `search-result-${n++}`;
                link.setAttribute('role', 'option');
                link.setAttribute('aria-selected', 'false');
                link.tabIndex = -1;
                link.className = 'flex items-baseline justify-between gap-3 rounded-md px-2.5 py-2 text-sm text-stone-800 hover:bg-stone-100';

                const title = document.createElement('span');
                title.className = 'min-w-0 break-words';
                highlight(title, item.title, term);
                link.append(title);

                if (item.subtitle) {
                    const sub = document.createElement('span');
                    sub.className = 'shrink-0 font-mono text-xs text-stone-500';
                    highlight(sub, item.subtitle, term);
                    link.append(sub);
                }

                link.addEventListener('mousemove', () => {
                    const i = items.indexOf(link);
                    if (i !== active) setActive(i);
                });
                results.append(link);
                items.push(link);
            });
        });
        setActive(0);
    };

    const run = async (term) => {
        cancel();
        controller = new AbortController();
        const { signal } = controller;
        setStatus(modal.dataset.loading);
        try {
            const response = await fetch(`${modal.dataset.url}?q=${encodeURIComponent(term)}`, {
                signal,
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const data = await response.json();
            if (signal.aborted) return;
            if (data.groups.length === 0) {
                clearResults();
                setStatus(modal.dataset.empty);
            } else {
                setStatus('');
                render(data.groups, term);
                body.scrollTop = 0;
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
            clearResults();
            setStatus(modal.dataset.error);
        }
    };

    const onInput = () => {
        const term = input.value.trim();
        cancel();
        clearResults();
        if (term.length < MIN) {
            setStatus(modal.dataset.hint);
            return;
        }
        setStatus(modal.dataset.loading);
        timer = setTimeout(() => run(term), DELAY);
    };

    const open = () => {
        if (isOpen()) return;
        lastFocus = document.activeElement;
        document.querySelectorAll('details[data-dropdown][open]').forEach((el) => el.removeAttribute('open'));
        modal.hidden = false;
        document.documentElement.style.overflow = 'hidden';
        input.value = '';
        clearResults();
        setStatus(modal.dataset.hint);
        input.focus();
    };

    const close = () => {
        if (!isOpen()) return;
        cancel();
        modal.hidden = true;
        document.documentElement.style.overflow = '';
        if (lastFocus && typeof lastFocus.focus === 'function' && document.contains(lastFocus)) lastFocus.focus();
    };

    input.addEventListener('input', onInput);

    modal.addEventListener('click', (event) => {
        if (event.target.closest('[data-search-close]')) close();
    });

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-search-open]')) {
            event.preventDefault();
            open();
        }
    });

    document.addEventListener('keydown', (event) => {
        const typing = event.target.closest && event.target.closest('input, textarea, select, [contenteditable=""], [contenteditable="true"]');

        if ((event.ctrlKey || event.metaKey) && !event.altKey && event.key.toLowerCase() === 'k') {
            event.preventDefault();
            isOpen() ? close() : open();
            return;
        }
        if (event.key === '/' && !isOpen() && !typing && !event.ctrlKey && !event.metaKey && !event.altKey) {
            event.preventDefault();
            open();
            return;
        }
        if (!isOpen()) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            close();
        } else if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActive(active + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActive(active - 1);
        } else if (event.key === 'Enter' && event.target === input) {
            if (items[active]) {
                event.preventDefault();
                window.location.href = items[active].href;
            }
        } else if (event.key === 'Tab') {
            // Keep focus inside the dialog.
            const focusable = [...modal.querySelectorAll('input, button, a[href]')].filter((el) => el.tabIndex !== -1 || el === input);
            if (focusable.length === 0) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            } else if (!modal.contains(document.activeElement)) {
                event.preventDefault();
                first.focus();
            }
        }
    });
}
