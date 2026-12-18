<?php
require_once __DIR__ . '/../includes/auth_check.php';
$title = 'GT-AI | Chat'; $withChat = true; $u = user();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app">
<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="card chat">
 <section class="view" id="view-chat">
  <div id="hero">
    <h1>Hello, <span class="hi"><?= e(explode(' ', $u['name'])[0]) ?>!</span> 👋<br>How can I help you today?</h1>
    <div class="stage">
      <button class="bubble b1" data-p="Create a content plan for this month">Create a content plan for this month</button>
      <button class="bubble b2" data-p="What's the weather like tomorrow?">What's the weather like tomorrow?</button>
      <button class="bubble b3" id="pdfBubble">Summarize this PDF document</button>
      <button class="bubble b4" data-p="Help me write an email to my team">Help me write an email to my team</button>
      <div class="robot"><div class="ring"></div><div class="head"><div class="face"><i></i><i></i><u></u></div></div><div class="body"><div class="core"></div></div></div>
    </div>
  </div>
  <div id="messages" class="messages" hidden></div>
  <form id="chatForm" class="composer">
    <button type="button" id="micBtn" class="round" title="Voice">🎤</button>
    <label class="round" title="File upload">📎<input type="file" id="fileInput" hidden accept=".txt,.md,.csv,.png,.jpg,.jpeg,.pdf"></label>
    <input id="msgInput" placeholder="Type your message here..." autocomplete="off">
    <button class="send" title="Send">➤</button>
  </form>
  <div class="tools">
    <select id="modeSelect" title="AI Mode">
      <option value="default">🤖 Smart AI</option>
      <option value="coder">💻 Coding Pro</option>
      <option value="teacher">🎓 Teacher</option>
      <option value="business">💼 Business</option>
    </select>
    <button id="searchBtn" type="button">🔍 Web Search</button>
    <button id="imageBtn" type="button">🖼 Image</button>
    <button id="brainBtn" type="button">✦ Brainstorm</button>
    <button id="exportBtn" type="button">📥 Export</button>
    <button id="histBtn" type="button">🕘 History</button>
    <button id="newBtn" type="button">＋ New</button>
  </div>
 </section>
 <section class="view" id="view-dashboard" hidden></section>
 <section class="view" id="view-tasks" hidden></section>
 <section class="view" id="view-calendar" hidden></section>
 <section class="view" id="view-notes" hidden></section>
 <section class="view" id="view-integrations" hidden></section>
 <section class="view" id="view-settings" hidden></section>
</main>

<aside class="right">
  <section class="card"><header><h3>Integrations</h3><a href="#" data-view="integrations">View all</a></header><div class="grid4" id="intGrid"></div></section>
  <section class="card"><header><h3>Today's Tasks</h3><a href="#" data-view="tasks">View all</a></header><ul class="tasks" id="taskList"></ul></section>
  <section class="card"><header><h3>Productivity</h3><select><option>This Week</option></select></header>
    <div class="prod"><div class="donut" id="donut" style="--p:0"><b id="pct">0%</b></div>
      <dl><dt>Tasks Completed</dt><dd id="sDone">0</dd><dt>Messages Sent</dt><dd id="sMsg">0</dd><dt>Notes Saved</dt><dd id="sNotes">0</dd></dl></div></section>
</aside>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
