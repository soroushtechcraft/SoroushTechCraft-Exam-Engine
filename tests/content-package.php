<?php
declare(strict_types=1);
$path=dirname(__DIR__).'/content/icdl-40-questions.fa.json';
$data=json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
if(count($data['questions']??[])!==40)throw new RuntimeException('Expected exactly 40 source questions.');
foreach($data['questions'] as $i=>$q){
 if(!isset($q['question'],$q['options'],$q['answer'],$q['source']))throw new RuntimeException('Missing fields at question '.($i+1));
 if(!isset($q['options'][$q['answer']]))throw new RuntimeException('Answer key does not map to an option at question '.($i+1));
 if(count($q['options'])!==4)throw new RuntimeException('Expected four options at question '.($i+1));
}
echo "ICDL content package: 40 questions validated.\n";
