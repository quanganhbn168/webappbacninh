// Quay số trúng thưởng: everything stays in the browser (localStorage), nothing is sent to the server.
// People are pasted from Excel (code, name, unit per line); each prize has a number of winners; a person wins once.
import { toast } from '../site/toast';

const STORE = 'lucky-draw-v1';
const SPIN_MS = 4000;
const LOGO_MAX = 800;

const root = document.querySelector('[data-lucky-draw]');
const $ = (selector) => root.querySelector(selector);
const stage = $('[data-stage]');
const fields = {
    title: $('[data-field="title"]'),
    logo: $('[data-field="logo"]'),
    people: $('[data-field="people"]'),
};
const prizeList = $('[data-prizes]');
const prizeSelect = $('[data-prize-select]');
const drawButton = $('[data-action="draw"]');
const nameBox = $('[data-display-name]');
const metaBox = $('[data-display-meta]');

const uid = () => Math.random().toString(36).slice(2, 10);

const defaults = () => ({
    title: 'Quay số may mắn',
    logo: '',
    people: '',
    prizes: [
        { id: uid(), name: 'Giải khuyến khích', count: 5 },
        { id: uid(), name: 'Giải ba', count: 3 },
        { id: uid(), name: 'Giải nhì', count: 2 },
        { id: uid(), name: 'Giải nhất', count: 1 },
        { id: uid(), name: 'Giải đặc biệt', count: 1 },
    ],
    winners: [],
    absent: [],
    current: null,
});

function load() {
    try {
        const saved = JSON.parse(localStorage.getItem(STORE) || 'null');
        if (saved && Array.isArray(saved.prizes) && Array.isArray(saved.winners)) {
            return { ...defaults(), ...saved };
        }
    } catch {
        // A broken saved state starts over.
    }

    return defaults();
}

let state = load();
let drawing = false;

function save() {
    try {
        localStorage.setItem(STORE, JSON.stringify(state));
    } catch {
        toast('Trình duyệt không lưu được: hãy chọn logo nhỏ hơn.');
    }
}

// --- People -------------------------------------------------------------

const normalize = (text) => text.toLowerCase().normalize('NFC').trim();
const isHeader = (cells) => cells.some((cell) => ['họ tên', 'họ và tên', 'ho ten', 'tên', 'name', 'mã', 'stt'].includes(normalize(cell)));

/** One person per line: "name", "code<TAB>name" or "code<TAB>name<TAB>unit…", as Excel pastes them. */
function parsePeople(text) {
    const people = [];
    const seen = new Set();
    text.split(/\r?\n/).forEach((line, index) => {
        if (!line.trim()) return;
        const separator = line.includes('\t') ? '\t' : (line.includes(';') ? ';' : null);
        const cells = (separator ? line.split(separator) : [line]).map((cell) => cell.trim());
        if (index === 0 && isHeader(cells)) return;

        const [code, name, ...rest] = cells.length === 1 ? ['', cells[0]] : cells;
        if (!name && !code) return;
        const person = { code, name: name || code, unit: rest.filter(Boolean).join(' - ') };
        const key = code ? `c:${normalize(code)}` : `n:${normalize(person.name)}|${normalize(person.unit)}`;
        if (seen.has(key)) return;
        seen.add(key);
        people.push({ ...person, key });
    });

    return people;
}

let people = parsePeople(state.people);

function pool() {
    const taken = new Set([...state.winners.map((winner) => winner.key), ...state.absent]);

    return people.filter((person) => !taken.has(person.key));
}

const describe = (person) => [person.code, person.name, person.unit].filter(Boolean).join(' · ');

// --- Prizes -------------------------------------------------------------

const prizeById = (id) => state.prizes.find((prize) => prize.id === id);
const winnersOf = (id) => state.winners.filter((winner) => winner.prizeId === id);
const left = (prize) => Math.max(0, prize.count - winnersOf(prize.id).length);

function currentPrize() {
    return prizeById(state.current) ?? state.prizes.find((prize) => left(prize) > 0) ?? state.prizes[0] ?? null;
}

function renderPrizeRows() {
    const template = document.querySelector('template[data-prize-row]');
    prizeList.replaceChildren(...state.prizes.map((prize) => {
        const row = template.content.firstElementChild.cloneNode(true);
        row.dataset.id = prize.id;
        row.querySelector('[data-prize-name]').value = prize.name;
        row.querySelector('[data-prize-count]').value = prize.count;
        row.querySelector('[data-action="remove-prize"]').disabled = winnersOf(prize.id).length > 0;

        return row;
    }));
}

// --- Stage --------------------------------------------------------------

function render() {
    const prize = currentPrize();
    state.current = prize?.id ?? null;

    $('[data-title]').textContent = state.title || ' ';
    const logo = $('[data-logo]');
    logo.hidden = !state.logo;
    if (state.logo) logo.src = state.logo;

    $('[data-people-count]').textContent = `${people.length} người`;

    prizeSelect.replaceChildren(...state.prizes.map((item) => {
        const option = new Option(`${item.name} (${winnersOf(item.id).length}/${item.count})`, item.id);
        option.selected = item.id === state.current;

        return option;
    }));

    const remaining = prize ? left(prize) : 0;
    $('[data-prize-left]').textContent = prize ? (remaining ? `Còn ${remaining} giải` : 'Đã đủ giải') : '';

    const template = document.querySelector('template[data-winner-row]');
    $('[data-winners]').replaceChildren(...(prize ? winnersOf(prize.id) : []).map((winner) => {
        const row = template.content.firstElementChild.cloneNode(true);
        row.dataset.key = winner.key;
        row.querySelector('[data-winner-text]').textContent = describe(winner);

        return row;
    }));

    drawButton.disabled = drawing || !prize || remaining === 0 || pool().length === 0;
    prizeSelect.disabled = drawing;
}

function show(person, meta = '') {
    nameBox.textContent = person ? person.name : 'Sẵn sàng';
    metaBox.textContent = person ? [person.code, person.unit].filter(Boolean).join(' · ') : meta;
}

/** A fair index in [0, n): rejection sampling on crypto random numbers. */
function pick(n) {
    const limit = Math.floor(0x100000000 / n) * n;
    const value = new Uint32Array(1);
    do {
        crypto.getRandomValues(value);
    } while (value[0] >= limit);

    return value[0] % n;
}

function draw() {
    const prize = currentPrize();
    const candidates = pool();
    if (drawing || !prize || left(prize) === 0 || candidates.length === 0) return;

    drawing = true;
    stage.classList.add('is-drawing');
    render();

    const winner = candidates[pick(candidates.length)];
    const total = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 300 : SPIN_MS;
    const started = performance.now();

    const tick = () => {
        const progress = (performance.now() - started) / total;
        if (progress >= 1) {
            finish(prize, winner);
            return;
        }
        show(candidates[Math.floor(Math.random() * candidates.length)]);
        setTimeout(tick, 40 + 360 * progress ** 3);
    };
    tick();
}

function finish(prize, winner) {
    state.winners.push({ prizeId: prize.id, key: winner.key, code: winner.code, name: winner.name, unit: winner.unit, at: Date.now() });
    save();
    drawing = false;
    stage.classList.remove('is-drawing');
    show(winner);
    confetti();
    renderPrizeRows();
    render();
}

// --- Confetti -----------------------------------------------------------

function confetti() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const canvas = $('[data-confetti]');
    const context = canvas.getContext('2d');
    canvas.width = stage.clientWidth;
    canvas.height = stage.clientHeight;
    const colors = ['#ffac00', '#ffe1a3', '#d83b32', '#1e8a55', '#ffffff'];
    const pieces = Array.from({ length: 160 }, () => ({
        x: canvas.width / 2,
        y: canvas.height / 3,
        vx: (Math.random() - 0.5) * 14,
        vy: Math.random() * -12 - 4,
        size: Math.random() * 7 + 4,
        turn: Math.random() * Math.PI,
        color: colors[Math.floor(Math.random() * colors.length)],
    }));
    const started = performance.now();

    const frame = (now) => {
        context.clearRect(0, 0, canvas.width, canvas.height);
        if (now - started > 3000) return;
        pieces.forEach((piece) => {
            piece.vy += 0.35;
            piece.x += piece.vx;
            piece.y += piece.vy;
            piece.turn += 0.2;
            context.fillStyle = piece.color;
            context.fillRect(piece.x, piece.y, piece.size, piece.size * Math.abs(Math.sin(piece.turn)) + 1);
        });
        requestAnimationFrame(frame);
    };
    requestAnimationFrame(frame);
}

// --- Results ------------------------------------------------------------

function results() {
    const order = new Map(state.prizes.map((prize, index) => [prize.id, index]));

    return [...state.winners]
        .sort((a, b) => (order.get(a.prizeId) ?? 99) - (order.get(b.prizeId) ?? 99) || a.at - b.at)
        .map((winner) => [prizeById(winner.prizeId)?.name ?? '', winner.code, winner.name, winner.unit, new Date(winner.at).toLocaleString('vi-VN')]);
}

const HEADER = ['Giải', 'Mã', 'Họ tên', 'Đơn vị', 'Thời gian'];

async function copyResults() {
    const rows = results();
    if (!rows.length) {
        toast('Chưa có ai trúng giải.');
        return;
    }
    try {
        await navigator.clipboard.writeText([HEADER, ...rows].map((row) => row.join('\t')).join('\n'));
        toast(`Đã sao chép ${rows.length} người trúng giải, dán thẳng vào Excel.`);
    } catch {
        toast('Trình duyệt không cho sao chép, hãy dùng nút Tải kết quả.');
    }
}

function exportResults() {
    const rows = results();
    if (!rows.length) {
        toast('Chưa có ai trúng giải.');
        return;
    }
    const quote = (cell) => `"${String(cell).replaceAll('"', '""')}"`;
    const csv = '﻿' + [HEADER, ...rows].map((row) => row.map(quote).join(',')).join('\r\n');
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' }));
    link.download = `ket-qua-quay-so-${new Date().toISOString().slice(0, 10)}.csv`;
    link.click();
    URL.revokeObjectURL(link.href);
}

// --- Logo ---------------------------------------------------------------

async function readLogo(file) {
    if (file.type === 'image/svg+xml') {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(reader.result);
            reader.onerror = reject;
            reader.readAsDataURL(file);
        });
    }
    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, LOGO_MAX / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);

    return canvas.toDataURL('image/png');
}

// --- Events -------------------------------------------------------------

fields.title.value = state.title;
fields.people.value = state.people;

fields.title.addEventListener('input', () => {
    state.title = fields.title.value.trim();
    save();
    render();
});

fields.people.addEventListener('input', () => {
    state.people = fields.people.value;
    people = parsePeople(state.people);
    save();
    render();
});

fields.logo.addEventListener('change', async () => {
    const [file] = fields.logo.files;
    if (!file) return;
    try {
        state.logo = await readLogo(file);
        save();
        render();
    } catch {
        toast('Không đọc được ảnh này.');
    }
    fields.logo.value = '';
});

prizeList.addEventListener('input', (event) => {
    const row = event.target.closest('[data-id]');
    const prize = row && prizeById(row.dataset.id);
    if (!prize) return;
    if (event.target.matches('[data-prize-name]')) prize.name = event.target.value.trim() || 'Giải';
    if (event.target.matches('[data-prize-count]')) prize.count = Math.min(999, Math.max(1, parseInt(event.target.value, 10) || 1));
    save();
    render();
});

prizeSelect.addEventListener('change', () => {
    state.current = prizeSelect.value;
    show(null);
    save();
    render();
});

let resetTimer = null;

root.addEventListener('click', (event) => {
    const button = event.target.closest('[data-action]');
    if (!button) return;

    switch (button.dataset.action) {
        case 'draw':
            draw();
            break;
        case 'fullscreen':
            if (document.fullscreenElement) document.exitFullscreen();
            else stage.requestFullscreen?.();
            break;
        case 'add-prize':
            state.prizes.push({ id: uid(), name: 'Giải mới', count: 1 });
            save();
            renderPrizeRows();
            render();
            prizeList.lastElementChild?.querySelector('[data-prize-name]')?.select();
            break;
        case 'remove-prize': {
            const id = button.closest('[data-id]').dataset.id;
            if (winnersOf(id).length) return;
            state.prizes = state.prizes.filter((prize) => prize.id !== id);
            save();
            renderPrizeRows();
            render();
            break;
        }
        case 'absent': {
            // Not in the room: the prize goes back to be drawn again, and this person is not drawn again.
            const key = button.closest('[data-key]').dataset.key;
            state.winners = state.winners.filter((winner) => !(winner.key === key && winner.prizeId === state.current));
            state.absent.push(key);
            save();
            show(null);
            renderPrizeRows();
            render();
            break;
        }
        case 'remove-logo':
            state.logo = '';
            save();
            render();
            break;
        case 'copy':
            copyResults();
            break;
        case 'export':
            exportResults();
            break;
        case 'reset': {
            // Two presses, no browser dialog: the first arms the button for a few seconds.
            const label = button.querySelector('span');
            if (!button.dataset.armed) {
                button.dataset.armed = '1';
                label.textContent = 'Bấm lần nữa để xoá kết quả';
                resetTimer = setTimeout(() => {
                    delete button.dataset.armed;
                    label.textContent = 'Quay lại từ đầu';
                }, 4000);
                return;
            }
            clearTimeout(resetTimer);
            delete button.dataset.armed;
            label.textContent = 'Quay lại từ đầu';
            state.winners = [];
            state.absent = [];
            save();
            show(null);
            renderPrizeRows();
            render();
            break;
        }
        default:
    }
});

// A presenter's clicker sends PageDown or the arrow keys; the space bar works too, outside the form fields.
document.addEventListener('keydown', (event) => {
    if (event.target.closest('input, textarea, select, button')) return;
    if ([' ', 'PageDown', 'ArrowRight', 'Enter'].includes(event.key)) {
        event.preventDefault();
        draw();
    }
});

renderPrizeRows();
render();
