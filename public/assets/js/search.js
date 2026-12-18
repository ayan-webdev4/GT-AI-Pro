$('searchBtn').onclick = async () => {
  const q = input.value.trim(); if (!q) { showView('chat'); input.placeholder = 'Yahan search likh kar dobara dabayein'; return input.focus(); }
  add('user', '🔍 ' + q); input.value = '';
  const w = add('assistant', 'Searching...');
  const b = w.querySelector('.msg-body');
  const r = await post('../api/search.php', { query: q });
  const out = r.reply || r.error;
  w.dataset.raw = out;
  b.innerHTML = renderMarkdown(out);
};
$('imageBtn').onclick = async () => {
  const p = input.value.trim(); if (!p) { showView('chat'); input.placeholder = 'Yahan likhein kaisi image chahiye, phir dobara dabayein'; return input.focus(); }
  add('user', '🖼 ' + p); input.value = '';
  const w = add('assistant', '🎨 Image ban rahi hai...');
  const b = w.querySelector('.msg-body');
  const r = await post('../api/image.php', { prompt: p });
  if (r.url) {
    w.dataset.raw = '[Generated Image: ' + p + ']';
    b.innerHTML = `<div class="gen-img-wrap"><img src="${r.url}" alt="${escapeHtml(p)}"><a href="${r.url}" download="gt-ai-image.png" class="dl-btn">⬇ Download Image</a></div>`;
  } else {
    b.textContent = '⚠️ ' + (r.error || 'Error');
  }
};
