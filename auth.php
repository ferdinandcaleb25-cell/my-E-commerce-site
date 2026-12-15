<div class="wrap block narrow-page">
  <h1><?= e($title) ?></h1>
  <form method="post"><?= csrf() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>"><input type="hidden" name="token" value="<?= e($token) ?>">
    <?php if ($mode === 'setup'): ?><label>Setup key (from config.php)<input type="password" name="setup_key" required></label><?php endif ?>
    <?php if ($mode === 'register'): ?><label>Full name<input name="name" autocomplete="name" required></label><?php endif ?>
    <?php if (in_array($mode, ['register', 'login', 'forgot', 'setup'])): ?><label>Email<input type="email" name="email" autocomplete="email" required></label><?php endif ?>
    <?php if (in_array($mode, ['register', 'login', 'reset', 'setup'])): ?><label>Password<input type="password" name="password" required <?= $mode === 'login' ? '' : 'minlength="8"' ?>></label><?php endif ?>
    <button><?= ['register' => 'Register', 'login' => 'Log in', 'forgot' => 'Send reset link', 'reset' => 'Save password', 'verify' => 'Confirm my email', 'setup' => 'Create admin account'][$mode] ?></button>
  </form>
  <?php if ($mode === 'login'): ?><p><a href="/register">Create an account</a> · <a href="/forgot">Forgot password?</a></p><?php endif ?>
</div>
