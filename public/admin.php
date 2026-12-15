<?php
declare(strict_types=1);
$configFile=dirname(__DIR__).'/config.php';
if(!is_file($configFile)){http_response_code(503);exit('Configure the application first.');}
$config=require $configFile;
$secure=(bool)($config['security']['secure_cookies']??false);
session_name((string)($config['app']['session_name']??'sct_exam_session'));
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
session_start();
if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));
header('X-Content-Type-Options: nosniff');header('Referrer-Policy: strict-origin-when-cross-origin');header('X-Frame-Options: SAMEORIGIN');header('Cache-Control: no-store');
function ae(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$pdo=new PDO($config['database']['dsn'],$config['database']['username'],$config['database']['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
function admin_page(string $title):void{echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.ae($title).'</title><link rel="stylesheet" href="assets/app.css"><body><main class="shell"><header class="top"><a class="brand" href="./">SOROUSH TECH CRAFT <small>EXAM ENGINE · ADMIN</small></a><a href="admin.php">مدیریت</a></header>';}
function admin_end():void{echo '<footer>Powered by <a href="https://soroushtechcraft.ir/">SoroushTechCraft</a></footer></main></body></html>';}
function require_admin():void{if(empty($_SESSION['user_id'])||($_SESSION['role']??'')!=='admin'){http_response_code(403);exit('Administrator access required.');}}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $csrf=(string)($_POST['csrf']??'');if(!hash_equals((string)$_SESSION['csrf'],$csrf)){http_response_code(403);exit('Invalid request token.');}
 $action=(string)($_POST['action']??'');
 if($action==='login'){
  $email=filter_var(trim((string)($_POST['email']??'')),FILTER_VALIDATE_EMAIL);$pass=(string)($_POST['password']??'');
  $stmt=$pdo->prepare("SELECT id,password_hash,role,status FROM users WHERE email=:email LIMIT 1");$stmt->execute(['email'=>$email?:'']);$u=$stmt->fetch();
  if(!$u||$u['status']!=='active'||$u['role']!=='admin'||!password_verify($pass,$u['password_hash'])){usleep(350000);$error='اطلاعات ورود صحیح نیست.';}
  else{session_regenerate_id(true);$_SESSION['user_id']=(int)$u['id'];$_SESSION['role']=$u['role'];$_SESSION['csrf']=bin2hex(random_bytes(32));header('Location: admin.php');exit;}
 }
 if($action==='logout'){require_admin();$_SESSION=[];session_regenerate_id(true);header('Location: admin.php');exit;}
 if($action==='save_exam'){
  require_admin();
  $id=isset($_POST['exam_id'])?absint($_POST['exam_id']):0;
  $title=trim((string)($_POST['title']??''));$slug=strtolower(trim((string)($_POST['slug']??'')));
  $slug=preg_replace('/[^a-z0-9-]+/','-',$slug)??'';$slug=trim($slug,'-');
  $duration=max(1,min(240,(int)($_POST['duration']??20)));$description=trim((string)($_POST['description']??''));
  $rows=json_decode((string)($_POST['questions_json']??''),true);$packageSourceUrl=null;if(is_array($rows)&&isset($rows['questions'])&&is_array($rows['questions'])){$packageSourceUrl=isset($rows['source']['url'])?(string)$rows['source']['url']:null;$rows=$rows['questions'];}
  if($title===''||$slug===''||!is_array($rows)||count($rows)<1||count($rows)>500){$error='عنوان، شناسه انگلیسی و آرایه معتبر سؤالات الزامی است.';}
  else{
   $valid=[];foreach($rows as $row){if(!is_array($row)||!isset($row['question'],$row['options'],$row['answer'])||!is_array($row['options']))continue;$opts=[];foreach(['A','B','C','D'] as $k)if(isset($row['options'][$k]))$opts[$k]=trim((string)$row['options'][$k]);$ans=strtoupper((string)$row['answer']);if(trim((string)$row['question'])!==''&&count($opts)>=2&&isset($opts[$ans]))$valid[]=['question'=>trim((string)$row['question']),'options'=>$opts,'answer'=>$ans,'explanation'=>$row['explanation']??null,'source'=>$row['source']??null,'source_url'=>$row['source_url']??null];}
   if(!$valid){$error='هیچ سؤال معتبری در داده ورودی پیدا نشد.';}
   else{try{$pdo->beginTransaction();if($id){$stmt=$pdo->prepare('UPDATE exams SET title=:title,slug=:slug,description=:description,duration_minutes=:duration,is_published=:published WHERE id=:id');$stmt->execute(['title'=>$title,'slug'=>$slug,'description'=>$description,'duration'=>$duration,'published'=>isset($_POST['published'])?1:0,'id'=>$id]);$del=$pdo->prepare('DELETE FROM questions WHERE exam_id=:id');$del->execute(['id'=>$id]);}
    else{$stmt=$pdo->prepare('INSERT INTO exams(title,slug,description,duration_minutes,is_published,created_by) VALUES(:title,:slug,:description,:duration,:published,:uid)');$stmt->execute(['title'=>$title,'slug'=>$slug,'description'=>$description,'duration'=>$duration,'published'=>isset($_POST['published'])?1:0,'uid'=>$_SESSION['user_id']]);$id=(int)$pdo->lastInsertId();}
    $ins=$pdo->prepare('INSERT INTO questions(exam_id,question_text,options_json,correct_option,explanation,source_title,source_url,position) VALUES(:id,:q,:opts,:ans,:exp,:source,:url,:pos)');
    foreach($valid as $i=>$q){$sourceUrl=filter_var((string)($q['source_url']??$packageSourceUrl??''),FILTER_VALIDATE_URL)?:null;$ins->execute(['id'=>$id,'q'=>$q['question'],'opts'=>json_encode($q['options'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'ans'=>$q['answer'],'exp'=>$q['explanation'],'source'=>$q['source'],'url'=>$sourceUrl,'pos'=>$i+1]);}
    $pdo->commit();header('Location: admin.php?saved=1');exit;
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error='ذخیره انجام نشد؛ شناسه آزمون باید یکتا باشد.';error_log('[SCT admin] '.$e->getMessage());}}
  }
 }
}
if(($_GET['edit']??'')!=='')require_admin();
if(!empty($_SESSION['user_id'])&&($_SESSION['role']??'')==='admin'){$logged=true;}else{$logged=false;}
admin_page('مدیریت آزمون‌ها');
if(!$logged){
 echo '<section class="panel"><h1>ورود مدیر</h1>'.(isset($error)?'<p>'.ae($error).'</p>':'').'<form method="post"><input type="hidden" name="action" value="login"><input type="hidden" name="csrf" value="'.ae($_SESSION['csrf']).'"><p><label>ایمیل<br><input name="email" type="email" required></label></p><p><label>گذرواژه<br><input name="password" type="password" required></label></p><button class="button">ورود</button></form></section>';
}else{
 echo '<section class="panel"><h1>مدیریت آزمون‌ها</h1>'.(isset($_GET['saved'])?'<p>تغییرات ذخیره شد.</p>':'').(isset($error)?'<p>'.ae($error).'</p>':'');
 echo '<form method="post" style="display:inline"><input type="hidden" name="action" value="logout"><input type="hidden" name="csrf" value="'.ae($_SESSION['csrf']).'"><button class="button" type="submit">خروج</button></form>';
 $editId=isset($_GET['edit'])?abs((int)$_GET['edit']):0;$exam=null;$json='[]';
 if($editId){$st=$pdo->prepare('SELECT * FROM exams WHERE id=:id');$st->execute(['id'=>$editId]);$exam=$st->fetch();if($exam){$st=$pdo->prepare('SELECT question_text,options_json,correct_option,explanation,source_title,source_url FROM questions WHERE exam_id=:id ORDER BY position,id');$st->execute(['id'=>$editId]);$list=[];foreach($st->fetchAll() as $q)$list[]=['question'=>$q['question_text'],'options'=>json_decode($q['options_json'],true),'answer'=>$q['correct_option'],'explanation'=>$q['explanation'],'source'=>$q['source_title'],'source_url'=>$q['source_url']];$json=json_encode($list,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);}}
 echo '<h2>گزارش تلاش‌های آزمون</h2><table><thead><tr><th>آزمون</th><th>شروع</th><th>وضعیت</th><th>نتیجه</th></tr></thead><tbody>';$attempts=$pdo->query('SELECT a.id,a.started_at,a.status,a.score,a.total_questions,e.title FROM attempts a JOIN exams e ON e.id=a.exam_id ORDER BY a.id DESC LIMIT 50')->fetchAll();foreach($attempts as $at){$result=$at['score']===null?'—':(string)$at['score'].'% ('.(string)$at['total_questions'].' سؤال)';echo '<tr><td>'.ae((string)$at['title']).'</td><td>'.ae((string)$at['started_at']).'</td><td>'.ae((string)$at['status']).'</td><td>'.ae($result).'</td></tr>';}if(!$attempts)echo '<tr><td colspan="4">هنوز تلاشی ثبت نشده است.</td></tr>';echo '</tbody></table>';
 echo '<h2>'.($exam?'ویرایش آزمون':'ایجاد آزمون جدید').'</h2><form method="post"><input type="hidden" name="action" value="save_exam"><input type="hidden" name="csrf" value="'.ae($_SESSION['csrf']).'"><input type="hidden" name="exam_id" value="'.ae((string)($exam['id']??0)).'">';
 echo '<p><label>عنوان آزمون<br><input name="title" required value="'.ae((string)($exam['title']??'')).'"></label></p><p><label>شناسه انگلیسی (slug)<br><input name="slug" required value="'.ae((string)($exam['slug']??'')).'"></label></p><p><label>مدت (دقیقه)<br><input type="number" min="1" max="240" name="duration" value="'.ae((string)($exam['duration_minutes']??20)).'"></label></p><p><label>توضیحات<br><textarea name="description" rows="3">'.ae((string)($exam['description']??'')).'</textarea></label></p><p><label>سؤالات JSON<br><textarea name="questions_json" rows="18" class="code" required>'.ae($json).'</textarea></label></p><p><label><input type="checkbox" name="published" '.(!empty($exam['is_published'])?'checked':'').'> انتشار آزمون</label></p><button class="button">ذخیره آزمون</button></form><hr><h2>فهرست آزمون‌ها</h2>';
 $list=$pdo->query('SELECT id,title,slug,is_published FROM exams ORDER BY id DESC')->fetchAll();foreach($list as $x)echo '<p><a href="admin.php?edit='.ae((string)$x['id']).'">'.ae($x['title']).'</a> · '.($x['is_published']?'منتشرشده':'پیش‌نویس').' · <a href="./?exam='.rawurlencode($x['slug']).'" target="_blank" rel="noopener">نمایش</a></p>';
 echo '</section>';
}
admin_end();
