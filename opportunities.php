<?php
view('opportunities', ['title' => 'Scholarships and internships',
    'items' => all('SELECT * FROM opportunities WHERE is_published = 1 AND (deadline IS NULL OR deadline >= ?) ORDER BY deadline IS NULL, deadline', [gmdate('Y-m-d', time() + 3600)])]);
