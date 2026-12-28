<?php
declare(strict_types=1);

// ==========================================
// 1. ตั้งค่าอีเมลและคลังข้อสอบ (แก้ได้ในไฟล์เดียว)
// ==========================================
define('TEACHER_EMAIL', 'xlichamaliwal224@gmail.com');
define('FROM_EMAIL', 'noreply@example.com');
define('FROM_NAME', 'English Hub Quiz');

$QUIZ_QUESTIONS = [
    1 => [
        'q' => 'She ______ to school by bus every morning.',
        'options' => ['a' => 'go', 'b' => 'goes', 'c' => 'going', 'd' => 'gone'],
        'answer' => 'b',
        'explain' => 'Present Simple กับประธานเอกพจน์ She ต้องเติม -es (goes)'
    ],
    2 => [
        'q' => 'If it ______ tomorrow, we will cancel the trip.',
        'options' => ['a' => 'rain', 'b' => 'rained', 'c' => 'rains', 'd' => 'will rain'],
        'answer' => 'c',
        'explain' => 'First Conditional: If + Present Simple, will + V.1'
    ],
    3 => [
        'q' => 'The report ______ by the students yesterday.',
        'options' => ['a' => 'wrote', 'b' => 'was written', 'c' => 'is written', 'd' => 'has written'],
        'answer' => 'b',
        'explain' => 'Past Simple Passive: was/were + V.3'
    ],
    4 => [
        'q' => 'I have lived in Pattani ______ five years.',
        'options' => ['a' => 'since', 'b' => 'for', 'c' => 'at', 'd' => 'in'],
        'answer' => 'b',
        'explain' => 'ใช้ for ตามด้วยระยะเวลา (five years)'
    ],
    5 => [
        'q' => '______ the heavy rain, they still played football.',
        'options' => ['a' => 'Although', 'b' => 'Despite', 'c' => 'Because', 'd' => 'Unless'],
        'answer' => 'b',
        'explain' => 'despite + Noun Phrase (the heavy rain)'
    ],
    6 => [
        'q' => 'Could you please ______ the volume? I cannot hear clearly.',
        'options' => ['a' => 'turn up', 'b' => 'give up', 'c' => 'put off', 'd' => 'run out'],
        'answer' => 'a',
        'explain' => 'turn up = เร่งเสียง'
    ],
    7 => [
        'q' => 'Neither Tom nor his brothers ______ coming to the party.',
        'options' => ['a' => 'is', 'b' => 'am', 'c' => 'are', 'd' => 'was'],
        'answer' => 'c',
        'explain' => 'Neither...nor ผันกริยาตามประธานตัวหลัง (brothers -> are)'
    ],
    8 => [
        'q' => 'This math test is a piece of cake. "a piece of cake" means ______.',
        'options' => ['a' => 'very delicious', 'b' => 'very expensive', 'c' => 'very easy', 'd' => 'very long'],
        'answer' => 'c',
        'explain' => 'สำนวน a piece of cake = ง่ายมาก'
    ],
    9 => [
        'q' => 'By the time we arrived, the movie ______.',
        'options' => ['a' => 'started', 'b' => 'had started', 'c' => 'has started', 'd' => 'starts'],
        'answer' => 'b',
        'explain' => 'เหตุการณ์ที่เกิดก่อนในอดีตใช้ Past Perfect (had started)'
    ],
    10 => [
        'q' => 'Which sentence is grammatically correct?',
        'options' => [
            'a' => 'She is used to wake up early.',
            'b' => 'She used to waking up early.',
            'c' => 'She is used to waking up early.',
            'd' => 'She use to wake up early.'
        ],
        'answer' => 'c',
        'explain' => 'be used to + V.ing/Noun = คุ้นเคยกับสิ่งใดในปัจจุบัน'
    ],
];

// ==========================================
// 2. ฟังก์ชันช่วยและระบบตรวจคะแนน + ส่งอีเมล
// ==========================================
function h(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitizeHeaderValue(string $str): string
{
    return str_replace(["\r", "\n"], '', trim($str));
}

$errors = [];
$submitted = false;
$studentName = '';
$studentEmail = '';
$userAnswers = [];
$score = 0;
$total = count($QUIZ_QUESTIONS);
$mailStudentOk = false;
$mailTeacherOk = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentName = sanitizeHeaderValue((string)($_POST['student_name'] ?? ''));
    $studentEmail = sanitizeHeaderValue((string)($_POST['student_email'] ?? ''));

    if ($studentName === '') {
        $errors[] = 'กรุณากรอกชื่อ–นามสกุลของนักเรียน';
    }
    if ($studentEmail === '' || !filter_var($studentEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'กรุณากรอกอีเมลของนักเรียนให้ถูกต้อง';
    }

    foreach ($QUIZ_QUESTIONS as $num => $item) {
        $ans = (string)($_POST['q' . $num] ?? '');
        if (!array_key_exists($ans, $item['options'])) {
            $errors[] = "กรุณาตอบคำถามข้อที่ {$num}";
        }
        $userAnswers[$num] = $ans;
    }

    if (empty($errors)) {
        $submitted = true;
        $detailLines = [];

        foreach ($QUIZ_QUESTIONS as $num => $item) {
            $ans = $userAnswers[$num];
            $isCorrect = ($ans === $item['answer']);
            if ($isCorrect) {
                $score++;
            }
            $mark = $isCorrect ? 'ถูก (1)' : 'ผิด (0)';
            $detailLines[] = sprintf(
                "ข้อ %d: [%s] ตอบ %s (%s) | เฉลย: %s (%s)",
                $num,
                $mark,
                strtoupper($ans),
                $item['options'][$ans],
                strtoupper($item['answer']),
                $item['options'][$item['answer']]
            );
        }

        $percent = round(($score / $total) * 100);
        $checkedAt = date('Y-m-d H:i:s');

        $subject = "ผลสอบวิชาภาษาอังกฤษ (10 ข้อ) - {$studentName} ({$score}/{$total})";
        $body = "รายงานผลแบบทดสอบออนไลน์ วิชาภาษาอังกฤษระดับมัธยม\n"
              . "--------------------------------------------------\n"
              . "ชื่อผู้สอบ: {$studentName}\n"
              . "อีเมลผู้สอบ: {$studentEmail}\n"
              . "คะแนนที่ได้: {$score} / {$total} ({$percent}%)\n"
              . "เวลาที่ส่ง: {$checkedAt}\n"
              . "--------------------------------------------------\n"
              . implode("\n", $detailLines) . "\n";

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $encodedFromName = '=?UTF-8?B?' . base64_encode(FROM_NAME) . '?=';

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            "From: {$encodedFromName} <" . FROM_EMAIL . ">",
            'Reply-To: ' . TEACHER_EMAIL,
            'X-Mailer: PHP/' . phpversion(),
        ];
        $headerStr = implode("\r\n", $headers);

        $mailStudentOk = @mail($studentEmail, $encodedSubject, $body, $headerStr);
        $mailTeacherOk = @mail(TEACHER_EMAIL, $encodedSubject, $body, $headerStr);
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>แบบทดสอบออนไลน์วิชาภาษาอังกฤษ (10 ข้อ)</title>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: system-ui, -apple-system, "Sarabun", sans-serif;
      background: #f5f4ff;
      color: #1b1834;
      padding: 28px 16px 64px;
      line-height: 1.6;
    }
    .container { max-width: 820px; margin: 0 auto; }
    .card {
      background: #fff;
      border-radius: 18px;
      padding: 24px;
      box-shadow: 0 10px 28px rgba(27, 24, 52, 0.08);
      margin-bottom: 18px;
    }
    h1 { font-size: 1.7rem; margin-bottom: 6px; color: #4f3df5; }
    .muted { color: #5c577a; font-size: 0.95rem; }
    .field-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 14px;
      margin-top: 14px;
    }
    label.field { display: flex; flex-direction: column; gap: 6px; font-weight: 600; }
    input[type="text"], input[type="email"] {
      padding: 11px 14px;
      border: 1.5px solid #d5d0f5;
      border-radius: 10px;
      font-size: 1rem;
    }
    .q-title { font-weight: 700; margin-bottom: 10px; }
    .options { display: grid; gap: 8px; }
    .opt {
      display: flex; align-items: center; gap: 10px;
      padding: 10px 12px; border: 1px solid #e4e0fa; border-radius: 10px; cursor: pointer;
    }
    .opt:hover { background: #f5f3ff; }
    .submit-btn {
      background: #5b46f6; color: #fff; border: none;
      padding: 13px 26px; border-radius: 12px; font-size: 1rem; font-weight: 700; cursor: pointer;
    }
    .alert-err {
      background: #ffe8ef; border: 1px solid #ff7aa2; color: #9e1142;
      padding: 14px 18px; border-radius: 12px; margin-bottom: 18px;
    }
    .summary {
      background: #eefcf8; border: 1.5px solid #00a896; border-radius: 16px;
      padding: 20px; margin-bottom: 20px;
    }
    .ok-tag { color: #00796b; font-weight: 700; }
    .bad-tag { color: #c2185b; font-weight: 700; }
  </style>
</head>
<body>
  <div class="container">
    <div class="card">
      <h1>แบบทดสอบออนไลน์ วิชาภาษาอังกฤษ (10 ข้อ)</h1>
      <p class="muted">ระดับชั้นมัธยมศึกษา • กรอกชื่อและอีเมลให้ครบ ระบบจะส่งผลคะแนนไปยังอีเมลนักเรียนและครู</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert-err">
        <strong>กรุณาตรวจสอบข้อมูล:</strong>
        <ul style="margin-left: 20px; margin-top: 6px;">
          <?php foreach ($errors as $err): ?>
            <li><?= h($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if ($submitted): ?>
      <div class="summary">
        <h2>คะแนนของคุณ: <?= $score ?> / <?= $total ?> (<?= round(($score / $total) * 100) ?>%)</h2>
        <p>ผู้สอบ: <strong><?= h($studentName) ?></strong> (<?= h($studentEmail) ?>)</p>
        <p style="margin-top: 6px;">
          สถานะการส่งอีเมลนักเรียน:
          <?= $mailStudentOk ? '<span class="ok-tag">ส่งสำเร็จ</span>' : '<span class="bad-tag">ส่งไม่สำเร็จ (ตรวจสอบการตั้งค่า MTA/SMTP ของเซิร์ฟเวอร์)</span>' ?>
          | สถานะการส่งอีเมลครู:
          <?= $mailTeacherOk ? '<span class="ok-tag">ส่งสำเร็จ</span>' : '<span class="bad-tag">ส่งไม่สำเร็จ</span>' ?>
        </p>
      </div>
    <?php endif; ?>

    <form method="post" action="">
      <div class="card">
        <h2>ข้อมูลผู้เข้าสอบ</h2>
        <div class="field-grid">
          <label class="field">
            ชื่อ–นามสกุล *
            <input type="text" name="student_name" required value="<?= h($studentName) ?>" placeholder="เช่น อลิชา มะลิวัล" />
          </label>
          <label class="field">
            อีเมลนักเรียน *
            <input type="email" name="student_email" required value="<?= h($studentEmail) ?>" placeholder="student@example.com" />
          </label>
        </div>
      </div>

      <?php foreach ($QUIZ_QUESTIONS as $num => $item): ?>
        <?php $picked = $userAnswers[$num] ?? ''; ?>
        <div class="card">
          <p class="q-title"><?= $num ?>. <?= h($item['q']) ?></p>
          <div class="options">
            <?php foreach ($item['options'] as $key => $label): ?>
              <label class="opt">
                <input type="radio" name="q<?= $num ?>" value="<?= $key ?>" required <?= $picked === $key ? 'checked' : '' ?> />
                <span><strong><?= strtoupper($key) ?>.</strong> <?= h($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>

          <?php if ($submitted): ?>
            <?php $isCorrect = ($picked === $item['answer']); ?>
            <p style="margin-top: 10px;" class="<?= $isCorrect ? 'ok-tag' : 'bad-tag' ?>">
              <?= $isCorrect ? '✓ ถูกต้อง' : '✕ ไม่ถูกต้อง (เฉลย: ' . strtoupper($item['answer']) . ')' ?>
              — <span class="muted"><?= h($item['explain']) ?></span>
            </p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <button type="submit" class="submit-btn">ส่งคำตอบและรับคะแนนทางอีเมล</button>
    </form>
  </div>
</body>
</html>