<?php
declare(strict_types=1);

final class SearchController {
    private static function normalize(array $source): array {
        foreach(['q','jql','project','status','priority','type','assignee','due_from','due_to'] as $key) if(isset($source[$key])&&!is_scalar($source[$key])) throw new HttpException('Invalid search criterion.');
        $query=trim((string)($source['q']??''));
        if(mb_strlen($query)>160) throw new HttpException('Search text is too long.');
        $advanced=trim((string)($source['jql']??''));if(mb_strlen($advanced)>1600)throw new HttpException('Advanced query is too long.');
        $filters=['q'=>$query,'jql'=>$advanced];
        foreach(['project','status','priority','type'] as $key) $filters[$key]=max(0,(int)($source[$key]??0));
        $filters['assignee']=max(-1,(int)($source['assignee']??0));
        foreach(['due_from','due_to'] as $key){
            $value=trim((string)($source[$key]??''));
            if($value!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)||!checkdate((int)substr($value,5,2),(int)substr($value,8,2),(int)substr($value,0,4)))) throw new HttpException('Enter valid due date filter values.');
            $filters[$key]=$value;
        }
        if($filters['due_from']&&$filters['due_to']&&$filters['due_from']>$filters['due_to']) throw new HttpException('The due date range is invalid.');
        return $filters;
    }

    public static function index(): void {
        $activeFilter=null;$filterId=(int)($_GET['filter_id']??0);
        if($filterId){
            $q=App::$db->prepare('SELECT sf.*,u.display_name owner_name FROM saved_filters sf JOIN users u ON u.id=sf.owner_id WHERE sf.id=? AND (sf.owner_id=? OR sf.shared=1)');
            $q->execute([$filterId,Auth::user()['id']]);$activeFilter=$q->fetch();
            if(!$activeFilter) throw new HttpException('Saved filter not found or access denied.',404);
            $raw=json_decode($activeFilter['query_json'],true);
            if(!is_array($raw)) throw new HttpException('Saved filter is invalid.',500);
            $filters=self::normalize($raw);
        } else $filters=self::normalize($_GET);

        $sql='SELECT wi.*,p.project_key,s.name status_name,pr.name priority_name,wt.name type_name,ua.display_name assignee FROM work_items wi JOIN projects p ON p.id=wi.project_id JOIN statuses s ON s.id=wi.status_id JOIN priorities pr ON pr.id=wi.priority_id JOIN work_types wt ON wt.id=wi.work_type_id LEFT JOIN users ua ON ua.id=wi.assignee_id LEFT JOIN users ur ON ur.id=wi.reporter_id LEFT JOIN project_members pm ON pm.project_id=p.id AND pm.user_id=? WHERE (?="admin" OR pm.user_id IS NOT NULL OR p.visibility IN ("internal","public") OR EXISTS(SELECT 1 FROM group_members gm JOIN group_project_access gpa ON gpa.group_id=gm.group_id WHERE gm.user_id=? AND gpa.project_id=p.id))';
        $args=[Auth::user()['id'],Auth::user()['role'],Auth::user()['id']];$filtered=$activeFilter!==null;
        if($filters['q']!==''){$like='%'.$filters['q'].'%';$sql.=' AND (wi.summary LIKE ? OR wi.description LIKE ? OR CONCAT(p.project_key,"-",wi.project_number) LIKE ?)';array_push($args,$like,$like,$like);$filtered=true;}
        foreach(['project'=>'p.id','status'=>'wi.status_id','priority'=>'wi.priority_id','type'=>'wi.work_type_id'] as $key=>$column) if($filters[$key]){$sql.=' AND '.$column.'=?';$args[]=$filters[$key];$filtered=true;}
        if($filters['assignee']===-1){$sql.=' AND wi.assignee_id IS NULL';$filtered=true;} elseif($filters['assignee']>0){$sql.=' AND wi.assignee_id=?';$args[]=$filters['assignee'];$filtered=true;}
        if($filters['due_from']){$sql.=' AND wi.due_date>=?';$args[]=$filters['due_from'];$filtered=true;}
        if($filters['due_to']){$sql.=' AND wi.due_date<=?';$args[]=$filters['due_to'];$filtered=true;}
        if($filters['jql']!==''){$compiled=SearchQueryParser::compile($filters['jql']);$sql.=' AND '.$compiled['sql'];array_push($args,...$compiled['params']);$filtered=true;}
        $stmt=App::$db->prepare($sql.' ORDER BY wi.updated_at DESC LIMIT 100');$stmt->execute($args);$items=$filtered?$stmt->fetchAll():[];
        if($filtered){App::$db->prepare('INSERT INTO search_history(user_id,query_json) VALUES(?,?)')->execute([Auth::user()['id'],json_encode($filters,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);$cut=App::$db->prepare('SELECT id FROM search_history WHERE user_id=? ORDER BY id DESC LIMIT 1 OFFSET 49');$cut->execute([Auth::user()['id']]);$cutoff=$cut->fetchColumn();if($cutoff!==false)App::$db->prepare('DELETE FROM search_history WHERE user_id=? AND id<?')->execute([Auth::user()['id'],$cutoff]);}
        $historyQuery=App::$db->prepare('SELECT id,query_json,created_at FROM search_history WHERE user_id=? ORDER BY id DESC LIMIT 10');$historyQuery->execute([Auth::user()['id']]);$searchHistory=[];foreach($historyQuery->fetchAll() as $entry){$entry['query']=json_decode($entry['query_json'],true)?:[];$searchHistory[]=$entry;}
        $u=Auth::user();
        $projects=App::$db->prepare('SELECT p.id,p.name,p.project_key FROM projects p LEFT JOIN project_members pm ON pm.project_id=p.id AND pm.user_id=? WHERE (?="admin" OR pm.user_id IS NOT NULL OR p.visibility IN ("internal","public") OR EXISTS(SELECT 1 FROM group_members gm JOIN group_project_access gpa ON gpa.group_id=gm.group_id WHERE gm.user_id=? AND gpa.project_id=p.id)) ORDER BY p.name');
        $projects->execute([$u['id'],$u['role'],$u['id']]);
        $saved=App::$db->prepare('SELECT sf.*,u.display_name owner_name FROM saved_filters sf JOIN users u ON u.id=sf.owner_id WHERE sf.owner_id=? OR sf.shared=1 ORDER BY (sf.owner_id=?) DESC,sf.name');$saved->execute([$u['id'],$u['id']]);
        View::render('search',['title'=>'Work search','query'=>$filters['q'],'filters'=>$filters,'activeFilter'=>$activeFilter,'filtered'=>$filtered,'items'=>$items,'savedFilters'=>$saved->fetchAll(),'searchHistory'=>$searchHistory,'projects'=>$projects->fetchAll(),'statuses'=>App::$db->query('SELECT id,name FROM statuses WHERE active=1 ORDER BY sort_order')->fetchAll(),'priorities'=>App::$db->query('SELECT id,name FROM priorities WHERE active=1 ORDER BY sort_order')->fetchAll(),'types'=>App::$db->query('SELECT id,name FROM work_types WHERE active=1 ORDER BY hierarchy_level')->fetchAll(),'users'=>App::$db->query('SELECT id,display_name FROM users WHERE active=1 ORDER BY display_name')->fetchAll()]);
    }

    public static function save(): void {
        Csrf::verify();$filters=self::normalize($_POST);$name=postString('name',120);$description=postString('description',255);
        if(!$name) throw new HttpException('Saved filter name is required.');$shared=isset($_POST['shared'])?1:0;
        $q=App::$db->prepare('INSERT INTO saved_filters(owner_id,name,description,query_json,shared) VALUES(?,?,?,?,?)');
        $q->execute([Auth::user()['id'],$name,$description,json_encode($filters,JSON_THROW_ON_ERROR),$shared]);$id=(int)App::$db->lastInsertId();
        Audit::record('filter.saved','saved_filter',$id,null,['name'=>$name,'shared'=>$shared,'query'=>$filters]);flash('Search filter saved.');redirect('/search?filter_id='.$id);
    }

    public static function clearHistory(): void {
        Csrf::verify();App::$db->prepare('DELETE FROM search_history WHERE user_id=?')->execute([Auth::user()['id']]);Audit::record('search.history_cleared','user',(int)Auth::user()['id']);flash('Recent searches cleared.');redirect('/search');
    }
    public static function delete(): void {
        Csrf::verify();$id=(int)($_POST['filter_id']??0);$q=App::$db->prepare('SELECT name FROM saved_filters WHERE id=? AND owner_id=?');$q->execute([$id,Auth::user()['id']]);$name=$q->fetchColumn();
        if(!$name) throw new HttpException('Saved filter not found or access denied.',404);
        App::$db->prepare('DELETE FROM saved_filters WHERE id=? AND owner_id=?')->execute([$id,Auth::user()['id']]);Audit::record('filter.deleted','saved_filter',$id,['name'=>$name],null);flash('Saved filter deleted.');redirect('/search');
    }
}
