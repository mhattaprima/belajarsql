import { initProgressSync, recordLastLesson } from './progress.js';
import { initExerciseWorkbench, initPlaygroundWorkbench, highlightSql } from './workbench.js';

function initDrawers() {
    document.querySelectorAll('[data-drawer-trigger]').forEach((trigger) => {
        const targetId = trigger.getAttribute('aria-controls');
        if (!targetId) return;
        const drawer = document.getElementById(targetId);
        if (!drawer) return;

        const backdrop = drawer.querySelector('[data-drawer-backdrop]');
        const closeBtns = drawer.querySelectorAll('[data-drawer-close]');

        function openDrawer() {
            drawer.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            const firstFocusable = drawer.querySelector(
                'button:not([disabled]), a[href], input, select, summary, [tabindex]:not([tabindex="-1"])'
            );
            if (firstFocusable) firstFocusable.focus();
            document.addEventListener('keydown', onKeydown);
        }

        function closeDrawer() {
            drawer.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            document.removeEventListener('keydown', onKeydown);
            trigger.focus();
        }

        function onKeydown(e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                closeDrawer();
            }
        }

        trigger.addEventListener('click', () => {
            if (drawer.hidden) {
                openDrawer();
            } else {
                closeDrawer();
            }
        });

        if (backdrop) backdrop.addEventListener('click', closeDrawer);
        closeBtns.forEach((btn) => btn.addEventListener('click', closeDrawer));
    });
}

function initSidebarToggle() {
    const toggleBtn = document.querySelector('[data-sidebar-toggle]');
    const sidebar = document.querySelector('[data-desktop-sidebar]');
    if (!toggleBtn || !sidebar) return;

    toggleBtn.addEventListener('click', () => {
        const isHidden = sidebar.classList.toggle('xl:hidden');
        toggleBtn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
        const label = toggleBtn.querySelector('[data-sidebar-toggle-label]');
        if (label) {
            label.textContent = isHidden ? 'Tampilkan Modul' : 'Sembunyikan Modul';
        }
    });
}

function initAriaTabs() {
    document.querySelectorAll('[data-tablist]').forEach((tablist) => {
        const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
        if (tabs.length === 0) return;

        function activateTab(tab, moveFocus = false) {
            tabs.forEach((t) => {
                const selected = t === tab;
                t.setAttribute('aria-selected', selected ? 'true' : 'false');
                t.setAttribute('tabindex', selected ? '0' : '-1');
                const panelId = t.getAttribute('aria-controls');
                if (panelId) {
                    const panel = document.getElementById(panelId);
                    if (panel) {
                        panel.hidden = !selected;
                    }
                }
            });
            if (moveFocus) tab.focus();
            tab.dispatchEvent(new CustomEvent('belajarsql:tab-activated', {
                bubbles: true,
                detail: { tabId: tab.id || '' },
            }));
        }

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => activateTab(tab, false));
            tab.addEventListener('keydown', (e) => {
                let nextIndex = null;
                if (e.key === 'ArrowRight') nextIndex = (index + 1) % tabs.length;
                if (e.key === 'ArrowLeft') nextIndex = (index - 1 + tabs.length) % tabs.length;
                if (e.key === 'Home') nextIndex = 0;
                if (e.key === 'End') nextIndex = tabs.length - 1;
                if (nextIndex !== null) {
                    e.preventDefault();
                    activateTab(tabs[nextIndex], true);
                }
            });
        });
    });
}

function initMobilePaneSwitchers() {
    document.querySelectorAll('[data-pane-switcher]').forEach((switcher) => {
        const buttons = Array.from(switcher.querySelectorAll('[role="tab"]'));
        const scope = switcher.closest('[data-pane-scope]') || document;
        const panes = Array.from(scope.querySelectorAll('[data-mobile-pane]'));
        if (buttons.length === 0 || panes.length === 0) return;

        function selectPane(paneName, moveFocus = false) {
            buttons.forEach((btn) => {
                const active = btn.dataset.mobileTab === paneName || btn.dataset.pgMobileTab === paneName;
                btn.setAttribute('aria-selected', active ? 'true' : 'false');
                btn.setAttribute('tabindex', active ? '0' : '-1');
                if (active && moveFocus) btn.focus();
            });
            panes.forEach((pane) => {
                const visible = pane.dataset.mobilePane === paneName;
                pane.classList.toggle('hidden', !visible);
                pane.classList.toggle('flex', visible);
                pane.classList.toggle('lg:flex', true);
            });
        }

        buttons.forEach((btn, idx) => {
            const name = btn.dataset.mobileTab || btn.dataset.pgMobileTab;
            btn.addEventListener('click', () => selectPane(name, false));
            btn.addEventListener('keydown', (e) => {
                let next = null;
                if (e.key === 'ArrowRight') next = (idx + 1) % buttons.length;
                if (e.key === 'ArrowLeft') next = (idx - 1 + buttons.length) % buttons.length;
                if (next !== null) {
                    e.preventDefault();
                    const nextName = buttons[next].dataset.mobileTab || buttons[next].dataset.pgMobileTab;
                    selectPane(nextName, true);
                }
            });
        });
    });
}

function initExerciseCatalogFilters() {
    const catalog = document.querySelector('[data-exercise-catalog]');
    if (!catalog) return;

    const moduleSelect = catalog.querySelector('[data-filter-module]');
    const diffButtons = Array.from(catalog.querySelectorAll('[data-filter-difficulty]'));
    const statusButtons = Array.from(catalog.querySelectorAll('[data-filter-status]'));
    const resetButtons = Array.from(catalog.querySelectorAll('[data-filter-reset]'));
    const countEl = catalog.querySelector('[data-filter-count]');
    const emptyEl = catalog.querySelector('[data-filter-empty]');
    const rows = Array.from(catalog.querySelectorAll('[data-exercise-item]'));

    let activeModule = moduleSelect ? moduleSelect.value : '';
    let activeDifficulty = catalog.dataset.initialDifficulty || '';
    let activeStatus = catalog.dataset.initialStatus || '';

    function syncButtonStates() {
        diffButtons.forEach((btn) => {
            btn.setAttribute('aria-pressed', btn.dataset.filterDifficulty === activeDifficulty ? 'true' : 'false');
        });
        statusButtons.forEach((btn) => {
            btn.setAttribute('aria-pressed', btn.dataset.filterStatus === activeStatus ? 'true' : 'false');
        });
    }

    function applyFilters() {
        let visibleCount = 0;
        rows.forEach((row) => {
            const rowModule = row.dataset.moduleSlug || '';
            const rowDiff = row.dataset.difficulty || '';
            const rowCompleted = row.dataset.completed === '1';

            const matchModule = !activeModule || rowModule === activeModule;
            const matchDiff = !activeDifficulty || rowDiff === activeDifficulty;
            const matchStatus =
                !activeStatus ||
                (activeStatus === 'completed' && rowCompleted) ||
                (activeStatus === 'pending' && !rowCompleted);

            const show = matchModule && matchDiff && matchStatus;
            row.hidden = !show;
            if (show) visibleCount += 1;
        });

        if (countEl) {
            countEl.textContent = String(visibleCount);
        }
        if (emptyEl) {
            emptyEl.hidden = visibleCount > 0;
        }
        syncButtonStates();
    }

    if (moduleSelect) {
        moduleSelect.addEventListener('change', () => {
            activeModule = moduleSelect.value;
            applyFilters();
        });
    }

    diffButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeDifficulty = btn.dataset.filterDifficulty || '';
            applyFilters();
        });
    });

    statusButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeStatus = btn.dataset.filterStatus || '';
            applyFilters();
        });
    });

    resetButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeModule = '';
            activeDifficulty = '';
            activeStatus = '';
            if (moduleSelect) moduleSelect.value = '';
            applyFilters();
        });
    });

    window.addEventListener('belajarsql:progress-updated', applyFilters);
    applyFilters();
}

function initStaticSqlHighlight() {
    const targets = document.querySelectorAll('[data-static-sql-highlight], .prose-sql pre code');
    targets.forEach((codeEl) => {
        if (codeEl.dataset.sqlHighlighted === '1') return;
        const raw = codeEl.textContent || '';
        codeEl.dataset.rawSql = raw;
        codeEl.dataset.sqlHighlighted = '1';
        codeEl.innerHTML = highlightSql(raw);
    });
}

document.addEventListener('DOMContentLoaded', async () => {
    const lessonMeta = document.querySelector('[data-current-lesson-title]');
    if (lessonMeta) {
        recordLastLesson(window.location.pathname, lessonMeta.dataset.currentLessonTitle || '');
    }

    await initProgressSync();
    initDrawers();
    initSidebarToggle();
    initAriaTabs();
    initMobilePaneSwitchers();
    initExerciseCatalogFilters();
    initStaticSqlHighlight();
    initExerciseWorkbench();
    initPlaygroundWorkbench();
});
