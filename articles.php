<?php
if (isset($slug)) {
    $a = row('SELECT * FROM articles WHERE slug = ? AND is_published = 1', [$slug]) ?? not_found();
    view('articles', ['title' => $a['title'], 'a' => $a, 'canonical' => "/articles/$slug", 'description' => mb_substr((string)$a['body'], 0, 155)]);
} else view('articles', ['title' => 'Study tips', 'a' => null, 'list' => all('SELECT * FROM articles WHERE is_published = 1 ORDER BY id DESC LIMIT 50')]);
