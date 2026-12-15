<div class="wrap block narrow-page"><h1>Unsubscribe</h1><p>Stop sending deals emails to <?= e($email) ?>?</p>
<form method="post"><?= csrf() ?><input type="hidden" name="email" value="<?= e($email) ?>"><input type="hidden" name="sig" value="<?= e($sig) ?>"><button>Unsubscribe</button></form></div>
