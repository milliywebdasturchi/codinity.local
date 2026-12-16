/*
 * Challenge management form: language tabs and add/remove rows for tests.
 * Loaded only by challenges/manage/form. Without JS every language block and one empty test row stay visible.
 */

// Language tabs: one block at a time.
document.querySelectorAll('[data-lang-tabs]').forEach((root) => {
    const buttons = [...root.querySelectorAll('[data-lang-tab]')];
    const panels = [...root.querySelectorAll('[data-lang-panel]')];
    if (buttons.length === 0) return;

    const select = (name) => {
        buttons.forEach((button) => {
            const active = button.dataset.langTab === name;
            button.setAttribute('aria-selected', active ? 'true' : 'false');
            button.setAttribute('tabindex', active ? '0' : '-1');
        });
        panels.forEach((panel) => { panel.hidden = panel.dataset.langPanel !== name; });
    };

    // The first tab with a validation error wins, then the first filled one.
    const failed = panels.find((panel) => panel.querySelector('[data-has-error]'));
    const filled = buttons.find((button) => button.dataset.filled === '1');
    select(failed ? failed.dataset.langPanel : (filled ?? buttons[0]).dataset.langTab);

    buttons.forEach((button) => button.addEventListener('click', () => select(button.dataset.langTab)));

    // A dot on the tab tells whether the language has any code in it.
    const refresh = (panel) => {
        const dot = root.querySelector(`[data-lang-dot="${panel.dataset.langPanel}"]`);
        if (! dot) return;
        const any = [...panel.querySelectorAll('textarea')].some((area) => area.value.trim() !== '');
        dot.classList.toggle('hidden', ! any);
    };
    panels.forEach((panel) => {
        panel.addEventListener('input', () => refresh(panel));
        refresh(panel);
    });
});

// Tests: rows can be added and removed.
document.querySelectorAll('[data-test-rows]').forEach((root) => {
    const list = root.querySelector('[data-test-list]');
    const template = root.querySelector('template[data-test-template]');
    const addButton = root.querySelector('[data-test-add]');
    if (! list || ! template || ! addButton) return;

    let next = Number(root.dataset.nextIndex || list.children.length);

    const renumber = () => {
        [...list.querySelectorAll('[data-test-row]')].forEach((row, index) => {
            const label = row.querySelector('[data-test-number]');
            if (label) label.textContent = String(index + 1);
        });
    };

    const addRow = () => {
        const html = template.innerHTML.replaceAll('__INDEX__', String(next++));
        const holder = document.createElement('div');
        holder.innerHTML = html.trim();
        const row = holder.firstElementChild;
        list.append(row);
        renumber();
        const first = row.querySelector('textarea');
        if (first) first.focus();
    };

    addButton.addEventListener('click', addRow);
    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-test-remove]');
        if (! button) return;
        button.closest('[data-test-row]').remove();
        renumber();
    });
    renumber();
});
