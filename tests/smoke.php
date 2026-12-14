<?php
declare(strict_types=1);
/**
 * CLI integration test; creates records in a DISPOSABLE test database only.
 * Import schema and sample data into a separate db ending in _test first.
 * Run via PHP CLI with DB_NAME=booknest_test and disposable database credentials.
 */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once dirname(__DIR__).'/config/config.php';
if(APP_ENV==='production'||!str_ends_with(envValue('DB_NAME'),'_test')) {
    fwrite(STDERR,"Refusing to run: DB_NAME must end in _test and APP_ENV must not be production.\n");exit(2);
}
require_once dirname(__DIR__).'/includes/bootstrap.php';
$db=getDB();
function must(bool $ok,string $label):void {
    if(!$ok)throw new RuntimeException("FAIL: {$label}");
    echo "PASS: {$label}\n";
}
function result(array $r,string $label):void{must(!empty($r['ok']),$label.' — '.($r['message']??''));}
function value(PDO $db,string $query,array $params=[]):mixed{$s=$db->prepare($query);$s->execute($params);return $s->fetchColumn();}
try{
 must((int)value($db,'SELECT COUNT(*) FROM books')>=32,'seed book catalogue');
 must((int)value($db,"SELECT COUNT(*) FROM books b WHERE b.available_copies<>b.total_copies-(SELECT COUNT(*) FROM issue_records ir WHERE ir.book_id=b.id AND ir.status IN ('issued','overdue','lost') AND ir.return_date IS NULL)")===0,'inventory equals physical copies minus open loans');
 must((int)value($db,"SELECT COUNT(*) FROM issue_records WHERE fine_paid>fine_amount")===0,'fine balances valid');
 $admin=(int)value($db,"SELECT id FROM users WHERE role='admin' ORDER BY id LIMIT 1");
 $category=(int)value($db,'SELECT id FROM categories ORDER BY id LIMIT 1');
 must($admin>0&&$category>0,'admin and category fixtures');
 $suffix=bin2hex(random_bytes(4));$mids=[];
 foreach([1,2,3] as $n) {
    $name='Smoke Student '.$n;
    $db->prepare("INSERT INTO users(username,email,password_hash,role,full_name,status) VALUES(?,?,?,'student',?,'active')")
      ->execute(["smoke{$n}_{$suffix}","smoke{$n}_{$suffix}@example.test",password_hash('LocalTest12!',PASSWORD_DEFAULT),$name]);
    $uid=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO members(user_id,membership_no,enrollment_no,full_name,email,department,course,class_year,membership_status,joined_date,expiry_date) VALUES(?,?,?,?,?,'Test','Test','FY','active',CURDATE(),DATE_ADD(CURDATE(),INTERVAL 1 YEAR))")
       ->execute([$uid,"TEST-M{$n}-{$suffix}","TEST-E{$n}-{$suffix}",$name,"smoke{$n}_{$suffix}@example.test"]);
    $mids[]=(int)$db->lastInsertId();
 }
 $db->prepare("INSERT INTO books(isbn,accession_no,title,author,category_id,shelf_no,total_copies,available_copies) VALUES(?,?,'Smoke Test Book','Test Author',?,'TEST',1,1)")
    ->execute(["TEST-ISBN-{$suffix}","TEST-ACC-{$suffix}",$category]);
 $bid=(int)$db->lastInsertId();
 $r1=LibraryService::reserveBook($db,$mids[0],$bid,$admin);result($r1,'first reservation');
 $r2=LibraryService::reserveBook($db,$mids[1],$bid,$admin);result($r2,'second reservation');
 must(value($db,'SELECT status FROM reservations WHERE id=?',[$r1['reservation_id']])==='ready','first reservation ready');
 must(value($db,'SELECT status FROM reservations WHERE id=?',[$r2['reservation_id']])==='waiting','second reservation waiting');
 must(!LibraryService::reserveBook($db,$mids[0],$bid,$admin)['ok'],'duplicate reservation blocked');
 must(!LibraryService::issueBook($db,$mids[2],$bid,$admin,'',$r1['reservation_id'])['ok'],'foreign reservation cannot bypass FIFO');
 must(!LibraryService::issueBook($db,$mids[2],$bid,$admin)['ok'],'unreserved student cannot take allocated copy');
 $issue=LibraryService::issueBook($db,$mids[0],$bid,$admin,'',$r1['reservation_id']);result($issue,'issue ready hold');
 must((int)value($db,'SELECT available_copies FROM books WHERE id=?',[$bid])===0,'stock decremented');
 must(!LibraryService::issueBook($db,$mids[0],$bid,$admin)['ok'],'duplicate loan blocked');
 must(!LibraryService::requestRenewal($db,$issue['issue_id'],$mids[0],$admin)['ok'],'waiting student blocks renewal');
 must(!LibraryService::cancelReservation($db,$r2['reservation_id'],$admin,$mids[0])['ok'],'student cannot cancel another student hold');
 $db->prepare('UPDATE issue_records SET due_date=DATE_SUB(CURDATE(),INTERVAL 3 DAY),daily_fine_rate=2 WHERE id=?')->execute([$issue['issue_id']]);
 result(LibraryService::returnBook($db,$issue['issue_id'],$admin),'return with overdue fine');
 must((float)value($db,'SELECT fine_amount FROM issue_records WHERE id=?',[$issue['issue_id']])===6.0,'daily fine snapshot correct');
 must(!LibraryService::returnBook($db,$issue['issue_id'],$admin)['ok'],'duplicate return blocked');
 must(value($db,'SELECT status FROM reservations WHERE id=?',[$r2['reservation_id']])==='ready','FIFO hold promoted');
 result(LibraryService::recordFinePayment($db,$issue['issue_id'],2,'cash',$admin),'partial fine payment');
 must(!LibraryService::recordFinePayment($db,$issue['issue_id'],5,'cash',$admin)['ok'],'overpayment blocked');
 result(LibraryService::recordFinePayment($db,$issue['issue_id'],4,'cash',$admin),'remaining fine settled');
 must(value($db,'SELECT fine_status FROM issue_records WHERE id=?',[$issue['issue_id']])==='paid','fine paid status');
 $issue2=LibraryService::issueBook($db,$mids[1],$bid,$admin,'',$r2['reservation_id']);result($issue2,'second member issue');
 result(LibraryService::requestRenewal($db,$issue2['issue_id'],$mids[1],$admin),'renewal request');
 must(!LibraryService::requestRenewal($db,$issue2['issue_id'],$mids[1],$admin)['ok'],'duplicate renewal blocked');
 $request=(int)value($db,'SELECT id FROM renewal_requests WHERE issue_record_id=?',[$issue2['issue_id']]);
 result(LibraryService::reviewRenewal($db,$request,'approved',$admin),'renewal approved');
 must((int)value($db,'SELECT renewal_count FROM issue_records WHERE id=?',[$issue2['issue_id']])===1,'renewal counter');
 result(LibraryService::returnBook($db,$issue2['issue_id'],$admin),'final return');
 must((int)value($db,'SELECT available_copies FROM books WHERE id=?',[$bid])===1,'final inventory reconciled');
 echo "Smoke test finished. Discard the disposable test database.\n";
}catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
