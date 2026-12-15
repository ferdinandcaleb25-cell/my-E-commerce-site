<?php
$pg = row('SELECT * FROM pages WHERE slug = ? AND is_published = 1', [$slug]) ?? not_found();
view('page', ['title' => $pg['title'], 'pg' => $pg]);
