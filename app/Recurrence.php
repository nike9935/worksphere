<?php
declare(strict_types=1);

final class RecurrenceController {
    private static function date(string $value,string $label): string {
        if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)||!checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4)))throw new HttpException('Enter a valid '.$label.'.');
        return $value;
    }
    public static function index(): void {
        $projectId=(int)($_GET['project']??0);if(!Auth::canProject($projectId,'manage'))throw new HttpException('Project manager access is required.',403);
        $projectQuery=App::$db->prepare('SELECT id,name,project_key FROM projects WHERE id=?');$projectQuery->execute([$projectId]);$project=$projectQuery->fetch();if(!$project)throw new HttpException('Project not found.',404);
        $q=App::$db->prepare('SELECT r.*,wi.project_number source_number,p.project_key source_key FROM recurring_work_rules r LEFT JOIN work_items wi ON wi.id=r.source_work_item_id LEFT JOIN projects p ON p.id=wi.project_id WHERE r.project_id=? ORDER BY r.active DESC,r.next_run,r.id');$q->execute([$projectId]);
        View::render('recurring',['title'=>'Recurring work','project'=>$project,'rules'=>$q->fetchAll()]);
    }
    public static function create(): void {
        Csrf::verify();$projectId=(int)($_POST['project_id']??0);if(!Auth::canProject($projectId,'manage'))throw new HttpException('Project manager access is required.',403);$itemId=(int)($_POST['work_item_id']??0);
        $q=App::$db->prepare('SELECT wi.* FROM work_items wi WHERE wi.id=? AND wi.project_id=?');$q->execute([$itemId,$projectId]);$item=$q->fetch();if(!$item)throw new HttpException('Work item not found in this project.',404);
        $cadence=postString('cadence',20);if(!in_array($cadence,['daily','weekly','monthly','yearly','custom'],true))throw new HttpException('Choose a supported recurrence schedule.');$interval=(int)($_POST['interval_count']??1);if($interval<1||$interval>365)throw new HttpException('Repeat interval must be between 1 and 365.');$start=self::date(postString('start_date',10),'start date');$endType=postString('end_type',12);$endDate=null;$maxOccurrences=null;
        if($endType==='date'){$endDate=self::date(postString('end_date',10),'end date');if($endDate<$start)throw new HttpException('End date must be on or after the start date.');}elseif($endType==='count'){$maxOccurrences=(int)($_POST['max_occurrences']??0);if($maxOccurrences<1||$maxOccurrences>10000)throw new HttpException('Occurrence count must be between 1 and 10,000.');}else throw new HttpException('Choose an end date or occurrence limit.');
        $q=App::$db->prepare('SELECT id FROM statuses WHERE active=1 AND category="To Do" ORDER BY sort_order,id LIMIT 1');$q->execute();$initialStatus=(int)($q->fetchColumn()?:$item['status_id']);$labels=App::$db->prepare('SELECT label FROM work_item_labels WHERE work_item_id=? ORDER BY label');$labels->execute([$itemId]);$custom=App::$db->prepare('SELECT v.field_id,v.value_text,f.field_type FROM custom_field_values v JOIN custom_fields f ON f.id=v.field_id WHERE v.work_item_id=?');$custom->execute([$itemId]);$customValues=[];foreach($custom->fetchAll() as $field)if(!in_array($field['field_type'],['user_picker','multi_user_picker'],true))$customValues[(int)$field['field_id']]=$field['value_text'];
        $snapshot=['summary'=>$item['summary'],'description'=>$item['description'],'work_type_id'=>(int)$item['work_type_id'],'status_id'=>$initialStatus,'priority_id'=>(int)$item['priority_id'],'assignee_id'=>$item['assignee_id']?(int)$item['assignee_id']:null,'parent_id'=>$item['parent_id']?(int)$item['parent_id']:null,'copy_due_date'=>$item['due_date']!==null,'estimate_minutes'=>$item['estimate_minutes']!==null?(int)$item['estimate_minutes']:null,'labels'=>$labels->fetchAll(PDO::FETCH_COLUMN),'custom_values'=>$customValues];
        $json=json_encode($snapshot,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$anchor=new DateTimeImmutable($start);
        App::$db->prepare('INSERT INTO recurring_work_rules(project_id,source_work_item_id,created_by,cadence,interval_count,anchor_month,anchor_day,start_date,next_run,end_date,max_occurrences,snapshot_json) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$projectId,$itemId,Auth::user()['id'],$cadence,$interval,(int)$anchor->format('n'),(int)$anchor->format('j'),$start,$start,$endDate,$maxOccurrences,$json]);$id=(int)App::$db->lastInsertId();Audit::record('recurrence.created','recurring_work_rule',$id,null,['project_id'=>$projectId,'source_work_item_id'=>$itemId,'cadence'=>$cadence,'interval'=>$interval,'start_date'=>$start,'end_date'=>$endDate,'max_occurrences'=>$maxOccurrences]);flash('Recurring schedule saved. Due work is created automatically as the app is used.');redirect('/project/recurring?project='.$projectId);
    }
    private static function ownedRule(int $id,int $projectId): array {
        if(!Auth::canProject($projectId,'manage'))throw new HttpException('Project manager access is required.',403);$q=App::$db->prepare('SELECT * FROM recurring_work_rules WHERE id=? AND project_id=?');$q->execute([$id,$projectId]);$rule=$q->fetch();if(!$rule)throw new HttpException('Recurring schedule not found.',404);return $rule;
    }
    public static function toggle(): void {
        Csrf::verify();$projectId=(int)($_POST['project_id']??0);$id=(int)($_POST['rule_id']??0);$rule=self::ownedRule($id,$projectId);$active=!(int)$rule['active'];$completeByCount=$rule['max_occurrences']!==null&&(int)$rule['occurrences_created']>=(int)$rule['max_occurrences'];$completeByDate=$rule['end_date']!==null&&$rule['next_run']>$rule['end_date'];if($active&&($completeByCount||$completeByDate))throw new HttpException('This recurring schedule has already reached its end condition.',409);App::$db->prepare('UPDATE recurring_work_rules SET active=?,last_error=NULL WHERE id=? AND project_id=?')->execute([$active?1:0,$id,$projectId]);Audit::record($active?'recurrence.resumed':'recurrence.paused','recurring_work_rule',$id,['active'=>(int)$rule['active']],['active'=>$active?1:0]);flash($active?'Recurring schedule resumed.':'Recurring schedule paused.');redirect('/project/recurring?project='.$projectId);
    }
    public static function delete(): void {
        Csrf::verify();$projectId=(int)($_POST['project_id']??0);$id=(int)($_POST['rule_id']??0);$rule=self::ownedRule($id,$projectId);App::$db->prepare('DELETE FROM recurring_work_rules WHERE id=? AND project_id=?')->execute([$id,$projectId]);Audit::record('recurrence.deleted','recurring_work_rule',$id,['snapshot'=>json_decode($rule['snapshot_json'],true)]);flash('Recurring schedule deleted. Existing work items were kept.');redirect('/project/recurring?project='.$projectId);
    }
}

final class RecurrenceService {
    private static function advance(string $date,string $cadence,int $interval,int $month,int $day): string {
        $current=new DateTimeImmutable($date);
        if(in_array($cadence,['daily','custom'],true))return $current->modify('+'.$interval.' days')->format('Y-m-d');
        if($cadence==='weekly')return $current->modify('+'.$interval.' weeks')->format('Y-m-d');
        if($cadence==='monthly'){$target=$current->modify('first day of this month')->modify('+'.$interval.' months');$targetDay=min($day,(int)$target->format('t'));return $target->setDate((int)$target->format('Y'),(int)$target->format('n'),$targetDay)->format('Y-m-d');}
        $year=(int)$current->format('Y')+$interval;$target=new DateTimeImmutable(sprintf('%04d-%02d-01',$year,$month));$targetDay=min($day,(int)$target->format('t'));return $target->setDate($year,$month,$targetDay)->format('Y-m-d');
    }
    private static function createOccurrence(array $rule,array $snapshot,string $scheduledDate): int {
        $projectId=(int)$rule['project_id'];$user=Auth::user();$reporter=(int)($rule['created_by']?:($user['id']??0));if(!$reporter)throw new RuntimeException('Recurring rule has no reporter account.');$assignee=(int)($snapshot['assignee_id']??0)?:null;
        if($assignee){$member=App::$db->prepare('SELECT COUNT(*) FROM users u WHERE u.id=? AND u.active=1 AND (EXISTS(SELECT 1 FROM project_members pm WHERE pm.project_id=? AND pm.user_id=u.id AND pm.role IN ("manager","member")) OR EXISTS(SELECT 1 FROM group_members gm JOIN group_project_access gpa ON gpa.group_id=gm.group_id WHERE gm.user_id=u.id AND gpa.project_id=? AND gpa.role IN ("manager","member")))');$member->execute([$assignee,$projectId,$projectId]);if(!(int)$member->fetchColumn())$assignee=null;}
        $parent=(int)($snapshot['parent_id']??0)?:null;if($parent){$q=App::$db->prepare('SELECT COUNT(*) FROM work_items WHERE id=? AND project_id=?');$q->execute([$parent,$projectId]);if(!(int)$q->fetchColumn())$parent=null;}
        $number=App::$db->prepare('SELECT COALESCE(MAX(project_number),0)+1 FROM work_items WHERE project_id=? FOR UPDATE');$number->execute([$projectId]);$next=(int)$number->fetchColumn();$due=!empty($snapshot['copy_due_date'])?$scheduledDate:null;
        $insert=App::$db->prepare('INSERT INTO work_items(project_id,project_number,summary,description,work_type_id,status_id,priority_id,assignee_id,reporter_id,parent_id,due_date,estimate_minutes) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');$insert->execute([$projectId,$next,mb_substr((string)$snapshot['summary'],0,240),mb_substr((string)($snapshot['description']??''),0,10000),(int)$snapshot['work_type_id'],(int)$snapshot['status_id'],(int)$snapshot['priority_id'],$assignee,$reporter,$parent,$due,$snapshot['estimate_minutes']??null]);$workId=(int)App::$db->lastInsertId();
        $customInsert=App::$db->prepare('INSERT INTO custom_field_values(work_item_id,field_id,value_text,updated_by) SELECT ?,id,?,? FROM custom_fields WHERE id=?');foreach(($snapshot['custom_values']??[]) as $field=>$value)if(ctype_digit((string)$field)&&is_scalar($value))$customInsert->execute([$workId,(string)$value,$reporter,(int)$field]);
        $labelInsert=App::$db->prepare('INSERT IGNORE INTO work_item_labels(work_item_id,label) VALUES(?,?)');foreach(($snapshot['labels']??[]) as $label)if(is_string($label)&&trim($label)!=='')$labelInsert->execute([$workId,mb_substr(trim($label),0,50)]);
        Audit::record('work_item.recurring_created','work_item',$workId,null,['rule_id'=>(int)$rule['id'],'scheduled_for'=>$scheduledDate]);if($assignee){$projectKey=App::$db->prepare('SELECT project_key FROM projects WHERE id=?');$projectKey->execute([$projectId]);Notify::send($assignee,'work_assigned','You were assigned '.$projectKey->fetchColumn().'-'.$next.' from a recurring schedule.',$workId);}return $workId;
    }
    public static function materializeDue(): int {
        if(!App::$db||!Auth::user())return 0;$created=0;$today=(new DateTimeImmutable('today'))->format('Y-m-d');
        try{App::$db->beginTransaction();$q=App::$db->prepare('SELECT * FROM recurring_work_rules WHERE active=1 AND next_run<=? ORDER BY last_run_at IS NOT NULL,last_run_at,next_run,id LIMIT 20 FOR UPDATE');$q->execute([$today]);$rules=$q->fetchAll();
            foreach($rules as $rule){$next=(string)$rule['next_run'];$count=(int)$rule['occurrences_created'];$active=(int)$rule['active'];$processed=0;$snapshot=json_decode($rule['snapshot_json'],true);if(!is_array($snapshot)||empty($snapshot['summary']))throw new RuntimeException('Recurring schedule '.$rule['id'].' has invalid template data.');
                while($active&&$next<=$today&&$processed<10&&$created<100){if($rule['end_date']&&$next>$rule['end_date']){$active=0;break;}if($rule['max_occurrences']!==null&&$count>=(int)$rule['max_occurrences']){$active=0;break;}
                    self::createOccurrence($rule,$snapshot,$next);$created++;$count++;$processed++;$next=self::advance($next,$rule['cadence'],(int)$rule['interval_count'],(int)$rule['anchor_month'],(int)$rule['anchor_day']);if($rule['max_occurrences']!==null&&$count>=(int)$rule['max_occurrences'])$active=0;if($rule['end_date']&&$next>$rule['end_date'])$active=0;
                }
                App::$db->prepare('UPDATE recurring_work_rules SET next_run=?,occurrences_created=?,active=?,last_run_at=IF(? > 0,NOW(),last_run_at),last_error=NULL WHERE id=?')->execute([$next,$count,$active,$processed,$rule['id']]);if($created>=100)break;
            }
            App::$db->commit();
        }catch(Throwable $e){if(App::$db->inTransaction())App::$db->rollBack();error_log('Recurring work generation failed: '.$e->getMessage());return 0;}
        return $created;
    }
}
