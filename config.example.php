<?php
declare(strict_types=1);
/** Copy to config.php. Keep secrets outside the public web root. */
return [
 'app'=>['name'=>'SoroushTechCraft Exam Engine','environment'=>'local','debug'=>false,'timezone'=>'Asia/Tehran','session_name'=>'sct_exam_session'],
 'database'=>['dsn'=>'mysql:host=127.0.0.1;dbname=sct_exam;charset=utf8mb4','username'=>'sct_exam_user','password'=>'CHANGE_ME'],
 'security'=>['app_key'=>'REPLACE_WITH_RANDOM_64_HEX_CHARACTERS','secure_cookies'=>false],
];
