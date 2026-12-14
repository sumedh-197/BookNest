<?php
declare(strict_types=1);

/** Transactional circulation. Lock the book before its reservations/loans; lock
 * the member before checking that member's borrowing limit. All operations run
 * at READ COMMITTED, so reads after acquiring a lock see committed changes. */
final class LibraryService
{
    private static function row(PDO $pdo,string $sql,array $args=[]): ?array {
        $s=$pdo->prepare($sql); $s->execute($args); return $s->fetch() ?: null;
    }
    private static function scalar(PDO $pdo,string $sql,array $args=[]): mixed {
        $s=$pdo->prepare($sql); $s->execute($args); return $s->fetchColumn();
    }
    private static function run(PDO $pdo,string $sql,array $args=[]): int {
        $s=$pdo->prepare($sql); $s->execute($args); return $s->rowCount();
    }
    private static function reject(string $message): never {
        throw new DomainException($message);
    }
    private static function transaction(PDO $pdo,callable $fn): array {
        for ($attempt=0; $attempt<3; $attempt++) {
            try {
                $pdo->beginTransaction();
                $result=$fn();
                $pdo->commit();
                return ['ok'=>true]+$result;
            } catch (DomainException $e) {
                if($pdo->inTransaction()) $pdo->rollBack();
                return ['ok'=>false,'message'=>$e->getMessage()];
            } catch (Throwable $e) {
                if($pdo->inTransaction()) $pdo->rollBack();
                if($e instanceof PDOException && in_array((int)($e->errorInfo[1]??0),[1205,1213],true) && $attempt<2) {
                    usleep(30000*(1+$attempt)); continue;
                }
                error_log('[BookNest circulation] '.$e->getMessage());
                return ['ok'=>false,'message'=>'The operation could not be completed. Please try again.'];
            }
        }
        return ['ok'=>false,'message'=>'The circulation desk is busy. Please try again.'];
    }
    private static function lockBook(PDO $pdo,int $id): array {
        $b=self::row($pdo,'SELECT * FROM books WHERE id=? FOR UPDATE',[$id]);
        if(!$b) self::reject('Book not found.');
        return $b;
    }
    private static function lockMember(PDO $pdo,int $id): array {
        $m=self::row($pdo,'SELECT * FROM members WHERE id=? FOR UPDATE',[$id]);
        if(!$m || $m['membership_status']!=='active' || (!empty($m['expiry_date']) && $m['expiry_date']<date('Y-m-d'))) self::reject('Only active, unexpired library members may borrow or reserve books.');
        return $m;
    }
    public static function generateCode(PDO $pdo,string $table,string $column,string $prefix): string {
        $allowed=['members'=>'membership_no','issue_records'=>'receipt_no','reservations'=>'reservation_code','fine_payments'=>'payment_ref'];
        if(($allowed[$table]??null)!==$column) throw new InvalidArgumentException('Invalid code target.');
        for($i=0;$i<10;$i++) {
            $code=$prefix.'-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(5)));
            if(!self::scalar($pdo,"SELECT 1 FROM {$table} WHERE {$column}=? LIMIT 1",[$code])) return $code;
        }
        throw new RuntimeException('Unable to generate transaction code.');
    }

    /** Caller owns a transaction. Refill every free hold in FIFO order. */
    public static function refreshBookQueue(PDO $pdo,int $bookId,?int $adminId=null): void {
        $book=self::lockBook($pdo,$bookId);
        self::run($pdo,"UPDATE reservations SET status='expired',notes='Collection deadline elapsed'
            WHERE book_id=? AND status='ready' AND expires_at<=NOW()",[$bookId]);
        self::run($pdo,"UPDATE reservations r JOIN members m ON m.id=r.member_id
            SET r.status='cancelled',r.notes='Membership not active'
            WHERE r.book_id=? AND r.status IN ('waiting','ready')
            AND (m.membership_status<>'active' OR (m.expiry_date IS NOT NULL AND m.expiry_date<CURDATE()))",[$bookId]);
        if($book['status']!=='active') return;
        $ready=(int)self::scalar($pdo,"SELECT COUNT(*) FROM reservations WHERE book_id=? AND status='ready'",[$bookId]);
        $slots=max(0,(int)$book['available_copies']-$ready);
        $hours=max(1,(int)setting('reservation_expiry_hours','48'));
        if($slots>0) {
            $s=$pdo->prepare("SELECT id FROM reservations WHERE book_id=? AND status='waiting' ORDER BY reservation_date,id LIMIT ".min($slots,100000)." FOR UPDATE");
            $s->execute([$bookId]);
            foreach($s->fetchAll() as $r) {
                self::run($pdo,"UPDATE reservations SET status='ready',queue_position=1,ready_at=NOW(),
                    expires_at=DATE_ADD(NOW(),INTERVAL ? HOUR),processed_by=COALESCE(?,processed_by),
                    notes='Ready for collection' WHERE id=?",[$hours,$adminId,$r['id']]);
            }
        }
        self::resequenceWaitingQueue($pdo,$bookId);
    }
    public static function resequenceWaitingQueue(PDO $pdo,int $bookId): void {
        $s=$pdo->prepare("SELECT id,queue_position FROM reservations WHERE book_id=? AND status='waiting' ORDER BY reservation_date,id FOR UPDATE");
        $s->execute([$bookId]); $position=1;
        foreach($s->fetchAll() as $r) {
            if((int)$r['queue_position']!==$position) self::run($pdo,'UPDATE reservations SET queue_position=? WHERE id=?',[$position,$r['id']]);
            $position++;
        }
    }
    public static function syncOverdueAndExpirations(PDO $pdo): void {
        self::run($pdo,"UPDATE issue_records SET status='overdue',
            fine_amount=GREATEST(fine_paid, DATEDIFF(CURDATE(),due_date)*daily_fine_rate),
            fine_status=CASE WHEN fine_amount<=0 THEN 'none' WHEN fine_paid>=fine_amount THEN 'paid'
            WHEN fine_paid>0 THEN 'partial' ELSE 'unpaid' END
            WHERE status IN ('issued','overdue') AND return_date IS NULL AND due_date<CURDATE()");
        // Only refresh queues that have a waiting hold, an expired hold or a now ineligible member.
        $s=$pdo->query("SELECT DISTINCT r.book_id FROM reservations r JOIN books b ON b.id=r.book_id JOIN members m ON m.id=r.member_id
            WHERE (r.status='ready' AND r.expires_at<=NOW()) OR
            (r.status IN ('waiting','ready') AND (m.membership_status<>'active' OR (m.expiry_date IS NOT NULL AND m.expiry_date<CURDATE()))) OR
            (r.status='waiting' AND b.status='active' AND b.available_copies>(SELECT COUNT(*) FROM reservations x WHERE x.book_id=b.id AND x.status='ready'))");
        foreach($s->fetchAll() as $r) self::transaction($pdo,function() use($pdo,$r) {self::refreshBookQueue($pdo,(int)$r['book_id']);return [];});
    }

    public static function issueBook(PDO $pdo,int $memberId,int $bookId,int $adminUserId,string $remarks='',?int $reservationId=null): array {
        return self::transaction($pdo,function() use($pdo,$memberId,$bookId,$adminUserId,$remarks,$reservationId) {
            $book=self::lockBook($pdo,$bookId);
            $member=self::lockMember($pdo,$memberId);
            if($book['status']!=='active' || (int)$book['available_copies']<1) self::reject('No book copies are available for issue.');
            $max=max(1,(int)setting('max_books_per_student','3'));
            if((int)self::scalar($pdo,"SELECT COUNT(*) FROM issue_records WHERE member_id=? AND status IN ('issued','overdue')",[$memberId]) >= $max) self::reject("Borrowing limit reached ({$max} active books).");
            if(self::scalar($pdo,"SELECT 1 FROM issue_records WHERE member_id=? AND book_id=? AND status IN ('issued','overdue') LIMIT 1",[$memberId,$bookId])) self::reject('This student already has an active loan for this title.');
            self::refreshBookQueue($pdo,$bookId,$adminUserId);
            $own=self::row($pdo,"SELECT id FROM reservations WHERE book_id=? AND member_id=? AND status='ready' ORDER BY reservation_date,id LIMIT 1 FOR UPDATE",[$bookId,$memberId]);
            if($reservationId!==null && (!$own || (int)$own['id']!==$reservationId)) self::reject('The reservation is not a valid ready hold for this student and book.');
            $holds=(int)self::scalar($pdo,"SELECT COUNT(*) FROM reservations WHERE book_id=? AND status='ready'",[$bookId]);
            if(!$own && (int)$book['available_copies']<=$holds) self::reject('All on-shelf copies are reserved for other students.');
            $receipt=self::generateCode($pdo,'issue_records','receipt_no','BN-ISS');
            $days=max(1,(int)setting('borrowing_duration_days','14'));
            $today=date('Y-m-d'); $due=date('Y-m-d',strtotime("+{$days} days"));
            $rate=number_format(max(0,(float)setting('daily_overdue_fine','2')),2,'.','');
            self::run($pdo,"INSERT INTO issue_records(receipt_no,book_id,member_id,issued_by,issue_date,due_date,daily_fine_rate,status,remarks)
                 VALUES(?,?,?,?,?,?,?,'issued',?)",[$receipt,$bookId,$memberId,$adminUserId,$today,$due,$rate,cleanText($remarks,255)]);
            $id=(int)$pdo->lastInsertId();
            if(self::run($pdo,'UPDATE books SET available_copies=available_copies-1 WHERE id=? AND available_copies>0',[$bookId])!==1) self::reject('Book inventory changed. Try again.');
            if($own) self::run($pdo,"UPDATE reservations SET status='fulfilled',fulfilled_issue_id=?,processed_by=?,notes='Fulfilled at circulation desk' WHERE id=?",[$id,$adminUserId,$own['id']]);
            self::refreshBookQueue($pdo,$bookId,$adminUserId);
            logActivity($adminUserId,'issue_book','issue_record',$id,'Issued "'.$book['title'].'" to '.$member['full_name']);
            return ['issue_id'=>$id,'receipt_no'=>$receipt,'due_date'=>$due,'message'=>'Book issued successfully. Due '.formatDate($due).'.'];
        });
    }
    public static function returnBook(PDO $pdo,int $issueRecordId,int $adminUserId,string $remarks=''): array {
        return self::transaction($pdo,function()use($pdo,$issueRecordId,$adminUserId,$remarks) {
            $bid=self::scalar($pdo,'SELECT book_id FROM issue_records WHERE id=?',[$issueRecordId]);
            if(!$bid) self::reject('Issue record not found.');
            $book=self::lockBook($pdo,(int)$bid);
            $loan=self::row($pdo,'SELECT * FROM issue_records WHERE id=? FOR UPDATE',[$issueRecordId]);
            if(!$loan || $loan['return_date']!==null || !in_array($loan['status'],['issued','overdue','lost'],true)) self::reject('This loan has already been closed.');
            if((int)$book['available_copies']>=(int)$book['total_copies']) self::reject('Inventory inconsistency: review this book before returning it.');
            $overdue=max(0,(int)(new DateTimeImmutable($loan['due_date']))->diff(new DateTimeImmutable('today'))->format('%r%a'));
            $paid=(float)$loan['fine_paid']; $fine=max($paid,round($overdue*(float)$loan['daily_fine_rate'],2));
            $status=$fine<=0?'none':($paid>=$fine?'paid':($paid>0?'partial':'unpaid'));
            self::run($pdo,"UPDATE issue_records SET status='returned',return_date=CURDATE(),returned_to=?,fine_amount=?,fine_status=?,remarks=? WHERE id=?",
                [$adminUserId,$fine,$status,cleanText($remarks!==''?$remarks:$loan['remarks'],255),$issueRecordId]);
            self::run($pdo,"UPDATE renewal_requests SET status='rejected',reviewed_by=?,reviewed_at=NOW(),admin_notes='Book returned' WHERE issue_record_id=? AND status='pending'",[$adminUserId,$issueRecordId]);
            self::run($pdo,'UPDATE books SET available_copies=available_copies+1 WHERE id=?',[$bid]);
            self::refreshBookQueue($pdo,(int)$bid,$adminUserId);
            logActivity($adminUserId,'return_book','issue_record',$issueRecordId,'Returned "'.$book['title'].'"');
            return ['fine_amount'=>$fine,'message'=>'Book returned. Assessed fine: '.formatCurrency($fine).'.'];
        });
    }
    public static function reserveBook(PDO $pdo,int $memberId,int $bookId,int $actorUserId): array {
        return self::transaction($pdo,function()use($pdo,$memberId,$bookId,$actorUserId) {
            $book=self::lockBook($pdo,$bookId); $member=self::lockMember($pdo,$memberId);
            if($book['status']!=='active') self::reject('This book is archived.');
            self::refreshBookQueue($pdo,$bookId);
            if(self::scalar($pdo,"SELECT 1 FROM issue_records WHERE member_id=? AND book_id=? AND status IN ('issued','overdue') LIMIT 1",[$memberId,$bookId])) self::reject('You already have this book issued.');
            if(self::scalar($pdo,"SELECT 1 FROM reservations WHERE member_id=? AND book_id=? AND status IN ('waiting','ready') LIMIT 1",[$memberId,$bookId])) self::reject('You already have an active reservation for this title.');
            $code=self::generateCode($pdo,'reservations','reservation_code','BN-RES');
            self::run($pdo,"INSERT INTO reservations(reservation_code,book_id,member_id,status,queue_position) VALUES(?,?,?,'waiting',1)",[$code,$bookId,$memberId]);
            $id=(int)$pdo->lastInsertId();
            self::refreshBookQueue($pdo,$bookId);
            $res=self::row($pdo,'SELECT status,queue_position FROM reservations WHERE id=?',[$id]);
            logActivity($actorUserId,'reserve_book','reservation',$id,$member['full_name'].' reserved "'.$book['title'].'"');
            return ['reservation_id'=>$id,'message'=>$res['status']==='ready'?'Reservation confirmed. Your copy is ready for collection.':'Reservation placed. Queue position #'.$res['queue_position'].'.'];
        });
    }
    public static function cancelReservation(PDO $pdo,int $reservationId,int $actorUserId,?int $restrictMemberId=null): array {
        return self::transaction($pdo,function()use($pdo,$reservationId,$actorUserId,$restrictMemberId) {
            $bid=self::scalar($pdo,'SELECT book_id FROM reservations WHERE id=?',[$reservationId]);
            if(!$bid) self::reject('Reservation not found.');
            self::lockBook($pdo,(int)$bid);
            $r=self::row($pdo,'SELECT * FROM reservations WHERE id=? FOR UPDATE',[$reservationId]);
            if(!$r || ($restrictMemberId!==null && (int)$r['member_id']!==$restrictMemberId)) self::reject('Reservation not found or access denied.');
            if(!in_array($r['status'],['waiting','ready'],true)) self::reject('Only active reservations can be cancelled.');
            self::run($pdo,"UPDATE reservations SET status='cancelled',processed_by=?,notes='Cancelled' WHERE id=?",[$actorUserId,$reservationId]);
            self::refreshBookQueue($pdo,(int)$bid);
            logActivity($actorUserId,'cancel_reservation','reservation',$reservationId,'Reservation cancelled');
            return ['message'=>'Reservation cancelled.'];
        });
    }
    public static function markReservationReady(PDO $pdo,int $reservationId,int $adminUserId): array {
        return self::transaction($pdo,function()use($pdo,$reservationId,$adminUserId) {
            $bid=self::scalar($pdo,'SELECT book_id FROM reservations WHERE id=?',[$reservationId]);
            if(!$bid) self::reject('Reservation not found.');
            self::lockBook($pdo,(int)$bid);
            self::refreshBookQueue($pdo,(int)$bid,$adminUserId);
            if(self::scalar($pdo,'SELECT status FROM reservations WHERE id=?',[$reservationId])!=='ready') self::reject('No free copy is available for this reservation, or an earlier student has priority.');
            return ['message'=>'Reservation is ready for collection.'];
        });
    }
    public static function requestRenewal(PDO $pdo,int $issueRecordId,int $memberId,int $actorUserId,string $reason=''): array {
        return self::transaction($pdo,function()use($pdo,$issueRecordId,$memberId,$actorUserId,$reason) {
            $bid=self::scalar($pdo,'SELECT book_id FROM issue_records WHERE id=? AND member_id=?',[$issueRecordId,$memberId]);
            if(!$bid) self::reject('Loan record not found.');
            self::lockBook($pdo,(int)$bid); self::lockMember($pdo,$memberId);
            $loan=self::row($pdo,'SELECT * FROM issue_records WHERE id=? AND member_id=? FOR UPDATE',[$issueRecordId,$memberId]);
            self::checkRenewalEligibility($pdo,$loan,(int)$bid,$issueRecordId);
            if(self::scalar($pdo,"SELECT 1 FROM renewal_requests WHERE issue_record_id=? AND status='pending' LIMIT 1",[$issueRecordId])) self::reject('A renewal request is already pending.');
            $days=max(1,(int)setting('renewal_duration_days','7'));
            $newDue=date('Y-m-d',strtotime($loan['due_date']." +{$days} days"));
            self::run($pdo,"INSERT INTO renewal_requests(issue_record_id,member_id,requested_days,current_due_date,proposed_due_date,reason,status) VALUES(?,?,?,?,?,?,'pending')",[$issueRecordId,$memberId,$days,$loan['due_date'],$newDue,cleanText($reason,255)]);
            $id=(int)$pdo->lastInsertId();
            logActivity($actorUserId,'renewal_request','renewal',$id,'Renewal requested');
            return ['message'=>'Renewal request submitted for approval.'];
        });
    }
    private static function checkRenewalEligibility(PDO $pdo,?array $loan,int $bid,int $id): void {
        if(!$loan || $loan['status']!=='issued' || $loan['return_date']!==null || $loan['due_date']<date('Y-m-d')) self::reject('Only active, non-overdue loans can be renewed.');
        if((int)$loan['renewal_count'] >= max(0,(int)setting('max_renewals','2'))) self::reject('Maximum renewal count reached.');
        self::refreshBookQueue($pdo,$bid);
        if(self::scalar($pdo,"SELECT 1 FROM reservations WHERE book_id=? AND member_id<>? AND status='waiting' LIMIT 1",[$bid,$loan['member_id']])) self::reject('Another student is waiting for this title.');
    }
    public static function reviewRenewal(PDO $pdo,int $renewalId,string $decision,int $adminUserId,string $adminNotes=''): array {
        return self::transaction($pdo,function()use($pdo,$renewalId,$decision,$adminUserId,$adminNotes) {
            if(!in_array($decision,['approved','rejected'],true)) self::reject('Invalid decision.');
            $meta=self::row($pdo,'SELECT r.issue_record_id,ir.book_id,ir.member_id FROM renewal_requests r JOIN issue_records ir ON ir.id=r.issue_record_id WHERE r.id=?',[$renewalId]);
            if(!$meta) self::reject('Request not found.');
            self::lockBook($pdo,(int)$meta['book_id']);
            if($decision==='approved') self::lockMember($pdo,(int)$meta['member_id']);
            $loan=self::row($pdo,'SELECT * FROM issue_records WHERE id=? FOR UPDATE',[$meta['issue_record_id']]);
            $req=self::row($pdo,'SELECT * FROM renewal_requests WHERE id=? FOR UPDATE',[$renewalId]);
            if(!$req || $req['status']!=='pending') self::reject('Renewal is no longer pending.');
            if($decision==='approved') {
                self::checkRenewalEligibility($pdo,$loan,(int)$meta['book_id'],(int)$meta['issue_record_id']);
                if($req['current_due_date']!==$loan['due_date']) self::reject('Due date changed. Reject this outdated request and ask the student to resubmit.');
                $days=max(1,min(60,(int)$req['requested_days']));
                $newDue=date('Y-m-d',strtotime($loan['due_date']." +{$days} days"));
                self::run($pdo,'UPDATE issue_records SET due_date=?,renewal_count=renewal_count+1 WHERE id=?',[$newDue,$loan['id']]);
            }
            self::run($pdo,'UPDATE renewal_requests SET status=?,reviewed_by=?,reviewed_at=NOW(),admin_notes=? WHERE id=?',[$decision,$adminUserId,cleanText($adminNotes,255),$renewalId]);
            logActivity($adminUserId,'renewal_'.$decision,'renewal',$renewalId,'Renewal '.$decision);
            return ['message'=>'Renewal request '.$decision.'.'];
        });
    }
    public static function recordFinePayment(PDO $pdo,int $issueRecordId,float $amount,string $method,int $adminUserId,string $notes=''): array {
        return self::transaction($pdo,function()use($pdo,$issueRecordId,$amount,$method,$adminUserId,$notes) {
            $amount=round($amount,2);
            if(!is_finite($amount)||$amount<=0||!in_array($method,['cash','upi_manual','card_pos','challan'],true)) self::reject('Invalid payment amount or method.');
            $loan=self::row($pdo,'SELECT * FROM issue_records WHERE id=? FOR UPDATE',[$issueRecordId]);
            if(!$loan) self::reject('Loan not found.');
            if($loan['return_date']===null && $loan['due_date']<date('Y-m-d')) {
                $days=max(0,(int)(new DateTimeImmutable($loan['due_date']))->diff(new DateTimeImmutable('today'))->format('%r%a'));
                $loan['fine_amount']=max((float)$loan['fine_paid'],round($days*(float)$loan['daily_fine_rate'],2));
            }
            $balance=round((float)$loan['fine_amount']-(float)$loan['fine_paid'],2);
            if($amount>$balance) self::reject('Payment exceeds remaining fine balance of '.formatCurrency($balance).'.');
            $paid=round((float)$loan['fine_paid']+$amount,2); $status=$paid>=(float)$loan['fine_amount']?'paid':'partial';
            $ref=self::generateCode($pdo,'fine_payments','payment_ref','BN-PAY');
            self::run($pdo,'INSERT INTO fine_payments(payment_ref,issue_record_id,member_id,amount,payment_method,received_by,notes) VALUES(?,?,?,?,?,?,?)',[$ref,$issueRecordId,$loan['member_id'],$amount,$method,$adminUserId,cleanText($notes,255)]);
            $id=(int)$pdo->lastInsertId();
            self::run($pdo,'UPDATE issue_records SET fine_amount=?,fine_paid=?,fine_status=? WHERE id=?',[$loan['fine_amount'],$paid,$status,$issueRecordId]);
            logActivity($adminUserId,'record_payment','fine_payment',$id,'Recorded '.formatCurrency($amount).' payment '.$ref);
            return ['payment_ref'=>$ref,'message'=>'Payment of '.formatCurrency($amount).' recorded ('.$ref.').'];
        });
    }
}
