<?php
namespace App\Core;
use PDO;
use PDOException;
class Database
{
    private static ?PDO $connection = null;
    public static function connection(): PDO
    {
        if (self::$connection) {
            return self::$connection;
        }
        $path = __DIR__ . '/../../config/config.php';
        $config = require is_file($path) ? $path : dirname($path) . '/config.example.php';
        $db = $config['database'];
        $dsn = "mysql:host={$db['host']};dbname={$db['name']};charset={$db['charset']}";
        self::$connection = new PDO($dsn, $db['username'], $db['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        self::$connection->exec("SET time_zone = '+06:00'");
        return self::$connection;
    }
}
