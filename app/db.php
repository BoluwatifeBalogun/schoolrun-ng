<?php
/** Database access: one PDO connection, MySQL first, SQLite as the no-setup fallback. */

final class DB
{
    private static ?PDO $pdo = null;
    public static string $driver = 'sqlite';

    public static function pdo(): PDO
    {
        if (self::$pdo) return self::$pdo;
        $cfg = cfg();
        $want = $cfg['db_driver'];
        $opts = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        if ($want === 'pgsql' || ($want === 'auto' && $cfg['database_url'])) {
            try {
                self::$pdo = self::postgres($cfg['database_url'], $opts);
                self::$driver = 'pgsql';
            } catch (Throwable $e) {
                http_response_code(500);
                exit('The PostgreSQL database is not reachable. Check DATABASE_URL. Details: ' . e($e->getMessage()));
            }
        }
        if (!self::$pdo && ($want === 'mysql' || $want === 'auto')) {
            try {
                $m = $cfg['mysql'];
                $dsn = "mysql:host={$m['host']};port={$m['port']};charset=utf8mb4";
                try {
                    // normal case, and the only one shared hosts allow: the database already exists
                    $server = new PDO("$dsn;dbname={$m['name']}", $m['user'], $m['pass'], $opts + [PDO::ATTR_TIMEOUT => 3]);
                } catch (PDOException $first) {
                    // XAMPP first run: the server is there but the database is not, so create it
                    $server = new PDO($dsn, $m['user'], $m['pass'], $opts + [PDO::ATTR_TIMEOUT => 3]);
                    $server->exec("CREATE DATABASE IF NOT EXISTS `{$m['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    $server->exec("USE `{$m['name']}`");
                }
                self::$pdo = $server;
                self::$driver = 'mysql';
            } catch (Throwable $e) {
                if ($want === 'mysql') {
                    http_response_code(500);
                    exit('MySQL is not reachable. Start MySQL in the XAMPP control panel, or set db_driver to "auto" in config.php. Details: ' . e($e->getMessage()));
                }
            }
        }
        if (!self::$pdo) {
            self::$pdo = new PDO('sqlite:' . $cfg['sqlite_path'], null, null, $opts);
            self::$pdo->exec('PRAGMA journal_mode = WAL');
            self::$pdo->exec('PRAGMA busy_timeout = 4000');
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            self::$driver = 'sqlite';
        }
        require_once __DIR__ . '/schema.php';
        Schema::ensure(self::$pdo, self::$driver);
        return self::$pdo;
    }

    /** Connect to PostgreSQL from a connection string such as the one Neon gives. */
    private static function postgres(string $url, array $opts): PDO
    {
        $u = parse_url($url);
        if (!$u || empty($u['host'])) throw new RuntimeException('DATABASE_URL is missing or not a valid connection string.');
        parse_str($u['query'] ?? '', $q);
        $dsn = 'pgsql:host=' . $u['host'] . ';port=' . ($u['port'] ?? 5432) . ';dbname=' . ltrim($u['path'] ?? '/postgres', '/')
             . ';sslmode=' . ($q['sslmode'] ?? 'require');
        // emulated prepares keep the app compatible with Neon's pooled connections
        return new PDO($dsn, urldecode($u['user'] ?? ''), urldecode($u['pass'] ?? ''), $opts + [PDO::ATTR_EMULATE_PREPARES => true, PDO::ATTR_TIMEOUT => 8]);
    }

    /**
     * PostgreSQL returns every column name in lower case. The rest of the code uses the names from
     * the project report (BusID, PlateNo ...), so each row is given those spellings as well.
     */
    private static function names(array $row): array
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            $add = function (string $n) use (&$map) { if ($n !== strtolower($n)) $map[strtolower($n)][] = $n; };
            foreach (Schema::tables() as $table => $cols) {
                $add($table);
                foreach (explode(',', $cols) as $c) { if (preg_match('/^\s*([A-Za-z]+)\s/', $c, $m) && $m[1] !== 'UNIQUE') $add($m[1]); }
            }
            foreach (['Buses', 'Children', 'DriverName', 'DriverPhone', 'Pupils', 'RouteName', 'SchoolName', 'StopName', 'Stops',
                      'isRead', 'parentPhone', 'stopId', 'tripId'] as $alias) $add($alias);
        }
        foreach ($row as $k => $v) { foreach ($map[$k] ?? [] as $name) $row[$name] = $v; }
        return $row;
    }

    public static function run(string $sql, array $p = []): PDOStatement
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($p);
        return $st;
    }
    public static function all(string $sql, array $p = []): array
    {
        $rows = self::run($sql, $p)->fetchAll();
        return self::$driver === 'pgsql' ? array_map([self::class, 'names'], $rows) : $rows;
    }
    public static function one(string $sql, array $p = []): ?array
    {
        $r = self::run($sql, $p)->fetch();
        if (!$r) return null;
        return self::$driver === 'pgsql' ? self::names($r) : $r;
    }
    public static function val(string $sql, array $p = []) { $r = self::run($sql, $p)->fetch(PDO::FETCH_NUM); return $r ? $r[0] : null; }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = "INSERT INTO $table (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
        self::run($sql, array_values($data));
        if (self::$driver === 'pgsql') return (int) self::pdo()->query('SELECT lastval()')->fetchColumn();
        return (int) self::pdo()->lastInsertId();
    }
    public static function update(string $table, array $data, string $where, array $p = []): int
    {
        $set = implode(',', array_map(fn($c) => "$c = ?", array_keys($data)));
        return self::run("UPDATE $table SET $set WHERE $where", array_merge(array_values($data), $p))->rowCount();
    }
}
