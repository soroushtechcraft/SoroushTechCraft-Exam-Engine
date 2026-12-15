<?php
declare(strict_types=1);

$configFile = dirname(__DIR__) . '/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    exit('SoroushTechCraft Exam Engine is not configured. Copy config.example.php to config.php and complete the installation steps in docs/INSTALLATION.md.');
}
$config = require $configFile;
date_default_timezone_set($config['app']['timezone'] ?? 'UTC');
$secure = (bool)($config['security']['secure_cookies'] ?? false);
session_name((string)($config['app']['session_name'] ?? 'sct_exam_session'));
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Cache-Control: no-store');
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function db(array $config): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $pdo = new PDO($config['database']['dsn'], $config['database']['username'], $config['database']['password'], [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,
    ]);
    return $pdo;
}
function page_start(string $title): void {
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' · SoroushTechCraft</title><link rel="stylesheet" href="assets/app.css"><script src="assets/app.js" defer></script></head><body><main class="shell"><header class="top"><a class="brand" href="./">SOROUSH TECH CRAFT <small>EXAM ENGINE</small></a><span class="tag">آزمون آنلاین · <a href="admin.php">مدیریت</a></span></header>';
}
function page_end(): void {
    echo '<footer>Powered by <a href="https://soroushtechcraft.ir/" target="_blank" rel="noopener noreferrer">SoroushTechCraft</a></footer></main></body></html>';
}
try {
    $pdo = db($config);
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit') {
        $token = (string)($_POST['csrf'] ?? '');
        if (!hash_equals((string)$_SESSION['csrf'], $token)) { http_response_code(403); exit('Invalid request token.'); }
        $examId = filter_input(INPUT_POST, 'exam_id', FILTER_VALIDATE_INT);
        if (!$examId || $examId < 1) { http_response_code(400); exit('Invalid exam.'); }
        $stmt = $pdo->prepare('SELECT id,title,slug,duration_minutes FROM exams WHERE id = :id AND is_published = 1');
        $stmt->execute(['id'=>$examId]); $exam = $stmt->fetch();
        if (!$exam) { http_response_code(404); exit('Exam not found.'); }
        $attemptId = filter_input(INPUT_POST, 'attempt_id', FILTER_VALIDATE_INT);
        if (!$attemptId || $attemptId < 1) { http_response_code(400); exit('Invalid attempt.'); }
        $sessionHash = hash('sha256', session_id());
        $stmt = $pdo->prepare("SELECT id,started_at,status FROM attempts WHERE id=:attempt AND exam_id=:exam AND session_hash=:session AND status='in_progress' LIMIT 1");
        $stmt->execute(['attempt'=>$attemptId,'exam'=>$examId,'session'=>$sessionHash]); $attempt = $stmt->fetch();
        if (!$attempt) { http_response_code(403); exit('This attempt is invalid, expired or already submitted.'); }
        $elapsed = time() - strtotime((string)$attempt['started_at'].' UTC');
        if ($elapsed > ((int)$exam['duration_minutes'] * 60 + 10)) {
            $expired = $pdo->prepare("UPDATE attempts SET status='expired' WHERE id=:id AND status='in_progress'");
            $expired->execute(['id'=>$attemptId]); http_response_code(403); exit('The exam time has expired.');
        }
        $stmt = $pdo->prepare('SELECT id,question_text,options_json,correct_option,explanation,source_title,source_url FROM questions WHERE exam_id = :id ORDER BY position,id');
        $stmt->execute(['id'=>$examId]); $keys = $stmt->fetchAll();
        $answers = isset($_POST['answers']) && is_array($_POST['answers']) ? $_POST['answers'] : [];
        $cleanAnswers = []; $score = 0;
        foreach ($keys as $key) {
            $given = isset($answers[$key['id']]) && is_string($answers[$key['id']]) ? strtoupper(preg_replace('/[^A-D]/', '', $answers[$key['id']])) : '';
            $cleanAnswers[(string)$key['id']] = $given;
            if ($given !== '' && hash_equals((string)$key['correct_option'], $given)) $score++;
        }
        $total = count($keys); $percent = $total ? (int)round($score / $total * 100) : 0;
        $save = $pdo->prepare("UPDATE attempts SET answers_json=:answers,score=:score,submitted_at=NOW(),status='submitted' WHERE id=:id AND status='in_progress'");
        $save->execute(['answers'=>json_encode($cleanAnswers, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),'score'=>$percent,'id'=>$attemptId]);
        if ($save->rowCount() !== 1) { http_response_code(409); exit('This attempt has already been submitted.'); }
        page_start('نتیجه آزمون');
        echo '<section class="panel"><span class="eyebrow">EXAM RESULT</span><h1>'.e((string)$exam['title']).'</h1><div class="score">'.e((string)$score).' / '.e((string)$total).'</div><p>درصد پاسخ‌های صحیح: <strong>'.e((string)$percent).'%</strong></p>';
        foreach ($keys as $i=>$key) {
            $given = $cleanAnswers[(string)$key['id']] ?? '';
            $correct = (string)$key['correct_option'];
            echo '<fieldset><legend>سؤال '.($i+1).'</legend><p>'.e((string)$key['question_text']).'</p><p>پاسخ شما: '.e($given !== '' ? $given : 'بدون پاسخ').' · پاسخ صحیح: <strong>'.e($correct).'</strong></p>';
            if (!empty($key['explanation'])) echo '<p>'.e((string)$key['explanation']).'</p>';
            if (!empty($key['source_title'])) { echo '<small class="source">منبع: '.e((string)$key['source_title']); if (!empty($key['source_url']) && filter_var($key['source_url'], FILTER_VALIDATE_URL)) echo ' · <a href="'.e((string)$key['source_url']).'" target="_blank" rel="noopener noreferrer">مشاهده منبع</a>'; echo '</small>'; }
            echo '</fieldset>';
        }
        echo '<a class="button" href="./">بازگشت به آزمون‌ها</a></section>';
        page_end(); exit;
    }

    $slug = isset($_GET['exam']) && is_string($_GET['exam']) ? trim($_GET['exam']) : '';
    page_start('آزمون‌های آنلاین');
    if ($slug !== '') {
        $stmt = $pdo->prepare('SELECT id,title,description,duration_minutes FROM exams WHERE slug = :slug AND is_published = 1');
        $stmt->execute(['slug'=>$slug]); $exam = $stmt->fetch();
        if (!$exam) { http_response_code(404); echo '<section class="panel"><h1>آزمون پیدا نشد</h1></section>'; }
        else {
            $stmt = $pdo->prepare('SELECT id,question_text,options_json,source_title,source_url FROM questions WHERE exam_id = :id ORDER BY position,id');
            $stmt->execute(['id'=>$exam['id']]); $questions = $stmt->fetchAll();
            $attemptId = 0;
            if ($questions) {
                $sessionHash = hash('sha256', session_id());
                $start = $pdo->prepare("INSERT INTO attempts(exam_id,started_at,answers_json,total_questions,status,session_hash) VALUES(:exam,UTC_TIMESTAMP(),'{}',:total,'in_progress',:session)");
                $start->execute(['exam'=>$exam['id'],'total'=>count($questions),'session'=>$sessionHash]);
                $attemptId = (int)$pdo->lastInsertId();
            }
            echo '<section class="panel"><span class="eyebrow">ONLINE EXAMINATION</span><h1>'.e((string)$exam['title']).'</h1><p>'.e((string)($exam['description'] ?? '')).'</p><p class="meta">تعداد سؤال: '.count($questions).' · مدت آزمون: '.e((string)$exam['duration_minutes']).' دقیقه</p>';
            if (!$questions) echo '<p>هنوز سؤالی برای این آزمون ثبت نشده است.</p>';
            else {
                echo '<div class="exam-clock" data-seconds="'.e((string)((int)$exam['duration_minutes']*60)).'">زمان باقی‌مانده: <strong data-clock></strong></div><form method="post" data-exam-form><input type="hidden" name="action" value="submit"><input type="hidden" name="exam_id" value="'.e((string)$exam['id']).'"><input type="hidden" name="attempt_id" value="'.e((string)$attemptId).'"><input type="hidden" name="csrf" value="'.e((string)$_SESSION['csrf']).'">';
                foreach ($questions as $i=>$question) {
                    $options = json_decode((string)$question['options_json'], true);
                    if (!is_array($options)) $options = [];
                    echo '<fieldset><legend>سؤال '.($i+1).'</legend><p>'.e((string)$question['question_text']).'</p>';
                    foreach ($options as $key=>$label) echo '<label class="option"><input type="radio" name="answers['.e((string)$question['id']).']" value="'.e((string)$key).'"> <span>'.e((string)$key).'. '.e((string)$label).'</span></label>';
                    if (!empty($question['source_title'])) { echo '<small class="source">منبع: '.e((string)$question['source_title']); if (!empty($question['source_url']) && filter_var($question['source_url'], FILTER_VALIDATE_URL)) echo ' · <a href="'.e((string)$question['source_url']).'" target="_blank" rel="noopener noreferrer">مشاهده منبع</a>'; echo '</small>'; }
                    echo '</fieldset>';
                }
                echo '<button class="button" type="submit">ثبت پاسخ‌ها و مشاهده نتیجه</button></form>';
            }
            echo '</section>';
        }
    } else {
        $stmt = $pdo->query('SELECT title,slug,description,duration_minutes FROM exams WHERE is_published = 1 ORDER BY created_at DESC');
        $exams = $stmt->fetchAll();
        echo '<section class="hero"><span class="eyebrow">KNOWLEDGE · PRACTICE · PROGRESS</span><h1>دانشت را محک بزن</h1><p>آزمون‌های آموزشی SoroushTechCraft</p></section><section class="cards">';
        foreach ($exams as $exam) echo '<article class="card"><h2>'.e((string)$exam['title']).'</h2><p>'.e((string)($exam['description'] ?? '')).'</p><small>'.e((string)$exam['duration_minutes']).' دقیقه</small><a class="button" href="?exam='.rawurlencode((string)$exam['slug']).'">شروع آزمون</a></article>';
        if (!$exams) echo '<article class="card"><h2>هنوز آزمونی منتشر نشده است</h2><p>پس از افزودن آزمون و انتشار آن، اینجا نمایش داده می‌شود.</p></article>';
        echo '</section>';
    }
    page_end();
} catch (Throwable $error) {
    http_response_code(503);
    error_log('[SCT Exam Engine] ' . $error->getMessage());
    page_start('خطای راه‌اندازی');
    echo '<section class="panel"><h1>سامانه در دسترس نیست</h1><p>اتصال پایگاه داده یا ساختار جداول را بررسی کنید. جزئیات فنی فقط در گزارش سرور ثبت شده است.</p></section>';
    page_end();
}
