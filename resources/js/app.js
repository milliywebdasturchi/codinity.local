import './bootstrap';
import './search-modal';

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-toggle-password]');
    if (! button) return;
    const input = document.getElementById(button.dataset.togglePassword);
    if (input) input.type = input.type === 'password' ? 'text' : 'password';
});

// Settings hub: one panel at a time, chosen by the URL hash. Without JS every panel stays visible.
document.querySelectorAll('[data-settings]').forEach((root) => {
    const panels = [...root.querySelectorAll('[data-settings-panel]')];
    const links = [...root.querySelectorAll('[data-settings-link]')];
    if (panels.length === 0) return;

    const names = panels.map((panel) => panel.dataset.settingsPanel);
    let current = names[0];

    const show = (name) => {
        current = name;
        panels.forEach((panel) => { panel.hidden = panel.dataset.settingsPanel !== name; });
        links.forEach((link) => {
            if (link.dataset.settingsLink === name) link.setAttribute('aria-current', 'true');
            else link.removeAttribute('aria-current');
        });
    };
    const fromHash = () => {
        const name = decodeURIComponent(window.location.hash.slice(1));
        return names.includes(name) ? name : null;
    };

    // A panel with validation errors wins, so the person sees what went wrong.
    const failed = panels.find((panel) => panel.hasAttribute('data-settings-error'));
    show(failed ? failed.dataset.settingsPanel : (fromHash() ?? names[0]));
    if (failed && fromHash() !== current) {
        window.history.replaceState(null, '', `#${current}`);
    }

    window.addEventListener('hashchange', () => show(fromHash() ?? names[0]));

    // The shared profile form redirects back without a fragment; carrying it in the action keeps the open panel.
    root.querySelectorAll('form[data-settings-keep-panel]').forEach((form) => {
        form.addEventListener('submit', () => {
            form.action = `${form.action.split('#')[0]}#${current}`;
        });
    });
});

// Close <details data-dropdown> menus on outside click or Escape.
document.addEventListener('click', (event) => {
    document.querySelectorAll('details[data-dropdown][open]').forEach((el) => {
        if (!el.contains(event.target)) el.removeAttribute('open');
    });
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.querySelectorAll('details[data-dropdown][open]').forEach((el) => el.removeAttribute('open'));
    }
});

// Staff sidebar: collapse to icons on desktop (state kept in localStorage; the class is set early in <head>).
const sidebarCollapse = document.getElementById('sidebar-collapse');
if (sidebarCollapse) {
    const root = document.documentElement;
    // Group headings are hidden when collapsed, so every group must be open to show its icons.
    const openGroups = () => {
        if (root.classList.contains('sidebar-collapsed')) {
            document.querySelectorAll('details[data-group]').forEach((el) => { el.open = true; });
        }
    };
    openGroups();
    sidebarCollapse.addEventListener('click', () => {
        const collapsed = root.classList.toggle('sidebar-collapsed');
        try { localStorage.setItem('sidebar-collapsed', collapsed ? '1' : '0'); } catch (e) { /* ignore */ }
        openGroups();
    });
}