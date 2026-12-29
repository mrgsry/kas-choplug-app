@extends('layouts.app', ['pageTitle' => 'Asisten AI', 'pageDescription' => 'Tanya jawab data kas dengan model AI OpenAI-compatible.'])

@section('content')
@php
    $isCreate = old('_form_mode') === 'create';
    $showProfileActions = ! $isCreate && (! $setting->isDefault() || $profiles->count() > 1);
    $apiKeyPlaceholder = $isCreate || ! $hasKey ? 'Masukkan API key' : 'Tersimpan (biarkan kosong bila tidak diubah)';
@endphp

<div class="row g-3">
    <div class="col-12 col-xl-3 order-1 {{ auth()->user()->canWrite('ai') ? '' : 'd-none' }}" id="ai-settings-col">
        <section class="card border-0 shadow-sm ai-card" id="ai-settings-card">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center gap-2">
                <h5 class="card-title fw-semibold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-sliders text-primary" aria-hidden="true"></i>
                    <span class="ai-card__title">Pengaturan AI</span>
                </h5>
                <div class="d-flex align-items-center gap-2">
                    @if($setting->isConfigured())
                        <span class="badge text-bg-success ai-card__badge">Siap</span>
                    @elseif($setting->is_enabled)
                        <span class="badge text-bg-warning ai-card__badge">Belum lengkap</span>
                    @else
                        <span class="badge text-bg-secondary ai-card__badge">Nonaktif</span>
                    @endif
                    <button class="btn btn-sm btn-outline-secondary ai-card__toggle" type="button" data-bs-toggle="collapse" data-bs-target="#ai-settings-body" aria-expanded="true" aria-controls="ai-settings-body" data-label-expanded="Lipat pengaturan AI" data-label-collapsed="Buka pengaturan AI" title="Lipat pengaturan AI" aria-label="Lipat pengaturan AI"><i class="bi bi-chevron-up" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="collapse show" id="ai-settings-body" data-ai-collapse="ai.settings.collapsed" data-force-open="{{ $errors->any() ? '1' : '0' }}">
                <div class="card-body pb-0">
                    <label class="form-label fw-semibold" for="ai-profile-select">Profil AI</label>
                    <div class="input-group">
                        <select class="form-select" id="ai-profile-select">
                            @foreach($profiles as $profile)
                                <option value="{{ $profile->id }}" @selected($profile->id === $setting->id)>{{ $profile->name }}{{ $profile->isDefault() ? ' (default)' : '' }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-outline-primary" id="ai-new-profile" type="button" title="Tambah profil baru" aria-label="Tambah profil baru"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                    </div>
                    <div class="form-text">Chat selalu memakai profil default.</div>
                </div>
                <form id="ai-settings-form" method="POST" action="{{ $isCreate ? route('ai.profiles.store') : route('ai.profiles.update', $setting) }}" autocomplete="off" data-store-url="{{ route('ai.profiles.store') }}" data-update-url="{{ route('ai.profiles.update', $setting) }}">
                    @csrf
                    <input type="hidden" name="_method" id="ai-settings-method" value="{{ $isCreate ? 'POST' : 'PUT' }}">
                    <input type="hidden" name="_form_mode" id="ai-settings-mode" value="{{ $isCreate ? 'create' : 'edit' }}">
                    <input type="hidden" name="conversation" value="{{ $activeConversation?->id }}">
                    <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="ai-profile-name">Nama profil</label>
                        <input class="form-control @error('name') is-invalid @enderror" id="ai-profile-name" name="name" type="text" value="{{ old('name', $isCreate ? '' : $setting->name) }}" maxlength="80" placeholder="mis. OpenAI Utama" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="base_url">Base URL</label>
                        <input class="form-control @error('base_url') is-invalid @enderror" id="base_url" name="base_url" type="url" value="{{ old('base_url', $setting->base_url) }}" placeholder="https://api.openai.com/v1" required>
                        @error('base_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Endpoint OpenAI-compatible, umumnya diakhiri <code>/v1</code>.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="api_key">API Key</label>
                        {{-- Nilai api_key tidak pernah dirender ulang ke HTML, termasuk lewat old(). --}}
                        <input class="form-control @error('api_key') is-invalid @enderror" id="api_key" name="api_key" type="password" autocomplete="new-password" spellcheck="false" placeholder="{{ $apiKeyPlaceholder }}" aria-describedby="ai-api-key-hint">
                        @error('api_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text" id="ai-api-key-hint">Disimpan terenkripsi dan tidak pernah ditampilkan kembali. Setelah koneksi berhasil, kolom ini dikosongkan.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="model">Model</label>
                        <div class="input-group">
                            {{-- Pilihan model diisi dari server (model tersimpan) lalu diganti daftar dari "Muat model". --}}
                            <select class="form-select @error('model') is-invalid @enderror" id="model" name="model" autocomplete="off" data-model-placeholder="Pilih model">
                                <option value="">Pilih model</option>
                                @if(old('model', $setting->model))
                                    <option value="{{ old('model', $setting->model) }}" selected>{{ old('model', $setting->model) }}</option>
                                @endif
                            </select>
                            <button class="btn btn-outline-primary" id="ai-load-models" type="button"><i class="bi bi-arrow-repeat me-1"></i>Muat model</button>
                        </div>
                        @error('model')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div class="form-text" id="ai-models-status">Klik "Muat model" untuk mengambil daftar model dari provider.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="temperature">Temperatur</label>
                        <input class="form-control @error('temperature') is-invalid @enderror" id="temperature" name="temperature" type="number" min="0" max="2" step="0.1" value="{{ old('temperature', (float) $setting->temperature) }}">
                        @error('temperature')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">0 = jawaban konsisten, 2 = lebih kreatif. Disarankan 0 - 0.3.</div>
                    </div>
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_enabled" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_enabled" name="is_enabled" value="1" @checked(old('is_enabled', (int) $setting->is_enabled))>
                        <label class="form-check-label fw-semibold" for="is_enabled">Aktifkan asisten AI</label>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex flex-wrap justify-content-end gap-2">
                    <button class="btn btn-outline-secondary {{ $isCreate ? '' : 'd-none' }}" id="ai-cancel-profile" type="button">Batal</button>
                    <button class="btn btn-primary" id="ai-save-profile" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i><span id="ai-save-profile-label">{{ $isCreate ? 'Simpan profil baru' : 'Simpan profil' }}</span></button>
                </div>
            </form>
            <div class="card-body pt-0 {{ $showProfileActions ? '' : 'd-none' }}" id="ai-profile-actions">
                <div class="d-flex flex-wrap gap-2">
                    @unless($setting->isDefault())
                        <form method="POST" action="{{ route('ai.profiles.default', $setting) }}">
                            @csrf
                            <input type="hidden" name="conversation" value="{{ $activeConversation?->id }}">
                            <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-star me-1" aria-hidden="true"></i>Jadikan default</button>
                        </form>
                    @endunless
                    @if($profiles->count() > 1)
                        <form id="ai-delete-profile-form" method="POST" action="{{ route('ai.profiles.destroy', $setting) }}" data-confirm="Hapus profil ini? API key yang tersimpan ikut terhapus.">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="conversation" value="{{ $activeConversation?->id }}">
                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash me-1" aria-hidden="true"></i>Hapus profil</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>

    <div class="col-12 col-xl order-xl-2 order-3" id="ai-chat-col">
        <section class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <h5 class="card-title fw-semibold mb-0"><i class="bi bi-chat-square-text me-2 text-primary"></i>Obrolan</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-danger d-none" id="ai-chat-error" role="alert"></div>
                <div id="ai-messages" class="ai-chat mb-3" aria-live="polite"></div>
                <div class="d-flex flex-wrap gap-2 mb-3 {{ auth()->user()->canWrite('ai') ? '' : 'd-none' }}" id="ai-suggestions">
                    @foreach(['Ringkasan kas bulan ini', 'Siapa yang belum bayar bulan ini?', 'Berapa total tunggakan?', 'Berapa saldo kas sekarang?'] as $suggestion)
                        <button class="btn btn-sm btn-outline-secondary ai-suggestion" type="button">{{ $suggestion }}</button>
                    @endforeach
                </div>
                <form id="ai-chat-form" class="d-flex gap-2 align-items-end {{ auth()->user()->canWrite('ai') ? '' : 'd-none' }}">
                    <label class="visually-hidden" for="ai-message-input">Pesan</label>
                    <textarea class="form-control" id="ai-message-input" rows="2" maxlength="2000" placeholder="Tulis pertanyaan seputar kas Choplug..." required></textarea>
                    <button class="btn btn-primary" id="ai-send-button" type="submit"><i class="bi bi-send me-1"></i>Kirim</button>
                </form>
                <div class="form-text mt-2">Asisten hanya menjawab topik seputar aplikasi Kas Choplug. Permintaan kode program, resep, atau tutorial umum akan ditolak.</div>
                @if(! auth()->user()->canWrite('ai'))
                    <div class="alert alert-secondary mb-0"><i class="bi bi-lock me-1"></i> Akses baca saja: Anda dapat melihat riwayat percakapan, tetapi tidak dapat mengirim pesan baru atau mengubah pengaturan AI.</div>
                @endif
            </div>
        </section>
    </div>

    <div class="col-12 col-xl-3 order-2 order-xl-3" id="ai-history-col">
        <section class="card border-0 shadow-sm ai-card" id="ai-history-card">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center gap-2">
                <h5 class="card-title fw-semibold mb-0 d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history text-primary" aria-hidden="true"></i>
                    <span class="ai-card__title">Riwayat chat</span>
                </h5>
                <div class="d-flex align-items-center gap-2">
                    @if(auth()->user()->canWrite('ai'))
                        <button class="btn btn-sm btn-outline-primary ai-card__badge" id="ai-new-conversation" type="button" title="Percakapan baru" aria-label="Percakapan baru"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                    @endif
                    <button class="btn btn-sm btn-outline-secondary ai-card__toggle" type="button" data-bs-toggle="collapse" data-bs-target="#ai-history-body" aria-expanded="true" aria-controls="ai-history-body" data-label-expanded="Lipat riwayat chat" data-label-collapsed="Buka riwayat chat" title="Lipat riwayat chat" aria-label="Lipat riwayat chat"><i class="bi bi-chevron-up" aria-hidden="true"></i></button>
                </div>
            </div>
            <div class="collapse show" id="ai-history-body" data-ai-collapse="ai.history.collapsed" data-force-open="{{ $errors->any() ? '1' : '0' }}">
                <div class="card-body p-0">
                    <div class="list-group list-group-flush ai-history-list" id="ai-history-list" data-active-conversation="{{ $activeConversation?->id }}">
                        @foreach($conversations as $conversation)
                            <div class="list-group-item ai-history-item {{ $activeConversation?->id === $conversation->id ? 'active' : '' }}" data-conversation-id="{{ $conversation->id }}">
                                <button class="ai-history-item__open" type="button" title="{{ $conversation->title ?: 'Tanpa judul' }}">
                                    <span class="ai-history-item__title">{{ $conversation->title ?: 'Tanpa judul' }}</span>
                                    <span class="ai-history-item__meta">{{ $conversation->messages_count }} pesan · {{ $conversation->updated_at->diffForHumans() }}</span>
                                </button>
                                @if(auth()->user()->canWrite('ai'))
                                    <button class="btn btn-sm btn-link ai-history-item__delete" type="button" title="Hapus percakapan" aria-label="Hapus percakapan {{ $conversation->title ?: 'tanpa judul' }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                @endif
                            </div>
                        @endforeach
                        <div class="ai-history-empty p-3 text-center text-secondary small {{ $conversations->isNotEmpty() ? 'd-none' : '' }}" id="ai-history-empty">Belum ada riwayat percakapan.</div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
(() => {
    /* Terapkan status lipat dari localStorage sebelum paint agar kartu tidak berkedip. */
    document.querySelectorAll('[data-ai-collapse]').forEach((body) => {
        const storageKey = body.dataset.aiCollapse;
        let collapsed = false;
        try {
            if (body.dataset.forceOpen === '1') {
                localStorage.setItem(storageKey, '0');
            } else {
                collapsed = localStorage.getItem(storageKey) === '1';
            }
        } catch (error) {
            collapsed = false;
        }
        if (!collapsed) return;

        body.classList.remove('show');
        const card = body.closest('.ai-card');
        card?.classList.add('ai-card--collapsed');
        card?.parentElement?.classList.replace('col-xl-3', 'col-xl-auto');
        const toggle = card?.querySelector('.ai-card__toggle');
        toggle?.setAttribute('aria-expanded', 'false');
        const label = toggle?.dataset.labelCollapsed;
        if (label) {
            toggle.setAttribute('title', label);
            toggle.setAttribute('aria-label', label);
        }
        toggle?.querySelector('.bi')?.classList.replace('bi-chevron-up', 'bi-chevron-down');
    });
})();
</script>

<script type="application/json" id="ai-initial-messages">{!! json_encode($activeConversation ? $activeConversation->messages->map(fn ($message) => ['id' => $message->id, 'role' => $message->role, 'content' => $message->content])->values()->all() : [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}</script>
@endsection

@push('styles')
<style>
.ai-chat { display: flex; flex-direction: column; gap: .875rem; max-height: 540px; overflow-y: auto; padding: .75rem; background: #f8fafc; border: 1px solid #e9eef5; border-radius: .75rem; scroll-behavior: smooth; }
.ai-row { display: flex; gap: .65rem; align-items: flex-start; }
.ai-row--user { flex-direction: row-reverse; }
.ai-avatar { flex: 0 0 34px; width: 34px; height: 34px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; }
.ai-row--assistant .ai-avatar { background: #e7f1ff; color: #0d6efd; }
.ai-row--user .ai-avatar { background: #0d6efd; color: #fff; }
.ai-bubble { max-width: min(86%, 720px); padding: .7rem .9rem .75rem; border-radius: .85rem; background: #fff; border: 1px solid #e3e9f2; box-shadow: 0 1px 2px rgba(16, 24, 40, .05); line-height: 1.55; overflow-wrap: anywhere; }
.ai-row--user .ai-bubble { background: #0d6efd; border-color: #0d6efd; color: #fff; border-top-right-radius: .25rem; }
.ai-row--assistant .ai-bubble { border-top-left-radius: .25rem; }
.ai-bubble__name { font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; opacity: .6; margin-bottom: .2rem; }
.ai-bubble__body > :last-child { margin-bottom: 0; }
.ai-bubble__body p { margin-bottom: .55rem; }
.ai-bubble__body ul, .ai-bubble__body ol { margin-bottom: .55rem; padding-left: 1.2rem; }
.ai-bubble__body li { margin-bottom: .15rem; }
.ai-bubble__body h6 { font-size: .95rem; margin-bottom: .35rem; }
.ai-bubble__body table { font-size: .82rem; margin-bottom: .55rem; }
.ai-bubble__body pre { background: #0f172a; color: #e2e8f0; padding: .7rem .85rem; border-radius: .5rem; overflow-x: auto; font-size: .8rem; margin-bottom: .55rem; }
.ai-bubble__body :not(pre) > code { background: rgba(15, 23, 42, .08); padding: .1rem .32rem; border-radius: .25rem; font-size: .85em; }
.ai-row--user .ai-bubble__body :not(pre) > code { background: rgba(255, 255, 255, .22); color: #fff; }
.ai-bubble__body a { font-weight: 600; }
.ai-bubble__download { display: inline-flex; align-items: center; gap: .35rem; margin-top: .6rem; padding: .28rem .6rem; font-size: .78rem; font-weight: 600; line-height: 1.2; color: #0d6efd; text-decoration: none; background: #f4f8ff; border: 1px solid #c7dcff; border-radius: .4rem; }
.ai-bubble__download:hover, .ai-bubble__download:focus-visible { background: #0d6efd; border-color: #0d6efd; color: #fff; }
.ai-empty { padding: 2.5rem 1rem; text-align: center; color: #64748b; }
.ai-card--collapsed .ai-card__title, .ai-card--collapsed .ai-card__badge { display: none; }
.ai-card--collapsed .card-header { justify-content: center !important; }
.ai-history-list { max-height: 480px; overflow-y: auto; }
.ai-history-item { display: flex; align-items: flex-start; gap: .5rem; padding: .65rem .85rem; }
.ai-history-item:first-child { border-top: 0; }
.ai-history-item__open { flex: 1 1 auto; min-width: 0; padding: 0; border: 0; background: transparent; color: inherit; text-align: left; }
.ai-history-item__open:hover .ai-history-item__title, .ai-history-item__open:focus-visible .ai-history-item__title { text-decoration: underline; }
.ai-history-item__title { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; font-size: .88rem; font-weight: 600; line-height: 1.3; }
.ai-history-item__meta { display: block; margin-top: .15rem; font-size: .74rem; opacity: .7; }
.ai-history-item.active { background-color: #0d6efd; border-color: #0d6efd; color: #fff; }
.ai-history-item.active .ai-history-item__meta { opacity: .95; }
.ai-history-item__delete { flex: 0 0 auto; padding: .1rem .3rem; line-height: 1; color: #dc3545; }
.ai-history-item.active .ai-history-item__delete { color: #fff; }
.ai-history-item__delete:hover, .ai-history-item__delete:focus-visible { color: #b02a37; }
.ai-history-item.active .ai-history-item__delete:hover, .ai-history-item.active .ai-history-item__delete:focus-visible { color: #ffe6e9; }
</style>
@endpush

@push('scripts')
<script>
(() => {
    /* markdown-renderer:start */
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[char]));

    const renderInline = (text) => text
        .replace(/`([^`\n]+)`/g, '<code>$1</code>')
        .replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|[\s(])\*([^*\n]+)\*(?=[\s).,;:!?]|$)/g, '$1<em>$2</em>')
        .replace(/\[([^\]\n]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');

    const splitTableRow = (line) => line.trim().replace(/^\|/, '').replace(/\|$/, '').split('|').map((cell) => cell.trim());

    const renderMarkdown = (raw) => {
        const lines = escapeHtml(raw).replace(/\r\n?/g, '\n').split('\n');
        const html = [];
        const paragraph = [];
        const flushParagraph = () => {
            if (!paragraph.length) return;
            html.push(`<p>${renderInline(paragraph.join('<br>'))}</p>`);
            paragraph.length = 0;
        };

        for (let i = 0; i < lines.length; i += 1) {
            const line = lines[i];
            const trimmed = line.trim();

            if (trimmed === '') {
                flushParagraph();
                continue;
            }

            if (trimmed.startsWith('```')) {
                flushParagraph();
                const code = [];
                i += 1;
                while (i < lines.length && !lines[i].trim().startsWith('```')) {
                    code.push(lines[i]);
                    i += 1;
                }
                html.push(`<pre><code>${code.join('\n')}</code></pre>`);
                continue;
            }

            const heading = /^#{1,6}\s+(.*)$/.exec(trimmed);
            if (heading) {
                flushParagraph();
                html.push(`<h6 class="fw-bold mt-1 mb-2">${renderInline(heading[1])}</h6>`);
                continue;
            }

            if (/^(-{3,}|\*{3,})$/.test(trimmed)) {
                flushParagraph();
                html.push('<hr class="my-2">');
                continue;
            }

            if (/^[-*+]\s+/.test(trimmed) || /^\d+[.)]\s+/.test(trimmed)) {
                flushParagraph();
                const ordered = /^\d+[.)]\s+/.test(trimmed);
                const itemPattern = ordered ? /^\d+[.)]\s+(.*)$/ : /^[-*+]\s+(.*)$/;
                const items = [];
                while (i < lines.length && itemPattern.test(lines[i].trim())) {
                    items.push(`<li>${renderInline(itemPattern.exec(lines[i].trim())[1])}</li>`);
                    i += 1;
                }
                i -= 1;
                const tag = ordered ? 'ol' : 'ul';
                html.push(`<${tag}>${items.join('')}</${tag}>`);
                continue;
            }

            if (trimmed.startsWith('&gt;')) {
                flushParagraph();
                const quotes = [];
                while (i < lines.length && lines[i].trim().startsWith('&gt;')) {
                    quotes.push(renderInline(lines[i].trim().replace(/^&gt;\s?/, '')));
                    i += 1;
                }
                i -= 1;
                html.push(`<blockquote class="border-start border-3 ps-3 text-secondary mb-2">${quotes.join('<br>')}</blockquote>`);
                continue;
            }

            const isTableHead = trimmed.includes('|') && i + 1 < lines.length
                && /^\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)+\|?$/.test(lines[i + 1].trim());
            if (isTableHead) {
                flushParagraph();
                const head = splitTableRow(lines[i]).map((cell) => `<th>${renderInline(cell)}</th>`).join('');
                i += 2;
                const rows = [];
                while (i < lines.length && lines[i].trim().includes('|')) {
                    rows.push(`<tr>${splitTableRow(lines[i]).map((cell) => `<td>${renderInline(cell)}</td>`).join('')}</tr>`);
                    i += 1;
                }
                i -= 1;
                html.push(`<div class="table-responsive"><table class="table table-sm table-bordered align-middle mb-2"><thead class="table-light"><tr>${head}</tr></thead><tbody>${rows.join('')}</tbody></table></div>`);
                continue;
            }

            paragraph.push(trimmed);
        }

        flushParagraph();
        return html.join('');
    };
    /* markdown-renderer:end */

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const messagesEl = document.getElementById('ai-messages');
    const chatForm = document.getElementById('ai-chat-form');
    const chatError = document.getElementById('ai-chat-error');
    const input = document.getElementById('ai-message-input');
    const sendButton = document.getElementById('ai-send-button');
    const loadModelsButton = document.getElementById('ai-load-models');
    const modelsStatus = document.getElementById('ai-models-status');
    const historyList = document.getElementById('ai-history-list');
    const historyEmpty = document.getElementById('ai-history-empty');
    const newConversationButton = document.getElementById('ai-new-conversation');
    const activeConversationId = Number(historyList?.dataset.activeConversation ?? 0);
    let conversationId = Number.isInteger(activeConversationId) && activeConversationId > 0 ? activeConversationId : null;

    const settingsForm = document.getElementById('ai-settings-form');
    const settingsMethod = document.getElementById('ai-settings-method');
    const settingsMode = document.getElementById('ai-settings-mode');
    const profileSelect = document.getElementById('ai-profile-select');
    const newProfileButton = document.getElementById('ai-new-profile');
    const cancelProfileButton = document.getElementById('ai-cancel-profile');
    const profileActions = document.getElementById('ai-profile-actions');
    const saveProfileLabel = document.getElementById('ai-save-profile-label');
    const profileNameInput = document.getElementById('ai-profile-name');
    const baseUrlInput = document.getElementById('base_url');
    const apiKeyInput = document.getElementById('api_key');
    const modelSelect = document.getElementById('model');
    const modelPlaceholderLabel = modelSelect?.dataset.modelPlaceholder ?? 'Pilih model';
    const initialModelHtml = modelSelect?.innerHTML ?? '';
    const temperatureInput = document.getElementById('temperature');
    const enabledInput = document.getElementById('is_enabled');
    const deleteProfileForm = document.getElementById('ai-delete-profile-form');
    const aiIndexUrl = '{{ route('ai.index') }}';
    const conversationsUrlBase = '{{ url('/ai/conversations') }}';

    const requestJson = async (url, method = 'POST', body = undefined) => {
        const response = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: body === undefined ? undefined : JSON.stringify(body),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            throw new Error(firstError || data.message || 'Terjadi kesalahan saat menghubungi server.');
        }
        return data;
    };

    const setError = (message = '') => {
        chatError.textContent = message;
        chatError.classList.toggle('d-none', !message);
    };

    const setBusy = (busy) => {
        sendButton.disabled = busy;
        input.disabled = busy;
        sendButton.innerHTML = busy
            ? '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Mengirim...'
            : '<i class="bi bi-send me-1"></i>Kirim';
    };

    const pdfUrlBase = '{{ url('/ai/messages') }}/';

    const attachDownload = (bubble, messageId) => {
        const id = Number(messageId);
        if (!Number.isInteger(id) || id <= 0 || bubble.querySelector('.ai-bubble__download')) return;
        const link = document.createElement('a');
        link.className = 'ai-bubble__download';
        link.href = `${pdfUrlBase}${id}/pdf`;
        link.rel = 'noopener';
        link.setAttribute('aria-label', 'Unduh jawaban ini sebagai PDF');
        link.innerHTML = '<i class="bi bi-file-earmark-pdf" aria-hidden="true"></i><span>Unduh PDF</span>';
        bubble.appendChild(link);
    };

    const appendBubble = (role, text, messageId = null) => {
        messagesEl.querySelector('.ai-empty')?.remove();
        const isUser = role === 'user';
        const row = document.createElement('div');
        row.className = `ai-row ${isUser ? 'ai-row--user' : 'ai-row--assistant'}`;

        const avatar = document.createElement('span');
        avatar.className = 'ai-avatar';
        avatar.setAttribute('aria-hidden', 'true');
        avatar.innerHTML = `<i class="bi ${isUser ? 'bi-person-fill' : 'bi-stars'}"></i>`;

        const bubble = document.createElement('div');
        bubble.className = 'ai-bubble';

        const name = document.createElement('div');
        name.className = 'ai-bubble__name';
        name.textContent = isUser ? 'Anda' : 'Asisten AI';

        const body = document.createElement('div');
        body.className = 'ai-bubble__body';
        if (isUser) {
            body.style.whiteSpace = 'pre-wrap';
            body.textContent = text;
        } else {
            body.innerHTML = renderMarkdown(text);
        }

        bubble.append(name, body);
        if (!isUser && messageId) attachDownload(bubble, messageId);
        row.append(avatar, bubble);
        messagesEl.appendChild(row);
        messagesEl.scrollTop = messagesEl.scrollHeight;

        return { row, bubble, body };
    };

    const appendPending = () => {
        const pending = appendBubble('assistant', '');
        pending.body.innerHTML = '<span class="spinner-border spinner-border-sm text-primary align-middle me-2" role="status" aria-hidden="true"></span><span class="text-secondary">Asisten sedang menyusun jawaban...</span>';
        return pending;
    };

    const renderEmptyState = () => {
        const box = document.createElement('div');
        box.className = 'ai-empty';

        const icon = document.createElement('i');
        icon.className = 'bi bi-stars fs-3 d-block mb-2 text-primary';

        const title = document.createElement('p');
        title.className = 'fw-semibold mb-1 text-body';
        title.textContent = 'Mulai percakapan';

        const hint = document.createElement('p');
        hint.className = 'small mb-0';
        hint.textContent = 'Tanyakan apa pun tentang data kas, misalnya "Siapa yang belum bayar bulan ini?".';

        box.append(icon, title, hint);
        messagesEl.appendChild(box);
    };

    const syncHistoryEmpty = () => {
        if (!historyList || !historyEmpty) return;
        historyEmpty.classList.toggle('d-none', historyList.querySelectorAll('.ai-history-item').length > 0);
    };

    const setActiveHistory = (id) => {
        historyList?.querySelectorAll('.ai-history-item').forEach((item) => {
            item.classList.toggle('active', id !== null && Number(item.dataset.conversationId) === id);
        });
    };

    const prependHistoryItem = (id, title) => {
        if (!historyList) return;

        const item = document.createElement('div');
        item.className = 'list-group-item ai-history-item';
        item.dataset.conversationId = String(id);

        const open = document.createElement('button');
        open.type = 'button';
        open.className = 'ai-history-item__open';
        open.title = title;

        const titleEl = document.createElement('span');
        titleEl.className = 'ai-history-item__title';
        titleEl.textContent = title;

        const metaEl = document.createElement('span');
        metaEl.className = 'ai-history-item__meta';
        metaEl.textContent = 'Baru saja';

        open.append(titleEl, metaEl);

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-sm btn-link ai-history-item__delete';
        remove.title = 'Hapus percakapan';
        remove.setAttribute('aria-label', `Hapus percakapan ${title}`);
        remove.innerHTML = '<i class="bi bi-trash" aria-hidden="true"></i>';

        item.append(open, remove);
        historyList.prepend(item);
        syncHistoryEmpty();
        setActiveHistory(id);
    };

    const resetConversation = () => {
        conversationId = null;
        setActiveHistory(null);
        setError();
        messagesEl.replaceChildren();
        renderEmptyState();
        input.focus();
    };

    const openConversation = async (id) => {
        conversationId = id;
        setActiveHistory(id);
        setError();
        messagesEl.replaceChildren();
        setBusy(true);
        try {
            const data = await requestJson(`${conversationsUrlBase}/${id}`, 'GET');
            data.messages.forEach((message) => appendBubble(message.role, message.content, message.id));
            if (!data.messages.length) renderEmptyState();
        } catch (error) {
            setError(error.message);
            renderEmptyState();
        } finally {
            setBusy(false);
        }
    };

    const deleteConversation = async (item, id) => {
        if (!confirm('Hapus percakapan ini?')) return;
        try {
            await requestJson(`${conversationsUrlBase}/${id}`, 'DELETE');
            item.remove();
            syncHistoryEmpty();
            if (conversationId === id) resetConversation();
        } catch (error) {
            setError(error.message);
        }
    };

    const initialWrapper = document.getElementById('ai-initial-messages');
    let initialMessages = [];
    try {
        initialMessages = JSON.parse(initialWrapper?.textContent || '[]');
    } catch (error) {
        initialMessages = [];
    }
    if (Array.isArray(initialMessages) && initialMessages.length) {
        initialMessages.forEach((message) => appendBubble(message.role, message.content, message.id));
    } else {
        renderEmptyState();
    }
    syncHistoryEmpty();

    chatForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const text = input.value.trim();
        if (!text || sendButton.disabled) return;
        setError();
        appendBubble('user', text);
        input.value = '';
        const pending = appendPending();
        setBusy(true);
        try {
            const data = await requestJson('{{ route('ai.chat') }}', 'POST', { message: text, conversation_id: conversationId });
            const isNew = !conversationId;
            conversationId = data.conversation_id;
            pending.body.innerHTML = renderMarkdown(data.reply);
            attachDownload(pending.bubble, data.message_id);
            if (isNew) prependHistoryItem(conversationId, text);
            else setActiveHistory(conversationId);
            messagesEl.scrollTop = messagesEl.scrollHeight;
        } catch (error) {
            pending.row.remove();
            setError(error.message);
        } finally {
            setBusy(false);
            input.focus();
        }
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            chatForm.requestSubmit();
        }
    });

    document.querySelectorAll('.ai-suggestion').forEach((button) => {
        button.addEventListener('click', () => {
            input.value = button.textContent.trim();
            input.focus();
        });
    });

    newConversationButton?.addEventListener('click', resetConversation);

    historyList?.addEventListener('click', (event) => {
        const item = event.target.closest('.ai-history-item');
        if (!item) return;
        const id = Number(item.dataset.conversationId);
        if (!Number.isInteger(id) || id <= 0) return;
        if (event.target.closest('.ai-history-item__delete')) {
            deleteConversation(item, id);
            return;
        }
        if (event.target.closest('.ai-history-item__open')) openConversation(id);
    });

    /* Status lipat kartu samping diingat di localStorage per kartu. */
    document.querySelectorAll('[data-ai-collapse]').forEach((body) => {
        const storageKey = body.dataset.aiCollapse;
        const card = body.closest('.ai-card');
        const col = card?.parentElement;
        const toggle = card?.querySelector('.ai-card__toggle');
        const icon = toggle?.querySelector('.bi');

        const sync = (collapsed, persist) => {
            card?.classList.toggle('ai-card--collapsed', collapsed);
            col?.classList.toggle('col-xl-3', !collapsed);
            col?.classList.toggle('col-xl-auto', collapsed);
            if (toggle) {
                toggle.setAttribute('aria-expanded', String(!collapsed));
                const label = collapsed ? toggle.dataset.labelCollapsed : toggle.dataset.labelExpanded;
                if (label) {
                    toggle.setAttribute('title', label);
                    toggle.setAttribute('aria-label', label);
                }
            }
            if (icon) {
                icon.classList.toggle('bi-chevron-up', !collapsed);
                icon.classList.toggle('bi-chevron-down', collapsed);
            }
            if (persist) {
                try {
                    localStorage.setItem(storageKey, collapsed ? '1' : '0');
                } catch (error) {
                    /* localStorage bisa diblokir di mode privat */
                }
            }
        };

        sync(!body.classList.contains('show'), false);
        body.addEventListener('hide.bs.collapse', () => sync(true, true));
        body.addEventListener('show.bs.collapse', () => sync(false, true));
    });

    /* Multi profil: pindah profil, buat profil baru, jadikan default, hapus. */
    const goToProfile = (id) => {
        const params = new URLSearchParams({ profile: String(id) });
        const activeConversation = historyList?.dataset.activeConversation;
        if (activeConversation) params.set('conversation', activeConversation);
        window.location.href = `${aiIndexUrl}?${params.toString()}`;
    };

    profileSelect?.addEventListener('change', () => {
        if (profileSelect.value) goToProfile(profileSelect.value);
    });

    const storedApiKeyPlaceholder = apiKeyInput?.placeholder ?? '';

    /* API key yang sudah terbukti tersambung disimpan di memori agar kolom bisa dikosongkan
       dan tetap ikut terkirim saat form disimpan. */
    let connectedApiKey = '';

    /* Dropdown model: placeholder + daftar model; model terpilih selalu ikut masuk daftar. */
    const setModelOptions = (models = [], selected = '') => {
        if (!modelSelect) return;
        const names = [...new Set(models.map((name) => String(name ?? '').trim()).filter(Boolean))];
        if (selected && !names.includes(selected)) names.unshift(selected);
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = modelPlaceholderLabel;
        modelSelect.replaceChildren(placeholder, ...names.map((name) => {
            const option = document.createElement('option');
            option.value = name;
            option.textContent = name;
            return option;
        }));
        modelSelect.value = selected || '';
    };

    const setSettingsMode = (mode) => {
        const creating = mode === 'create';
        if (creating) {
            settingsForm.action = settingsForm.dataset.storeUrl;
            settingsMethod.value = 'POST';
            settingsMode.value = 'create';
            profileNameInput.value = '';
            baseUrlInput.value = '';
            apiKeyInput.value = '';
            apiKeyInput.placeholder = 'Masukkan API key';
            connectedApiKey = '';
            setModelOptions([], '');
            temperatureInput.value = temperatureInput.defaultValue;
            enabledInput.checked = false;
            saveProfileLabel.textContent = 'Simpan profil baru';
            cancelProfileButton.classList.remove('d-none');
            profileActions?.classList.add('d-none');
        } else {
            settingsForm.action = settingsForm.dataset.updateUrl;
            settingsMethod.value = 'PUT';
            settingsMode.value = 'edit';
            profileNameInput.value = profileNameInput.defaultValue;
            baseUrlInput.value = baseUrlInput.defaultValue;
            apiKeyInput.value = '';
            apiKeyInput.placeholder = storedApiKeyPlaceholder;
            if (modelSelect) modelSelect.innerHTML = initialModelHtml;
            temperatureInput.value = temperatureInput.defaultValue;
            enabledInput.checked = enabledInput.defaultChecked;
            saveProfileLabel.textContent = 'Simpan profil';
            cancelProfileButton.classList.add('d-none');
            profileActions?.classList.remove('d-none');
        }
    };

    newProfileButton?.addEventListener('click', () => {
        setSettingsMode('create');
        profileNameInput.focus();
    });

    cancelProfileButton?.addEventListener('click', () => {
        if (profileSelect?.value) goToProfile(profileSelect.value);
    });

    deleteProfileForm?.addEventListener('submit', (event) => {
        if (!confirm(deleteProfileForm.dataset.confirm || 'Hapus profil ini?')) event.preventDefault();
    });

    settingsForm?.addEventListener('submit', () => {
        if (!apiKeyInput.value && connectedApiKey) apiKeyInput.value = connectedApiKey;
    });

    loadModelsButton.addEventListener('click', async () => {
        loadModelsButton.disabled = true;
        modelsStatus.textContent = 'Memuat daftar model...';
        const selectedBefore = modelSelect?.value ?? '';
        try {
            const data = await requestJson('{{ route('ai.models') }}', 'POST', {
                base_url: baseUrlInput.value,
                api_key: apiKeyInput.value || connectedApiKey,
                profile_id: profileSelect?.value ? Number(profileSelect.value) : null,
            });
            setModelOptions(data.models, selectedBefore);
            if (apiKeyInput.value) {
                connectedApiKey = apiKeyInput.value;
                apiKeyInput.value = '';
                apiKeyInput.placeholder = 'Tersimpan (terhubung — key dikosongkan)';
            }
            modelsStatus.textContent = `${data.models.length} model tersedia. Pilih model dari dropdown.`;
        } catch (error) {
            modelsStatus.textContent = error.message;
        } finally {
            loadModelsButton.disabled = false;
        }
    });
})();
</script>
@endpush
