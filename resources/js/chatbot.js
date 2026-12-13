function renderSafeFormattedText(targetEl, rawText) {
    targetEl.textContent = '';
    const text = String(rawText ?? '');
    const regex = /\*\*([^*]+)\*\*/g;
    let lastIndex = 0;
    let match;

    while ((match = regex.exec(text)) !== null) {
        if (match.index > lastIndex) {
            targetEl.appendChild(document.createTextNode(text.slice(lastIndex, match.index)));
        }
        const strong = document.createElement('strong');
        strong.className = 'font-semibold';
        strong.textContent = match[1];
        targetEl.appendChild(strong);
        lastIndex = regex.lastIndex;
    }

    if (lastIndex < text.length) {
        targetEl.appendChild(document.createTextNode(text.slice(lastIndex)));
    }
}

function isSafeUrl(url) {
    if (typeof url !== 'string') return false;
    return url.startsWith('/') || url.startsWith('https://') || url.startsWith('http://');
}

function initChatbot() {
    const panel = document.getElementById('jj-chat-panel');
    const toggleBtn = document.getElementById('jj-chat-toggle');
    const closeBtn = document.getElementById('jj-chat-close');
    const refreshBtn = document.getElementById('jj-chat-refresh');
    const messagesEl = document.getElementById('jj-chat-messages');
    const form = document.getElementById('jj-chat-form');
    const input = document.getElementById('jj-chat-input');
    const submitBtn = document.getElementById('jj-chat-submit');
    const limitNotice = document.getElementById('jj-chat-limit-notice');
    const limitText = document.getElementById('jj-chat-limit-text');

    const tplUser = document.getElementById('jj-tpl-user');
    const tplBot = document.getElementById('jj-tpl-bot');
    const tplTyping = document.getElementById('jj-tpl-typing');
    const tplRujukan = document.getElementById('jj-tpl-rujukan');
    const tplError = document.getElementById('jj-tpl-error');

    if (!panel || !toggleBtn || !messagesEl || !form || !input || !submitBtn) {
        return;
    }

    const endpoint = panel.dataset.endpoint || '/api/chat';
    const reduceMotion = Boolean(
        (window.JJ && window.JJ.reduceMotion) ||
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    );
    const MAX_RIWAYAT = 6;
    let riwayat = [];
    let isLoading = false;
    let isRateLimited = false;
    let rateLimitTimer = null;
    let closeTimer = null;
    let lastUserMessage = '';
    let typingNode = null;

    function scrollToBottom() {
        requestAnimationFrame(() => {
            messagesEl.scrollTo({
                top: messagesEl.scrollHeight,
                behavior: reduceMotion ? 'auto' : 'smooth',
            });
        });
    }

    function syncControls() {
        const disabled = isLoading || isRateLimited;
        input.disabled = disabled;
        submitBtn.disabled = disabled;
    }

    function openPanel() {
        if (closeTimer) {
            clearTimeout(closeTimer);
            closeTimer = null;
        }
        panel.hidden = false;
        toggleBtn.setAttribute('aria-expanded', 'true');

        if (reduceMotion) {
            panel.classList.remove('jj-chat-panel-closed');
        } else {
            panel.classList.add('jj-chat-panel-closed');
            void panel.offsetWidth;
            panel.classList.remove('jj-chat-panel-closed');
        }

        if (!input.disabled) {
            input.focus();
        }
    }

    function closePanel() {
        if (panel.hidden) return;
        toggleBtn.setAttribute('aria-expanded', 'false');

        if (reduceMotion) {
            panel.classList.add('jj-chat-panel-closed');
            panel.hidden = true;
            toggleBtn.focus();
            return;
        }

        const finishClose = () => {
            if (closeTimer) {
                clearTimeout(closeTimer);
                closeTimer = null;
            }
            panel.hidden = true;
        };

        panel.classList.add('jj-chat-panel-closed');
        panel.addEventListener('transitionend', function onEnd(event) {
            if (event.target !== panel || event.propertyName !== 'opacity') return;
            panel.removeEventListener('transitionend', onEnd);
            finishClose();
        });
        closeTimer = setTimeout(finishClose, 230);
        toggleBtn.focus();
    }

    function appendUserBubble(text) {
        const clone = tplUser.content.cloneNode(true);
        const textEl = clone.querySelector('[data-jj-text]');
        textEl.textContent = text;
        messagesEl.appendChild(clone);
        scrollToBottom();
    }

    function showTyping() {
        removeTyping();
        const clone = tplTyping.content.cloneNode(true);
        typingNode = clone.firstElementChild;
        if (typingNode) {
            messagesEl.appendChild(typingNode);
            scrollToBottom();
        }
    }

    function removeTyping() {
        if (typingNode && typingNode.parentNode) {
            typingNode.parentNode.removeChild(typingNode);
        }
        typingNode = null;
    }

    function appendBotBubble(jawaban, rujukan) {
        const clone = tplBot.content.cloneNode(true);
        const textEl = clone.querySelector('[data-jj-text]');
        const rujukanListEl = clone.querySelector('[data-jj-rujukan-list]');

        renderSafeFormattedText(textEl, jawaban);

        if (Array.isArray(rujukan) && rujukan.length > 0 && rujukanListEl) {
            rujukan.forEach((item) => {
                if (!item || typeof item.nama !== 'string' || !isSafeUrl(item.url)) {
                    return;
                }
                const cardClone = tplRujukan.content.cloneNode(true);
                const namaEl = cardClone.querySelector('[data-jj-nama]');
                const urlEl = cardClone.querySelector('[data-jj-url]');
                namaEl.textContent = item.nama;
                urlEl.setAttribute('href', item.url);
                rujukanListEl.appendChild(cardClone);
            });

            if (rujukanListEl.children.length > 0) {
                rujukanListEl.hidden = false;
            }
        }

        messagesEl.appendChild(clone);
        scrollToBottom();
    }

    function appendErrorBubble(message, allowRetry) {
        const clone = tplError.content.cloneNode(true);
        const errTextEl = clone.querySelector('[data-jj-error-text]');
        const retryBtn = clone.querySelector('[data-jj-retry]');

        errTextEl.textContent = message;

        if (!allowRetry && retryBtn) {
            retryBtn.hidden = true;
        } else if (retryBtn) {
            retryBtn.addEventListener('click', () => {
                if (isLoading || isRateLimited || !lastUserMessage) return;
                sendMessage(lastUserMessage, true);
            });
        }

        messagesEl.appendChild(clone);
        scrollToBottom();
    }

    function pushRiwayat(peran, teks) {
        riwayat.push({ peran, teks });
        if (riwayat.length > MAX_RIWAYAT) {
            riwayat = riwayat.slice(riwayat.length - MAX_RIWAYAT);
        }
    }

    function activateRateLimit() {
        isRateLimited = true;
        if (limitText) {
            limitText.textContent = 'Terlalu banyak pesan. Tunggu sebentar.';
        }
        if (limitNotice) {
            limitNotice.hidden = false;
        }
        syncControls();

        if (rateLimitTimer) {
            clearTimeout(rateLimitTimer);
        }

        rateLimitTimer = setTimeout(() => {
            isRateLimited = false;
            if (limitNotice) {
                limitNotice.hidden = true;
            }
            syncControls();
            if (!panel.hidden) {
                input.focus();
            }
        }, 15000);
    }

    function extractValidationMessage(data) {
        if (data && data.errors && typeof data.errors === 'object') {
            const firstKey = Object.keys(data.errors)[0];
            if (firstKey && Array.isArray(data.errors[firstKey]) && data.errors[firstKey][0]) {
                return String(data.errors[firstKey][0]);
            }
        }
        if (data && typeof data.message === 'string' && data.message.trim() !== '') {
            return data.message;
        }
        return 'Permintaan tidak valid. Periksa kembali pesanmu.';
    }

    async function sendMessage(rawText, isRetry = false) {
        const text = rawText.trim();
        if (!text || isLoading || isRateLimited) {
            return;
        }

        lastUserMessage = text;

        if (!isRetry) {
            appendUserBubble(text);
        }

        const riwayatUntukKirim = riwayat.slice(-MAX_RIWAYAT);

        isLoading = true;
        syncControls();
        showTyping();

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    pesan: text,
                    riwayat: riwayatUntukKirim,
                }),
            });

            removeTyping();

            if (response.status === 422) {
                let errData = null;
                try {
                    errData = await response.json();
                } catch (_) {
                    errData = null;
                }
                appendErrorBubble(extractValidationMessage(errData), false);
                return;
            }

            if (response.status === 429) {
                activateRateLimit();
                return;
            }

            if (!response.ok) {
                appendErrorBubble('Maaf, asisten sedang sibuk. Coba lagi sebentar.', true);
                return;
            }

            const data = await response.json();
            const jawaban = typeof data.jawaban === 'string' ? data.jawaban : '';
            const rujukan = Array.isArray(data.rujukan) ? data.rujukan : [];

            appendBotBubble(jawaban, rujukan);
            pushRiwayat('user', text);
            pushRiwayat('bot', jawaban);
        } catch (_) {
            removeTyping();
            appendErrorBubble('Tidak dapat terhubung ke server. Periksa koneksimu dan coba lagi.', true);
        } finally {
            isLoading = false;
            syncControls();
            if (!panel.hidden && !isRateLimited) {
                input.focus();
            }
        }
    }

    function resetConversation() {
        if (isLoading) return;
        riwayat = [];
        lastUserMessage = '';
        removeTyping();

        Array.from(messagesEl.children).forEach((child) => {
            if (!child.hasAttribute('data-jj-welcome')) {
                child.remove();
            }
        });

        input.value = '';
        if (!panel.hidden && !isRateLimited) {
            input.focus();
        }
    }

    toggleBtn.addEventListener('click', () => {
        if (panel.hidden) {
            openPanel();
        } else {
            closePanel();
        }
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', closePanel);
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', resetConversation);
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            closePanel();
        }
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const text = input.value;
        if (!text.trim() || isLoading || isRateLimited) {
            return;
        }
        input.value = '';
        sendMessage(text);
    });

    messagesEl.querySelectorAll('.jj-chat-chip').forEach((chip) => {
        chip.addEventListener('click', () => {
            const text = chip.textContent ? chip.textContent.trim() : '';
            if (text) {
                sendMessage(text);
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', initChatbot);
