const rupiah = (value) => 'Rp ' + new Intl.NumberFormat('id-ID').format(value);

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function initCashFlow() {
    const root = document.querySelector('[data-cash-flow]');
    const chart = root?.querySelector('[data-cash-chart]');

    if (!chart) {
        return;
    }

    const columns = Array.from(chart.querySelectorAll('[data-cash-col]'));
    const detail = root.querySelector('[data-cash-detail]');
    const total = root.querySelector('[data-cash-total]');
    const rangeLabel = root.querySelector('[data-cash-range-label]');
    const rangeButtons = Array.from(root.querySelectorAll('[data-cash-range]'));

    const visibleColumns = () => {
        const range = Number(chart.dataset.range) || columns.length;

        return columns.slice(Math.max(0, columns.length - range));
    };

    const showDetail = (column) => {
        if (!detail || !column) {
            return;
        }

        const income = Number(column.dataset.income) || 0;
        const expense = Number(column.dataset.expense) || 0;
        const difference = income - expense;
        const sign = difference > 0 ? '+' : (difference < 0 ? '-' : '');

        detail.textContent = `${column.dataset.label}: masuk ${rupiah(income)}, keluar ${rupiah(expense)}, selisih ${sign}${rupiah(Math.abs(difference))}`;
    };

    const activeColumn = () => columns.find((column) => column.classList.contains('is-active')) ?? visibleColumns().at(-1);

    const applyRange = (range) => {
        chart.dataset.range = String(range);

        rangeButtons.forEach((button) => {
            button.setAttribute('aria-pressed', String(Number(button.dataset.cashRange) === range));
        });

        const visible = visibleColumns();

        if (total) {
            const income = visible.reduce((sum, column) => sum + (Number(column.dataset.income) || 0), 0);
            const expense = visible.reduce((sum, column) => sum + (Number(column.dataset.expense) || 0), 0);

            total.textContent = `Masuk ${rupiah(income)} · Keluar ${rupiah(expense)}`;
        }

        if (rangeLabel && visible.length > 0) {
            rangeLabel.textContent = `${visible[0].dataset.label} – ${visible.at(-1).dataset.label}`;
        }

        showDetail(activeColumn());
    };

    rangeButtons.forEach((button) => {
        button.addEventListener('click', () => applyRange(Number(button.dataset.cashRange)));
    });

    columns.forEach((column) => {
        column.addEventListener('pointerenter', () => showDetail(column));
        column.addEventListener('focus', () => showDetail(column));
    });

    chart.addEventListener('pointerleave', () => showDetail(activeColumn()));

    applyRange(Number(chart.dataset.range) || columns.length);
}


function initStatusPanel() {
    const panel = document.querySelector('[data-status-panel]');

    if (!panel) {
        return;
    }

    const triggers = Array.from(document.querySelectorAll('[data-status-filter]'));
    const segments = Array.from(panel.querySelectorAll('[data-status-segment]'));
    const items = Array.from(panel.querySelectorAll('[data-member-status]'));
    const empty = panel.querySelector('[data-status-empty]');
    const count = panel.querySelector('[data-status-count]');
    const value = panel.querySelector('[data-status-value]');
    const label = panel.querySelector('[data-status-label]');

    if (triggers.length === 0) {
        return;
    }

    const metadata = new Map();

    triggers.forEach((trigger) => {
        const key = trigger.dataset.statusFilter;

        if (key && trigger.dataset.percent && ! metadata.has(key)) {
            metadata.set(key, { percent: trigger.dataset.percent, label: trigger.dataset.label });
        }
    });

    const defaultReadout = { value: value?.textContent.trim() ?? '', label: label?.textContent.trim() ?? '' };
    const defaultCount = count?.textContent.trim() ?? '';
    let current = 'all';

    const highlight = (key) => {
        segments.forEach((segment) => {
            const match = segment.dataset.statusSegment === key;

            segment.classList.toggle('is-active', key !== 'all' && match);
            segment.classList.toggle('is-dim', key !== 'all' && !match);
        });
    };

    const renderReadout = (key) => {
        if (!value || !label) {
            return;
        }

        const meta = metadata.get(key);

        value.textContent = meta ? meta.percent : defaultReadout.value;
        label.textContent = meta ? meta.label : defaultReadout.label;
    };

    const applyFilter = (key) => {
        current = key !== 'all' && key === current ? 'all' : key;

        triggers.forEach((trigger) => {
            trigger.setAttribute('aria-pressed', String(trigger.dataset.statusFilter === current));
        });

        let visible = 0;

        items.forEach((item) => {
            const match = current === 'all' || item.dataset.memberStatus === current;

            item.hidden = !match;

            if (match) {
                visible += 1;
            }
        });

        if (empty && items.length > 0) {
            empty.hidden = visible > 0;
        }

        if (count) {
            count.textContent = current === 'all' ? defaultCount : `${visible} anggota`;
        }

        highlight(current);
        renderReadout(current);
    };

    triggers.forEach((trigger) => {
        const key = trigger.dataset.statusFilter;

        trigger.addEventListener('click', () => {
            const wasInsidePanel = panel.contains(trigger);

            applyFilter(key);

            if (! wasInsidePanel && current !== 'all') {
                panel.scrollIntoView({ behavior: reducedMotion() ? 'auto' : 'smooth', block: 'nearest' });
            }
        });

        trigger.addEventListener('pointerenter', () => {
            highlight(key);
            renderReadout(key);
        });
        trigger.addEventListener('pointerleave', () => {
            highlight(current);
            renderReadout(current);
        });
        trigger.addEventListener('focus', () => {
            highlight(key);
            renderReadout(key);
        });
        trigger.addEventListener('blur', () => {
            highlight(current);
            renderReadout(current);
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initCashFlow();
    initStatusPanel();
});
