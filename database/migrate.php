<?php
/**
 * database/migrate.php
 *
 * CLI migration runner for the HIMS installation.
 *
 *   php database/migrate.php up            Run all pending migrations
 *   php database/migrate.php down [steps]  Roll back the last batch (or N batches)
 *   php database/migrate.php status        List migrations and their state
 *   php database/migrate.php fresh         Drop the database, recreate it, run all migrations
 *   php database/migrate.php reset         Roll back everything, then migrate again
 *
 * SQL files live in database/migrations and are executed in filename order.
 * Tokens such as {{SEED_FACILITY_NAME}} inside .up.sql files are replaced
 * with the matching values from .env. The special {{ADMIN_PASSWORD_HASH}}
 * token receives a bcrypt hash of SEED_ADMIN_PASSWORD.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

define('DS', DIRECTORY_SEPARATOR);
define('ROOT_PATH', dirname(__DIR__) . DS);
define('MIGRATIONS_PATH', ROOT_PATH . 'database' . DS . 'migrations' . DS);

require_once ROOT_PATH . 'core' . DS . 'Env.php';
Env::load(ROOT_PATH . '.env');

class Migrator
{
    private $pdo;

    public function __construct(bool $withDatabase = true)
    {
        $this->pdo = $this->connect($withDatabase);
    }

    private function connect(bool $withDatabase): PDO
    {
        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = Env::get('DB_PORT', '3306');
        $user = Env::get('DB_USERNAME', 'root');
        $pass = Env::get('DB_PASSWORD', '');
        $charset = Env::get('DB_CHARSET', 'utf8mb4');
        $name = Env::get('DB_NAME', 'hospital_system');

        $dsn = "mysql:host={$host};port={$port};charset={$charset}";
        if ($withDatabase) {
            $dsn .= ";dbname={$name}";
        }

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        // Same TZ alignment as config/database.php: keep NOW() in the
        // application timezone when migrations insert datetimes.
        $offset = (new DateTime('now', new DateTimeZone(
            Env::get('APP_TIMEZONE', 'UTC')
        )))->format('P');
        $pdo->exec("SET time_zone = '$offset'");
        return $pdo;
    }

    /** Drop and recreate the configured database. */
    public function fresh(): void
    {
        $name = Env::get('DB_NAME', 'hospital_system');
        $charset = Env::get('DB_CHARSET', 'utf8mb4');
        $collation = Env::get('DB_COLLATION', 'utf8mb4_unicode_ci');

        $this->pdo->exec("DROP DATABASE IF EXISTS `{$name}`");
        $this->pdo->exec("CREATE DATABASE `{$name}` CHARACTER SET {$charset} COLLATE {$collation}");
        echo "Database `{$name}` recreated.\n";

        $this->pdo = $this->connect(true);
        $this->up();
    }

    private function ensureTable(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS `migrations` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `migration` varchar(255) NOT NULL,
              `batch` int(11) NOT NULL,
              `ran_at` timestamp NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id`),
              UNIQUE KEY `migration` (`migration`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private function ran(): array
    {
        $this->ensureTable();
        return $this->pdo
            ->query("SELECT `migration`, `batch` FROM `migrations` ORDER BY `id`")
            ->fetchAll();
    }

    private function pending(): array
    {
        $done = array_column($this->ran(), 'migration');
        $files = glob(MIGRATIONS_PATH . '*.up.sql') ?: [];
        sort($files);

        $pending = [];
        foreach ($files as $file) {
            $name = basename($file, '.up.sql');
            if (!in_array($name, $done, true)) {
                $pending[] = $name;
            }
        }
        return $pending;
    }

    /** Split a SQL file into statements: strips comments, splits on ';'. */
    private function statements(string $file): array
    {
        $sql = file_get_contents($file);
        $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);

        $lines = [];
        foreach (preg_split('/\r?\n/', $sql) as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || strpos($trimmed, '--') === 0) {
                continue;
            }
            $lines[] = $line;
        }
        $sql = implode("\n", $lines);
        $sql = $this->substitute($sql);

        return array_values(array_filter(array_map('trim', explode(';', $sql))));
    }

    /** Replace {{ENV_KEY}} tokens with .env values. */
    private function substitute(string $sql): string
    {
        return preg_replace_callback('/\{\{([A-Z0-9_]+)\}\}/', function ($m) {
            if ($m[1] === 'ADMIN_PASSWORD_HASH') {
                $password = Env::get('SEED_ADMIN_PASSWORD', 'Admin@123');
                return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            }
            $value = Env::get($m[1]);
            if ($value === null) {
                throw new RuntimeException("No .env value for token {{$m[1]}}");
            }
            return $value;
        }, $sql);
    }

    private function runFile(string $file): void
    {
        foreach ($this->statements($file) as $statement) {
            $this->pdo->exec($statement);
        }
    }

    public function up(): void
    {
        $pending = $this->pending();
        if (!$pending) {
            echo "Nothing to migrate.\n";
            return;
        }

        $batch = (int)$this->pdo->query("SELECT COALESCE(MAX(`batch`),0) FROM `migrations`")->fetchColumn() + 1;

        foreach ($pending as $name) {
            $file = MIGRATIONS_PATH . $name . '.up.sql';
            try {
                $this->runFile($file);
                $this->pdo
                    ->prepare("INSERT INTO `migrations` (`migration`, `batch`) VALUES (?, ?)")
                    ->execute([$name, $batch]);
                echo "Migrated:  {$name}\n";
            } catch (Throwable $e) {
                echo "FAILED:    {$name}\n  {$e->getMessage()}\n";
                exit(1);
            }
        }
        echo "Done. Batch {$batch} applied.\n";
    }

    public function down(int $steps = 1): void
    {
        $ran = $this->ran();
        if (!$ran) {
            echo "Nothing to roll back.\n";
            return;
        }

        $batches = array_unique(array_column($ran, 'batch'));
        rsort($batches);
        $targets = array_slice($batches, 0, max(1, $steps));

        $rows = array_filter($ran, fn($r) => in_array($r->batch, $targets));
        usort($rows, fn($a, $b) => strcmp($b->migration, $a->migration));

        foreach ($rows as $row) {
            $file = MIGRATIONS_PATH . $row->migration . '.down.sql';
            if (!is_file($file)) {
                echo "SKIPPED:   {$row->migration} (no down file)\n";
                continue;
            }
            try {
                $this->runFile($file);
                $this->pdo
                    ->prepare("DELETE FROM `migrations` WHERE `migration` = ?")
                    ->execute([$row->migration]);
                echo "Rolled back: {$row->migration}\n";
            } catch (Throwable $e) {
                echo "FAILED:      {$row->migration}\n  {$e->getMessage()}\n";
                exit(1);
            }
        }
        echo "Done.\n";
    }

    public function reset(): void
    {
        while ($this->ran()) {
            $this->down(1);
        }
        $this->up();
    }

    public function status(): void
    {
        $done = array_column($this->ran(), 'migration');
        $files = glob(MIGRATIONS_PATH . '*.up.sql') ?: [];
        sort($files);

        foreach ($files as $file) {
            $name = basename($file, '.up.sql');
            $state = in_array($name, $done, true) ? '[x] ran' : '[ ] pending';
            echo "{$state}  {$name}\n";
        }
    }
}

// ------------------------- CLI -------------------------

$command = $argv[1] ?? 'status';
$steps = isset($argv[2]) ? (int)$argv[2] : 1;

try {
    if ($command === 'fresh') {
        // Connect to the server only; the database may not exist yet.
        $migrator = new Migrator(false);
        $migrator->fresh();
        exit(0);
    }

    $migrator = new Migrator();
} catch (PDOException $e) {
    fwrite(STDERR, "Database connection failed: {$e->getMessage()}\n");
    fwrite(STDERR, "Check DB_HOST, DB_NAME, DB_USERNAME and DB_PASSWORD in .env\n");
    fwrite(STDERR, "Tip: run 'php database/migrate.php fresh' to create the database.\n");
    exit(1);
}

switch ($command) {
    case 'up':
        $migrator->up();
        break;
    case 'down':
        $migrator->down($steps);
        break;
    case 'status':
        $migrator->status();
        break;
    case 'reset':
        $migrator->reset();
        break;
    default:
        echo "Usage: php database/migrate.php [up|down [steps]|status|fresh|reset]\n";
        exit(1);
}
