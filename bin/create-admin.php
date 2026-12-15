<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR,"CLI only.\n"); exit(1); }
$configFile=dirname(__DIR__).'/config.php';
if(!is_file($configFile)){fwrite(STDERR,"Create config.php first.\n");exit(1);}
$config=require $configFile;
$email=trim((string)readline('Admin email: '));
$name=trim((string)readline('Display name: '));
$password=(string)readline('Password (minimum 14 characters): ');
if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<14||$name===''){fwrite(STDERR,"Invalid email/name or password too short.\n");exit(1);}
$pdo=new PDO($config['database']['dsn'],$config['database']['username'],$config['database']['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
$stmt=$pdo->prepare("INSERT INTO users(email,password_hash,display_name,role,status) VALUES(:email,:hash,:name,'admin','active') ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),display_name=VALUES(display_name),role='admin',status='active'");
$stmt->execute(['email'=>$email,'hash'=>password_hash($password,PASSWORD_DEFAULT),'name'=>$name]);
fwrite(STDOUT,"Administrator account created/updated. Delete this CLI script only if your deployment policy requires it; it is not web-accessible.\n");
