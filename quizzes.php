<?php
require __DIR__ . '/fields.php';
require_role(CATALOGUE);
$id = (int)input('id');
if ($method === 'POST') {
    $do = input('do'); $back = $id ? "/admin/quizzes?id=$id" : '/admin/quizzes';
    if ($do === 'quiz' && input('title') !== '' && input('subject') !== '') {
        $data = ['title' => input('title', 150), 'subject' => input('subject', 80), 'minutes' => max(1, min(240, (int)input('minutes'))), 'is_published' => (int)(input('is_published') === '1')];
        if ($id) update('quizzes', $data, 'id', $id); else $back = '/admin/quizzes?id=' . insert('quizzes', $data);
    } elseif ($do === 'delete') { q('DELETE FROM quizzes WHERE id = ?', [$id]); redirect('/admin/quizzes', 'Deleted.'); }
    elseif ($do === 'remove') q('DELETE FROM questions WHERE id = ? AND quiz_id = ?', [(int)input('question_id'), $id]);
    elseif ($do === 'import' && $id) {
        // one question per line: question | A | B | C | D | correct letter | explanation
        $added = 0; $skipped = [];
        foreach (preg_split('/\R/', input('lines', 100000)) as $n => $line) {
            if (trim($line) === '') continue;
            $x = array_map('trim', explode('|', $line));
            if (count($x) < 6 || !in_array(strtolower($x[5]), ['a', 'b', 'c', 'd'], true) || in_array('', array_slice($x, 0, 5), true)) { $skipped[] = $n + 1; continue; }
            insert('questions', ['quiz_id' => $id, 'question' => mb_substr($x[0], 0, 1000), 'option_a' => mb_substr($x[1], 0, 300), 'option_b' => mb_substr($x[2], 0, 300),
                'option_c' => mb_substr($x[3], 0, 300), 'option_d' => mb_substr($x[4], 0, 300), 'answer' => strtolower($x[5]), 'explanation' => mb_substr($x[6] ?? '', 0, 1000)]);
            $added++;
        }
        redirect($back, "$added questions added." . ($skipped ? ' Check lines: ' . implode(', ', array_slice($skipped, 0, 20)) : ''), (bool)$skipped);
    }
    redirect($back, 'Saved.');
}
admin_view('quizzes', ['title' => 'Practice tests', 'quiz' => $id ? row('SELECT * FROM quizzes WHERE id = ?', [$id]) : null,
    'quizzes' => all('SELECT * FROM quizzes ORDER BY id DESC'), 'questions' => all('SELECT * FROM questions WHERE quiz_id = ? ORDER BY id', [$id])]);
