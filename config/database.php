<?php
/**
 * ELLCY — Database Configuration (PDO)
 * 
 * For LOCAL XAMPP DEVELOPMENT:
 * - Local development may use the XAMPP root account if no env vars are set.
 * - Auto-creates ellcy_db on first connection if missing
 * 
 * For PRODUCTION:
 * - Change DB_USER to a dedicated account
 * - Set ELLCY_DB_USER and ELLCY_DB_PASS as environment variables.
 * - Pre-create the database manually
 */
// 127.0.0.1 avoids Windows resolving `localhost` to IPv6 first and waiting
// before falling back to the XAMPP MySQL listener.
// Prefer ELLCY_* so the application can be moved between providers. Vercel's
// TiDB integration supplies the TIDB_* aliases automatically.
define('DB_HOST', (string)(getenv('ELLCY_DB_HOST') ?: getenv('TIDB_HOST') ?: '127.0.0.1'));
define('DB_PORT', (string)(getenv('ELLCY_DB_PORT') ?: getenv('TIDB_PORT') ?: '3306'));
define('DB_NAME', (string)(getenv('ELLCY_DB_NAME') ?: getenv('TIDB_DATABASE') ?: 'ellcy_db'));
define('DB_USER', (string)(getenv('ELLCY_DB_USER') ?: getenv('TIDB_USER') ?: (APP_ENV === 'production' ? 'ellcy_user' : 'root')));
define('DB_PASS', (string)(getenv('ELLCY_DB_PASS') ?: getenv('TIDB_PASSWORD') ?: ''));
define('DB_CHARSET', 'utf8mb4');

class Database {
    private static ?PDO $instance = null;

    private function __construct() {}

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            if (APP_ENV === 'production' && DB_PASS === '') {
                error_log('ELLCY_DB_PASS is required in production.');
                throw new RuntimeException('Production database credentials are not configured.');
            }
            // Fail fast when local MySQL is stopped. PDO's Windows connection
            // timeout otherwise stalls every public request for ~2 seconds
            // before the bundled catalogue fallback can render.
            $probeError = 0;
            $probeMessage = '';
            $probeTimeout = APP_ENV === 'production' ? 2.0 : 0.25;
            $probe = @fsockopen(DB_HOST, (int)DB_PORT, $probeError, $probeMessage, $probeTimeout);
            if ($probe === false) {
                error_log('ELLCY MySQL connection probe failed: ' . (int)$probeError);
                throw new RuntimeException('Database temporarily unavailable.');
            }
            fclose($probe);
            $dsn = sprintf(
                'mysql:host=%s;port=%s;charset=%s',
                DB_HOST, DB_PORT, DB_CHARSET
            );
            try {
                $pdoOptions = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_TIMEOUT            => 5,
                ];
                if (defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) {
                    $pdoOptions[PDO::MYSQL_ATTR_USE_BUFFERED_QUERY] = true;
                }
                // Managed MySQL providers require TLS. TiDB uses a publicly
                // trusted certificate; Vercel's Linux runtime includes this CA
                // bundle. A custom provider can override the path.
                $managedTls = getenv('TIDB_HOST') !== false || getenv('ELLCY_DB_SSL') === '1';
                if ($managedTls && defined('PDO::MYSQL_ATTR_SSL_CA')) {
                    $caPath = (string)(getenv('ELLCY_DB_SSL_CA') ?: '/etc/ssl/certs/ca-certificates.crt');
                    if ($caPath !== '' && !self::isAbsolutePath($caPath)) {
                        $caPath = ROOT_PATH . '/' . ltrim(str_replace('\\', '/', $caPath), '/');
                    }
                    if (is_file($caPath)) {
                        $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
                    }
                    if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
                        $pdoOptions[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
                    }
                }
                // Local setup may create the database. Production credentials
                // should be scoped to the already-created application DB.
                if (APP_ENV !== 'production') {
                    $pdo = new PDO($dsn, DB_USER, DB_PASS, $pdoOptions);
                    $pdo->exec(sprintf(
                        "CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
                        str_replace('`', '``', DB_NAME)
                    ));
                }
                
                // Now connect WITH the database name
                $dsnWithDb = sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                    DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
                );
                $pdoOptions[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci";
                self::$instance = new PDO($dsnWithDb, DB_USER, DB_PASS, $pdoOptions);
            } catch (PDOException $e) {
                error_log('DB Connection failed: ' . $e->getMessage());
                // Let controllers with bundled/static fallbacks recover. A
                // hard die here made every public page wait for the database
                // timeout and prevented the existing fallback catalogue from
                // rendering when local MySQL was stopped.
                throw new RuntimeException('Database temporarily unavailable.', 0, $e);
            }
        }
        return self::$instance;
    }

    private static function isAbsolutePath(string $path): bool {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || (bool)preg_match('/^[A-Za-z]:[\\\\\/]/', $path);
    }

    public static function query(string $sql, array $params = []): PDOStatement {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetchOne(string $sql, array $params = []): ?array {
        $row = self::query($sql, $params)->fetch();
        return $row ?: null;
    }

    public static function fetchAll(string $sql, array $params = []): array {
        return self::query($sql, $params)->fetchAll();
    }

    public static function insert(string $sql, array $params = []): int {
        self::query($sql, $params);
        return (int) self::getInstance()->lastInsertId();
    }
}
