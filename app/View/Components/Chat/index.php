@extends('adminlte::page')

@section('title', 'AI Chat')

@section('content_header')
    <h1>AI Chat</h1>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-4 col-lg-3">
            <form action="{{ route('chat.sessions.store') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary mb-3">+ Chat Baru</button>
            </form>

            <div class="mb-3">
                <span id="ollama-status" class="badge badge-{{ OllamaService::isOnline() ? 'success' : 'danger' }}">
                    {{ OllamaService::isOnline() ? 'Online' : 'Offline' }}
                </span>
            </div>

            <ul class="list-group">
                @foreach ($sessions as $session)
                    <li class="list-group-item">
                        <a href="{{ route('chat.index', ['session' => $session->id]) }}">{{ $session->title }}</a>
                        <form action="{{ route('chat.sessions.destroy', $session) }}" method="POST" style="display: inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm float-end" onclick="return confirm('Are you sure you want to delete this session?')">Delete</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="col-md-8 col-lg-9">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex">
                        <h3 class="card-title">{{ $session->title }}</h3>
                        <select id="model-select" class="form-select ms-3" onchange="updateModel()">
                            @foreach ($models as $model)
                                <option value="{{ $model }}" @if ($session->model == $model) selected @endif>{{ $model }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="card-body chat-container" style="max-height: 500px; overflow-y: auto;">
                    <div class="chat-messages" id="chat-messages">
                        <!-- Messages will be rendered here -->
                    </div>
                </div>
                <div class="card-footer">
                    <form id="message-form">
                        <textarea id="message-input" class="form-control" placeholder="Type a message..." rows="3"></textarea>
                        <button type="submit" id="send-button" class="btn btn-primary float-end mt-2">Send</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        const chatMessages = document.getElementById('chat-messages');
        const messageForm = document.getElementById('message-form');
        const sendButton = document.getElementById('send-button');
        const messageInput = document.getElementById('message-input');
        const modelSelect = document.getElementById('model-select');

        messageForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            sendButton.disabled = true;
            sendButton.textContent = 'Sending...';

            const message = messageInput.value.trim();
            if (!message) return;

            const response = await fetch("{{ route('chat.messages.store', $session) }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ message, model: modelSelect.value })
            });

            if (response.ok) {
                const data = await response.json();
                chatMessages.innerHTML += `<div class="row"><div class="col-md-6"><strong>user:</strong> ${data.user_message}</div><div class="col-md-6"><strong>assistant:</strong> ${data.assistant_message}</div></div>`;
                chatMessages.scrollTop = chatMessages.scrollHeight;
                messageInput.value = '';
                sendButton.textContent = 'Send';
            } else {
                alert('Failed to send message');
                sendButton.textContent = 'Send';
            }

            sendButton.disabled = false;
        });

        function updateModel() {
            const selectedModel = modelSelect.value;
            // Handle model change if necessary
        }

        function fetchMessages() {
            // Fetch messages from the server and update the chat container
        }

        // Initial fetch of messages when the page loads
        fetchMessages();
    </script>
@endsection

@section('js')
    @stack('js')
@endsection