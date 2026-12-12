const panel = document.querySelector('[data-reading-coach]');

if (panel) {
    const form = panel.querySelector('[data-coach-form]');
    const input = panel.querySelector('[data-coach-input]');
    const send = panel.querySelector('[data-coach-send]');
    const sendLabel = panel.querySelector('[data-coach-send-label]');
    const transcript = panel.querySelector('[data-coach-transcript]');
    const errorBox = panel.querySelector('[data-coach-error]');
    const errorText = panel.querySelector('[data-coach-error-text]') || errorBox;
    const retryBtn = panel.querySelector('[data-coach-retry]');
    const count = panel.querySelector('[data-coach-count]');
    const resetBtn = panel.querySelector('[data-coach-reset]');
    const quotaVal = panel.querySelector('[data-coach-quota-val]');
    const prompts = [...panel.querySelectorAll('[data-coach-prompt]')];
    const maxLength = Number(panel.dataset.maxLength) || 1200;

    let history = [];
    let lastFailedMessage = '';

    try {
        const initial = JSON.parse(panel.dataset.initialHistory || '[]');
        if (Array.isArray(initial)) {
            history = initial
                .filter((m) => m && (m.role === 'user' || m.role === 'assistant') && typeof m.content === 'string')
                .slice(-6);
        }
    } catch (_) {}

    const formatParagraphPills = (text) => {
        return text.replace(/(?:\[?\s*¶\s*(\d+)\s*\]?|\bparagraf\s+\[?\s*¶?\s*(\d+)\s*\]?)/gi, (_, p1, p2) => {
            const pNum = p1 || p2;
            return `<button type="button" class="coach-para-pill" data-jump-para="${pNum}" title="Sorot & lompat ke Paragraf ${pNum}"><span>¶${pNum}</span><svg class="coach-para-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M7 17L17 7M17 7H7M17 7V17"/></svg></button>`;
        });
    };

    const renderMarkdown = (rawText) => {
        if (!rawText) return '';
        // 1. Escape HTML untuk mencegah XSS
        let safe = String(rawText)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');

        // 2. Bold: **text** atau __text__
        safe = safe.replace(/(\*\*|__)(.*?)\1/g, '<strong>$2</strong>');

        // 3. Italic: *text* atau _text_
        safe = safe.replace(/(^|[^\*])\*([^\*]+)\*(?!\*)/g, '$1<em>$2</em>');
        safe = safe.replace(/(^|[^_])_([^_]+)_(?!_)/g, '$1<em>$2</em>');

        // 4. Inline code: `code`
        safe = safe.replace(/`([^`]+)`/g, '<code class="coach-inline-code">$1</code>');

        // 5. Paragraf pills [¶X]
        safe = formatParagraphPills(safe);

        // 6. List dan paragraf baris
        const lines = safe.split('\n');
        let inList = false;
        let inNumList = false;
        const formatted = [];

        for (const line of lines) {
            const bulletMatch = line.match(/^\s*[-•*]\s+(.*)$/);
            const numMatch = line.match(/^\s*(\d+)\.\s+(.*)$/);

            if (bulletMatch) {
                if (inNumList) { formatted.push('</ol>'); inNumList = false; }
                if (!inList) { formatted.push('<ul class="coach-list">'); inList = true; }
                formatted.push(`<li>${bulletMatch[1]}</li>`);
            } else if (numMatch) {
                if (inList) { formatted.push('</ul>'); inList = false; }
                if (!inNumList) { formatted.push('<ol class="coach-num-list">'); inNumList = true; }
                formatted.push(`<li>${numMatch[2]}</li>`);
            } else {
                if (inList) { formatted.push('</ul>'); inList = false; }
                if (inNumList) { formatted.push('</ol>'); inNumList = false; }
                if (line.trim() !== '') {
                    formatted.push(`<p>${line}</p>`);
                }
            }
        }
        if (inList) formatted.push('</ul>');
        if (inNumList) formatted.push('</ol>');

        return formatted.length > 0 ? formatted.join('') : `<p>${safe}</p>`;
    };

    const highlightAndScrollToParagraph = (pIndex) => {
        const pNum = parseInt(pIndex, 10);
        if (isNaN(pNum)) return;

        const readingControl = window.SocratesReading;
        const currentMode = readingControl ? readingControl.getMode() : (localStorage.getItem('SR_READING_MODE') || 'scroll');

        // A. Mode Halaman (Kertas Buku)
        if (currentMode === 'book' && readingControl) {
            const targetPageIdx = readingControl.findPageForParagraph(pNum);
            readingControl.setPage(targetPageIdx, true);

            setTimeout(() => {
                const bookSheet = document.querySelector('[data-book-sheet]');
                if (!bookSheet) return;

                document.querySelectorAll('.passage-para-block.is-targeted').forEach((el) => {
                    el.classList.remove('is-targeted');
                });

                const target = bookSheet.querySelector(`#para-${pNum}`) || bookSheet.querySelector(`[data-paragraph-index="${pNum}"]`);
                if (target) {
                    target.classList.add('is-targeted');

                    const pPanel = document.querySelector('[data-passage-panel]');
                    if (pPanel) {
                        const panelRect = pPanel.getBoundingClientRect();
                        if (panelRect.top < 60 || panelRect.top > window.innerHeight * 0.4) {
                            const windowTargetY = window.scrollY + panelRect.top - 70;
                            window.scrollTo({ top: Math.max(0, windowTargetY), behavior: 'smooth' });
                        }
                    }
                }
            }, 70);
            return;
        }

        // B. Mode Gulir Vertikal
        const scrollReader = document.querySelector('[data-scroll-reader]');
        const target = scrollReader
            ? (scrollReader.querySelector(`#para-${pNum}`) || scrollReader.querySelector(`[data-paragraph-index="${pNum}"]`))
            : document.getElementById(`para-${pNum}`);

        if (!target) return;

        document.querySelectorAll('.passage-para-block.is-targeted').forEach((el) => {
            el.classList.remove('is-targeted');
        });

        target.classList.add('is-targeted');

        const elementToScroll = (target.previousElementSibling && target.previousElementSibling.tagName === 'H3')
            ? target.previousElementSibling
            : target;

        const scrollContainer = document.querySelector('[data-reading-scroll-container]');
        if (scrollContainer && scrollContainer.classList.contains('is-mode-scroll')) {
            const containerRect = scrollContainer.getBoundingClientRect();
            const elemRect = elementToScroll.getBoundingClientRect();
            const targetScrollTop = elemRect.top - containerRect.top + scrollContainer.scrollTop - 24;
            scrollContainer.scrollTo({ top: Math.max(0, targetScrollTop), behavior: 'smooth' });
        }

        const pPanel = document.querySelector('[data-passage-panel]');
        if (pPanel) {
            const panelRect = pPanel.getBoundingClientRect();
            if (panelRect.top < 60 || panelRect.top > window.innerHeight * 0.4) {
                const windowTargetY = window.scrollY + panelRect.top - 70;
                window.scrollTo({ top: Math.max(0, windowTargetY), behavior: 'smooth' });
            }
        }
    };

    document.addEventListener('click', (e) => {
        const pill = e.target.closest('[data-jump-para]');
        if (!pill) return;
        highlightAndScrollToParagraph(pill.dataset.jumpPara);
    });

    const addMessage = (role, content, extraClass = '') => {
        const row = document.createElement('div');
        row.className = `coach-msg-row coach-msg-${role}${extraClass ? ` ${extraClass}` : ''}`;

        const avatar = document.createElement('div');
        avatar.className = 'coach-msg-avatar';
        avatar.innerHTML = role === 'assistant'
            ? `<div class="coach-avatar-icon coach-avatar-socrates"><svg class="w-3.5 h-3.5 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg></div>`
            : `<div class="coach-avatar-icon coach-avatar-student"><svg class="w-3.5 h-3.5 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>`;

        const body = document.createElement('div');
        body.className = 'coach-msg-body';

        const now = new Date();
        const timeStr = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
        const authorName = role === 'assistant' ? 'Socrates' : 'Kamu';
        const badgeHtml = role === 'assistant' ? '<span class="coach-msg-badge">Tutor AI</span>' : '';

        const meta = document.createElement('div');
        meta.className = 'coach-msg-meta';
        meta.innerHTML = `<span class="coach-msg-author">${authorName}</span>${badgeHtml}<span class="coach-msg-time">${timeStr}</span>`;

        const bubble = document.createElement('div');
        bubble.className = `coach-msg-bubble coach-message-${role}`;
        if (role === 'assistant') {
            bubble.innerHTML = renderMarkdown(content);
        } else {
            bubble.textContent = content;
        }

        body.append(meta, bubble);
        row.append(avatar, body);
        transcript.append(row);
        transcript.scrollTop = transcript.scrollHeight;
        return row;
    };

    const addLoadingMessage = () => {
        const row = document.createElement('div');
        row.className = 'coach-msg-row coach-msg-assistant coach-msg-loading';
        row.setAttribute('data-coach-loading', 'true');

        const avatar = document.createElement('div');
        avatar.className = 'coach-msg-avatar';
        avatar.innerHTML = `<div class="coach-avatar-icon coach-avatar-socrates"><svg class="w-3.5 h-3.5 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg></div>`;

        const body = document.createElement('div');
        body.className = 'coach-msg-body';

        const meta = document.createElement('div');
        meta.className = 'coach-msg-meta';
        meta.innerHTML = `<span class="coach-msg-author">Socrates</span><span class="coach-msg-badge">Tutor AI</span>`;

        const bubble = document.createElement('div');
        bubble.className = 'coach-msg-bubble coach-message-assistant coach-bubble-loading';
        bubble.innerHTML = `<span class="coach-typing-dots"><span class="dot"></span><span class="dot"></span><span class="dot"></span></span><span class="coach-typing-label">Socrates sedang menelaah bacaan…</span>`;

        body.append(meta, bubble);
        row.append(avatar, body);
        transcript.append(row);
        transcript.scrollTop = transcript.scrollHeight;
        return row;
    };

    // Format markdown pada bubble yang sudah ada di HTML
    transcript.querySelectorAll('[data-markdown-content]').forEach((el) => {
        const raw = el.textContent || '';
        el.innerHTML = renderMarkdown(raw);
    });

    const updateCount = () => {
        if (count) {
            count.textContent = `${input.value.length} / ${maxLength}`;
        }
    };

    const autoResize = () => {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 130) + 'px';
        updateCount();
    };

    input.addEventListener('input', autoResize);

    // Kirim pesan dengan Enter (Shift+Enter untuk baris baru)
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            if (!send.disabled && input.value.trim().length > 0) {
                form.requestSubmit();
            }
        }
    });

    // Reset percakapan di antarmuka
    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            const firstRow = transcript.querySelector('.coach-msg-row');
            transcript.innerHTML = '';
            if (firstRow) {
                transcript.append(firstRow);
            }
            history = [];
            input.value = '';
            input.style.height = 'auto';
            updateCount();
            if (errorBox) errorBox.hidden = true;
            input.focus();
        });
    }

    prompts.forEach((button) => button.addEventListener('click', () => {
        input.value = button.dataset.coachPrompt;
        autoResize();
        input.focus();
    }));

    if (retryBtn) {
        retryBtn.addEventListener('click', () => {
            if (errorBox) errorBox.hidden = true;
            if (lastFailedMessage) {
                input.value = lastFailedMessage;
                autoResize();
                form.requestSubmit();
            }
        });
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const message = input.value.trim();
        if (!message || send.disabled) return;

        lastFailedMessage = '';
        if (errorBox) {
            errorBox.hidden = true;
            if (errorText) errorText.textContent = '';
        }

        addMessage('user', message);
        input.value = '';
        input.style.height = 'auto';
        updateCount();

        send.disabled = true;
        prompts.forEach((button) => { button.disabled = true; });
        sendLabel.textContent = 'Berpikir…';
        transcript.setAttribute('aria-busy', 'true');
        const loading = addLoadingMessage();

        try {
            const response = await fetch(panel.dataset.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    session_id: Number(panel.dataset.sessionId),
                    message,
                    history: history.slice(-6).map((m) => ({ role: m.role, content: String(m.content || '').slice(0, 600) })),
                }),
            });
            const responseText = await response.text();
            let data = {};
            try {
                data = responseText ? JSON.parse(responseText) : {};
            } catch (_) {
                data = {};
            }

            if (!response.ok) {
                const serverUnavailable = response.status >= 500;
                throw new Error(data.message || (serverUnavailable
                    ? 'Tutor AI sedang mengalami gangguan server. Pertanyaanmu tetap ada di kolom; coba lagi sebentar.'
                    : 'Tutor AI belum dapat menjawab. Periksa pesan lalu coba lagi.'));
            }

            if (typeof data.reply !== 'string' || data.reply.trim() === '') {
                throw new Error('Tutor AI belum mengirim jawaban. Pesanmu tetap ada; coba kirim ulang.');
            }

            loading.remove();
            addMessage('assistant', data.reply);

            if (data.remaining_quota !== undefined && quotaVal) {
                quotaVal.textContent = data.remaining_quota;
            }

            const paraMatch = data.reply.match(/(?:\[?\s*¶\s*(\d+)\s*\]?|\bparagraf\s+\[?\s*¶?\s*(\d+)\s*\]?)/i);
            if (paraMatch) {
                highlightAndScrollToParagraph(paraMatch[1] || paraMatch[2]);
            }
            history.push({ role: 'user', content: message }, { role: 'assistant', content: data.reply });
            history.splice(0, Math.max(0, history.length - 6));
        } catch (requestError) {
            loading.remove();
            lastFailedMessage = message;
            if (errorBox) {
                if (errorText) {
                    errorText.textContent = requestError.message || 'Koneksi bermasalah. Periksa koneksi lalu coba lagi.';
                }
                errorBox.hidden = false;
            }
            input.value = message;
            autoResize();
        } finally {
            send.disabled = false;
            prompts.forEach((button) => { button.disabled = false; });
            sendLabel.textContent = 'Kirim';
            transcript.setAttribute('aria-busy', 'false');
            input.focus();
        }
    });
}
