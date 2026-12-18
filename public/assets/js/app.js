// Dark/Light mode (browser me yaad rehta hai)
const t = document.getElementById('themeToggle');
const saved = localStorage.getItem('gt-theme') || 'dark';
document.body.classList.toggle('light', saved === 'light');
if (t) { t.checked = saved === 'dark'; t.onchange = () => { const m = t.checked ? 'dark' : 'light'; localStorage.setItem('gt-theme', m); document.body.classList.toggle('light', m === 'light'); }; }
