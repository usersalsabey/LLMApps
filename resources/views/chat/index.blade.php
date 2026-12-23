@extends('adminlte::page')

@section('title', 'AI Chat')

@section('content_header')
    <h1 class="m-0">AI Chat Ollama</h1>
@stop

@section('content')
    <div class="row">
        {{-- Kolom kiri --}}
        <div class="col-md-4 col-lg-3">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('chat.sessions.store') }}" class="d-grid">
                        @csrf
                        <button type="submit" class="btn btn-primary">+ Chat Baru</button>
                    </form>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <span class="small text-body-secondary">Status Ollama</span>
                        @if ($ollamaOnline)
                            <span class="badge text-bg-success">Online</span>
                        @else
                            <span class="badge text-bg-danger">Offline</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Riwayat Chat</h3>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($sessions as $item)
                        <div class="list-group-item d-flex justify-content-between align-items-center gap-2 {{ $session && $session->id === $item->id ? 'bg-body-secondary fw-semibold' : '' }}">
                            <a href="{{ route('chat.index', ['session' => $item->id]) }}"
                               class="text-reset text-decoration-none text-truncate flex-grow-1"
                               data-session-title="{{ $item->id }}">{{ $item->title }}</a>
                            <form method="POST" action="{{ route('chat.sessions.destroy', $item) }}"
                                  onsubmit="return confirm('Hapus sesi chat ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus sesi">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="list-group-item text-body-secondary small">Belum ada riwayat chat.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Kolom kanan --}}
        <div class="col-md-8 col-lg-9">
            @if ($session)
                @php
                    $modelOptions = collect($models)
                        ->when(! in_array($session->model, $models, true), fn ($c) => $c->prepend($session->model))
                        ->values();
                @endphp
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center gap-3">
                        <h3 class="card-title mb-0 text-truncate" id="session-title">{{ $session->title }}</h3>
                        <select id="model-select" class="form-select form-select-sm w-auto" aria-label="Model Ollama">
                            @foreach ($modelOptions as $modelName)
                                <option value="{{ $modelName }}" @selected($modelName === $session->model)>{{ $modelName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="card-body" id="chat-messages" style="height: 55vh; overflow-y: auto;">
                        @foreach ($messages as $message)
                            <div class="d-flex mb-3 {{ $message->role === 'user' ? 'justify-content-end' : 'justify-content-start' }}">
                                <div class="rounded px-3 py-2 {{ $message->role === 'user' ? 'text-bg-primary' : 'bg-body-secondary border' }}"
                                     style="max-width: 80%; white-space: pre-wrap; word-break: break-word;">{{ $message->content }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="card-footer">
                        <div id="chat-error" class="alert alert-danger d-none py-2" role="alert"></div>
                        <form id="chat-form" class="d-flex gap-2 align-items-end">
                            <textarea id="chat-input" class="form-control" rows="2"
                                      placeholder="Tulis pesan... (Enter kirim, Shift+Enter baris baru)"
                                      maxlength="10000" required></textarea>
                            <button type="submit" id="send-btn" class="btn btn-primary">
                                <i class="bi bi-send"></i> Kirim
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-chat-dots fs-1 text-body-secondary"></i>
                        <p class="mt-3 mb-3">Belum ada sesi chat. Mulai percakapan pertamamu dengan satu klik.</p>
                        <form method="POST" action="{{ route('chat.sessions.store') }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">+ Chat Baru</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@stop

@section('css')
@stop

@section('js')
    @if ($session)
        <script>
            (function () {
                const sendUrl = @json(route('chat.messages.store', $session));
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.content : @json(csrf_token());
                const sessionId = @json($session->id);

                const box = document.getElementById('chat-messages');
                const form = document.getElementById('chat-form');
                const input = document.getElementById('chat-input');
                const sendBtn = document.getElementById('send-btn');
                const select = document.getElementById('model-select');
                const errorBox = document.getElementById('chat-error');
                const titleEl = document.getElementById('session-title');

                box.scrollTop = box.scrollHeight;

                // Semua teks dari user/assistant dipasang lewat textContent (aman dari XSS).
                function addBubble(role, text) {
                    const row = document.createElement('div');
                    row.className = 'd-flex mb-3 ' + (role === 'user' ? 'justify-content-end' : 'justify-content-start');

                    const bubble = document.createElement('div');
                    bubble.className = 'rounded px-3 py-2 ' + (role === 'user' ? 'text-bg-primary' : 'bg-body-secondary border');
                    bubble.style.maxWidth = '80%';
                    bubble.style.whiteSpace = 'pre-wrap';
                    bubble.style.wordBreak = 'break-word';
                    bubble.textContent = text;

                    row.appendChild(bubble);
                    box.appendChild(row);
                    box.scrollTop = box.scrollHeight;
                    return row;
                }

                function addLoading() {
                    const row = document.createElement('div');
                    row.className = 'd-flex mb-3 justify-content-start';

                    const bubble = document.createElement('div');
                    bubble.className = 'rounded px-3 py-2 bg-body-secondary border';

                    const spinner = document.createElement('span');
                    spinner.className = 'spinner-border spinner-border-sm me-2';
                    spinner.setAttribute('role', 'status');

                    bubble.appendChild(spinner);
                    bubble.appendChild(document.createTextNode('Ollama sedang menjawab...'));
                    row.appendChild(bubble);
                    box.appendChild(row);
                    box.scrollTop = box.scrollHeight;
                    return row;
                }

                function setLoading(isLoading) {
                    sendBtn.disabled = isLoading;
                    input.disabled = isLoading;
                    select.disabled = isLoading;
                }

                function showError(message) {
                    errorBox.textContent = message;
                    errorBox.classList.remove('d-none');
                }

                async function sendMessage() {
                    const text = input.value.trim();
                    if (!text) return;

                    errorBox.classList.add('d-none');
                    setLoading(true);

                    const userRow = addBubble('user', text);
                    input.value = '';
                    const loadingRow = addLoading();

                    try {
                        const response = await fetch(sendUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ message: text, model: select.value }),
                        });

                        const data = await response.json().catch(() => ({}));

                        if (!response.ok) {
                            throw new Error(data.error || data.message || 'Ollama gagal merespons (HTTP ' + response.status + ').');
                        }

                        loadingRow.remove();
                        addBubble('assistant', data.assistant_message);

                        if (data.session_title) {
                            titleEl.textContent = data.session_title;
                            const sideLink = document.querySelector('[data-session-title="' + sessionId + '"]');
                            if (sideLink) sideLink.textContent = data.session_title;
                        }
                    } catch (err) {
                        // Server sudah menghapus pesan user yang gagal; samakan tampilan.
                        loadingRow.remove();
                        userRow.remove();
                        input.value = text;
                        showError(err.message || 'Terjadi kesalahan saat menghubungi Ollama.');
                    } finally {
                        setLoading(false);
                        input.focus();
                    }
                }

                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    sendMessage();
                });

                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        form.requestSubmit();
                    }
                });
            })();
        </script>
    @endif
@stop