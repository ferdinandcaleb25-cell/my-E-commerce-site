<div class="wrap block narrow-page"><h1>My study plan</h1>
<?php $done = $plan ? array_filter(explode(',', $plan['done'])) : [] ?>
<form method="post" class="panel noprint"><?= csrf() ?><label>Exam date<input type="date" name="exam_date" value="<?= e($plan['exam_date'] ?? '') ?>" required></label>
<label>Subjects, one per line (up to 8)<textarea name="subjects" rows="4" required><?= e($plan['subjects'] ?? '') ?></textarea></label>
<label>Hours you can study each day<input type="number" name="hours" min="1" max="10" value="<?= (int)($plan['hours'] ?? 2) ?>"></label><button><?= $plan ? 'Make a new plan' : 'Make my plan' ?></button></form>
<?php if ($plan): ?><p><?= count($done) ?> of <?= count($weeks) ?> weeks ticked off. Study six days and rest one.</p><button class="print noprint">Print plan</button>
<?php foreach ($weeks as $n => $w): ?><section class="panel"><h2>Week <?= $n ?>: <?= $w['revision'] ? 'revision and timed practice' : 'extra time for ' . e($w['focus']) ?></h2>
  <ul><?php foreach ($w['tasks'] as $s => $h): ?><li><?= e($s) ?>: about <?= e($h) ?> hours. <a class="noprint" href="/shop?q=<?= urlencode($s) ?>">Materials</a>
  <?php foreach ($quizzes as $z) if (strcasecmp($z['subject'], $s) === 0): ?> · <a class="noprint" href="/practice?id=<?= (int)$z['id'] ?>"><?= e($z['title']) ?></a><?php endif ?></li><?php endforeach ?></ul>
  <form method="post" class="noprint"><?= csrf() ?><input type="hidden" name="do" value="toggle"><input type="hidden" name="week" value="<?= $n ?>"><button class="ghost"><?= in_array((string)$n, $done, true) ? '✓ Done (undo)' : 'Mark week done' ?></button></form></section><?php endforeach ?>
<?php endif ?></div>
