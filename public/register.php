<?php $title = 'GT-AI | Register'; require_once __DIR__ . '/../includes/header.php'; ?>
<main class="auth-wrap"><form class="card auth" method="post" action="../auth/register.php">
  <div class="logo big">🤖</div><h2>GT-AI Register</h2>
  <?php if (!empty($_GET['err'])): ?><p class="err"><?= e($_GET['err']) ?></p><?php endif; ?>
  <input name="name" placeholder="Pura naam" required><input name="email" type="email" placeholder="Email" required>
  <input name="password" type="password" placeholder="Password (kam az kam 6)" minlength="6" required>
  <button class="btn">Register</button>
  <p><a href="login.php">Pehle se account hai? Login</a></p>
</form></main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
