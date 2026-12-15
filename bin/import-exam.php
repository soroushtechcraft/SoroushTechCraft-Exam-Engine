<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$configFile = dirname(__DIR__) . '/config.php';
if (!is_file($configFile)) { fwrite(STDERR, "Missing config.php. Follow docs/INSTALLATION.md\n"); exit(1); }
$config = require $configFile;
$file = $argv[1] ?? '';
if ($file === '' || !is_file($file)) { fwrite(STDERR, "Usage: php bin/import-exam.php content/icdl-40-questions.fa.json\n"); exit(1); }
$data = json_decode((string)file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
if (!isset($data['title'],$data['slug'],$data['questions']) || !is_array($data['questions']) || count($data['questions']) > 500) { fwrite(STDERR, "Invalid exam package.\n"); exit(1); }
$pdo = new PDO($config['database']['dsn'],$config['database']['username'],$config['database']['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
$pdo->beginTransaction();
try {
 $find=$pdo->prepare('SELECT id FROM exams WHERE slug=:slug');$find->execute(['slug'=>$data['slug']]);$existing=$find->fetchColumn();
 if($existing){$examId=(int)$existing;$up=$pdo->prepare('UPDATE exams SET title=:title,description=:description,duration_minutes=:duration,is_published=0 WHERE id=:id');$up->execute(['title'=>$data['title'],'description'=>$data['description']??'','duration'=>max(1,min(240,(int)($data['duration_minutes']??20))),'id'=>$examId]);$del=$pdo->prepare('DELETE FROM questions WHERE exam_id=:id');$del->execute(['id'=>$examId]);}
 else{$ins=$pdo->prepare('INSERT INTO exams(title,slug,description,duration_minutes,is_published) VALUES(:title,:slug,:description,:duration,0)');$ins->execute(['title'=>$data['title'],'slug'=>$data['slug'],'description'=>$data['description']??'','duration'=>max(1,min(240,(int)($data['duration_minutes']??20)))]);$examId=(int)$pdo->lastInsertId();}
 $insert=$pdo->prepare('INSERT INTO questions(exam_id,question_text,options_json,correct_option,explanation,source_title,source_url,position) VALUES(:exam,:question,:options,:answer,:explanation,:source,:url,:position)');
 foreach($data['questions'] as $i=>$q){if(!isset($q['question'],$q['options'],$q['answer'])||!is_array($q['options'])||!in_array($q['answer'],['A','B','C','D'],true)||!isset($q['options'][$q['answer']]))throw new RuntimeException('Invalid question at index '.($i+1));$insert->execute(['exam'=>$examId,'question'=>$q['question'],'options'=>json_encode($q['options'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'answer'=>$q['answer'],'explanation'=>$q['explanation']??null,'source'=>$q['source']??($data['source']['title']??null),'url'=>$data['source']['url']??null,'position'=>$i+1]);}
 $pdo->commit();fwrite(STDOUT,'Imported '.count($data['questions']).' questions into exam #'.$examId.". The exam remains unpublished.\n");
} catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,$e->getMessage()."\n");exit(1);}
