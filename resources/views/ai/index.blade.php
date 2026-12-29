@extends('layouts.app', ['pageTitle' => 'Asisten AI', 'pageDescription' => 'Tanya jawab data kas dengan model AI OpenAI-compatible.'])

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <section class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="card-title fw-semibold mb-0">Pengaturan AI</h5>
                @if($setting->isConfigured())
                    <span class="badge text-bg-success">Siap</span>
                @elseif($setting->is_enabled)
                    <span class="badge text-bg-warning">Belum lengkap</span>
                @else
                    <span class="badge text-bg-secondary">Nonaktif</span>
                @endif
            </div>
            <form id="ai-settings-form" method="POST" action="{{ route('ai.settings.update') }}">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="base_url">Base URL</label>
                        <input class="form-control @error('base_url') is-invalid @enderror" id="base_url" name="base_url" type="url" value="{{ old('base_url', $setting->base_url) }}" placeholder="https://api.openai.com/v1" required>
                        @error('base_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Endpoint OpenAI-compatible, umumnya diakhiri <code>/v1</code>.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="api_key">API Key</label>
                        <input class="form-control @error('api_key') is-invalid @enderror" id="api_key" name="api_key" type="password" autocomplete="off" placeholder="{{ $hasKey ? 'Tersimpan (biarkan kosong bila tidak diubah)' : 'Masukkan API key' }}">
                        @error('api_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Disimpan terenkripsi di database dan tidak pernah ditampilkan kembali.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="model">Model</label>
                        <div class="input-group">
                            <input class="form-control @error('model') is-invalid @enderror" id="model" name="model" list="ai-model-options" value="{{ old('model', $setting->model) }}" placeholder="Muat model lalu pilih" autocomplete="off">
                            <datalist id="ai-model-options"></datalist>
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
                <div class="card-footer bg-white text-end">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Simpan pengaturan</button>
                </div>
            </form>
        </section>
    </div>

    <div class="col-lg-8">
        <section class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <h5 class="card-title fw-semibold mb-0"><i class="bi bi-chat-square-text me-2 text-primary"></i>Obrolan</h5>
                <div class="d-flex align-items-center gap-2">
                    <label class="visually-hidden" for="ai-conversation-select">Riwayat percakapan</label>
                    <select class="form-select form-select-sm" id="ai-conversation-select" style="max-width: 220px">
                        <option value="">Percakapan baru</option>
                        @foreach($conversations as $conversation)
                            <option value="{{ $conversation->id }}" @selected($activeConversation?->id === $conversation->id)>{{ \Illuminate\Support\Str::limit($conversation->title ?: 'Tanpa judul', 32) }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-sm btn-outline-danger {{ $activeConversation ? '' : 'd-none' }}" id="ai-delete-conversation" type="button" title="Hapus percakapan" aria-label="Hapus percakapan"><i class="bi bi-trash"></i></button>
                </div>
            </div>
            <div class="card-body">
                <div class="alert alert-danger d-none" id="ai-chat-error" role="alert"></div>
                <div id="ai-messages" class="ai-chat mb-3" aria-live="polite"></div>
                <div class="d-flex flex-wrap gap-2 mb-3" id="ai-suggestions">
                    @foreach(['Ringkasan kas bulan ini', 'Siapa yang belum bayar bulan ini?', 'Berapa total tunggakan?', 'Berapa saldo kas sekarang?'] as $suggestion)
                        <button class="btn btn-sm btn-outline-secondary ai-suggestion" type="button">{{ $suggestion }}</button>
                    @endforeach
                </div>
                <form id="ai-chat-form" class="d-flex gap-2 align-items-end">
                    <label class="visually-hidden" for="ai-message-input">Pesan</label>
                    <textarea class="form-control" id="ai-message-input" rows="2" maxlength="2000" placeholder="Tulis pertanyaan tentang data kas..." required></textarea>
                    <button class="btn btn-primary" id="ai-send-button" type="submit"><i class="bi bi-send me-1"></i>Kirim</button>
                </form>
            </div>
        </section>
    </div>
</div>

<script type="application/json" id="ai-initial-messages">{!! json_encode($activeConversation ? $activeConversation->messages->map(fn ($message) => ['role' => $message->role, 'content' => $message->content])->values()->all() : [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}</script>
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
.ai-empty { padding: 2.5rem 1rem; text-align: center; color: #64748b; }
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
    const modelOptions = document.getElementById('ai-model-options');
    const modelsStatus = document.getElementById('ai-models-status');
    const conversationSelect = document.getElementById('ai-conversation-select');
    const deleteButton = document.getElementById('ai-delete-conversation');
    let conversationId = conversationSelect.value ? Number(conversationSelect.value) : null;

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

    const appendBubble = (role, text) => {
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
        row.append(avatar, bubble);
        messagesEl.appendChild(row);
        messagesEl.scrollTop = messagesEl.scrollHeight;

        return { row, body };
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

    const addConversationOption = (id, label) => {
        const option = document.createElement('option');
        option.value = String(id);
        option.textContent = label.length > 32 ? `${label.slice(0, 32)}…` : label;
        conversationSelect.add(option, 1);
        conversationSelect.value = String(id);
    };

    const initialWrapper = document.getElementById('ai-initial-messages');
    let initialMessages = [];
    try {
        initialMessages = JSON.parse(initialWrapper?.textContent || '[]');
    } catch (error) {
        initialMessages = [];
    }
    if (Array.isArray(initialMessages) && initialMessages.length) {
        initialMessages.forEach((message) => appendBubble(message.role, message.content));
    } else {
        renderEmptyState();
    }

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
            if (isNew) addConversationOption(conversationId, text);
            deleteButton.classList.remove('d-none');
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

    conversationSelect.addEventListener('change', async () => {
        const selected = conversationSelect.value;
        conversationId = selected ? Number(selected) : null;
        deleteButton.classList.toggle('d-none', !selected);
        setError();
        messagesEl.replaceChildren();
        if (!selected) {
            renderEmptyState();
            return;
        }
        setBusy(true);
        try {
            const data = await requestJson(`{{ url('/ai/conversations') }}/${selected}`, 'GET');
            data.messages.forEach((message) => appendBubble(message.role, message.content));
            if (!data.messages.length) renderEmptyState();
        } catch (error) {
            setError(error.message);
        } finally {
            setBusy(false);
        }
    });

    deleteButton.addEventListener('click', async () => {
        if (!conversationId || !confirm('Hapus percakapan ini?')) return;
        try {
            await requestJson(`{{ url('/ai/conversations') }}/${conversationId}`, 'DELETE');
            conversationSelect.querySelector(`option[value="${conversationId}"]`)?.remove();
            conversationSelect.value = '';
            conversationId = null;
            messagesEl.replaceChildren();
            renderEmptyState();
            deleteButton.classList.add('d-none');
        } catch (error) {
            setError(error.message);
        }
    });

    loadModelsButton.addEventListener('click', async () => {
        loadModelsButton.disabled = true;
        modelsStatus.textContent = 'Memuat daftar model...';
        try {
            const data = await requestJson('{{ route('ai.models') }}', 'POST', {
                base_url: document.getElementById('base_url').value,
                api_key: document.getElementById('api_key').value,
            });
            modelOptions.replaceChildren();
            data.models.forEach((model) => {
                const option = document.createElement('option');
                option.value = model;
                modelOptions.appendChild(option);
            });
            modelsStatus.textContent = `${data.models.length} model tersedia. Pilih dari daftar atau ketik manual.`;
        } catch (error) {
            modelsStatus.textContent = error.message;
        } finally {
            loadModelsButton.disabled = false;
        }
    });
})();
</script>
@endpush
