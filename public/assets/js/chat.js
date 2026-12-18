let convId = 0, pending = null, speakingBtn = null;
const $ = id => document.getElementById(id);
const box = $('messages'), input = $('msgInput');

function escapeHtml(s) {
  return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

// Rich Markdown -> Clean HTML formatter with Code Copy buttons
function renderMarkdown(raw) {
  if (!raw) return '';
  const codeBlocks = [];
  let text = String(raw).replace(/```([a-zA-Z0-9_-]*)\n([\s\S]*?)```/g, (_, lang, code) => {
    const idx = codeBlocks.length;
    const cleanCode = code.replace(/\n$/, '');
    codeBlocks.push(
      `<div class="code-wrap"><div class="code-head"><span>${escapeHtml(lang || 'code')}</span><button type="button" class="copy-code-btn" onclick="copyCodeBlock(this)">📋 Copy</button></div><pre><code>${escapeHtml(cleanCode)}</code></pre></div>`
    );
    return `@@CODEBLOCK_${idx}@@`;
  });

  text = escapeHtml(text);
  // Inline code
  text = text.replace(/`([^`\n]+)`/g, '<code class="inline-code">$1</code>');
  // Headings
  text = text.replace(/^### (.+)$/gm, '<h4>$1</h4>');
  text = text.replace(/^## (.+)$/gm, '<h3>$1</h3>');
  text = text.replace(/^# (.+)$/gm, '<h2>$1</h2>');
  // Bold, Italic, Strikethrough
  text = text.replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>');
  text = text.replace(/\*([^*\n]+)\*/g, '<em>$1</em>');
  text = text.replace(/~~([^~\n]+)~~/g, '<del>$1</del>');
  // Checkboxes & Bullet Lists
  text = text.replace(/^- \[x\] (.+)$/gm, '<div class="md-li">☑ <del>$1</del></div>');
  text = text.replace(/^- \[ \] (.+)$/gm, '<div class="md-li">☐ $1</div>');
  text = text.replace(/^[\*-] (.+)$/gm, '<div class="md-li">• $1</div>');
  text = text.replace(/^\d+\. (.+)$/gm, '<div class="md-li">▪ $1</div>');
  // Line breaks
  text = text.replace(/\n/g, '<br>');
  // Restore code blocks
  text = text.replace(/@@CODEBLOCK_(\d+)@@/g, (_, i) => codeBlocks[Number(i)]);
  return text;
}

window.copyCodeBlock = function(btn) {
  const code = btn.closest('.code-wrap').querySelector('code').textContent;
  navigator.clipboard.writeText(code);
  const old = btn.textContent;
  btn.textContent = '✅ Copied!';
  setTimeout(() => btn.textContent = old, 1500);
};

window.copyMsgText = function(btn) {
  const raw = btn.closest('.msg').dataset.raw || btn.closest('.msg').querySelector('.msg-body').textContent;
  navigator.clipboard.writeText(raw);
  btn.textContent = '✅';
  setTimeout(() => btn.textContent = '📋', 1400);
};

window.speakMsgText = function(btn) {
  if (!('speechSynthesis' in window)) return alert('Aap ka browser Text-to-Speech support nahi karta.');
  if (speechSynthesis.speaking && speakingBtn === btn) {
    speechSynthesis.cancel();
    btn.textContent = '🔊';
    speakingBtn = null;
    return;
  }
  speechSynthesis.cancel();
  if (speakingBtn) speakingBtn.textContent = '🔊';
  const raw = btn.closest('.msg').dataset.raw || btn.closest('.msg').querySelector('.msg-body').textContent;
  const clean = raw.replace(/```[\s\S]*?```/g, 'Code block.').replace(/[#*`_~]/g, '');
  const u = new SpeechSynthesisUtterance(clean);
  u.rate = 1.02;
  speakingBtn = btn;
  btn.textContent = '⏹';
  u.onend = () => { btn.textContent = '🔊'; speakingBtn = null; };
  speechSynthesis.speak(u);
};

function add(role, text, html) {
  showView('chat'); $('hero').hidden = true; box.hidden = false;
  const d = document.createElement('div');
  d.className = 'msg ' + role;
  d.dataset.raw = text || '';

  const body = document.createElement('div');
  body.className = 'msg-body';
  if (html) {
    body.innerHTML = text;
  } else if (role === 'assistant' && text !== '...') {
    body.innerHTML = renderMarkdown(text);
  } else {
    body.textContent = text;
  }
  d.appendChild(body);

  if (role === 'assistant') {
    const acts = document.createElement('div');
    acts.className = 'msg-actions';
    acts.innerHTML = `<button type="button" onclick="copyMsgText(this)" title="Copy response">📋</button><button type="button" onclick="speakMsgText(this)" title="Listen / Read aloud">🔊</button>`;
    d.appendChild(acts);
  }

  box.appendChild(d);
  box.scrollTop = box.scrollHeight;
  return d;
}

async function post(url, data) {
  try {
    const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
    const t = await r.text();
    try { return JSON.parse(t); } catch (e) { return { error: 'Server error: ' + t.replace(/<[^>]+>/g, ' ').slice(0, 300) }; }
  } catch (e) { return { error: 'Server tak pohanch nahi saka. Apache chal raha hai?' }; }
}

async function send(text) {
  text = text.trim();
  if (!text && !pending) return;
  const att = pending; pending = null; input.placeholder = 'Type your message here...';
  add('user', (text || 'Is file ko summarize karo') + (att ? '\n📎 ' + att.name : ''));
  input.value = '';
  const wait = add('assistant', '...');
  const body = wait.querySelector('.msg-body');
  const mode = $('modeSelect') ? $('modeSelect').value : 'default';

  try {
    const res = await fetch('../api/chat.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ message: text || 'Is file ko summarize karo', conversation_id: convId, attachment: att ? att.file : '', mode })
    });

    const ctype = res.headers.get('content-type') || '';
    if (!ctype.includes('text/event-stream')) {
      const raw = await res.text();
      try {
        const j = JSON.parse(raw);
        const out = j.reply || j.error || 'Kuch ghalat hua';
        wait.dataset.raw = out;
        body.innerHTML = renderMarkdown(out);
      } catch (e) {
        body.textContent = 'Server error: ' + raw.replace(/<[^>]+>/g, ' ').slice(0, 300);
      }
      refreshRight();
      return;
    }

    const reader = res.body.getReader();
    const decoder = new TextDecoder();
    let buffer = '';
    let fullRaw = '';
    let started = false;

    while (true) {
      const { value, done } = await reader.read();
      if (done) break;
      buffer += decoder.decode(value, { stream: true });
      const lines = buffer.split('\n');
      buffer = lines.pop();

      for (const line of lines) {
        if (!line.startsWith('data: ')) continue;
        try {
          const ev = JSON.parse(line.slice(6));
          if (ev.conversation_id) convId = ev.conversation_id;
          if (ev.status && !started) {
            body.textContent = ev.status;
          }
          if (ev.chunk) {
            started = true;
            fullRaw += ev.chunk;
            wait.dataset.raw = fullRaw;
            body.innerHTML = renderMarkdown(fullRaw);
            box.scrollTop = box.scrollHeight;
          }
          if (ev.image) {
            const imgWrap = document.createElement('div');
            imgWrap.className = 'gen-img-wrap';
            imgWrap.innerHTML = `<img src="${ev.image}" alt="Generated Image"><a href="${ev.image}" download="gt-ai-image.png" class="dl-btn">⬇ Download Image</a>`;
            body.appendChild(imgWrap);
            box.scrollTop = box.scrollHeight;
          }
          if (ev.refresh) {
            refreshRight();
          }
        } catch (e) {}
      }
    }
    if (!started) body.textContent = '⚠️ Jawab nahi aaya.';
  } catch (e) {
    body.textContent = 'Server tak pohanch nahi saka. Apache chal raha hai?';
  }
  box.scrollTop = box.scrollHeight;
  refreshRight();
}

$('chatForm').onsubmit = e => { e.preventDefault(); send(input.value); };
document.querySelectorAll('.bubble[data-p]').forEach(b => b.onclick = () => send(b.dataset.p));
$('pdfBubble').onclick = () => $('fileInput').click();
$('brainBtn').onclick = () => { showView('chat'); input.value = 'Brainstorm ideas about: ' + input.value.replace(/^Brainstorm ideas about:\s*/, ''); input.focus(); };
$('newBtn').onclick = () => { convId = 0; pending = null; box.innerHTML = ''; box.hidden = true; $('hero').hidden = false; showView('chat'); };
$('exportBtn').onclick = () => {
  const msgs = [...box.querySelectorAll('.msg')];
  if (!msgs.length) return alert('Export karne ke liye pehle koi chat karein.');
  const txt = msgs.map(m => (m.classList.contains('user') ? 'YOU: ' : 'GT-AI: ') + (m.dataset.raw || m.querySelector('.msg-body').textContent)).join('\n\n----------------------------------------\n\n');
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([txt], { type: 'text/plain;charset=utf-8' }));
  a.download = 'GT-AI-Chat-' + new Date().toISOString().slice(0, 10) + '.txt';
  a.click();
};
$('histBtn').onclick = async () => {
  showView('chat'); $('hero').hidden = true; box.hidden = false; box.innerHTML = '';
  const l = await (await fetch('../api/conversations.php')).json();
  if (!l.length) return add('assistant', 'Abhi koi purani chat nahi hai.');
  l.forEach(c => { const b = document.createElement('button'); b.className = 'hist'; b.textContent = c.title + '  —  ' + c.created_at;
    b.onclick = async () => { convId = c.id; const m = await (await fetch('../api/conversations.php?id=' + c.id)).json(); box.innerHTML = ''; m.forEach(x => add(x.role, x.content)); };
    box.appendChild(b); });
};
