<?php
// ตั้งค่าการแสดงผลข้อผิดพลาด (สามารถปิดได้เมื่อใช้งานจริงบนโฮสต์)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// ------------------------------------------------------------------
// ส่วนตั้งค่าสำหรับคุณครู (กรุณาแก้ไขอีเมลปลายทางและผู้ส่งตรงนี้)
// ------------------------------------------------------------------
$teacher_email = "ug672445057@ftu.ac.th"; // อีเมลคุณครู
$from_email    = "noreply@example.com";   // <-- ต้องเปลี่ยนเป็นอีเมลของโดเมนโฮสติ้งจริง เช่น quiz@yourdomain.com
$from_name     = "English Hub Quiz";
$quiz_title    = "แบบทดสอบออนไลน์ วิชาภาษาอังกฤษ ระดับชั้นมัธยม";

// ------------------------------------------------------------------
// ชุดคำถามและเฉลย จำนวน 10 ข้อ (ระดับชั้นมัธยม)
// ------------------------------------------------------------------
$questions = [
    1 => [
        'question' => '1. She ______ to school by bus every morning.',
        'options'  => ['A' => 'go', 'B' => 'goes', 'C' => 'going', 'D' => 'gone'],
        'answer'   => 'B',
        'explain'  => 'Present Simple กับประธานเอกพจน์ She ต้องเติม -es (goes)'
    ],
    2 => [
        'question' => '2. If it ______ tomorrow, we will cancel the trip.',
        'options'  => ['A' => 'rain', 'B' => 'rained', 'C' => 'rains', 'D' => 'will rain'],
        'answer'   => 'C',
        'explain'  => 'First Conditional: If + Present Simple, will + V.1'
    ],
    3 => [
        'question' => '3. The report ______ by the students yesterday.',
        'options'  => ['A' => 'wrote', 'B' => 'was written', 'C' => 'is written', 'D' => 'has written'],
        'answer'   => 'B',
        'explain'  => 'Past Simple Passive: was/were + V.3'
    ],
    4 => [
        'question' => '4. I have lived in Pattani ______ five years.',
        'options'  => ['A' => 'since', 'B' => 'for', 'C' => 'at', 'D' => 'in'],
        'answer'   => 'B',
        'explain'  => 'ใช้ for ตามด้วยระยะเวลา (five years)'
    ],
    5 => [
        'question' => '5. ______ the heavy rain, they still played football.',
        'options'  => ['A' => 'Although', 'B' => 'Despite', 'C' => 'Because', 'D' => 'Unless'],
        'answer'   => 'B',
        'explain'  => 'despite + Noun Phrase (the heavy rain)'
    ],
    6 => [
        'question' => '6. Could you please ______ the volume? I cannot hear clearly.',
        'options'  => ['A' => 'turn up', 'B' => 'give up', 'C' => 'put off', 'D' => 'run out'],
        'answer'   => 'A',
        'explain'  => 'turn up = เร่งเสียง'
    ],
    7 => [
        'question' => '7. Neither Tom nor his brothers ______ coming to the party.',
        'options'  => ['A' => 'is', 'B' => 'am', 'C' => 'are', 'D' => 'was'],
        'answer'   => 'C',
        'explain'  => 'Neither...nor ผันกริยาตามประธานตัวหลัง (brothers -> are)'
    ],
    8 => [
        'question' => '8. This math test is "a piece of cake". What does it mean?',
        'options'  => ['A' => 'Very delicious', 'B' => 'Very expensive', 'C' => 'Very easy', 'D' => 'Very long'],
        'answer'   => 'C',
        'explain'  => 'สำนวน a piece of cake = ง่ายมาก'
    ],
    9 => [
        'question' => '9. By the time we arrived, the movie ______.',
        'options'  => ['A' => 'started', 'B' => 'had started', 'C' => 'has started', 'D' => 'starts'],
        'answer'   => 'B',
        'explain'  => 'เหตุการณ์ที่เกิดก่อนในอดีตใช้ Past Perfect (had started)'
    ],
    10 => [
        'question' => '10. Which sentence is grammatically correct?',
        'options'  => [
            'A' => 'She is used to wake up early.',
            'B' => 'She used to waking up early.',
            'C' => 'She is used to waking up early.',
            'D' => 'She use to wake up early.'
        ],
        'answer'   => 'C',
        'explain'  => 'be used to + V.ing/Noun = คุ้นเคยกับสิ่งใดในปัจจุบัน'
    ]
];

$is_submitted = false;
$score = 0;
$total_questions = count($questions);
$error_msg = "";
$mail_teacher_status = false;
$mail_student_status = false;
$mail_teacher_error = "";
$mail_student_error = "";
$student_name = "";
$student_email = "";
$student_results = [];

function clean_header(string $val): string {
    return str_replace(["\r", "\n"], '', trim($val));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_name  = clean_header((string)($_POST['student_name'] ?? ''));
    $student_email = clean_header((string)($_POST['student_email'] ?? ''));
    $answers       = $_POST['answers'] ?? [];

    if ($student_name === '' || $student_email === '') {
        $error_msg = "กรุณากรอกชื่อ-นามสกุล และอีเมลให้ครบถ้วนครับ";
    } elseif (!filter_var($student_email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = "รูปแบบอีเมลไม่ถูกต้อง กรุณาตรวจสอบอีกครั้งครับ";
    } elseif (!is_array($answers) || count($answers) < $total_questions) {
        $error_msg = "กรุณาตอบคำถามให้ครบทั้ง 10 ข้อครับ";
    } else {
        $is_submitted = true;
        $email_body_details = "";

        foreach ($questions as $num => $q) {
            $chosen = strtoupper((string)($answers[$num] ?? ''));
            $is_correct = ($chosen === $q['answer']);
            if ($is_correct) {
                $score++;
            }

            $chosen_text  = $q['options'][$chosen] ?? 'ไม่ได้ตอบ';
            $correct_text = $q['options'][$q['answer']];
            $status_text  = $is_correct ? "ถูก ✅" : "ผิด ❌ (เฉลย: {$q['answer']}. {$correct_text})";

            $student_results[$num] = [
                'question'   => $q['question'],
                'chosen'     => "{$chosen}. {$chosen_text}",
                'correct'    => "{$q['answer']}. {$correct_text}",
                'explain'    => $q['explain'],
                'is_correct' => $is_correct
            ];

            $email_body_details .= "{$q['question']}\n";
            $email_body_details .= "   - คำตอบนักเรียน: {$chosen}. {$chosen_text}\n";
            $email_body_details .= "   - ผลการตรวจ: {$status_text}\n";
            $email_body_details .= "   - คำอธิบาย: {$q['explain']}\n\n";
        }

        $checked_at = date("d/m/Y H:i:s");
        $subject_text = "ผลสอบภาษาอังกฤษ (มัธยม): {$student_name} ({$score}/{$total_questions} คะแนน)";
        $encoded_subject = "=?UTF-8?B?" . base64_encode($subject_text) . "?=";
        $encoded_from_name = "=?UTF-8?B?" . base64_encode($from_name) . "?=";
        $clean_from = clean_header($from_email);
        $clean_teacher = clean_header($teacher_email);

        $message  = "รายงานผลแบบทดสอบออนไลน์ วิชาภาษาอังกฤษ ระดับชั้นมัธยม\n";
        $message .= "--------------------------------------------------\n";
        $message .= "ชื่อ-นามสกุล: {$student_name}\n";
        $message .= "อีเมลนักเรียน: {$student_email}\n";
        $message .= "คะแนนที่ได้: {$score} / {$total_questions} คะแนน\n";
        $message .= "วันที่ส่ง: {$checked_at}\n";
        $message .= "--------------------------------------------------\n\n";
        $message .= "รายละเอียดคำตอบ:\n\n";
        $message .= $email_body_details;

        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/plain; charset=UTF-8\r\n";
        $headers .= "From: {$encoded_from_name} <{$clean_from}>\r\n";
        $headers .= "Reply-To: {$clean_teacher}\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();

        $envelope = "-f{$clean_from}";

        error_clear_last();
        $mail_teacher_status = @mail($clean_teacher, $encoded_subject, $message, $headers, $envelope);
        if (!$mail_teacher_status) {
            $mail_teacher_error = error_get_last()['message'] ?? 'mail() ส่งไม่สำเร็จ';
        }

        error_clear_last();
        $mail_student_status = @mail($student_email, $encoded_subject, $message, $headers, $envelope);
        if (!$mail_student_status) {
            $mail_student_error = error_get_last()['message'] ?? 'mail() ส่งไม่สำเร็จ';
        }

        $fp = @fopen(__DIR__ . '/scores.csv', 'ab');
        if ($fp) {
            fputcsv($fp, [
                $checked_at,
                $student_name,
                $student_email,
                "{$score}/{$total_questions}",
                $mail_teacher_status ? 'OK' : 'FAIL',
                $mail_student_status ? 'OK' : 'FAIL',
            ]);
            fclose($fp);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($quiz_title); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --bg-gradient: linear-gradient(135deg, #e0e7ff 0%, #fce7f3 100%);
            --card-bg: #ffffff;
            --text-main: #1f2937;
            --text-muted: #6b7280;
            --success: #10b981;
            --danger: #ef4444;
        }
        * {
            box-sizing: border-box;
            font-family: 'Sarabun', sans-serif;
        }
        body {
            background: var(--bg-gradient);
            min-height: 100vh;
            margin: 0;
            padding: 24px 16px;
            color: var(--text-main);
        }
        .container { max-width: 720px; margin: 0 auto; }
        .card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 32px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            margin-bottom: 24px;
        }
        .header { text-align: center; margin-bottom: 24px; }
        .header h1 { color: var(--primary); font-size: 1.75rem; margin: 0 0 8px 0; }
        .header p { color: var(--text-muted); margin: 0; font-size: 1.05rem; }
        .alert { padding: 14px 18px; border-radius: 12px; margin-bottom: 20px; font-weight: 600; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-warning { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .info-grid {
            display: grid; grid-template-columns: 1fr 1fr; gap: 16px;
            background: #f8fafc; padding: 20px; border-radius: 16px;
            margin-bottom: 28px; border: 2px dashed #cbd5e1;
        }
        @media (max-width: 600px) {
            .info-grid { grid-template-columns: 1fr; }
            .card { padding: 20px; }
        }
        .form-group label { display: block; font-weight: 700; margin-bottom: 6px; color: #334155; }
        .form-group input {
            width: 100%; padding: 10px 14px; border: 2px solid #cbd5e1;
            border-radius: 10px; font-size: 1rem; outline: none;
        }
        .form-group input:focus { border-color: var(--primary); }
        .question-box {
            background: #f9fafb; border: 1px solid #e5e7eb;
            border-radius: 16px; padding: 20px; margin-bottom: 18px;
        }
        .question-title { font-size: 1.15rem; font-weight: 700; margin: 0 0 14px 0; color: #111827; }
        .options-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        @media (max-width: 500px) { .options-grid { grid-template-columns: 1fr; } }
        .option-label {
            display: flex; align-items: center; background: #ffffff;
            border: 2px solid #e5e7eb; border-radius: 12px; padding: 12px 14px; cursor: pointer;
        }
        .option-label:hover { border-color: #a5b4fc; background: #eef2ff; }
        .option-label input[type="radio"] { margin-right: 10px; width: 18px; height: 18px; accent-color: var(--primary); }
        .btn-submit {
            display: block; width: 100%; background: var(--primary); color: #ffffff;
            border: none; border-radius: 14px; padding: 16px; font-size: 1.2rem;
            font-weight: 700; cursor: pointer; margin-top: 24px;
        }
        .btn-submit:hover { background: var(--primary-hover); }
        .score-banner {
            text-align: center; background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white; padding: 28px; border-radius: 18px; margin-bottom: 24px;
        }
        .score-banner .score-number { font-size: 3rem; font-weight: 700; margin: 8px 0; }
        .result-item {
            padding: 14px 16px; border-radius: 12px; margin-bottom: 12px;
            border-left: 5px solid #cbd5e1; background: #f8fafc;
        }
        .result-item.correct { border-left-color: var(--success); background: #ecfdf5; }
        .result-item.wrong { border-left-color: var(--danger); background: #fef2f2; }
        .btn-retry {
            display: inline-block; text-decoration: none; text-align: center;
            background: #e5e7eb; color: #1f2937; padding: 12px 24px;
            border-radius: 12px; font-weight: 700; margin-top: 16px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <div class="header">
            <h1>📚 <?php echo htmlspecialchars($quiz_title); ?></h1>
            <p>จำนวน 10 ข้อ | กรอกชื่อและอีเมลให้ครบ ระบบจะส่งคะแนนไปที่อีเมลนักเรียนและคุณครู</p>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error_msg); ?></div>
        <?php endif; ?>

        <?php if ($is_submitted): ?>
            <div class="score-banner">
                <div>🎉 ยอดเยี่ยมมากครับคุณ <strong><?php echo htmlspecialchars($student_name); ?></strong></div>
                <div class="score-number"><?php echo $score; ?> / <?php echo $total_questions; ?></div>
                <div>คะแนนเต็ม <?php echo $total_questions; ?> คะแนน</div>
            </div>

            <?php if ($mail_teacher_status && $mail_student_status): ?>
                <div class="alert alert-success">✅ ส่งคะแนนไปยังอีเมลของคุณครูและอีเมลนักเรียนเรียบร้อยแล้วครับ!</div>
            <?php else: ?>
                <div class="alert alert-warning">
                    ℹ️ บันทึกคะแนนลง <code>scores.csv</code> แล้ว —
                    อีเมลครู: <strong><?php echo $mail_teacher_status ? 'สำเร็จ' : 'ไม่สำเร็จ (' . htmlspecialchars($mail_teacher_error) . ')'; ?></strong> |
                    อีเมลนักเรียน: <strong><?php echo $mail_student_status ? 'สำเร็จ' : 'ไม่สำเร็จ (' . htmlspecialchars($mail_student_error) . ')'; ?></strong>
                </div>
            <?php endif; ?>

            <h3 style="margin-top: 24px; margin-bottom: 14px;">📝 เฉลยและรายละเอียดคำตอบของคุณ</h3>
            <?php foreach ($student_results as $num => $res): ?>
                <div class="result-item <?php echo $res['is_correct'] ? 'correct' : 'wrong'; ?>">
                    <div style="font-weight: 700; margin-bottom: 4px;"><?php echo htmlspecialchars($res['question']); ?></div>
                    <div>คำตอบที่คุณเลือก: <strong><?php echo htmlspecialchars($res['chosen']); ?></strong>
                        <?php echo $res['is_correct'] ? ' (ถูกต้อง ✅)' : ' (ไม่ถูกต้อง ❌)'; ?>
                    </div>
                    <?php if (!$res['is_correct']): ?>
                        <div style="color: #059669; margin-top: 2px;">คำตอบที่ถูกต้องคือ: <strong><?php echo htmlspecialchars($res['correct']); ?></strong></div>
                    <?php endif; ?>
                    <div style="color: #4b5563; font-size: 0.92rem; margin-top: 4px;"><?php echo htmlspecialchars($res['explain']); ?></div>
                </div>
            <?php endforeach; ?>

            <div style="text-align: center;">
                <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" class="btn-retry">🔄 ทำแบบทดสอบใหม่อีกครั้ง</a>
            </div>

        <?php else: ?>
            <form method="POST" action="">
                <div class="info-grid">
                    <div class="form-group">
                        <label for="student_name">ชื่อ - นามสกุล (นักเรียน) *</label>
                        <input type="text" id="student_name" name="student_name" placeholder="เช่น อลิชา มะลิวัล" value="<?php echo htmlspecialchars($student_name); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="student_email">อีเมลนักเรียน *</label>
                        <input type="email" id="student_email" name="student_email" placeholder="example@gmail.com" value="<?php echo htmlspecialchars($student_email); ?>" required>
                    </div>
                </div>

                <?php foreach ($questions as $num => $q): ?>
                    <div class="question-box">
                        <div class="question-title"><?php echo htmlspecialchars($q['question']); ?></div>
                        <div class="options-grid">
                            <?php foreach ($q['options'] as $key => $text): ?>
                                <?php $checked = (isset($_POST['answers'][$num]) && strtoupper((string)$_POST['answers'][$num]) === $key) ? 'checked' : ''; ?>
                                <label class="option-label">
                                    <input type="radio" name="answers[<?php echo $num; ?>]" value="<?php echo $key; ?>" <?php echo $checked; ?> required>
                                    <span><strong><?php echo $key; ?>.</strong> <?php echo htmlspecialchars($text); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <button type="submit" class="btn-submit">ส่งคำตอบและดูคะแนน 🚀</button>
            </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>