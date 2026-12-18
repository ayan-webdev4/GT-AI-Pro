// Mic: Chrome/Edge me seedha speech recognition, warna recording server ko jati hai
const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
let rec = null, mic = $('micBtn'), micOn = false, chunks = [];
function micOff() { micOn = false; mic.classList.remove('rec'); }
mic.onclick = async () => {
  showView('chat');
  if (micOn) { rec.stop(); return; }
  if (SR) {
    rec = new SR(); rec.lang = 'en-US'; rec.interimResults = true; micOn = true; mic.classList.add('rec');
    rec.onresult = ev => input.value = [...ev.results].map(r => r[0].transcript).join(' ');
    rec.onerror = ev => add('assistant', 'Mic error: ' + ev.error + (ev.error === 'not-allowed' ? ' — address bar ke 🔒 icon se Microphone Allow karein.' : ''));
    rec.onend = micOff; rec.start(); return;
  }
  try {
    const s = await navigator.mediaDevices.getUserMedia({ audio: true });
    rec = new MediaRecorder(s); chunks = []; micOn = true; mic.classList.add('rec');
    rec.ondataavailable = e => chunks.push(e.data);
    rec.onstop = async () => { micOff(); s.getTracks().forEach(t => t.stop());
      const fd = new FormData(); fd.append('audio', new Blob(chunks, { type: rec.mimeType }));
      const r = await (await fetch('../api/voice.php', { method: 'POST', body: fd })).json();
      if (r.text) input.value = r.text; else add('assistant', r.error); };
    rec.start();
  } catch (e) { add('assistant', 'Microphone allow nahi hai.'); }
};
