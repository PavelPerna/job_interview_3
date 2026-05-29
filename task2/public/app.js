'use strict';

const API = '/api';


function readState() {
    const p = new URLSearchParams(location.search);
    return {
        dataset:  p.get('dataset') || null,
        page:     Math.max(1, parseInt(p.get('page') || '1', 10)),
        per_page: parseInt(p.get('per_page') || '0', 10), // 0 = use server default
        sort:     p.get('sort') || null,
        dir:      p.get('dir') || 'asc',
        q:        p.get('q') || '',
    };
}

function buildUrl(overrides = {}) {
    const s = { ...readState(), ...overrides };
    const p = new URLSearchParams();
    if (s.dataset)        p.set('dataset', s.dataset);
    if (s.page > 1)       p.set('page', String(s.page));
    if (s.per_page > 0)   p.set('per_page', String(s.per_page));
    if (s.sort)           p.set('sort', s.sort);
    if (s.dir !== 'asc')  p.set('dir', s.dir);
    if (s.q)              p.set('q', s.q);
    const qs = p.toString();
    return qs ? '?' + qs : location.pathname;
}

function navigate(overrides = {}) {
    history.pushState(null, '', buildUrl(overrides));
    run().catch(showError);
}

// api

async function apiFetch(path) {
    const res = await fetch(API + path);
    const json = await res.json();
    if (!res.ok) throw new Error(json.error || `HTTP ${res.status}`);
    return json.data;
}

const fetchDatasets = ()          => apiFetch('/datasets');
const fetchConfig   = (id)        => apiFetch(`/datasets/${encodeURIComponent(id)}/config`);

function fetchData(id, state) {
    const p = new URLSearchParams();

    if (state.page > 1)     p.set('page', String(state.page));
    if (state.per_page > 0) p.set('per_page', String(state.per_page));
    if (state.sort)         p.set('sort', state.sort);
    if (state.dir !== 'asc') p.set('dir', state.dir);
    if (state.q)            p.set('q', state.q);

    const qs = p.toString();
    return apiFetch(`/datasets/${encodeURIComponent(id)}/data${qs ? '?' + qs : ''}`);
}

function cloneTemplate(id) {
    return document.getElementById(id).content.cloneNode(true);
}

function makePageLink(label, href, page) {
    const frag = cloneTemplate('tpl-page-link');
    const a = frag.querySelector('a');
    a.textContent = label;
    a.href = href;
    a.addEventListener('click', e => { e.preventDefault(); navigate({ page }); });
    return frag;
}

// render

function renderTabs(datasets, activeId) {
    const nav = document.getElementById('dataset-tabs');
    nav.innerHTML = '';
    datasets.forEach(ds => {
        const frag = cloneTemplate('tpl-tab');
        const a = frag.querySelector('a');
        a.textContent = ds.label;
        a.href = buildUrl({ dataset: ds.id, page: 1, per_page: 0, sort: null, dir: 'asc', q: '' });
        if (ds.id === activeId) a.classList.add('active');
        a.addEventListener('click', e => {
            e.preventDefault();
            navigate({ dataset: ds.id, page: 1, per_page: 0, sort: null, dir: 'asc', q: '' });
        });
        nav.appendChild(frag);
    });
}

function renderDataView(config, data, state) {
    document.getElementById('view-empty').hidden = true;
    document.getElementById('view-data').hidden = false;

    // search
    const input = document.getElementById('search-input');
    input.value = state.q;
    input.placeholder = 'Search ' + config.search_columns.join(', ') + '…';

    const clearLink = document.getElementById('search-clear');
    clearLink.hidden = !state.q;
    clearLink.href = buildUrl({ q: '', page: 1 });

    // toolbar — results info
    const info = document.getElementById('results-info');
    info.textContent = data.total > 0
        ? `Showing ${data.from}–${data.to} of ${data.total} results`
        : 'No results found';

    // toolbar — per-page options
    const perPageEl = document.getElementById('per-page');
    perPageEl.innerHTML = 'Per page: ';
    config.per_page_options.forEach(n => {
        const a = document.createElement('a');
        a.textContent = String(n);
        a.href = buildUrl({ per_page: n, page: 1 });
        if (n === data.per_page) a.classList.add('active');
        a.addEventListener('click', e => { e.preventDefault(); navigate({ per_page: n, page: 1 }); });
        perPageEl.appendChild(a);
    });

    // table head
    const headRow = document.getElementById('table-head-row');
    headRow.innerHTML = ''; 
    config.columns.forEach(col => {
        if (col.sort_enabled) {
            const isActive  = state.sort === col.key;
            const colDefault = col.sort_order || 'asc';
            const nextDir   = isActive ? (state.dir === 'asc' ? 'desc' : 'asc') : colDefault;
            const arrow     = isActive ? (state.dir === 'asc' ? ' ↑' : ' ↓') : '';

            const frag = cloneTemplate('tpl-th-sort');
            const a = frag.querySelector('a');
            a.textContent = col.label + arrow;
            a.href = buildUrl({ sort: col.key, dir: nextDir, page: 1 });
            if (isActive) a.classList.add('active');
            a.addEventListener('click', e => {
                e.preventDefault();
                navigate({ sort: col.key, dir: nextDir, page: 1 });
            });
            headRow.appendChild(frag);
        } else {
            const frag = cloneTemplate('tpl-th-plain');
            frag.querySelector('th').textContent = col.label;
            headRow.appendChild(frag);
        }
    });


    // table body
    const tbody = document.getElementById('table-body');
    tbody.innerHTML = '';
    if (data.items.length === 0) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = config.columns.length;
        td.className = 'empty';
        td.textContent = 'No records found.';
        tr.appendChild(td);
        tbody.appendChild(tr);
    } else {
        data.items.forEach(row => {
            const frag = cloneTemplate('tpl-row');
            const tr = frag.querySelector('tr');
            config.columns.forEach(col => {
                const td = document.createElement('td');
                td.textContent = String(row[col.key] ?? '');
                tr.appendChild(td);
            });
            tbody.appendChild(frag);
        });
    }

    // pagination
    const paginationEl = document.getElementById('pagination');
    if (data.total_pages <= 1) {
        paginationEl.hidden = true;
        return;
    }
    paginationEl.hidden = false;

    const prevEl = document.getElementById('pagination-prev');
    prevEl.innerHTML = '';
    if (data.page > 1) {
        prevEl.appendChild(makePageLink('««', buildUrl({ page: 1 }), 1));
        prevEl.appendChild(makePageLink('«', buildUrl({ page: data.page - 1 }), data.page - 1));
    }

    const pagesEl = document.getElementById('pagination-pages');
    pagesEl.innerHTML = '';
    for (let i = 1; i <= data.total_pages; i++) {
        if (i === data.page) {
            const frag = cloneTemplate('tpl-page-current');
            frag.querySelector('span').textContent = String(i);
            pagesEl.appendChild(frag);
        } else {
            pagesEl.appendChild(makePageLink(String(i), buildUrl({ page: i }), i));
        }
    }

    const nextEl = document.getElementById('pagination-next');
    nextEl.innerHTML = '';
    if (data.page < data.total_pages) {
        nextEl.appendChild(makePageLink('»', buildUrl({ page: data.page + 1 }), data.page + 1));
        nextEl.appendChild(makePageLink('»»', buildUrl({ page: data.total_pages }), data.total_pages));
    }
}

function renderEmptyView() {
    document.getElementById('view-data').hidden = true;
    document.getElementById('view-empty').hidden = false;
}

function showError(err) {
    console.error(err);
    const label = document.getElementById('dataset-label');
    label.textContent = `Error: ${err.message}`;
}

let allDatasets  = null;
const configCache = {};

async function run() {
    const state = readState();

    // Load dataset list once
    if (!allDatasets) {
        allDatasets = await fetchDatasets();
    }

    // Default to the first dataset if the URL has none (or an unknown one)
    if (!state.dataset || !allDatasets.find(d => d.id === state.dataset)) {
        state.dataset = allDatasets[0]?.id || null;
    }

    if (!state.dataset) return;

    // Dataset label in header
    const activeDs = allDatasets.find(d => d.id === state.dataset);
    document.getElementById('dataset-label').textContent = activeDs?.label ?? '';
    document.title = `Paginator — ${activeDs?.label ?? ''}`;

    renderTabs(allDatasets, state.dataset);

    // Load config (cached per dataset)
    if (!configCache[state.dataset]) {
        configCache[state.dataset] = await fetchConfig(state.dataset);
    }
    const config = configCache[state.dataset];

    // Empty dataset (no file → no columns)
    if (config.columns.length === 0) {
        renderEmptyView();
        return;
    }

    const data = await fetchData(state.dataset, state);
    renderDataView(config, data, state);
}

document.getElementById('search-form').addEventListener('submit', e => {
    e.preventDefault();
    navigate({ q: document.getElementById('search-input').value.trim(), page: 1 });
});


document.getElementById('search-clear').addEventListener('click', e => {
    e.preventDefault();
    navigate({ q: '', page: 1 });
});

document.getElementById('theme-toggle').addEventListener('click', () => {
    const html = document.documentElement;
    const isDark = html.getAttribute('data-theme') === 'dark';
    html.setAttribute('data-theme', isDark ? 'light' : 'dark');
    localStorage.setItem('theme', isDark ? 'light' : 'dark');
});

window.addEventListener('popstate', () => run().catch(showError));

run().catch(showError);
