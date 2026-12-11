/**
 * AI Chat — ready for your API
 * --------------------------------
 * To connect a real AI:
 * 1. Edit AIChat.config.endpoint (and headers/apiKey if needed)
 * 2. Optionally adjust AIChat.sendToAI() if your API response shape differs
 * 3. Keep AIChat.config.enabled = true
 *
 * Expected default response JSON: { "reply": "..." }
 * Or plain text. Adjust parseReply() if your API differs.
 */
const AIChat = {
  config: { 
    /** Set to true once your backend/API is ready */
    enabled: true,
    /** Your chat API URL, e.g. 'api/ai-chat.php' or a third-party endpoint */
    endpoint: 'api/ai-chat.php',
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-Token': (document.querySelector('meta[name="csrf-token"]') || {}).content || '',
    },
  },

  /** Eerdere berichten van dit gesprek: [{role: 'user'|'assistant', text}] */
  history: [],
  lastPlain: '',

  elements: {
    messages: null,
    empty: null,
    form: null,
    input: null,
    status: null,
  },

  init() {
    this.elements.messages = document.getElementById('chat-messages');
    this.elements.empty = document.getElementById('chat-empty');
    this.elements.form = document.getElementById('chat-form');
    this.elements.input = document.getElementById('chat-input');
    this.elements.status = document.getElementById('chat-status');

    if (!this.elements.form) return;

    this.updateStatus();

    this.elements.form.addEventListener('submit', (e) => {
      e.preventDefault();
      this.handleSubmit();
    });
  },

  updateStatus() {
    if (!this.elements.status) return;
    if (this.config.enabled) {
      this.elements.status.textContent = '';
      this.elements.status.classList.remove('warning');
    } else {
      this.elements.status.textContent =
        'AI is nog niet gekoppeld. Stel AIChat.config in assets/js/ai-chat.js in om te verbinden.';
      this.elements.status.classList.add('warning');
    }
  },

  async handleSubmit() {
    const text = (this.elements.input.value || '').trim();
    if (!text) return;

    this.elements.input.value = '';
    this.hideEmpty();
    this.appendMessage('user', text);

    if (!this.config.enabled) {
      this.appendMessage(
        'ai',
        'De AI-koppeling is nog niet ingesteld. Open <code>assets/js/ai-chat.js</code> en configureer <code>AIChat.config</code> (endpoint + enabled).'
      );
      return;
    }

    const typingEl = this.appendTyping();

    try {
      const reply = await this.sendToAI(text);
      if (this.lastPlain) {
        this.history.push({ role: 'user', text }, { role: 'assistant', text: this.lastPlain });
        this.history = this.history.slice(-6);
      }
      typingEl.remove();
      this.appendMessage('ai', reply || '(Geen antwoord ontvangen)');
    } catch (err) {
      typingEl.remove();
      this.appendMessage(
        'ai',
        'Er ging iets mis bij het ophalen van een antwoord. Controleer je API-instellingen.'
      );
      console.error('[AIChat]', err);
    }
  },

  /**
   * Hook this up to your AI backend.
   * Override or edit this method if your request/response format differs.
   */
  async sendToAI(message) {
    const res = await fetch(this.config.endpoint, {
      method: this.config.method,
      headers: this.config.headers,
      body: JSON.stringify({ message, history: this.history }),
    });

    if (!res.ok) {
      throw new Error(`AI request failed: ${res.status}`);
    }

    this.lastPlain = '';
    const contentType = res.headers.get('content-type') || '';
    if (contentType.includes('application/json')) {
      const data = await res.json();
      this.lastPlain = typeof data.answer === 'string' ? data.answer : '';
      return this.parseReply(data);
    }

    return await res.text();
  },

  /** Map your API JSON to a display string */
  parseReply(data) {
    if (typeof data === 'string') return data;
    return data.reply ?? data.message ?? data.content ?? data.answer ?? JSON.stringify(data);
  },

  hideEmpty() {
    if (this.elements.empty) {
      this.elements.empty.hidden = true;
    }
  },

  appendMessage(role, htmlOrText) {
    const row = document.createElement('div');
    row.className = `chat-message ${role}`;

    const bubble = document.createElement('div');
    bubble.className = 'chat-bubble';
    // Allow simple HTML from AI (lists); escape user text
    if (role === 'user') {
      bubble.textContent = htmlOrText;
    } else {
      bubble.innerHTML = htmlOrText;
    }

    row.appendChild(bubble);
    this.elements.messages.appendChild(row);
    this.scrollToBottom();
    return row;
  },

  appendTyping() {
    const row = document.createElement('div');
    row.className = 'chat-message ai';
    row.innerHTML =
      '<div class="chat-bubble typing" aria-label="Bezig met zoeken">Bezig met zoeken'
      + '<span class="typing-dots" aria-hidden="true"><span>.</span><span>.</span><span>.</span></span></div>';
    this.elements.messages.appendChild(row);
    this.scrollToBottom();
    return row;
  },

  scrollToBottom() {
    if (this.elements.messages) {
      this.elements.messages.scrollTop = this.elements.messages.scrollHeight;
    }
  },
};

document.addEventListener('DOMContentLoaded', () => AIChat.init());
