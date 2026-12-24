const STORAGE_KEY = 'belajarsql_completed_ids';
const LAST_LESSON_KEY = 'belajarsql_last_lesson';

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

export function readGuestCompletedIds() {
    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        if (!raw) return [];
        const parsed = JSON.parse(raw);
        if (!Array.isArray(parsed)) return [];
        return parsed
            .map((id) => Number.parseInt(id, 10))
            .filter((id) => Number.isInteger(id) && id > 0);
    } catch {
        return [];
    }
}

export function writeGuestCompletedIds(ids) {
    try {
        const unique = Array.from(
            new Set(
                ids
                    .map((id) => Number.parseInt(id, 10))
                    .filter((id) => Number.isInteger(id) && id > 0)
            )
        ).sort((a, b) => a - b);
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(unique));
        return unique;
    } catch {
        return ids;
    }
}

export function recordLastLesson(url, title) {
    if (!url || !title) return;
    try {
        window.localStorage.setItem(LAST_LESSON_KEY, JSON.stringify({ url, title }));
    } catch {
        // Ignore storage restrictions
    }
}

export function readLastLesson() {
    try {
        const raw = window.localStorage.getItem(LAST_LESSON_KEY);
        if (!raw) return null;
        const parsed = JSON.parse(raw);
        if (parsed && typeof parsed.url === 'string' && typeof parsed.title === 'string') {
            return parsed;
        }
        return null;
    } catch {
        return null;
    }
}

export function getMergedCompletedSet(serverIds = []) {
    const merged = new Set();
    for (const id of serverIds) {
        const num = Number.parseInt(id, 10);
        if (Number.isInteger(num) && num > 0) merged.add(num);
    }
    for (const id of readGuestCompletedIds()) {
        merged.add(id);
    }
    return merged;
}

export function markExerciseCompleted(exerciseId, serverCompletedIds = null) {
    const id = Number.parseInt(exerciseId, 10);
    const current = getMergedCompletedSet(Array.isArray(serverCompletedIds) ? serverCompletedIds : []);
    if (Number.isInteger(id) && id > 0) {
        current.add(id);
    }
    const list = Array.from(current);
    writeGuestCompletedIds(list);
    syncProgressUI(current);
    window.dispatchEvent(new CustomEvent('belajarsql:progress-updated', { detail: { completedIds: list } }));
    return current;
}

export async function initProgressSync() {
    const root = document.documentElement;
    const isAuthenticated = root.dataset.auth === '1';
    let serverIds = [];
    try {
        serverIds = JSON.parse(root.dataset.serverCompletedIds || '[]');
    } catch {
        serverIds = [];
    }

    const guestIds = readGuestCompletedIds();
    let merged = getMergedCompletedSet(serverIds);

    if (isAuthenticated && guestIds.length > 0) {
        const serverSet = new Set(serverIds.map((id) => Number.parseInt(id, 10)));
        const hasUnsynced = guestIds.some((id) => !serverSet.has(id));
        if (hasUnsynced) {
            try {
                const response = await fetch('/api/v1/progress/sync', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: JSON.stringify({ exercise_ids: guestIds }),
                });
                if (response.ok) {
                    const data = await response.json();
                    if (data && data.ok && Array.isArray(data.completed_exercise_ids)) {
                        merged = new Set(data.completed_exercise_ids.map((id) => Number.parseInt(id, 10)));
                        writeGuestCompletedIds(Array.from(merged));
                    }
                }
            } catch {
                // Keep merged local view even if network fails
            }
        } else {
            writeGuestCompletedIds(Array.from(merged));
        }
    }

    syncProgressUI(merged);
    updateGuestNotices(guestIds.length, isAuthenticated);
    updateResumeCta(merged.size);

    return merged;
}

function updateGuestNotices(guestCount, isAuthenticated) {
    if (isAuthenticated) return;
    document.querySelectorAll('[data-guest-sync-notice]').forEach((el) => {
        if (guestCount > 0) {
            const countSpan = el.querySelector('[data-guest-sync-count]');
            if (countSpan) countSpan.textContent = String(guestCount);
            el.hidden = false;
        } else {
            el.hidden = true;
        }
    });
}

function updateResumeCta(completedCount) {
    const resumeLink = document.querySelector('[data-home-resume-cta]');
    if (!resumeLink) return;
    const last = readLastLesson();
    if (last && completedCount > 0) {
        resumeLink.setAttribute('href', last.url);
        const label = resumeLink.querySelector('[data-home-resume-label]');
        if (label) {
            label.textContent = `Lanjutkan: ${last.title}`;
        }
    }
}

export function syncProgressUI(completedSet) {
    const totalEl = document.querySelector('[data-progress-total]');
    const totalExercises = totalEl ? Number.parseInt(totalEl.dataset.progressTotal || '25', 10) : 25;
    const completedCount = completedSet.size;
    const pct = totalExercises > 0 ? Math.min(100, Math.round((completedCount / totalExercises) * 100)) : 0;

    document.querySelectorAll('[data-progress-count]').forEach((el) => {
        el.textContent = String(completedCount);
    });

    document.querySelectorAll('[data-nav-progress-badge]').forEach((el) => {
        const countNode = el.querySelector('[data-nav-progress-count]');
        if (countNode) countNode.textContent = String(completedCount);
        el.hidden = completedCount === 0 && document.documentElement.dataset.auth !== '1';
    });

    document.querySelectorAll('[data-progress-bar]').forEach((bar) => {
        bar.style.width = `${pct}%`;
        bar.setAttribute('aria-valuenow', String(completedCount));
        bar.setAttribute('aria-valuemax', String(totalExercises));
    });

    document.querySelectorAll('[data-progress-percent]').forEach((el) => {
        el.textContent = `${pct}%`;
    });

    // Update module progress counters on / and sidebar
    document.querySelectorAll('[data-module-exercise-ids]').forEach((el) => {
        const raw = el.dataset.moduleExerciseIds || '';
        const ids = raw
            .split(',')
            .map((v) => Number.parseInt(v.trim(), 10))
            .filter((n) => Number.isInteger(n) && n > 0);
        const done = ids.filter((id) => completedSet.has(id)).length;
        el.textContent = `${done}/${ids.length} selesai`;
        if (ids.length > 0 && done === ids.length) {
            el.classList.remove('badge-neutral');
            el.classList.add('badge-success');
        }
    });

    // Update per-lesson completion indicators in sidebar & home
    document.querySelectorAll('[data-lesson-exercise-ids]').forEach((el) => {
        const raw = el.dataset.lessonExerciseIds || '';
        const ids = raw
            .split(',')
            .map((v) => Number.parseInt(v.trim(), 10))
            .filter((n) => Number.isInteger(n) && n > 0);
        const done = ids.filter((id) => completedSet.has(id)).length;
        const doneAll = ids.length > 0 && done === ids.length;
        el.dataset.lessonDone = doneAll ? '1' : '0';
        const marker = el.querySelector('[data-lesson-done-marker]');
        if (marker) {
            marker.textContent = doneAll ? 'Selesai' : `${done}/${ids.length}`;
            marker.className = doneAll
                ? 'badge badge-success tabular-nums'
                : 'text-xs tabular-nums text-[var(--text-muted)]';
        }
    });

    // Update individual exercise status badges (lesson pills & /latihan rows)
    document.querySelectorAll('[data-exercise-status-id]').forEach((el) => {
        const id = Number.parseInt(el.dataset.exerciseStatusId || '0', 10);
        const isDone = completedSet.has(id);
        el.dataset.completed = isDone ? '1' : '0';

        const badge = el.querySelector('[data-status-badge]');
        if (badge) {
            if (isDone) {
                badge.textContent = 'Selesai';
                badge.className = 'badge badge-success';
            } else {
                badge.textContent = 'Belum';
                badge.className = 'badge badge-neutral';
            }
        }

        const actionLabel = el.querySelector('[data-action-label]');
        if (actionLabel) {
            actionLabel.textContent = isDone ? 'Ulangi' : 'Kerjakan';
        }

        const pillCheck = el.querySelector('[data-pill-check]');
        if (pillCheck) {
            pillCheck.hidden = !isDone;
        }
    });
}
