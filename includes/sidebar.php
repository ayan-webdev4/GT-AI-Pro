<?php $u = user(); $items = ['chat' => ['Chat', '💬'], 'dashboard' => ['Dashboard', '▦'], 'tasks' => ['Tasks', '✎'], 'calendar' => ['Calendar', '▤'], 'notes' => ['Notes', '✐'], 'integrations' => ['Integrations', '⚙'], 'settings' => ['Settings', '⛭']]; ?>
<aside class="sidebar">
  <div class="brand card"><span class="logo">🤖</span><b>AI Assistant</b><i class="dot"></i></div>
  <nav class="card nav">
    <?php foreach ($items as $k => [$n, $ic]): ?>
      <a href="#" data-view="<?= $k ?>" class="<?= $k === 'chat' ? 'active' : '' ?>"><span><?= $ic ?></span><?= $n ?></a>
    <?php endforeach; ?>
    <?php if (($u['role'] ?? '') === 'admin'): ?><a href="../admin/index.php"><span>★</span>Admin</a><?php endif; ?>
    <div class="spacer"></div>
    <label class="toggle-row">Dark Mode <input type="checkbox" id="themeToggle" checked></label>
    <div class="me"><span class="avatar"><?= e(strtoupper(substr($u['name'], 0, 1))) ?></span>
      <div><b id="meName"><?= e($u['name']) ?></b><small>Premium Plan</small></div>
      <a href="../auth/logout.php" class="logout" title="Logout">⏻</a></div>
  </nav>
</aside>
