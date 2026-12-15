<?php
$u = require_user();
$plan = row('SELECT * FROM plans WHERE user_id = ?', [$u['id']]);
if ($method === 'POST') {
    if (input('do') === 'toggle' && $plan) {
        $done = array_filter(explode(',', $plan['done']));
        $w = (string)max(1, min(52, (int)input('week')));
        $done = in_array($w, $done, true) ? array_diff($done, [$w]) : [...$done, $w];
        update('plans', ['done' => implode(',', $done)], 'user_id', $u['id']);
    } else {
        $date = input('exam_date', 10);
        $subjects = array_slice(array_values(array_filter(array_map(fn($x) => mb_substr(trim($x), 0, 40), explode("\n", input('subjects', 400))))), 0, 8);
        if (!preg_match('/^\d{4}-\d\d-\d\d$/', $date) || strtotime($date) <= time() || !$subjects) redirect('/planner', 'Enter a future exam date and at least one subject.', true);
        $data = ['exam_date' => $date, 'subjects' => implode("\n", $subjects), 'hours' => max(1, min(10, (int)input('hours'))), 'done' => ''];
        $plan ? update('plans', $data, 'user_id', $u['id']) : insert('plans', $data + ['user_id' => $u['id']]);
    }
    redirect('/planner', 'Saved.');
}
view('planner', ['title' => 'My study plan', 'plan' => $plan, 'weeks' => $plan ? study_weeks($plan) : [],
    'quizzes' => all('SELECT id, title, subject FROM quizzes WHERE is_published = 1')]);

/* Six study days a week. Hours are shared between subjects, one subject gets extra time each week,
   and the final two weeks are for revision. */
function study_weeks(array $plan): array {
    $subjects = explode("\n", $plan['subjects']);
    $days = max(1, (int)ceil((strtotime($plan['exam_date']) - time()) / 86400));
    $total = min(52, (int)ceil($days / 7));
    $weeks = [];
    for ($w = 1; $w <= $total; $w++) {
        $revision = $total > 3 && $w > $total - 2;
        $focus = $subjects[($w - 1) % count($subjects)];
        $weekly = $plan['hours'] * 6;
        $each = round($weekly / (count($subjects) + 1), 1);
        $tasks = [];
        foreach ($subjects as $s) $tasks[$s] = ($s === $focus ? $each * 2 : $each);
        $weeks[$w] = ['focus' => $focus, 'revision' => $revision, 'tasks' => $tasks];
    }
    return $weeks;
}
