<?php
declare(strict_types=1);
namespace SocialFlow;
use PDO; use PDOException; use SocialFlow\Support\Env;
final class Database {
    private static ?PDO $pdo = null;
    public static function connect(): PDO {
        if (self::$pdo) return self::$pdo;
        $driver = strtolower(Env::get('DB_DRIVER','mysql'));
        if ($driver === 'sqlite') {
            $path = Env::get('DB_PATH','storage/socialflow.sqlite');
            if (!str_starts_with($path,'/')) $path = dirname(__DIR__).'/'.$path;
            if (!is_dir(dirname($path))) mkdir(dirname($path),0775,true);
            self::$pdo = new PDO('sqlite:'.$path);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $host=Env::get('DB_HOST','127.0.0.1');$port=Env::get('DB_PORT','3306');$dbname=Env::get('DB_NAME','socialflow');$dbuser=Env::get('DB_USER','root');$dbpass=Env::get('DB_PASSWORD','');
            $options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false];
            if(!preg_match('/^[A-Za-z0-9_]+$/',$dbname)) throw new \RuntimeException('DB_NAME may only contain letters, numbers, and underscores.');
            try { self::$pdo=new PDO('mysql:host='.$host.';port='.$port.';dbname='.$dbname.';charset=utf8mb4',$dbuser,$dbpass,$options); }
            catch(PDOException $first){ if((int)($first->errorInfo[1]??0)!==1049) throw $first; $server=new PDO('mysql:host='.$host.';port='.$port.';charset=utf8mb4',$dbuser,$dbpass,$options);$server->exec('CREATE DATABASE IF NOT EXISTS `'.$dbname.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');self::$pdo=new PDO('mysql:host='.$host.';port='.$port.';dbname='.$dbname.';charset=utf8mb4',$dbuser,$dbpass,$options); }
        }
        self::$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
        self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
        if ($driver !== 'sqlite') self::$pdo->exec("SET time_zone = '+00:00'");
        self::migrate(self::$pdo,$driver);
        return self::$pdo;
    }
    private static function migrate(PDO $pdo,string $driver): void {
        $auto = $driver==='sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
        $text = $driver==='sqlite' ? 'TEXT' : 'LONGTEXT';
        $bool = $driver==='sqlite' ? 'INTEGER DEFAULT 0' : 'TINYINT(1) DEFAULT 0';
        $now = $driver==='sqlite' ? "TEXT DEFAULT CURRENT_TIMESTAMP" : "TIMESTAMP DEFAULT CURRENT_TIMESTAMP";
        $updated = $driver==='sqlite' ? "TEXT DEFAULT CURRENT_TIMESTAMP" : "TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP";
        $pdo->exec("CREATE TABLE IF NOT EXISTS migration_versions (id VARCHAR(80) PRIMARY KEY, applied_at $now)");
        $ins = $pdo->prepare('INSERT INTO migration_versions(id) VALUES(?)');
        $version='001_core'; $check=$pdo->prepare('SELECT id FROM migration_versions WHERE id=?'); $check->execute([$version]); $v1Applied=(bool)$check->fetch();
        $statements = [
          "CREATE TABLE IF NOT EXISTS users (id $auto, name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at $now, updated_at $updated)",
          "CREATE TABLE IF NOT EXISTS user_settings (id $auto, user_id BIGINT NOT NULL UNIQUE, settings $text, created_at $now, updated_at $updated)",
          "CREATE TABLE IF NOT EXISTS social_connections (id $auto, user_id BIGINT NOT NULL, platform VARCHAR(30) NOT NULL, access_token $text, refresh_token $text, token_expires_at VARCHAR(40), connected_name VARCHAR(190), external_id VARCHAR(190), scopes $text, status VARCHAR(30) NOT NULL DEFAULT 'connected', created_at $now, updated_at $updated)",
          "CREATE TABLE IF NOT EXISTS social_accounts (id $auto, connection_id BIGINT NOT NULL, user_id BIGINT NOT NULL, platform VARCHAR(30) NOT NULL, account_name VARCHAR(190), username VARCHAR(190), external_account_id VARCHAR(190), account_type VARCHAR(50), avatar_url VARCHAR(500), encrypted_access_token $text, status VARCHAR(30) DEFAULT 'connected', created_at $now, updated_at $updated)",
          "CREATE TABLE IF NOT EXISTS posts (id $auto, user_id BIGINT NOT NULL, title VARCHAR(255), topic VARCHAR(500), content $text, hashtags $text, cta VARCHAR(500), image_path VARCHAR(500), image_prompt $text, ai_provider VARCHAR(30), ai_model VARCHAR(100), status VARCHAR(30) NOT NULL DEFAULT 'draft', scheduled_at VARCHAR(40), timezone VARCHAR(80), campaign VARCHAR(190), objective VARCHAR(80), tone VARCHAR(80), created_at $now, updated_at $updated)",
          "CREATE TABLE IF NOT EXISTS post_destinations (id $auto, post_id BIGINT NOT NULL, user_id BIGINT NOT NULL, account_id BIGINT, platform VARCHAR(30) NOT NULL, status VARCHAR(30) DEFAULT 'pending', external_post_id VARCHAR(190), error_message $text, created_at $now, updated_at $updated)",
          "CREATE TABLE IF NOT EXISTS content_schedules (id $auto, user_id BIGINT NOT NULL, post_id BIGINT, name VARCHAR(190), frequency VARCHAR(30) NOT NULL DEFAULT 'once', timezone VARCHAR(80) NOT NULL DEFAULT 'UTC', start_at VARCHAR(40), next_run_at VARCHAR(40), end_at VARCHAR(40), weekdays VARCHAR(100), interval_value INTEGER DEFAULT 1, status VARCHAR(30) DEFAULT 'active', created_at $now, updated_at $updated)",
          "CREATE TABLE IF NOT EXISTS schedule_occurrences (id $auto, schedule_id BIGINT NOT NULL, post_id BIGINT, occurrence_at VARCHAR(40) NOT NULL, status VARCHAR(30) DEFAULT 'queued', created_at $now, UNIQUE(schedule_id, occurrence_at))",
          "CREATE TABLE IF NOT EXISTS ai_generation_jobs (id $auto, user_id BIGINT NOT NULL, post_id BIGINT, payload $text, status VARCHAR(30) DEFAULT 'pending', attempts INTEGER DEFAULT 0, max_attempts INTEGER DEFAULT 4, run_at VARCHAR(40), locked_at VARCHAR(40), last_error $text, created_at $now, updated_at $updated)",
          "CREATE TABLE IF NOT EXISTS publishing_jobs (id $auto, user_id BIGINT NOT NULL, post_id BIGINT NOT NULL, destination_id BIGINT, payload $text, status VARCHAR(30) DEFAULT 'pending', attempts INTEGER DEFAULT 0, max_attempts INTEGER DEFAULT 4, run_at VARCHAR(40), locked_at VARCHAR(40), last_error $text, created_at $now, updated_at $updated)",
          "CREATE TABLE IF NOT EXISTS notifications (id $auto, user_id BIGINT NOT NULL, title VARCHAR(190), message $text, type VARCHAR(30) DEFAULT 'info', related_post_id BIGINT, is_read $bool, created_at $now)",
          "CREATE TABLE IF NOT EXISTS job_logs (id $auto, job_type VARCHAR(30), job_id BIGINT, level VARCHAR(20), message $text, created_at $now)",
          "CREATE TABLE IF NOT EXISTS oauth_states (id $auto, user_id BIGINT NOT NULL, platform VARCHAR(30), state VARCHAR(190) NOT NULL UNIQUE, redirect_uri VARCHAR(500), created_at $now)",
          "CREATE TABLE IF NOT EXISTS ai_provider_settings (id $auto, user_id BIGINT NOT NULL, provider VARCHAR(30), model VARCHAR(100), encrypted_api_key $text, is_default $bool, created_at $now, updated_at $updated)",
          "CREATE TABLE IF NOT EXISTS audit_logs (id $auto, user_id BIGINT, action VARCHAR(100), details $text, created_at $now)"
        ];
        if(!$v1Applied) { foreach($statements as $sql) $pdo->exec($sql); }
        $indexes = ['posts_user_status'=>'CREATE INDEX idx_posts_user_status ON posts(user_id,status)','posts_user_date'=>'CREATE INDEX idx_posts_user_date ON posts(user_id,scheduled_at)','schedule_due'=>'CREATE INDEX idx_schedules_due ON content_schedules(status,next_run_at)','jobs_due'=>'CREATE INDEX idx_ai_jobs_due ON ai_generation_jobs(status,run_at)','publish_due'=>'CREATE INDEX idx_publish_due ON publishing_jobs(status,run_at)','notifications_user'=>'CREATE INDEX idx_notifications_user ON notifications(user_id,is_read,created_at)'];
        if(!$v1Applied) { foreach($indexes as $name=>$sql) { try{$pdo->exec($sql);}catch(PDOException $e){ if(!str_contains(strtolower($e->getMessage()),'duplicate')&&!str_contains(strtolower($e->getMessage()),'already exists')) throw $e; } } $ins->execute([$version]); }
        $v2='002_account_token'; $check->execute([$v2]);
        if(!$check->fetch()) {
            $exists=false;
            if($driver==='sqlite') { $cols=$pdo->query('PRAGMA table_info(social_accounts)')->fetchAll(); foreach($cols as $c) if($c['name']==='encrypted_access_token') $exists=true; }
            else { $q=$pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');$q->execute(['social_accounts','encrypted_access_token']);$exists=(int)$q->fetchColumn()>0; }
            if(!$exists) $pdo->exec('ALTER TABLE social_accounts ADD COLUMN encrypted_access_token '.$text);
            $ins->execute([$v2]);
        }

        $v3='003_data_deletion'; $check->execute([$v3]);
        if(!$check->fetch()) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS data_deletion_requests (
                id $auto,
                user_id BIGINT NOT NULL,
                email VARCHAR(190) NOT NULL,
                token VARCHAR(128) NOT NULL UNIQUE,
                expires_at VARCHAR(40) NOT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'pending',
                completed_at VARCHAR(40),
                created_at $now
            )");
            $ins->execute([$v3]);
        }
    }
}
