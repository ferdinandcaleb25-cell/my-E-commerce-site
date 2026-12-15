<?php
$id = (int)input('id');
if (!$id) {
    $all = all('SELECT q.* FROM questions q JOIN quizzes z ON z.id = q.quiz_id WHERE z.is_published = 1 ORDER BY q.id');
    view('practice', ['daily' => $all ? $all[intdiv(time() + 3600, 86400) % count($all)] : null,'title' => 'Practice tests', 'quiz' => null, 'result' => null,
        'quizzes' => all('SELECT z.*, (SELECT COUNT(*) FROM questions q WHERE q.quiz_id = z.id) AS total FROM quizzes z WHERE is_published = 1 ORDER BY subject, title'),
        'history' => user() ? all('SELECT a.*, z.title FROM attempts a JOIN quizzes z ON z.id = a.quiz_id WHERE a.user_id = ? ORDER BY a.id DESC LIMIT 10', [user()['id']]) : []]);
    exit;
}
if (!user()) redirect('/login?next=' . urlencode("/practice?id=$id"), 'Log in to take a practice test.');
$quiz = row('SELECT * FROM quizzes WHERE id = ? AND is_published = 1', [$id]) ?? not_found();
$questions = all('SELECT * FROM questions WHERE quiz_id = ? ORDER BY id', [$id]);
$result = null;
if ($method === 'POST') {
    // the clock is kept on the server, so it cannot be changed in the browser
    $started = $_SESSION['quiz'][$id] ?? 0;
    unset($_SESSION['quiz'][$id]);
    if (!$started || time() - $started > $quiz['minutes'] * 60 + 30) redirect("/practice?id=$id", 'Time ran out before you submitted. Try again.', true);
    $picked = is_array($_POST['answer'] ?? null) ? $_POST['answer'] : [];
    $score = count(array_filter($questions, fn($q) => ($picked[$q['id']] ?? '') === $q['answer']));
    insert('attempts', ['user_id' => user()['id'], 'quiz_id' => $id, 'score' => $score, 'total' => count($questions), 'created_at' => now()]);
    $result = ['score' => $score, 'picked' => $picked];
} else $_SESSION['quiz'][$id] ??= time();
$left = $result ? 0 : $quiz['minutes'] * 60 - (time() - $_SESSION['quiz'][$id]);
if (!$result && $left <= 0) { $_SESSION['quiz'][$id] = time(); $left = $quiz['minutes'] * 60; }
view('practice', ['title' => $quiz['title'], 'quiz' => $quiz, 'questions' => $questions, 'result' => $result, 'left' => $left]);
