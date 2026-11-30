(() => {
    const widget = document.getElementById('chat-widget');
    if (!widget) return;

    const body = document.getElementById('chat-body');
    const chatForm = document.getElementById('chat-form');
    const input = document.getElementById('chat-text');
    const sendBtn = document.getElementById('chat-send');
    const settingsForm = document.getElementById('assistant-form');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let history = [];
    let busy = false;

    const hint = () => '<div class="chat-hint">Say hello to start testing your assistant.</div>';

    document.getElementById('open-chat').addEventListener('click', () => {
        widget.classList.remove('hidden');
        document.getElementById('chat-title').textContent =
            settingsForm.elements.name.value || 'Assistant';
        input.focus();
    });
    document.getElementById('chat-close').addEventListener('click', () => widget.classList.add('hidden'));
    document.getElementById('chat-reset').addEventListener('click', () => {
        if (busy) return;
        history = [];
        body.innerHTML = hint();
    });

    // The settings currently on screen, so Test works before saving.
    const currentConfig = () => {
        const f = settingsForm.elements;
        return {
            name: f.name.value,
            system_prompt: f.system_prompt.value,
            tone: f.tone.value,
            max_tokens: f.max_tokens.value,
            effort: f.effort.value,
            model: f.model.value,
        };
    };

    const addBubble = (role, text) => {
        body.querySelector('.chat-hint')?.remove();
        const el = document.createElement('div');
        el.className = `bubble ${role}`;
        el.textContent = text;
        body.appendChild(el);
        body.scrollTop = body.scrollHeight;
        return el;
    };

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            chatForm.requestSubmit();
        }
    });

    chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text || busy) return;

        busy = true;
        sendBtn.disabled = true;
        input.value = '';
        addBubble('user', text);
        history.push({ role: 'user', content: text });

        const reply = addBubble('assistant', '');
        reply.classList.add('typing');
        let full = '';

        try {
            const res = await fetch(widget.dataset.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'text/plain',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ messages: history, config: currentConfig() }),
            });
            if (!res.ok) {
                let msg = `Request failed (${res.status})`;
                try { msg = (await res.json()).message || msg; } catch (_) {}
                throw new Error(msg);
            }

            const reader = res.body.getReader();
            const decoder = new TextDecoder();
            for (;;) {
                const { value, done } = await reader.read();
                if (done) break;
                full += decoder.decode(value, { stream: true });
                reply.classList.remove('typing');
                reply.textContent = full;
                body.scrollTop = body.scrollHeight;
            }
            full += decoder.decode();
            reply.textContent = full;

            if (full.includes('[Error:') || full.trim() === '') {
                reply.classList.add('error');
                history.pop(); // let the user retry
            } else {
                history.push({ role: 'assistant', content: full });
            }
        } catch (err) {
            reply.classList.remove('typing');
            reply.classList.add('error');
            reply.textContent = err.message;
            history.pop();
        } finally {
            busy = false;
            sendBtn.disabled = false;
            input.focus();
        }
    });
})();
