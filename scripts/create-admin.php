<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') {http_response_code(404);exit;}
require_once dirname(__DIR__).'/config/config.php';
require_once dirname(__DIR__).'/config/database.php';
function prompt(string $label): string {echo $label;return trim((string)fgets(STDIN));}
$name=prompt('Administrator name: ');
$email=prompt('Administrator email: ');
$username=prompt('Username: ');
$password=prompt('Password (visible in terminal; at least 12 characters): ');
if($name==='' || strlen($name)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>150 ||
   !preg_match('/^[A-Za-z0-9._-]{3,40}$/D',$username) || strlen($password)<12 || strlen($password)>72) {
    fwrite(STDERR,"Invalid input. Use a strong unique password and valid name, email and username.\n");exit(1);
}
try {
 $db=getDB();
 $db->prepare("INSERT INTO users(username,email,password_hash,role,full_name,status) VALUES(?,?,?,'admin',?,'active')")
  ->execute([$username,$email,password_hash($password,PASSWORD_DEFAULT),$name]);
 echo "Administrator created successfully.\n";
} catch(Throwable $e) {fwrite(STDERR,"Could not create admin. Verify database setup and unique username/email.\n");exit(1);}
