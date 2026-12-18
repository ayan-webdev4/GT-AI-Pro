// Text files ka content box me aata hai; image/pdf AI ko attach ho kar jati hai
$('fileInput').onchange = async e => {
  const f = e.target.files[0]; if (!f) return;
  const fd = new FormData(); fd.append('file', f);
  let r; try { r = JSON.parse(await (await fetch('../api/upload.php', { method: 'POST', body: fd })).text()); } catch (x) { r = { error: 'Upload fail' }; }
  e.target.value = '';
  if (r.error) return add('assistant', r.error);
  showView('chat');
  if (r.text) { input.value = 'Is file ko summarize karein (' + r.name + '):\n' + r.text; }
  else { pending = { file: r.file, name: r.name }; input.placeholder = '📎 ' + r.name + ' — sawal likhein ya seedha Send dabayein'; }
  input.focus();
};
