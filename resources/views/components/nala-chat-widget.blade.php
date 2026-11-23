@php
    $chatHistory = session('nala_chat_history', []);
    $turnCount = intdiv(count($chatHistory), 2);
    $journalCreateUrl = \Illuminate\Support\Facades\Route::has('journals.create')
        ? route('journals.create')
        : url('/journals/create');
    $counselorListUrl = \Illuminate\Support\Facades\Route::has('counselors.index')
        ? route('counselors.index')
        : url('/counselors');
@endphp

<div id="tdNalaWidget" class="td-nala-widget">
    {{-- Panel Jendela Chat --}}
    <div id="tdNalaPanel" class="td-nala-panel" role="dialog" aria-labelledby="tdNalaTitle" aria-hidden="true">
        {{-- Header --}}
        <div class="td-nala-header">
            <div class="d-flex align-items-center gap-2">
                <div class="td-nala-badge" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                        <path d="M19 3v4" />
                        <path d="M21 5h-4" />
                    </svg>
                </div>
                <div>
                    <h6 id="tdNalaTitle" class="fw-bold mb-0 text-white" style="font-size: 14px;">
                        Obrolan Ringan • Nala AI
                    </h6>
                    <span class="d-block text-white-50" style="font-size: 11px;">
                        Pendamping awal • Bukan diagnosis medis
                    </span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-1">
                <button type="button" id="tdNalaResetBtn" class="btn btn-sm text-white-50 p-1"
                    title="Mulai obrolan baru" aria-label="Mulai obrolan baru">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                        <path d="M3 3v5h5" />
                    </svg>
                </button>
                <button type="button" id="tdNalaCloseBtn" class="btn btn-sm text-white p-1" title="Tutup obrolan"
                    aria-label="Tutup obrolan">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Area Pesan --}}
        <div id="tdNalaMessages" class="td-nala-messages">
            <div class="td-nala-msg td-nala-msg--bot">
                Halo, {{ explode(' ', trim(auth()->user()->name ?? 'Teman'))[0] }}. Lagi ada yang bikin pikiran penuh
                hari ini? Cerita singkat di sini juga boleh.
            </div>

            @foreach ($chatHistory as $item)
                <div class="td-nala-msg {{ $item['role'] === 'user' ? 'td-nala-msg--user' : 'td-nala-msg--bot' }}">
                    {!! nl2br(e($item['text'])) !!}
                </div>
            @endforeach
        </div>

        {{-- Jembatan Aksi (Muncul setelah >= 2 balasan) --}}
        <div id="tdNalaActions" class="td-nala-actions {{ $turnCount >= 2 ? '' : 'd-none' }}">
            <span class="d-block text-td-muted mb-1" style="font-size: 11px;">
                Ingin melanjutkan langkah berikutnya?
            </span>
            <div class="d-flex gap-2">
                <button type="button" id="tdNalaToJournalBtn" class="btn btn-outline-td btn-sm flex-fill"
                    style="font-size: 12px;">
                    Tulis di Jurnal
                </button>
                <a href="{{ $counselorListUrl }}" class="btn btn-td btn-sm flex-fill" style="font-size: 12px;">
                    Konselor Sebaya
                </a>
            </div>
        </div>

        {{-- Form Input --}}
        <form id="tdNalaForm" class="td-nala-form">
            <input type="text" id="tdNalaInput" class="form-control form-control-sm"
                placeholder="Tulis ceritamu singkat..." maxlength="600" autocomplete="off" required>
            <button type="submit" id="tdNalaSendBtn" class="btn btn-td btn-sm px-3" aria-label="Kirim pesan">
                Kirim
            </button>
        </form>
    </div>

    {{-- Floating Trigger Button --}}
    <button type="button" id="tdNalaToggleBtn" class="td-nala-fab shadow" aria-expanded="false"
        aria-controls="tdNalaPanel">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
        </svg>
        <span class="fw-semibold">Tanya Nala</span>
    </button>
</div>

<style>
    .td-nala-widget {
        position: fixed;
        right: 24px;
        bottom: 24px;
        z-index: 1050;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 12px;
    }

    .td-nala-fab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--td-primary, #1f5c52);
        color: #fff;
        border: none;
        border-radius: 999px;
        padding: 12px 18px;
        font-size: 14px;
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .td-nala-fab:hover {
        transform: translateY(-2px);
        color: #fff;
    }

    .td-nala-panel {
        width: 360px;
        max-width: calc(100vw - 32px);
        background: #fff;
        border: 1px solid var(--td-border, #e2e8f0);
        border-radius: 16px;
        box-shadow: 0 16px 40px rgba(15, 23, 42, 0.14);
        overflow: hidden;
        display: none;
        flex-direction: column;
    }

    .td-nala-panel.is-open {
        display: flex;
        animation: tdNalaFadeIn 0.2s ease-out;
    }

    @keyframes tdNalaFadeIn {
        from {
            opacity: 0;
            transform: translateY(10px) scale(0.98);
        }

        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .td-nala-header {
        background: var(--td-primary, #1f5c52);
        padding: 14px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .td-nala-badge {
        width: 32px;
        height: 32px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.16);
        color: #fff;
        display: grid;
        place-items: center;
    }

    .td-nala-messages {
        height: 300px;
        overflow-y: auto;
        padding: 14px;
        background: var(--td-surface-muted, #f8fafc);
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .td-nala-msg {
        max-width: 84%;
        padding: 10px 13px;
        border-radius: 14px;
        font-size: 13px;
        line-height: 1.55;
        word-wrap: break-word;
    }

    .td-nala-msg--bot {
        align-self: flex-start;
        background: #fff;
        color: #1e293b;
        border: 1px solid var(--td-border, #e2e8f0);
        border-bottom-left-radius: 4px;
    }

    .td-nala-msg--user {
        align-self: flex-end;
        background: var(--td-primary, #1f5c52);
        color: #fff;
        border-bottom-right-radius: 4px;
    }

    .td-nala-msg--crisis {
        border-color: #f59e0b;
        background: #fffbeb;
    }

    .td-nala-actions {
        padding: 10px 14px;
        background: #fff;
        border-top: 1px solid var(--td-border, #e2e8f0);
    }

    .td-nala-form {
        display: flex;
        gap: 8px;
        padding: 10px 12px;
        background: #fff;
        border-top: 1px solid var(--td-border, #e2e8f0);
    }

    @media (max-width: 576px) {
        .td-nala-widget {
            right: 16px;
            bottom: 16px;
        }
    }
</style>

<script>
    (() => {
        const panel = document.getElementById('tdNalaPanel');
        const toggleBtn = document.getElementById('tdNalaToggleBtn');
        const closeBtn = document.getElementById('tdNalaCloseBtn');
        const resetBtn = document.getElementById('tdNalaResetBtn');
        const messagesBox = document.getElementById('tdNalaMessages');
        const actionsBox = document.getElementById('tdNalaActions');
        const form = document.getElementById('tdNalaForm');
        const input = document.getElementById('tdNalaInput');
        const sendBtn = document.getElementById('tdNalaSendBtn');

        if (!panel || !toggleBtn || !form) return;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
            '{{ csrf_token() }}';
        const sendUrl = @json(route('nala.chat.send'));
        const resetUrl = @json(route('nala.chat.reset'));

        const scrollToBottom = () => {
            messagesBox.scrollTop = messagesBox.scrollHeight;
        };

        const togglePanel = (open) => {
            const shouldOpen = typeof open === 'boolean' ? open : !panel.classList.contains('is-open');
            panel.classList.toggle('is-open', shouldOpen);
            panel.setAttribute('aria-hidden', String(!shouldOpen));
            toggleBtn.setAttribute('aria-expanded', String(shouldOpen));
            if (shouldOpen) {
                scrollToBottom();
                setTimeout(() => input.focus(), 100);
            }
        };

        const appendMessage = (text, sender, isCrisis = false) => {
            const div = document.createElement('div');
            div.className =
                `td-nala-msg ${sender === 'user' ? 'td-nala-msg--user' : 'td-nala-msg--bot'}${isCrisis ? ' td-nala-msg--crisis' : ''}`;
            div.textContent = text;
            div.innerHTML = div.innerHTML.replace(/\n/g, '<br>');
            messagesBox.appendChild(div);
            scrollToBottom();
            return div;
        };

        toggleBtn.addEventListener('click', () => togglePanel());
        closeBtn?.addEventListener('click', () => togglePanel(false));

        resetBtn?.addEventListener('click', async () => {
            try {
                await fetch(resetUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                });
                const firstGreeting = messagesBox.firstElementChild?.cloneNode(true);
                messagesBox.innerHTML = '';
                if (firstGreeting) messagesBox.appendChild(firstGreeting);
                actionsBox?.classList.add('d-none');
            } catch (e) {}
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const message = input.value.trim();
            if (!message) return;

            appendMessage(message, 'user');
            input.value = '';
            input.disabled = true;
            sendBtn.disabled = true;

            const typingBubble = appendMessage('Nala sedang mengetik...', 'bot');
            typingBubble.classList.add('text-td-muted', 'fst-italic');

            try {
                const res = await fetch(sendUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        message
                    })
                });

                const data = await res.json();
                typingBubble.remove();

                appendMessage(
                    data.reply || 'Maaf, terjadi kendala saat memproses pesanmu.',
                    'bot',
                    Boolean(data.is_crisis)
                );

                if ((data.turn_count || 0) >= 2) {
                    actionsBox?.classList.remove('d-none');
                }
            } catch (err) {
                typingBubble.remove();
                appendMessage('Gagal terhubung ke server. Periksa koneksi internetmu lalu coba lagi.',
                    'bot');
            } finally {
                input.disabled = false;
                sendBtn.disabled = false;
                input.focus();
            }
        });

        const draftUrl = @json(route('nala.chat.draft'));
        const journalCreateUrl = @json($journalCreateUrl);
        const toJournalBtn = document.getElementById('tdNalaToJournalBtn');

        toJournalBtn?.addEventListener('click', async () => {
            const originalLabel = toJournalBtn.textContent.trim();
            toJournalBtn.disabled = true;
            toJournalBtn.textContent = 'Menyiapkan draf...';

            try {
                const res = await fetch(draftUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    }
                });

                const data = res.ok ? await res.json() : {
                    title: '',
                    content: ''
                };

                // Cek apakah pengguna sudah berada di halaman tulis jurnal
                const contentField = document.querySelector(
                    'textarea[name="content"], textarea[name="body"], #content');
                const titleField = document.querySelector('input[name="title"], #title');

                if (contentField) {
                    if (titleField && !titleField.value.trim() && data.title) {
                        titleField.value = data.title;
                    }
                    contentField.value = data.content || '';
                    contentField.dispatchEvent(new Event('input', {
                        bubbles: true
                    }));

                    togglePanel(false);
                    contentField.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                    contentField.focus();
                } else {
                    window.location.href = journalCreateUrl;
                }
            } catch (e) {
                window.location.href = journalCreateUrl;
            } finally {
                toJournalBtn.disabled = false;
                toJournalBtn.textContent = originalLabel;
            }
        });
    })();
</script>
