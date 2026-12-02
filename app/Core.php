<?php
declare(strict_types=1);
final class App {
    public static ?PDO $db = null;
    public static array $config = [];
    public static function run(): void {
        self::securityHeaders();
        $configFile = __DIR__ . '/../config/config.php';
        if (!is_file($configFile)) { InstallerController::show(); return; }
        self::$config = require $configFile;
        try { self::$db = Database::connect(self::$config['db']); self::migrate(self::$db); $settings=self::$db->query('SELECT setting_key,setting_value FROM app_settings')->fetchAll(PDO::FETCH_KEY_PAIR); self::$config['branding']=$settings; if(!empty($settings['app_name']))self::$config['app_name']=$settings['app_name']; }
        catch (Throwable $e) { http_response_code(503); echo 'Database unavailable. Check config/config.php and MySQL.'; return; }
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = rtrim(parse_url(self::$config['base_url'] ?? '', PHP_URL_PATH) ?: '', '/');
        if ($base && str_starts_with($path, $base)) $path = substr($path, strlen($base)) ?: '/';
        $path = '/' . trim($path, '/'); if ($path === '//') $path = '/';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        try {
            if ($path === '/install') { InstallerController::show(); return; }
            if ($path === '/login' && $method === 'GET') { AuthController::loginForm(); return; }
            if ($path === '/login' && $method === 'POST') { AuthController::login(); return; }
            if ($path === '/logout' && $method === 'POST') { AuthController::logout(); return; }
            Auth::requireLogin();
            if ($path === '/preferences/theme' && $method === 'POST') { PreferencesController::theme(); return; }
            if ($path === '/password' && $method === 'POST') { AuthController::password(); return; }
            if (!empty($_SESSION['force_password_change']) && $path !== '/password') { View::render('password', ['title'=>'Change password']); return; }
            RecurrenceService::materializeDue();
            if ($path === '/' || $path === '/dashboard') { DashboardController::index(); return; }
            if ($path === '/projects' && $method === 'GET') { ProjectController::index(); return; }
            if ($path === '/projects/create' && $method === 'POST') { ProjectController::create(); return; }
            if ($path === '/project/members' && $method === 'GET') { ProjectController::members(); return; }
            if ($path === '/project/settings' && $method === 'GET') { ProjectController::settings(); return; }
            if ($path === '/project/settings/update' && $method === 'POST') { ProjectController::updateSettings(); return; }
            if ($path === '/project/boards' && $method === 'GET') { BoardController::manage(); return; }
            if ($path === '/project/boards/create' && $method === 'POST') { BoardController::create(); return; }
            if ($path === '/project/boards/save' && $method === 'POST') { BoardController::save(); return; }
            if ($path === '/project/boards/delete' && $method === 'POST') { BoardController::delete(); return; }
            if ($path === '/project/recurring' && $method === 'GET') { RecurrenceController::index(); return; }
            if ($path === '/project/recurring/create' && $method === 'POST') { RecurrenceController::create(); return; }
            if ($path === '/project/recurring/toggle' && $method === 'POST') { RecurrenceController::toggle(); return; }
            if ($path === '/project/recurring/delete' && $method === 'POST') { RecurrenceController::delete(); return; }
            if ($path === '/project/members/add' && $method === 'POST') { ProjectController::addMember(); return; }
            if ($path === '/project/members/remove' && $method === 'POST') { ProjectController::removeMember(); return; }
            if ($path === '/board') { BoardController::show(); return; }
            if ($path === '/work/create' && $method === 'POST') { WorkController::create(); return; }
            if ($path === '/work/update' && $method === 'POST') { WorkController::update(); return; }
            if ($path === '/work/transition' && $method === 'POST') { WorkController::transition(); return; }
            if ($path === '/work/watch' && $method === 'POST') { WorkController::watch(); return; }
            if ($path === '/work/comment' && $method === 'POST') { WorkController::comment(); return; }
            if ($path === '/work/log' && $method === 'POST') { WorkController::log(); return; }
            if ($path === '/work/timer/start' && $method === 'POST') { WorkController::startTimer(); return; }
            if ($path === '/work/timer/stop' && $method === 'POST') { WorkController::stopTimer(); return; }
            if ($path === '/work/log/update' && $method === 'POST') { WorkController::updateLog(); return; }
            if ($path === '/work/log/delete' && $method === 'POST') { WorkController::deleteLog(); return; }
            if ($path === '/work/bulk' && $method === 'POST') { WorkController::bulkUpdate(); return; }
            if ($path === '/work/clone' && $method === 'POST') { WorkController::cloneItem(); return; }
            if ($path === '/work/delete' && $method === 'POST') { WorkController::deleteItem(); return; }
            if ($path === '/work/attachment' && $method === 'POST') { WorkController::attach(); return; }
            if ($path === '/work/attachment/delete' && $method === 'POST') { WorkController::deleteAttachment(); return; }
            if ($path === '/work/attachment/download' && $method === 'GET') { WorkController::downloadAttachment(); return; }
            if ($path === '/work/link' && $method === 'POST') { WorkController::link(); return; }
            if ($path === '/work/link/delete' && $method === 'POST') { WorkController::deleteLink(); return; }
            if ($path === '/admin/users' && $method === 'GET') { AdminController::users(); return; }
            if ($path === '/admin/users/create' && $method === 'POST') { AdminController::createUser(); return; }
            if ($path === '/admin/users/update' && $method === 'POST') { AdminController::updateUser(); return; }
            if ($path === '/admin/users/toggle' && $method === 'POST') { AdminController::toggleUser(); return; }
            if ($path === '/admin/users/reset' && $method === 'POST') { AdminController::resetUserPassword(); return; }
            if ($path === '/admin/groups' && $method === 'GET') { AdminController::groups(); return; }
            if ($path === '/admin/project-templates' && $method === 'GET') { ProjectTemplateController::index(); return; }
            if ($path === '/admin/project-templates/create' && $method === 'POST') { ProjectTemplateController::create(); return; }
            if ($path === '/admin/project-templates/update' && $method === 'POST') { ProjectTemplateController::update(); return; }
            if ($path === '/admin/project-templates/delete' && $method === 'POST') { ProjectTemplateController::delete(); return; }
            if ($path === '/admin/groups/create' && $method === 'POST') { AdminController::createGroup(); return; }
            if ($path === '/admin/groups/member/add' && $method === 'POST') { AdminController::addGroupMember(); return; }
            if ($path === '/admin/groups/member/remove' && $method === 'POST') { AdminController::removeGroupMember(); return; }
            if ($path === '/admin/groups/project/grant' && $method === 'POST') { AdminController::grantGroupProject(); return; }
            if ($path === '/admin/groups/project/revoke' && $method === 'POST') { AdminController::revokeGroupProject(); return; }
            if ($path === '/admin/groups/delete' && $method === 'POST') { AdminController::deleteGroup(); return; }
            if ($path === '/admin/statuses' && $method === 'GET') { AdminController::statuses(); return; }
            if ($path === '/admin/statuses/create' && $method === 'POST') { AdminController::createStatus(); return; }
            if ($path === '/admin/statuses/update' && $method === 'POST') { AdminController::updateStatus(); return; }
            if ($path === '/admin/statuses/transitions' && $method === 'POST') { AdminController::saveTransitions(); return; }
            if ($path === '/admin/work-types' && $method === 'GET') { AdminController::workTypes(); return; }
            if ($path === '/admin/work-types/create' && $method === 'POST') { AdminController::createWorkType(); return; }
            if ($path === '/admin/work-types/update' && $method === 'POST') { AdminController::updateWorkType(); return; }
            if ($path === '/admin/fields' && $method === 'GET') { AdminController::fields(); return; }
            if ($path === '/admin/fields/create' && $method === 'POST') { AdminController::createField(); return; }
            if ($path === '/admin/fields/update' && $method === 'POST') { AdminController::updateField(); return; }
            if ($path === '/admin/audit' && $method === 'GET') { AdminController::audit(); return; }
            if ($path === '/admin/audit.csv' && $method === 'GET') { AdminController::auditCsv(); return; }
            if ($path === '/admin/priorities' && $method === 'GET') { AdminController::priorities(); return; }
            if ($path === '/admin/priorities/create' && $method === 'POST') { AdminController::createPriority(); return; }
            if ($path === '/admin/priorities/update' && $method === 'POST') { AdminController::updatePriority(); return; }
            if ($path === '/admin/branding' && $method === 'GET') { AdminController::branding(); return; }
            if ($path === '/admin/branding/save' && $method === 'POST') { AdminController::saveBranding(); return; }
            if ($path === '/search' && $method === 'GET') { SearchController::index(); return; }
            if ($path === '/search/history/clear' && $method === 'POST') { SearchController::clearHistory(); return; }
            if ($path === '/filters/save' && $method === 'POST') { SearchController::save(); return; }
            if ($path === '/filters/delete' && $method === 'POST') { SearchController::delete(); return; }
            if ($path === '/reports' && $method === 'GET') { ReportController::index(); return; }
            if ($path === '/reports/time' && $method === 'GET') { ReportController::time(); return; }
            if ($path === '/reports/csv' && $method === 'GET') { ReportController::csv(); return; }
            if ($path === '/notifications' && $method === 'GET') { NotificationController::index(); return; }
            if ($path === '/notifications/read' && $method === 'POST') { NotificationController::read(); return; }
            if ($path === '/notifications/read-all' && $method === 'POST') { NotificationController::readAll(); return; }
            if ($path === '/notifications/preferences' && $method === 'POST') { NotificationController::savePreferences(); return; }
            if ($path === '/calendar' && $method === 'GET') { CalendarController::index(); return; }
            if ($path === '/dashboards' && $method === 'GET') { DashboardsController::index(); return; }
            if ($path === '/dashboards/view' && $method === 'GET') { DashboardsController::view(); return; }
            if ($path === '/dashboards/create' && $method === 'POST') { DashboardsController::create(); return; }
            if ($path === '/dashboards/default' && $method === 'POST') { DashboardsController::setDefault(); return; }
            if ($path === '/dashboards/delete' && $method === 'POST') { DashboardsController::delete(); return; }
            if ($path === '/dashboards/gadget/add' && $method === 'POST') { DashboardsController::addGadget(); return; }
            if ($path === '/dashboards/gadget/remove' && $method === 'POST') { DashboardsController::removeGadget(); return; }
            if ($path === '/dashboards/gadget/move' && $method === 'POST') { DashboardsController::moveGadget(); return; }
            http_response_code(404); View::render('error', ['title'=>'Not found','message'=>'The page you requested does not exist.']);
        } catch (Throwable $e) {
            if (!$e instanceof HttpException) error_log((string)$e);
            http_response_code($e instanceof HttpException ? $e->status : 500);
            if (self::isJsonRequest()) { header('Content-Type: application/json'); echo json_encode(['error'=>$e instanceof HttpException ? $e->getMessage() : 'Something went wrong.']); }
            else View::render('error', ['title'=>'Unable to complete request','message'=>$e instanceof HttpException ? $e->getMessage() : 'Something went wrong. Please try again.']);
        }
    }
    private static function migrate(PDO $db): void {
        $db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(120) PRIMARY KEY, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $files=glob(__DIR__.'/../database/migrations/*.sql')?:[];sort($files,SORT_STRING);$check=$db->prepare('SELECT 1 FROM schema_migrations WHERE version=?');$mark=$db->prepare('INSERT INTO schema_migrations(version) VALUES(?)');
        foreach($files as $file){$version=basename($file);$check->execute([$version]);if($check->fetchColumn())continue;$content=file_get_contents($file);if($content===false)throw new RuntimeException('Could not read database migration '.$version);foreach(preg_split('/;\s*(?:\r?\n|$)/',$content) as $statement)if(trim($statement))$db->exec($statement);$mark->execute([$version]);}
    }
    public static function securityHeaders(): void {
        header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: SAMEORIGIN'); header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; img-src 'self' data:");
    }
    public static function isJsonRequest(): bool { return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') || str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json'); }
}
final class Database {
    public static function connect(array $cfg): PDO {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['host'], (int)$cfg['port'], $cfg['name']);
        return new PDO($dsn, $cfg['user'], $cfg['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
    }
}
final class Audit {
    public static function record(string $action,string $entity,?int $entityId=null,mixed $old=null,mixed $new=null): void {
        $q=App::$db->prepare('INSERT INTO audit_logs(actor_id,action_name,entity_type,entity_id,old_value,new_value,ip_address) VALUES(?,?,?,?,?,?,?)');
        $encode=static fn($v)=>$v===null?null:json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
        $q->execute([Auth::user()['id']??null,$action,$entity,$entityId,$encode($old),$encode($new),substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)?:null]);
    }
}
final class Notify {
    public static function send(int $userId,string $event,string $body,?int $workItemId=null): void { if($userId===(int)(Auth::user()['id']??0))return;$q=App::$db->prepare('SELECT enabled FROM notification_preferences WHERE user_id=? AND event_key=?');$q->execute([$userId,$event]);$preference=$q->fetchColumn();if($preference!==false&&!(int)$preference)return;App::$db->prepare('INSERT INTO notifications(user_id,actor_id,work_item_id,event_key,body) VALUES(?,?,?,?,?)')->execute([$userId,Auth::user()['id']??null,$workItemId,$event,mb_substr($body,0,500)]); }
}final class HttpException extends RuntimeException { public function __construct(string $message, public int $status=400) { parent::__construct($message); } }
final class Auth {
    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function requireLogin(): void {
        if (!self::user()) { header('Location: ' . url('/login')); exit; }
        $q=App::$db->prepare('SELECT active,role,display_name,email,username,theme_preference FROM users WHERE id=?'); $q->execute([self::user()['id']]); $current=$q->fetch();
        if (!$current || !(int)$current['active']) { $_SESSION=[]; session_destroy(); header('Location: ' . url('/login')); exit; }
        $_SESSION['user']=array_merge($_SESSION['user'],$current);
    }
    public static function requireAdmin(): void { self::requireLogin(); if ((self::user()['role'] ?? '') !== 'admin') throw new HttpException('Administrator access is required.',403); }
    public static function canProject(int $projectId, string $permission='view'): bool {
        $u=self::user(); if (!$u) return false; if ($u['role']==='admin') return true;
        $q=App::$db->prepare('SELECT p.visibility,pm.role direct_role,MAX(CASE gpa.role WHEN "manager" THEN 3 WHEN "member" THEN 2 WHEN "viewer" THEN 1 ELSE 0 END) group_role FROM projects p LEFT JOIN project_members pm ON pm.project_id=p.id AND pm.user_id=? LEFT JOIN group_members gm ON gm.user_id=? LEFT JOIN group_project_access gpa ON gpa.group_id=gm.group_id AND gpa.project_id=p.id WHERE p.id=? GROUP BY p.id,p.visibility,pm.role');
        $q->execute([$u['id'],$u['id'],$projectId]); $r=$q->fetch(); if (!$r) return false;
        $direct=['manager'=>3,'member'=>2,'viewer'=>1][$r['direct_role']??'']??0;$rank=max($direct,(int)$r['group_role']);
        if ($permission==='view') return $rank>0 || in_array($r['visibility'], ['internal','public'], true);
        if ($permission==='manage') return $rank===3;
        return $rank>=2;
    }
}
final class Csrf {
    public static function token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
    public static function verify(): void { $v=$_POST['_csrf'] ?? ''; if (!is_string($v) || !hash_equals(self::token(),$v)) throw new HttpException('Your session token expired. Refresh and try again.',419); }
}
final class View {
    public static function render(string $name, array $data=[]): void {
        extract($data, EXTR_SKIP); $file=__DIR__.'/../views/'.$name.'.php';
        if (!is_file($file)) { http_response_code(500); echo 'View unavailable'; return; }
        include __DIR__.'/../views/layout.php';
    }
}
function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path): string { $base=rtrim(App::$config['base_url'] ?? '', '/'); return $base . $path; }
function redirect(string $path): never { header('Location: '.url($path)); exit; }
function postString(string $key, int $max=5000): string { $v=trim((string)($_POST[$key] ?? '')); if (mb_strlen($v)>$max) throw new HttpException("$key is too long."); return $v; }
function flash(string $message, string $type='success'): void { $_SESSION['flash']=['message'=>$message,'type'=>$type]; }
function projectItem(array $row): string { return $row['project_key'].'-'.$row['project_number']; }
