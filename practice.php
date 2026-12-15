<div class="wrap block narrow-page">
<?php if (!$quiz): ?>
  <h1>Practice tests</h1><p>Original practice questions with a timer and instant scores. <a href="/planner">Make a study plan</a></p>
  <?php if ($daily): ?><div class="panel"><h2>Question of the day</h2><p><?= e($daily['question']) ?></p><ol type="a"><?php foreach (['a', 'b', 'c', 'd'] as $o): ?><li><?= e($daily["option_$o"]) ?></li><?php endforeach ?></ol>
  <details><summary>Show answer</summary><p><?= e($daily["option_{$daily['answer']}"]) ?>. <?= e($daily['explanation']) ?></p></details></div><?php endif ?>
  <?php if (!$quizzes): ?><p>Tests are coming soon.</p><?php endif ?>
  <?php foreach ($quizzes as $z): ?><p class="panel"><strong><?= e($z['title']) ?></strong><br><?= e($z['subject']) ?> · <?= (int)$z['total'] ?> questions · <?= (int)$z['minutes'] ?> minutes<br><a href="/practice?id=<?= (int)$z['id'] ?>">Start test</a></p><?php endforeach ?>
  <?php if ($history): ?><h2>Your recent scores</h2><?php foreach ($history as $h): ?><p><?= e($h['title']) ?>: <?= (int)$h['score'] ?>/<?= (int)$h['total'] ?></p><?php endforeach ?><?php endif ?>
<?php else: ?>
  <h1><?= e($quiz['title']) ?></h1>
  <?php if ($result): ?><p class="panel price big">You scored <?= (int)$result['score'] ?> of <?= count($questions) ?></p><p><a href="/practice">All tests</a></p>
  <?php else: ?><p class="timer panel" data-seconds="<?= (int)$left ?>">Time: <?= (int)$quiz['minutes'] ?> minutes</p><?php endif ?>
  <form method="post" id="quiz"><?= csrf() ?>
  <?php foreach ($questions as $n => $q): ?><fieldset class="panel"><legend><?= $n + 1 ?>. <?= e($q['question']) ?></legend>
    <?php foreach (['a', 'b', 'c', 'd'] as $o): ?><label class="check"><input type="radio" name="answer[<?= (int)$q['id'] ?>]" value="<?= $o ?>" <?= $result ? 'disabled' : '' ?> <?= ($result['picked'][$q['id']] ?? '') === $o ? 'checked' : '' ?>> <?= e($q["option_$o"]) ?></label><?php endforeach ?>
    <?php if ($result): ?><p><strong><?= ($result['picked'][$q['id']] ?? '') === $q['answer'] ? 'Correct.' : 'Answer: ' . e($q["option_{$q['answer']}"]) ?></strong> <?= e($q['explanation']) ?></p><?php endif ?>
  </fieldset><?php endforeach ?>
  <?php if (!$result): ?><button>Submit answers</button><?php endif ?></form>
<?php endif ?></div>
