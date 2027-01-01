<?php
// config/database.php
// Connection details come from the installation's .env file so each
// hospital deployment keeps its own independent database.

class Database
{
    private static $instance = null;
    private $pdo;

    private function __construct()
    {
        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = Env::get('DB_PORT', '3306');
        $db   = Env::get('DB_NAME', 'hospital_system');
        $user = Env::get('DB_USERNAME', 'root');
        $pass = Env::get('DB_PASSWORD', '');
        $charset = Env::get('DB_CHARSET', 'utf8mb4');

        $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,

            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $this->pdo = new PDO($dsn, $user, $pass, $options);

            // Align SQL NOW() with PHP's configured timezone so
            // application-computed datetimes (job run times, reminder
            // windows, queue dates) compare correctly on servers whose
            // system clock zone differs from APP_TIMEZONE.
            $offset = (new DateTime('now', new DateTimeZone(
                Env::get('APP_TIMEZONE', 'UTC')
            )))->format('P');
            $this->pdo->exec("SET time_zone = '$offset'");
        } catch (PDOException $e) {
            die("Database Connection Failed: " . $e->getMessage());
        }
    }

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        /** @var PDO */
        return self::$instance->pdo;
    }
}
