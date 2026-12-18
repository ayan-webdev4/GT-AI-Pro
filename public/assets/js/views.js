// Sidebar ke saare pages + right panel (Tasks, Calendar, Notes, Integrations, Settings, Dashboard)
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
async function api(r, data) {
  const res = data ? await fetch('../api/data.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ r, ...data }) })
                   : await fetch('../api/data.php?r=' + r);
  return res.json();
}
const INTS = [['Slack', '#4a154b', '#'], ['WhatsApp', '#25d366', '✆'], ['Gmail', '#fff', 'M'], ['Notion', '#fff', 'N'], ['Twitter', '#1d9bf0', 't'], ['Instagram', '#d6249f', '◎'], ['Linkedin', '#0a66c2', 'in']];
const dark = n => ['Gmail', 'Notion'].includes(n) ? '#111' : '#fff';

function showView(v) {
  document.querySelectorAll('.view').forEach(x => x.hidden = x.id !== 'view-' + v);
  document.querySelectorAll('.nav>a[data-view]').forEach(a => a.classList.toggle('active', a.dataset.view === v));
  if (R[v]) R[v]();
}
document.addEventListener('click', async e => {
  const a = e.target.closest('[data-view]'); if (a) { e.preventDefault(); showView(a.dataset.view); return; }
  const t = e.target.closest('[data-do]'); if (!t) return;
  const [res, act] = t.dataset.do.split(':'), id = t.dataset.id;
  if (act === 'toggle' && res === 'integrations') await api('integrations', { action: 'toggle', name: t.dataset.name });
  else await api(res, { action: act, id });
  refreshRight(); if (R[currentView()]) R[currentView()]();
});
const currentView = () => (document.querySelector('.view:not([hidden])') || {}).id?.replace('view-', '');

async function refreshRight() {
  const [tasks, ints, st] = await Promise.all([api('tasks'), api('integrations'), api('stats')]);
  $('taskList').innerHTML = tasks.length ? tasks.slice(0, 5).map(t =>
    `<li><input type="checkbox" data-do="tasks:toggle" data-id="${t.id}" ${+t.done ? 'checked' : ''}><span>${esc(t.title)}</span><em>${esc(t.due_time)}</em></li>`).join('')
    : '<li><span style="color:var(--mut)">Koi task nahi. Tasks page se add karein.</span></li>';
  $('intGrid').innerHTML = INTS.map(([n, bg, ic]) =>
    `<div class="int ${ints.includes(n) ? 'on' : ''}" data-do="integrations:toggle" data-name="${n}" title="Connect/Disconnect"><span style="background:${bg};color:${dark(n)}">${ic}</span><small>${n}</small></div>`).join('')
    + '<div class="int" data-view="integrations"><span>+</span><small>Add New</small></div>';
  const pct = st.tasks_total ? Math.round(st.tasks_done / st.tasks_total * 100) : 0;
  $('donut').style.setProperty('--p', pct); $('pct').textContent = pct + '%';
  $('sDone').textContent = st.tasks_done; $('sMsg').textContent = st.messages; $('sNotes').textContent = st.notes;
}
const form = (id, html) => `<form class="inline" id="${id}">${html}<button class="btn">Add</button></form>`;
function onSubmit(id, fn) { const f = $(id); if (f) f.onsubmit = async e => { e.preventDefault(); await fn(Object.fromEntries(new FormData(f))); f.reset(); }; }
const head = (t, s = '') => `<h2>${t}</h2><p class="sub">${s}</p>`;

const R = {
  async dashboard() {
    const st = await api('stats'), l = await (await fetch('../api/conversations.php')).json();
    $('view-dashboard').innerHTML = head('Dashboard', 'Aap ka summary') + `<div class="stats">
      ${[['Chats', st.chats], ['Messages', st.messages], ['Tasks done', st.tasks_done + '/' + st.tasks_total], ['Notes', st.notes], ['Upcoming events', st.events]]
        .map(([k, v]) => `<div class="stat"><b>${v}</b><small>${k}</small></div>`).join('')}</div>
      <h3>Recent chats</h3><ul class="list">${l.slice(0, 8).map(c => `<li>${esc(c.title)}<em>${c.created_at}</em></li>`).join('') || '<li>Abhi koi chat nahi</li>'}</ul>`;
  },
  async tasks() {
    const t = await api('tasks');
    $('view-tasks').innerHTML = head('Tasks') + form('fTask', '<input name="title" placeholder="Naya task" required><input name="due_time" placeholder="Time (10:00 AM)">') +
      `<ul class="list">${t.map(x => `<li><input type="checkbox" data-do="tasks:toggle" data-id="${x.id}" ${+x.done ? 'checked' : ''}><span class="${+x.done ? 'done' : ''}">${esc(x.title)}</span><em>${esc(x.due_time)}</em><button class="x" data-do="tasks:delete" data-id="${x.id}">✕</button></li>`).join('') || '<li>Koi task nahi</li>'}</ul>`;
    onSubmit('fTask', async d => { await api('tasks', { action: 'add', ...d }); refreshRight(); R.tasks(); });
  },
  async calendar() {
    const ev = await api('events');
    $('view-calendar').innerHTML = head('Calendar') + form('fEv', '<input name="title" placeholder="Event" required><input type="date" name="event_date" required><input name="event_time" placeholder="Time (03:30 PM)">') +
      `<ul class="list">${ev.map(x => `<li><b>${x.event_date}</b><span>${esc(x.title)}</span><em>${esc(x.event_time)}</em><button class="x" data-do="events:delete" data-id="${x.id}">✕</button></li>`).join('') || '<li>Koi event nahi</li>'}</ul>`;
    onSubmit('fEv', async d => { await api('events', { action: 'add', ...d }); R.calendar(); });
  },
  async notes() {
    const n = await api('notes');
    $('view-notes').innerHTML = head('Notes') + `<form class="inline col" id="fNote"><input name="title" placeholder="Title" required><textarea name="body" rows="3" placeholder="Note likhein"></textarea><button class="btn">Save note</button></form>` +
      `<div class="notes">${n.map(x => `<div class="note"><button class="x" data-do="notes:delete" data-id="${x.id}">✕</button><b>${esc(x.title)}</b><p>${esc(x.body)}</p></div>`).join('') || '<p class="sub">Koi note nahi</p>'}</div>`;
    onSubmit('fNote', async d => { await api('notes', { action: 'add', ...d }); refreshRight(); R.notes(); });
  },
  async integrations() {
    const on = await api('integrations');
    $('view-integrations').innerHTML = head('Integrations', 'Card par click karke connect/disconnect karein. Abhi sirf status save hota hai, asli connection ke liye har app ki API key chahiye hogi.') +
      `<div class="grid4 big">${INTS.map(([n, bg, ic]) => `<div class="int ${on.includes(n) ? 'on' : ''}" data-do="integrations:toggle" data-name="${n}"><span style="background:${bg};color:${dark(n)}">${ic}</span><small>${n} — ${on.includes(n) ? 'Connected' : 'Connect'}</small></div>`).join('')}</div>`;
  },
  async settings() {
    const s = await api('status');
    $('view-settings').innerHTML = head('Settings') + `<form class="inline" id="fName"><input name="name" value="${esc(s.name)}" required><button class="btn">Naam save karein</button></form>
      <ul class="list"><li>Email<em>${esc(s.email)}</em></li><li>AI provider<em>${s.provider === 'none' ? '⚠️ key nahi (.env check karein)' : s.provider}</em></li><li>Model<em>${esc(s.model)}</em></li></ul>
      <button class="btn danger" id="clr">Saari chat history delete karein</button>`;
    onSubmit('fName', async d => { await post('../auth/profile.php', d); $('meName').textContent = d.name; });
    $('clr').onclick = async () => { if (confirm('Saari chats delete ho jayengi. Pakka?')) { await api('clear_chats', { action: 'run' }); convId = 0; refreshRight(); alert('Ho gaya'); } };
  }
};
refreshRight();
