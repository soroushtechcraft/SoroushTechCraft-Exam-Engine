<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR,"CLI only.\n"); exit(1); }
$configFile=dirname(__DIR__).'/config.php';
if(!is_file($configFile)){fwrite(STDERR,"Create config.php first.\n");exit(1);}
$config=require $configFile;
$email=trim((string)readline('Admin email: '));
$name=trim((string)readline('Display name: '));
$password=(string)(getenv('SCT_ADMIN_PASSWORD')?:'');
if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<14||$name===''){fwrite(STDERR,"Set SCT_ADMIN_PASSWORD to a unique password of at least 14 characters; provide a valid email and display name.\n");exit(1);}
$pdo=new PDO($config['database']['dsn'],$config['database']['username'],$config['database']['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
$stmt=$pdo->prepare("INSERT INTO users(email,password_hash,display_name,role,status) VALUES(:email,:hash,:name,'admin','active') ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),display_name=VALUES(display_name),role='admin',status='active'");
$stmt->execute(['email'=>$email,'hash'=>password_hash($password,PASSWORD_DEFAULT),'name'=>$name]);
fwrite(STDOUT,"Administrator account created/updated.\n");
