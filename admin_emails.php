<div class="wrap block narrow-page"><?php require __DIR__ . '/admin_nav.php' ?><h2>Email your subscribers</h2>
<form method="post"><?= csrf() ?><?= field('subject', 'Subject', $subject) . field('body', 'Message', $body, 'textarea') ?><button name="do" value="save">Save message</button></form>
<p><?= (int)$waiting ?> subscribers have not received the saved message. Each press sends up to 90; check your email plan's daily limit.</p>
<form method="post"><?= csrf() ?><button name="do" value="send">Send</button></form></div>
