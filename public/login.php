<?php $title = 'GT-AI | Login'; require_once __DIR__ . '/../includes/header.php'; ?>
<main class="auth-wrap"><form class="card auth" method="post" action="../auth/login.php">
  <div class="logo big">🤖</div><h2>GT-AI Login</h2>
  <?php if (!empty($_GET['err'])): ?><p class="err"><?= e($_GET['err']) ?></p><?php endif; ?>
  <input name="email" type="email" placeholder="Email" required>
  <input name="password" type="password" placeholder="Password (kam az kam 6)" minlength="6" required>
  <button class="btn">Login</button>
  <p><a href="register.php">Naya account banayein</a></p>
</form></main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
