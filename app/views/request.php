<div class="wrap block narrow-page"><h1>Request a book or material</h1><p>Can't find it? Tell us what you need.</p>
<form method="post"><?= csrf() ?><label>Your name<input name="name" required></label><label>Email<input type="email" name="email" required></label>
<label>Title, author, course or subject<textarea name="details" rows="4" required></textarea></label><button>Send request</button></form></div>
