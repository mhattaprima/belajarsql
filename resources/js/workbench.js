import { markExerciseCompleted, getMergedCompletedSet } from './progress.js';

const SQL_KEYWORDS = new Set([
    'SELECT', 'FROM', 'WHERE', 'JOIN', 'INNER', 'LEFT', 'RIGHT', 'OUTER', 'CROSS', 'ON', 'USING',
    'GROUP', 'BY', 'HAVING', 'ORDER', 'ASC', 'DESC', 'LIMIT', 'OFFSET', 'AS', 'DISTINCT',
    'AND', 'OR', 'NOT', 'IN', 'BETWEEN', 'LIKE', 'IS', 'NULL', 'TRUE', 'FALSE',
    'CASE', 'WHEN', 'THEN', 'ELSE', 'END', 'WITH', 'RECURSIVE', 'OVER', 'PARTITION',
    'ROWS', 'RANGE', 'UNBOUNDED', 'PRECEDING', 'FOLLOWING', 'CURRENT', 'ROW',
    'INSERT', 'INTO', 'VALUES', 'UPDATE', 'SET', 'DELETE', 'EXPLAIN', 'SHOW', 'DESCRIBE',
    'TABLES', 'COLUMNS', 'INDEX', 'EXISTS', 'UNION', 'ALL', 'CREATE', 'TABLE', 'PRIMARY',
    'KEY', 'FOREIGN', 'REFERENCES', 'UNIQUE', 'DEFAULT', 'CHECK', 'CONSTRAINT',
]);

const SQL_FUNCTIONS = new Set([
    'COUNT', 'SUM', 'AVG', 'MIN', 'MAX', 'CONCAT', 'CONCAT_WS', 'UPPER', 'LOWER', 'LENGTH',
    'CHAR_LENGTH', 'SUBSTRING', 'TRIM', 'REPLACE', 'ROUND', 'FLOOR', 'CEIL', 'ABS',
    'COALESCE', 'IFNULL', 'NULLIF', 'IF', 'YEAR', 'MONTH', 'DAY', 'DATE', 'NOW', 'CURDATE',
    'DATE_FORMAT', 'DATEDIFF', 'TIMESTAMPDIFF', 'ROW_NUMBER', 'RANK', 'DENSE_RANK',
    'LAG', 'LEAD', 'FIRST_VALUE', 'LAST_VALUE', 'CAST', 'CONVERT',
]);

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

export function highlightSql(source) {
    if (!source) return '\n';
    const tokenRegex = /(--[^\n]*|\/\*[\s\S]*?\*\/|'(?:\\.|''|[^'\\])*'|"(?:\\.|""|[^"\\])*"|\b\d+(?:\.\d+)?\b|\b[A-Za-z_][A-Za-z0-9_]*\b|[=<>!+\-*/(),;]+)/g;
    let out = '';
    let lastIndex = 0;
    let match;

    while ((match = tokenRegex.exec(source)) !== null) {
        if (match.index > lastIndex) {
            out += escapeHtml(source.slice(lastIndex, match.index));
        }
        const tok = match[0];
        if (tok.startsWith('--') || tok.startsWith('/*')) {
            out += `<span class="tok-com">${escapeHtml(tok)}</span>`;
        } else if (tok.startsWith("'") || tok.startsWith('"')) {
            out += `<span class="tok-str">${escapeHtml(tok)}</span>`;
        } else if (/^\d/.test(tok)) {
            out += `<span class="tok-num">${escapeHtml(tok)}</span>`;
        } else if (/^[A-Za-z_]/.test(tok)) {
            const upper = tok.toUpperCase();
            if (SQL_KEYWORDS.has(upper)) {
                out += `<span class="tok-kw">${escapeHtml(tok)}</span>`;
            } else if (SQL_FUNCTIONS.has(upper)) {
                out += `<span class="tok-fn">${escapeHtml(tok)}</span>`;
            } else {
                out += escapeHtml(tok);
            }
        } else {
            out += `<span class="tok-op">${escapeHtml(tok)}</span>`;
        }
        lastIndex = tokenRegex.lastIndex;
    }

    if (lastIndex < source.length) {
        out += escapeHtml(source.slice(lastIndex));
    }

    if (source.endsWith('\n')) {
        out += '\n';
    }
    return out;
}

export class SqlEditor {
    constructor(shellEl, options = {}) {
        this.shell = shellEl;
        this.textarea = shellEl.querySelector('[data-sql-input]');
        this.highlightCode = shellEl.querySelector('[data-sql-highlight]');
        this.highlightPre = this.highlightCode ? this.highlightCode.parentElement : null;
        this.gutter = shellEl.querySelector('[data-sql-gutter]');
        this.metaCounter = shellEl.querySelector('[data-sql-counter]');
        this.onRun = options.onRun || null;
        this.onSubmit = options.onSubmit || null;
        this.escapeFocusTarget = options.escapeFocusTarget || null;

        if (!this.textarea) return;
        this.bindEvents();
        this.render();
    }

    bindEvents() {
        this.textarea.addEventListener('input', () => this.render());
        this.textarea.addEventListener('scroll', () => this.syncScroll());
        this.textarea.addEventListener('keydown', (e) => this.handleKeydown(e));
    }

    handleKeydown(e) {
        const mod = e.ctrlKey || e.metaKey;

        if (mod && e.key === 'Enter') {
            e.preventDefault();
            if (e.shiftKey && this.onSubmit) {
                this.onSubmit();
            } else if (this.onRun) {
                this.onRun();
            }
            return;
        }

        if (e.key === 'Escape') {
            if (this.escapeFocusTarget) {
                e.preventDefault();
                this.escapeFocusTarget.focus();
            }
            return;
        }

        if (e.key === 'Tab') {
            e.preventDefault();
            const el = this.textarea;
            const start = el.selectionStart;
            const end = el.selectionEnd;
            const value = el.value;

            if (e.shiftKey) {
                const lineStart = value.lastIndexOf('\n', start - 1) + 1;
                const selectedBlock = value.slice(lineStart, end);
                const lines = selectedBlock.split('\n');
                let removedBeforeStart = 0;
                const updatedLines = lines.map((line, idx) => {
                    if (line.startsWith('  ')) {
                        if (idx === 0) removedBeforeStart = 2;
                        return line.slice(2);
                    }
                    if (line.startsWith(' ')) {
                        if (idx === 0) removedBeforeStart = 1;
                        return line.slice(1);
                    }
                    return line;
                });
                const replacement = updatedLines.join('\n');
                el.value = value.slice(0, lineStart) + replacement + value.slice(end);
                el.selectionStart = Math.max(lineStart, start - removedBeforeStart);
                el.selectionEnd = lineStart + replacement.length;
            } else if (start !== end && value.slice(start, end).includes('\n')) {
                const lineStart = value.lastIndexOf('\n', start - 1) + 1;
                const selectedBlock = value.slice(lineStart, end);
                const replacement = selectedBlock
                    .split('\n')
                    .map((line) => `  ${line}`)
                    .join('\n');
                el.value = value.slice(0, lineStart) + replacement + value.slice(end);
                el.selectionStart = start + 2;
                el.selectionEnd = lineStart + replacement.length;
            } else {
                el.value = `${value.slice(0, start)}  ${value.slice(end)}`;
                el.selectionStart = el.selectionEnd = start + 2;
            }
            this.render();
        }
    }

    getValue() {
        return this.textarea ? this.textarea.value : '';
    }

    setValue(sql) {
        if (!this.textarea) return;
        this.textarea.value = sql || '';
        this.render();
    }

    insertAtCursor(text) {
        if (!this.textarea) return;
        const el = this.textarea;
        const start = el.selectionStart ?? el.value.length;
        const end = el.selectionEnd ?? el.value.length;
        const before = el.value.slice(0, start);
        const after = el.value.slice(end);
        const needsSpace = before.length > 0 && !/[\s,(.\n]$/.test(before);
        const snippet = needsSpace ? ` ${text}` : text;
        el.value = `${before}${snippet}${after}`;
        const caret = start + snippet.length;
        el.selectionStart = el.selectionEnd = caret;
        this.render();
        el.focus();
    }

    render() {
        const value = this.getValue();
        if (this.highlightCode) {
            this.highlightCode.innerHTML = highlightSql(value);
        }
        const lines = value.split('\n').length;
        if (this.gutter) {
            let nums = '';
            for (let i = 1; i <= Math.max(lines, 8); i += 1) {
                nums += `${i}\n`;
            }
            this.gutter.textContent = nums;
        }
        if (this.metaCounter) {
            this.metaCounter.textContent = `${lines} baris, ${value.length} karakter`;
        }
        this.syncScroll();
    }

    syncScroll() {
        if (!this.textarea) return;
        if (this.highlightPre) {
            this.highlightPre.scrollTop = this.textarea.scrollTop;
            this.highlightPre.scrollLeft = this.textarea.scrollLeft;
        }
        if (this.gutter) {
            this.gutter.scrollTop = this.textarea.scrollTop;
        }
    }
}

function isNumericCell(val) {
    if (typeof val === 'number') return true;
    if (typeof val === 'string' && val.trim() !== '' && /^-?\d+(?:\.\d+)?$/.test(val.trim())) {
        return true;
    }
    return false;
}

function renderResultTable(columns, rows) {
    if (!Array.isArray(columns) || columns.length === 0) {
        return `<p class="p-4 text-sm text-[var(--text-secondary)]">Query selesai dijalankan tanpa kolom tabel hasil.</p>`;
    }
    if (!Array.isArray(rows) || rows.length === 0) {
        return `<div class="p-4 text-sm text-[var(--text-secondary)]">
            <p class="font-medium text-[var(--text-primary)]">Hasil kosong (0 baris).</p>
            <p class="mt-1">Query berhasil dijalankan, tetapi tidak ada baris yang cocok. Periksa kembali kondisi <code>WHERE</code>, <code>JOIN</code>, atau nama tabel.</p>
        </div>`;
    }

    const headCells = columns.map((col) => `<th scope="col">${escapeHtml(col)}</th>`).join('');
    const bodyRows = rows
        .map((row) => {
            const cells = Array.isArray(row) ? row : columns.map((c) => row[c]);
            return `<tr>${cells
                .map((cell) => {
                    if (cell === null || cell === undefined) {
                        return `<td><span class="null-chip">NULL</span></td>`;
                    }
                    const cls = isNumericCell(cell) ? ' class="cell-num"' : '';
                    const strVal = String(cell);
                    return `<td${cls} title="${escapeHtml(strVal)}">${escapeHtml(strVal)}</td>`;
                })
                .join('')}</tr>`;
        })
        .join('');

    return `<div class="table-scroll">
        <table class="result-table">
            <thead><tr>${headCells}</tr></thead>
            <tbody>${bodyRows}</tbody>
        </table>
    </div>`;
}

function renderExplainTable(explainRows) {
    if (!Array.isArray(explainRows) || explainRows.length === 0) {
        return `<p class="p-4 text-sm text-[var(--text-secondary)]">Belum ada data rencana EXPLAIN.</p>`;
    }
    const cols = ['table', 'type', 'possible_keys', 'key', 'Extra'];
    const head = cols.map((c) => `<th scope="col">${escapeHtml(c)}</th>`).join('');
    const body = explainRows
        .map((row) => {
            return `<tr>${cols
                .map((col) => {
                    const val = row[col] ?? row[col.toLowerCase()] ?? null;
                    if (val === null || val === undefined || val === '') {
                        return `<td><span class="null-chip">NULL</span></td>`;
                    }
                    if (col === 'type' && String(val).toUpperCase() === 'ALL') {
                        return `<td><span class="badge badge-error">${escapeHtml(val)}</span></td>`;
                    }
                    if (col === 'key') {
                        return `<td><span class="badge badge-success font-mono">${escapeHtml(val)}</span></td>`;
                    }
                    return `<td class="font-mono">${escapeHtml(val)}</td>`;
                })
                .join('')}</tr>`;
        })
        .join('');

    return `<div class="table-scroll">
        <table class="result-table">
            <thead><tr>${head}</tr></thead>
            <tbody>${body}</tbody>
        </table>
    </div>`;
}

function feedbackHeading(code, passed) {
    if (passed) return 'Jawaban benar';
    const map = {
        row_count: 'Jumlah baris belum sesuai',
        column_count: 'Jumlah kolom belum sesuai',
        column_names: 'Nama kolom belum sesuai',
        row_order: 'Urutan baris belum sesuai',
        row_values: 'Nilai hasil belum cocok',
        explain_plan: 'Rencana EXPLAIN belum memakai index yang tepat',
        dml_affected_rows: 'Jumlah baris yang berubah belum sesuai',
        quiz_incorrect: 'Pilihan jawaban belum tepat',
        guard: 'Query ditolak oleh keamanan sandbox',
        syntax: 'Kesalahan sintaks MySQL',
        runtime: 'Gagal menjalankan query',
    };
    return map[code] || 'Jawaban belum sesuai';
}

function announceLive(message) {
    const region = document.getElementById('polite-announcer');
    if (!region) return;
    region.textContent = '';
    window.requestAnimationFrame(() => {
        region.textContent = message;
    });
}

function isRunnableSqlSnippet(raw) {
    const cleaned = String(raw || '')
        .replace(/--[^\n]*/g, '')
        .replace(/\/\*[\s\S]*?\*\//g, '')
        .trim();
    if (!cleaned) return false;
    if (!/^(SELECT|WITH|INSERT|UPDATE|DELETE|SHOW|DESCRIBE|EXPLAIN)\b/i.test(cleaned)) {
        return false;
    }
    const placeholderPattern = /\b(nama_tabel|nama_kolom|kolom1|kolom2|tabel_a|tabel_b|kondisi|ekspresi|FUNGSI|nilai_baru|nilai1|nilai2)\b|<\w+>|\.\.\./i;
    if (placeholderPattern.test(cleaned)) {
        return false;
    }
    return true;
}

function initSchemaExplorer(activeEditorGetter, onAfterInsert = null) {
    document.querySelectorAll('[data-schema-explorer]').forEach((container) => {
        const listEl = container.querySelector('[data-schema-list]');
        const statusEl = container.querySelector('[data-schema-status]');
        const reloadBtn = container.querySelector('[data-schema-reload]');

        function bindSchemaInteractions() {
            container.querySelectorAll('[data-schema-toggle]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const expanded = btn.getAttribute('aria-expanded') === 'true';
                    const nextExpanded = !expanded;
                    btn.setAttribute('aria-expanded', nextExpanded ? 'true' : 'false');
                    const panelId = btn.getAttribute('aria-controls');
                    if (panelId) {
                        const panel = document.getElementById(panelId);
                        if (panel) {
                            panel.hidden = !nextExpanded;
                        }
                    }
                });
            });

            container.querySelectorAll('[data-insert-identifier]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const ident = btn.dataset.insertIdentifier || '';
                    const editor = activeEditorGetter();
                    if (editor && ident) {
                        editor.insertAtCursor(ident);
                        announceLive(`Disisipkan ke editor: ${ident}`);
                        if (onAfterInsert) onAfterInsert(ident);
                    }
                });
            });
        }

        function renderTables(tables) {
            if (!listEl) return;
            if (!Array.isArray(tables) || tables.length === 0) {
                listEl.innerHTML = `<p class="p-3 text-sm text-[var(--text-secondary)]">Skema tabel belum tersedia.</p>`;
                return;
            }
            listEl.innerHTML = tables
                .map((tbl, idx) => {
                    const isOpen = idx === 0;
                    const panelId = `schema-cols-${escapeHtml(tbl.name)}`;
                    const colsHtml = (tbl.columns || [])
                        .map((col) => {
                            let keyBadge = '';
                            if (col.key === 'PRI') {
                                keyBadge = `<span class="badge badge-accent font-mono">PK</span>`;
                            } else if (col.references) {
                                keyBadge = `<span class="badge badge-info font-mono">FK -&gt; ${escapeHtml(col.references)}</span>`;
                            } else if (col.key === 'MUL') {
                                keyBadge = `<span class="badge badge-neutral font-mono">IDX</span>`;
                            } else if (col.key === 'UNI') {
                                keyBadge = `<span class="badge badge-neutral font-mono">UQ</span>`;
                            }
                            const nullTag = col.nullable ? `<span class="text-[11px] text-[var(--text-muted)]">NULL</span>` : '';
                            return `<li class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 py-1">
                                <button type="button" data-insert-identifier="${escapeHtml(col.name)}" class="inline-flex items-center text-left font-mono text-xs text-[var(--text-primary)] hover:text-[var(--accent-text)] hover:underline min-h-[44px] min-w-[44px] lg:min-h-[34px] lg:min-w-0 px-1 rounded-[var(--radius-sm)]">
                                    ${escapeHtml(col.name)}
                                </button>
                                <span class="flex flex-wrap items-center justify-end gap-1.5 shrink-0 max-w-full">
                                    ${keyBadge}
                                    ${nullTag}
                                    <span class="font-mono text-[11px] text-[var(--text-muted)]">${escapeHtml(col.type)}</span>
                                </span>
                            </li>`;
                        })
                        .join('');

                    return `<div data-schema-table>
                        <div class="flex items-center justify-between gap-2 px-2 py-1 hover:bg-[var(--bg-subtle)] transition-colors">
                            <button
                                type="button"
                                data-schema-toggle
                                aria-expanded="${isOpen ? 'true' : 'false'}"
                                aria-controls="${panelId}"
                                class="flex-1 min-w-0 flex items-center gap-2 min-h-[44px] px-1.5 text-left rounded-[var(--radius-sm)]"
                            >
                                <svg class="schema-chevron w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M6 3.5L10.5 8L6 12.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span class="font-mono text-sm font-semibold text-[var(--text-primary)] truncate">${escapeHtml(tbl.name)}</span>
                                <span class="text-xs tabular-nums text-[var(--text-muted)] shrink-0">${escapeHtml(tbl.row_count)} baris</span>
                            </button>
                            <button
                                type="button"
                                data-insert-identifier="${escapeHtml(tbl.name)}"
                                class="inline-flex items-center justify-center min-h-[44px] lg:min-h-[34px] px-2.5 text-xs font-medium rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-surface)] text-[var(--text-primary)] hover:bg-[var(--accent-soft)] hover:text-[var(--accent-text)] shrink-0"
                            >
                                Sisipkan
                            </button>
                        </div>
                        <ul id="${panelId}" ${isOpen ? '' : 'hidden'} class="px-3 py-1 border-t border-[var(--border-subtle)] bg-[var(--bg-canvas)] divide-y divide-[var(--border-subtle)]">
                            ${colsHtml}
                        </ul>
                    </div>`;
                })
                .join('');

            bindSchemaInteractions();
        }

        bindSchemaInteractions();

        if (reloadBtn) {
            reloadBtn.addEventListener('click', async () => {
                if (statusEl) {
                    statusEl.textContent = 'Memuat skema tabel TokoKita...';
                    statusEl.hidden = false;
                }
                reloadBtn.disabled = true;
                try {
                    const res = await fetch('/api/v1/schema', { headers: { Accept: 'application/json' } });
                    if (!res.ok) throw new Error('Gagal memuat skema');
                    const data = await res.json();
                    renderTables(data.tables || []);
                    if (statusEl) {
                        statusEl.textContent = 'Skema diperbarui.';
                        window.setTimeout(() => {
                            statusEl.hidden = true;
                        }, 1800);
                    }
                } catch {
                    if (statusEl) {
                        statusEl.textContent = 'Gagal memuat skema dari server. Coba tekan Muat Ulang lagi.';
                        statusEl.hidden = false;
                    }
                } finally {
                    reloadBtn.disabled = false;
                }
            });
        }
    });
}

function downloadCsv(columns, rows) {
    const csvEscape = (v) => {
        if (v === null || v === undefined) return '';
        const s = String(v);
        if (/[",\n\r]/.test(s)) {
            return `"${s.replace(/"/g, '""')}"`;
        }
        return s;
    };
    const lines = [columns.map(csvEscape).join(',')];
    for (const row of rows) {
        const arr = Array.isArray(row) ? row : columns.map((c) => row[c]);
        lines.push(arr.map(csvEscape).join(','));
    }
    const blob = new Blob([lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'belajarsql-hasil.csv';
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
}

export function initExerciseWorkbench() {
    const root = document.querySelector('[data-exercise-workbench]');
    if (!root) return;

    const exerciseId = Number.parseInt(root.dataset.exerciseId || '0', 10);
    const exerciseType = root.dataset.exerciseType || 'read';
    const starterSql = root.dataset.starterSql || '';
    const exampleSql = root.dataset.exampleSql || '';
    const activeExerciseTitle = root.dataset.activeExerciseTitle || '';
    const nextUrl = root.dataset.nextUrl || '';
    const nextLabel = root.dataset.nextLabel || 'Lanjut ke Materi Berikutnya';
    const totalHints = Number.parseInt(root.dataset.totalHints || '0', 10);

    let editorMode = root.dataset.editorMode || 'exercise';
    let lastLoadedExampleSql = editorMode === 'example' ? exampleSql : '';

    const attemptsKey = `belajarsql_attempts_${exerciseId}`;
    let failedAttempts = Number.parseInt(window.sessionStorage.getItem(attemptsKey) || '0', 10) || 0;
    let hintsOpened = 0;

    const runBtn = root.querySelector('[data-btn-run]');
    const submitBtn = root.querySelector('[data-btn-submit]');
    const resetBtn = root.querySelector('[data-btn-reset]');
    const hintBtn = root.querySelector('[data-btn-hint]');
    const revealBtn = root.querySelector('[data-btn-reveal]');
    const revealLockText = root.querySelector('[data-reveal-lock-text]');
    const revealBox = root.querySelector('[data-reveal-box]');
    const feedbackEl = root.querySelector('[data-feedback-banner]');
    const resultBody = root.querySelector('[data-result-body]');
    const resultMeta = root.querySelector('[data-result-meta]');
    const truncatedNotice = root.querySelector('[data-truncated-notice]');
    const explainTabsWrap = root.querySelector('[data-explain-tabs]');
    const explainBody = root.querySelector('[data-explain-body]');
    const contextBadgeEl = root.querySelector('[data-editor-context-badge]');
    const contextTextEl = root.querySelector('[data-editor-context-text]');
    const soalTabBtn = document.getElementById('tab-soal');

    let editor = null;
    const editorShell = root.querySelector('[data-sql-editor-shell]');
    if (editorShell) {
        editor = new SqlEditor(editorShell, {
            onRun: () => runQuery(),
            onSubmit: () => submitAnswer(),
            escapeFocusTarget: runBtn || submitBtn,
        });
    }

    function setContextMode(mode) {
        editorMode = mode;
        if (contextBadgeEl) {
            if (mode === 'example') {
                contextBadgeEl.textContent = 'Contoh Materi';
                contextBadgeEl.className = 'badge badge-info shrink-0';
            } else {
                contextBadgeEl.textContent = 'Latihan Aktif';
                contextBadgeEl.className = 'badge badge-accent shrink-0';
            }
        }
        if (contextTextEl) {
            if (mode === 'example') {
                contextTextEl.textContent =
                    'Sedang mencoba contoh materi. Buka tab Soal atau klik Kerjakan Latihan untuk memuat template latihan.';
            } else {
                contextTextEl.innerHTML = `Latihan aktif: <strong class="text-[var(--text-primary)]">${escapeHtml(activeExerciseTitle)}</strong>`;
            }
        }
    }

    function switchMobileToEditor() {
        const mobileEditorTab = document.querySelector('[data-mobile-tab="editor"]');
        if (mobileEditorTab && window.innerWidth < 1024) {
            mobileEditorTab.click();
        }
    }

    function switchMobileToLearn() {
        const mobileLearnTab = document.querySelector('[data-mobile-tab="learn"]');
        if (mobileLearnTab && window.innerWidth < 1024) {
            mobileLearnTab.click();
        }
    }

    function loadStarterIfHoldingExample() {
        if (!editor || exerciseType === 'quiz') return;
        const current = editor.getValue().trim();
        const matchesExample =
            current === '' ||
            (exampleSql.trim() !== '' && current === exampleSql.trim()) ||
            (lastLoadedExampleSql.trim() !== '' && current === lastLoadedExampleSql.trim());

        if (matchesExample) {
            editor.setValue(starterSql);
            setContextMode('exercise');
            announceLive(`Template latihan dimuat: ${activeExerciseTitle}`);
        } else if (editorMode === 'example') {
            setContextMode('exercise');
        }
    }

    function openSoalTab() {
        switchMobileToLearn();
        if (soalTabBtn) {
            soalTabBtn.click();
            soalTabBtn.focus();
            const scrollHost = document.getElementById('panel-soal')?.parentElement;
            if (scrollHost) scrollHost.scrollTop = 0;
        }
    }

    if (soalTabBtn) {
        soalTabBtn.addEventListener('belajarsql:tab-activated', () => {
            loadStarterIfHoldingExample();
        });
    }

    root.querySelectorAll('[data-start-lesson-exercises], [data-open-soal-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
            openSoalTab();
        });
    });

    initSchemaExplorer(
        () => editor,
        () => {
            // Keep current tab so user can insert multiple columns cleanly
        }
    );

    // Load lesson example_sql button
    document.querySelectorAll('[data-load-example-sql]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const sql = btn.dataset.loadExampleSql || '';
            if (editor && sql) {
                editor.setValue(sql);
                lastLoadedExampleSql = sql;
                setContextMode('example');
                switchMobileToEditor();
                editor.textarea?.focus();
                announceLive('Contoh query materi dimuat ke editor SQL.');
            }
        });
    });

    // Enhance runnable SQL code blocks inside #panel-materi .prose-sql pre
    if (editor && exerciseType !== 'quiz') {
        const materiPanel = document.getElementById('panel-materi');
        if (materiPanel) {
            materiPanel.querySelectorAll('.prose-sql pre').forEach((pre) => {
                if (pre.closest('.prose-sql-block')) return;
                const codeEl = pre.querySelector('code');
                const rawSql = (codeEl?.dataset.rawSql ?? codeEl?.textContent ?? pre.textContent ?? '').trim();
                if (codeEl && codeEl.dataset.sqlHighlighted !== '1') {
                    codeEl.dataset.rawSql = rawSql;
                    codeEl.dataset.sqlHighlighted = '1';
                    codeEl.innerHTML = highlightSql(rawSql);
                }
                if (!isRunnableSqlSnippet(rawSql)) return;

                const wrapper = document.createElement('div');
                wrapper.className = 'prose-sql-block';

                const header = document.createElement('div');
                header.className = 'prose-sql-block-header';

                const label = document.createElement('span');
                label.className = 'font-mono text-[11px] font-semibold uppercase tracking-wide text-[var(--editor-muted)]';
                label.textContent = 'SQL';

                const tryBtn = document.createElement('button');
                tryBtn.type = 'button';
                tryBtn.className = 'prose-sql-try-btn';
                tryBtn.textContent = 'Coba di Editor';
                tryBtn.addEventListener('click', () => {
                    editor.setValue(rawSql);
                    lastLoadedExampleSql = rawSql;
                    setContextMode('example');
                    switchMobileToEditor();
                    editor.textarea?.focus();
                    announceLive('Contoh SQL dari materi dimuat ke editor.');
                });

                header.appendChild(label);
                header.appendChild(tryBtn);

                pre.parentNode?.insertBefore(wrapper, pre);
                wrapper.appendChild(header);
                wrapper.appendChild(pre);
            });
        }
    }

    function isExerciseAlreadyCompleted() {
        let serverIds = [];
        try {
            serverIds = JSON.parse(document.documentElement.dataset.serverCompletedIds || '[]');
        } catch {
            serverIds = [];
        }
        return getMergedCompletedSet(serverIds).has(exerciseId);
    }

    function updateRevealAvailability() {
        if (!revealBtn) return;
        const unlocked =
            failedAttempts >= 2 ||
            (totalHints > 0 && hintsOpened >= totalHints) ||
            isExerciseAlreadyCompleted();

        revealBtn.disabled = !unlocked;
        revealBtn.setAttribute('aria-disabled', unlocked ? 'false' : 'true');
        if (revealLockText) {
            if (unlocked) {
                revealLockText.textContent = 'Kunci jawaban sudah dapat dibuka untuk dibandingkan dengan solusi Anda.';
            } else {
                const sisa = Math.max(0, 2 - failedAttempts);
                revealLockText.textContent = `Terbuka setelah ${sisa} kali percobaan lagi atau seluruh petunjuk dibuka.`;
            }
        }
    }

    updateRevealAvailability();

    // Progressive Hints
    if (hintBtn) {
        hintBtn.addEventListener('click', () => {
            const items = root.querySelectorAll('[data-hint-item]');
            if (hintsOpened < items.length) {
                items[hintsOpened].hidden = false;
                hintsOpened += 1;
                const label = hintBtn.querySelector('[data-hint-btn-label]');
                if (label) {
                    label.textContent =
                        hintsOpened >= items.length
                            ? `Semua Petunjuk Terbuka (${hintsOpened}/${items.length})`
                            : `Buka Petunjuk (${hintsOpened}/${items.length})`;
                }
                if (hintsOpened >= items.length) {
                    hintBtn.disabled = true;
                }
                updateRevealAvailability();
                announceLive(`Petunjuk ${hintsOpened} dari ${items.length} dibuka.`);
            }
        });
    }

    // Reveal Solution
    if (revealBtn) {
        revealBtn.addEventListener('click', async () => {
            if (revealBtn.disabled) return;
            const origText = revealBtn.textContent;
            revealBtn.disabled = true;
            revealBtn.textContent = 'Memuat kunci...';
            try {
                const res = await fetch(`/api/v1/exercises/${exerciseId}/reveal`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({
                        attempts: failedAttempts,
                        hints_opened: hintsOpened,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    showFeedback('error', 'Belum dapat membuka kunci', data.message || 'Coba minimal 2 kali atau buka semua petunjuk dulu.');
                    updateRevealAvailability();
                    revealBtn.textContent = origText;
                    return;
                }
                if (revealBox) {
                    let html = `<div class="rounded-[var(--radius-md)] border border-[var(--info-border)] bg-[var(--info-bg)] p-3.5 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <p class="font-semibold text-[var(--info-text)]">Kunci Jawaban Referensi</p>
                            ${data.solution_sql && editor ? `<button type="button" data-copy-solution class="inline-flex items-center justify-center min-h-[44px] lg:min-h-[32px] text-xs font-semibold px-2.5 py-1 rounded border border-[var(--info-border)] bg-[var(--bg-surface)] text-[var(--info-text)] hover:bg-[var(--bg-subtle)]">Salin ke Editor</button>` : ''}
                        </div>`;
                    if (data.solution_sql) {
                        html += `<pre class="p-3 rounded-[var(--radius-md)] bg-[var(--editor-bg)] text-[var(--editor-text)] font-mono text-xs overflow-x-auto leading-relaxed">${highlightSql(data.solution_sql)}</pre>`;
                    }
                    if (data.correct_option) {
                        html += `<p class="font-semibold text-[var(--text-primary)] mb-2">Opsi yang benar: <span class="badge badge-success">${escapeHtml(data.correct_option)}</span></p>`;
                    }
                    if (data.explanation_html) {
                        html += `<div class="prose-sql mt-3 text-sm">${data.explanation_html}</div>`;
                    }
                    html += `</div>`;
                    revealBox.innerHTML = html;
                    revealBox.hidden = false;

                    const copyBtn = revealBox.querySelector('[data-copy-solution]');
                    if (copyBtn && editor && data.solution_sql) {
                        copyBtn.addEventListener('click', () => {
                            editor.setValue(data.solution_sql);
                            setContextMode('exercise');
                            switchMobileToEditor();
                            editor.textarea?.focus();
                            announceLive('Kunci jawaban disalin ke editor.');
                        });
                    }
                }
                revealBtn.textContent = 'Kunci Jawaban Terbuka';
            } catch {
                showFeedback('error', 'Gagal terhubung ke server', 'Periksa koneksi lokal lalu coba lagi.');
                revealBtn.textContent = origText;
                updateRevealAvailability();
            }
        });
    }

    function setBusy(busy, actionType) {
        if (runBtn) {
            runBtn.disabled = busy;
            runBtn.textContent = busy && actionType === 'run' ? 'Menjalankan...' : 'Jalankan';
        }
        if (submitBtn) {
            submitBtn.disabled = busy;
            submitBtn.textContent = busy && actionType === 'submit' ? 'Memeriksa...' : 'Periksa Jawaban';
        }
    }

    function showFeedback(variant, heading, message, extraHtml = '') {
        if (!feedbackEl) return;
        const styles = {
            success: 'bg-[var(--success-bg)] border-[var(--success-border)] text-[var(--success-text)]',
            error: 'bg-[var(--error-bg)] border-[var(--error-border)] text-[var(--error-text)]',
            info: 'bg-[var(--info-bg)] border-[var(--info-border)] text-[var(--info-text)]',
            warn: 'bg-[var(--warn-bg)] border-[var(--warn-border)] text-[var(--warn-text)]',
        };
        const icons = {
            success: '<svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4.5 10.5l3.5 3.5 7.5-8"/></svg>',
            error: '<svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l8 8M14 6l-8 8"/></svg>',
            info: '<svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7.5"/><path d="M10 9v4.5M10 6.5h.01"/></svg>',
            warn: '<svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 3.5l7.5 13H2.5l7.5-13zM10 8.5v3.5M10 14h.01"/></svg>',
        };
        feedbackEl.className = `rounded-[var(--radius-md)] border p-3.5 text-sm ${styles[variant] || styles.info}`;
        feedbackEl.setAttribute('role', variant === 'error' ? 'alert' : 'status');
        feedbackEl.innerHTML = `<div class="flex items-start gap-2.5">
            ${icons[variant] || icons.info}
            <div class="min-w-0 flex-1">
                <p class="font-semibold">${escapeHtml(heading)}</p>
                <p class="mt-0.5 leading-relaxed">${escapeHtml(message)}</p>
                ${extraHtml}
            </div>
        </div>`;
        feedbackEl.hidden = false;
        announceLive(`${heading}. ${message}`);
    }

    function renderExecutionData(exec) {
        if (!exec) return;
        if (resultBody) {
            resultBody.innerHTML = renderResultTable(exec.columns || [], exec.rows || []);
        }
        if (resultMeta) {
            const parts = [];
            if (typeof exec.row_count === 'number') parts.push(`${exec.row_count} baris`);
            if (typeof exec.affected_rows === 'number') parts.push(`${exec.affected_rows} baris terdampak`);
            if (typeof exec.execution_ms === 'number') parts.push(`${exec.execution_ms} ms`);
            resultMeta.textContent = parts.join(' | ');
        }
        if (truncatedNotice) {
            truncatedNotice.hidden = !exec.truncated;
        }
        if (explainTabsWrap && explainBody) {
            if (Array.isArray(exec.explain_rows) && exec.explain_rows.length > 0) {
                explainTabsWrap.hidden = false;
                explainBody.innerHTML = renderExplainTable(exec.explain_rows);
            } else {
                explainTabsWrap.hidden = true;
            }
        }
    }

    async function runQuery() {
        if (!editor) return;
        const sql = editor.getValue().trim();
        if (!sql) {
            showFeedback('warn', 'Editor masih kosong', 'Tulis query SQL terlebih dahulu sebelum menjalankannya.');
            return;
        }
        setBusy(true, 'run');
        if (resultMeta) resultMeta.textContent = 'Menjalankan query di sandbox MySQL...';
        try {
            const res = await fetch(`/api/v1/exercises/${exerciseId}/run`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ sql }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                showFeedback(
                    'error',
                    feedbackHeading(data.error_type || 'runtime', false),
                    data.message || 'Query gagal dijalankan.'
                );
                if (resultMeta) resultMeta.textContent = 'Eksekusi gagal';
                return;
            }
            renderExecutionData(data);
            if (data.mode === 'dml') {
                const aff = data.affected_rows ?? 0;
                showFeedback(
                    'info',
                    `Uji coba DML selesai (${aff} baris terdampak)`,
                    'Perubahan diuji di dalam transaksi sementara lalu dibatalkan otomatis agar data TokoKita tetap bersih. Tabel di bawah menampilkan hasil verifikasi.'
                );
            } else if (data.mode === 'explain') {
                showFeedback(
                    'info',
                    'Hasil query dan rencana EXPLAIN siap',
                    'Buka tab Rencana EXPLAIN di bawah untuk memeriksa apakah query menggunakan index.'
                );
            } else {
                showFeedback(
                    'info',
                    'Uji coba query berhasil',
                    `Menampilkan ${data.row_count} baris dalam ${data.execution_ms} ms. Tekan Periksa Jawaban (Ctrl+Shift+Enter) untuk menilai solusi Anda.`
                );
            }
        } catch {
            showFeedback('error', 'Gagal terhubung ke server', 'Periksa apakah server lokal masih berjalan lalu coba lagi.');
            if (resultMeta) resultMeta.textContent = 'Gagal terhubung';
        } finally {
            setBusy(false, 'run');
        }
    }

    async function submitAnswer() {
        const payload = {};
        if (exerciseType === 'quiz') {
            const checked = root.querySelector('input[name="quiz_option"]:checked');
            if (!checked) {
                showFeedback('warn', 'Pilih satu jawaban', 'Pilih salah satu opsi A sampai D sebelum menekan Periksa Jawaban.');
                return;
            }
            payload.selected_option = checked.value;
        } else {
            if (!editor) return;
            const sql = editor.getValue().trim();
            if (!sql) {
                showFeedback('warn', 'Editor masih kosong', 'Tulis query SQL jawaban Anda sebelum menekan Periksa Jawaban.');
                return;
            }
            payload.sql = sql;
        }

        setBusy(true, 'submit');
        if (resultMeta) resultMeta.textContent = 'Memeriksa jawaban di sandbox MySQL...';

        try {
            const res = await fetch(`/api/v1/exercises/${exerciseId}/submit`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                failedAttempts += 1;
                window.sessionStorage.setItem(attemptsKey, String(failedAttempts));
                updateRevealAvailability();
                showFeedback(
                    'error',
                    feedbackHeading(data.error_type || 'runtime', false),
                    data.message || 'Jawaban tidak dapat diproses.'
                );
                if (resultMeta) resultMeta.textContent = 'Pemeriksaan gagal';
                return;
            }

            if (data.execution) {
                renderExecutionData(data.execution);
            }

            if (data.passed) {
                markExerciseCompleted(exerciseId, data.completed_exercise_ids || null);
                updateRevealAvailability();
                let extra = '';
                if (data.explanation_html) {
                    extra += `<div class="prose-sql mt-3 pt-3 border-t border-[var(--success-border)] text-[var(--text-primary)]">${data.explanation_html}</div>`;
                }
                if (data.solution_sql) {
                    extra += `<details class="mt-2.5">
                        <summary class="text-xs font-semibold underline text-[var(--success-text)]">Bandingkan dengan solusi referensi</summary>
                        <pre class="mt-2 p-2.5 rounded-[var(--radius-md)] bg-[var(--editor-bg)] text-[var(--editor-text)] font-mono text-xs overflow-x-auto">${highlightSql(data.solution_sql)}</pre>
                    </details>`;
                }
                if (nextUrl) {
                    extra += `<div class="mt-3">
                        <a href="${escapeHtml(nextUrl)}" class="btn btn-primary btn-compact">${escapeHtml(nextLabel)}</a>
                    </div>`;
                }
                showFeedback('success', 'Jawaban benar', data.message || 'Hasil query cocok dengan spesifikasi soal.', extra);
            } else {
                failedAttempts += 1;
                window.sessionStorage.setItem(attemptsKey, String(failedAttempts));
                updateRevealAvailability();
                showFeedback(
                    'error',
                    feedbackHeading(data.feedback_code, false),
                    data.message || 'Hasil belum cocok. Coba periksa kembali query Anda atau buka petunjuk.'
                );
            }
        } catch {
            showFeedback('error', 'Gagal terhubung ke server', 'Periksa koneksi lalu coba kirim jawaban kembali.');
        } finally {
            setBusy(false, 'submit');
        }
    }

    if (runBtn) runBtn.addEventListener('click', runQuery);
    if (submitBtn) submitBtn.addEventListener('click', submitAnswer);
    if (resetBtn && editor) {
        resetBtn.addEventListener('click', () => {
            editor.setValue(starterSql);
            setContextMode('exercise');
            editor.textarea?.focus();
            announceLive('Editor dikembalikan ke template latihan.');
        });
    }
}

export function initPlaygroundWorkbench() {
    const root = document.querySelector('[data-playground-workbench]');
    if (!root) return;

    const runBtn = root.querySelector('[data-pg-run]');
    const copyBtn = root.querySelector('[data-pg-copy]');
    const clearBtn = root.querySelector('[data-pg-clear]');
    const exportBtn = root.querySelector('[data-pg-export]');
    const feedbackEl = root.querySelector('[data-pg-feedback]');
    const resultBody = root.querySelector('[data-pg-result-body]');
    const resultMeta = root.querySelector('[data-pg-result-meta]');
    const truncatedNotice = root.querySelector('[data-pg-truncated]');

    let lastColumns = [];
    let lastRows = [];

    const editorShell = root.querySelector('[data-sql-editor-shell]');
    const editor = editorShell
        ? new SqlEditor(editorShell, {
              onRun: () => runPlayground(),
              escapeFocusTarget: runBtn,
          })
        : null;

    function switchMobileToEditor() {
        const tab = document.querySelector('[data-pg-mobile-tab="editor"]');
        if (tab && window.innerWidth < 1024) {
            tab.click();
        }
    }

    initSchemaExplorer(() => editor);

    root.querySelectorAll('[data-preset-sql]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const sql = btn.dataset.presetSql || '';
            if (editor && sql) {
                editor.setValue(sql);
                switchMobileToEditor();
                editor.textarea?.focus();
                announceLive(`Contoh query dimuat: ${btn.dataset.presetTitle || ''}`);
            }
        });
    });

    function showNotice(variant, title, message) {
        if (!feedbackEl) return;
        const styles = {
            error: 'bg-[var(--error-bg)] border-[var(--error-border)] text-[var(--error-text)]',
            warn: 'bg-[var(--warn-bg)] border-[var(--warn-border)] text-[var(--warn-text)]',
            info: 'bg-[var(--info-bg)] border-[var(--info-border)] text-[var(--info-text)]',
        };
        feedbackEl.className = `rounded-[var(--radius-md)] border p-3.5 text-sm ${styles[variant] || styles.info}`;
        feedbackEl.setAttribute('role', variant === 'error' ? 'alert' : 'status');
        feedbackEl.innerHTML = `<p class="font-semibold">${escapeHtml(title)}</p><p class="mt-0.5">${escapeHtml(message)}</p>`;
        feedbackEl.hidden = false;
        announceLive(`${title}. ${message}`);
    }

    async function runPlayground() {
        if (!editor) return;
        const sql = editor.getValue().trim();
        if (!sql) {
            showNotice('warn', 'Editor masih kosong', 'Tulis query SELECT, WITH, SHOW, DESCRIBE, atau EXPLAIN terlebih dahulu.');
            return;
        }
        if (runBtn) {
            runBtn.disabled = true;
            runBtn.textContent = 'Menjalankan...';
        }
        if (resultMeta) resultMeta.textContent = 'Menjalankan query di sandbox MySQL...';
        if (feedbackEl) feedbackEl.hidden = true;

        try {
            const res = await fetch('/api/v1/playground/run', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ sql }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                lastColumns = [];
                lastRows = [];
                if (exportBtn) exportBtn.disabled = true;
                showNotice(
                    'error',
                    feedbackHeading(data.error_type || 'runtime', false),
                    data.message || 'Query gagal dijalankan.'
                );
                if (resultMeta) resultMeta.textContent = 'Eksekusi gagal';
                return;
            }
            lastColumns = data.columns || [];
            lastRows = data.rows || [];
            if (resultBody) {
                resultBody.innerHTML = renderResultTable(lastColumns, lastRows);
            }
            if (resultMeta) {
                resultMeta.textContent = `${data.row_count} baris | ${data.execution_ms} ms`;
            }
            if (truncatedNotice) {
                truncatedNotice.hidden = !data.truncated;
            }
            if (exportBtn) {
                exportBtn.disabled = lastRows.length === 0;
            }
            announceLive(`Query selesai: ${data.row_count} baris dalam ${data.execution_ms} milidetik.`);
        } catch {
            showNotice('error', 'Gagal terhubung ke server', 'Periksa koneksi lokal lalu coba jalankan lagi.');
            if (resultMeta) resultMeta.textContent = 'Gagal terhubung';
        } finally {
            if (runBtn) {
                runBtn.disabled = false;
                runBtn.textContent = 'Jalankan Query';
            }
        }
    }

    if (runBtn) runBtn.addEventListener('click', runPlayground);

    if (copyBtn && editor) {
        copyBtn.addEventListener('click', async () => {
            const text = editor.getValue();
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                const orig = copyBtn.textContent;
                copyBtn.textContent = 'Disalin';
                announceLive('Query disalin ke papan klip.');
                window.setTimeout(() => {
                    copyBtn.textContent = orig;
                }, 1500);
            } catch {
                showNotice('warn', 'Tidak dapat menyalin otomatis', 'Pilih teks di editor lalu tekan Ctrl+C.');
            }
        });
    }

    if (clearBtn && editor) {
        clearBtn.addEventListener('click', () => {
            editor.setValue('');
            lastColumns = [];
            lastRows = [];
            if (exportBtn) exportBtn.disabled = true;
            if (feedbackEl) feedbackEl.hidden = true;
            if (truncatedNotice) truncatedNotice.hidden = true;
            if (resultMeta) resultMeta.textContent = 'Siap dijalankan';
            if (resultBody) {
                resultBody.innerHTML = `<div class="p-6 text-sm text-[var(--text-secondary)]">
                    Belum ada hasil. Tulis query SQL di atas atau pilih contoh query di panel kiri, lalu tekan <strong>Jalankan Query</strong> (<code>Ctrl+Enter</code>).
                </div>`;
            }
            editor.textarea?.focus();
        });
    }

    if (exportBtn) {
        exportBtn.addEventListener('click', () => {
            if (lastColumns.length === 0 || lastRows.length === 0) return;
            downloadCsv(lastColumns, lastRows);
            announceLive('Hasil query diunduh sebagai file CSV.');
        });
    }
}
