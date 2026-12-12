<?php

declare(strict_types=1);

namespace ClinicaSantaRosa\Infrastructure\Database;

use Dotenv\Dotenv;
use Illuminate\Database\Capsule\Manager as Capsule;
use PDO;
use PDOException;

final class ConexionEloquent
{
    private static bool $inicializada = false;

    public static function inicializar(string $rootPath): Capsule
    {
        if (self::$inicializada) {
            return Capsule::getFacadeRoot() ?? new Capsule();
        }

        if (file_exists($rootPath . '/.env')) {
            $dotenv = Dotenv::createImmutable($rootPath);
            $dotenv->safeLoad();
        }

        $timezone = self::env('APP_TIMEZONE', 'America/Lima');
        date_default_timezone_set($timezone);

        $config = self::resolverConfiguracionMysql();

        // En entorno local, intentar crear la base de datos automáticamente si aún no existe
        self::asegurarBaseDeDatosLocalSiAplica($config);

        $capsule = new Capsule();
        $capsule->addConnection([
            'driver' => 'mysql',
            'host' => $config['host'],
            'port' => $config['port'],
            'database' => $config['database'],
            'username' => $config['username'],
            'password' => $config['password'],
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => 'InnoDB',
        ]);

        $capsule->setAsGlobal();
        $capsule->bootEloquent();

        self::$inicializada = true;

        return $capsule;
    }

    /**
     * Lee variables de Railway (MYSQLHOST, MYSQLPORT, MYSQLDATABASE, MYSQLUSER, MYSQLPASSWORD),
     * URL de conexión si existiera, o variables locales (.env) con fallback a localhost.
     *
     * @return array{host: string, port: string, database: string, username: string, password: string}
     */
    private static function resolverConfiguracionMysql(): array
    {
        $railwayUrl = self::env('MYSQL_URL', self::env('DATABASE_URL', ''));
        if ($railwayUrl !== '' && self::env('MYSQLHOST', '') === '') {
            $partes = parse_url($railwayUrl);
            if ($partes !== false && isset($partes['host'])) {
                return [
                    'host' => $partes['host'],
                    'port' => (string) ($partes['port'] ?? '3306'),
                    'database' => ltrim($partes['path'] ?? 'railway', '/'),
                    'username' => $partes['user'] ?? 'root',
                    'password' => $partes['pass'] ?? '',
                ];
            }
        }

        $host = self::env('MYSQLHOST', self::env('DB_HOST', '127.0.0.1'));
        $port = self::env('MYSQLPORT', self::env('DB_PORT', '3306'));
        $database = self::env('MYSQLDATABASE', self::env('DB_DATABASE', 'clinica_santa_rosa'));
        $username = self::env('MYSQLUSER', self::env('DB_USERNAME', 'root'));
        $password = self::env('MYSQLPASSWORD', self::env('DB_PASSWORD', ''));

        return [
            'host' => $host,
            'port' => $port,
            'database' => $database,
            'username' => $username,
            'password' => $password,
        ];
    }

    /**
     * @param array{host: string, port: string, database: string, username: string, password: string} $config
     */
    private static function asegurarBaseDeDatosLocalSiAplica(array $config): void
    {
        $esLocal = in_array($config['host'], ['127.0.0.1', 'localhost'], true)
            && self::env('MYSQLHOST', '') === '';

        if (!$esLocal) {
            return;
        }

        try {
            $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $config['host'], $config['port']);
            $pdo = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $dbNombre = str_replace('`', '', $config['database']);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbNombre}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (PDOException $e) {
            // Si falla aquí, el error detallado se capturará al conectar con Eloquent.
        }
    }

    private static function env(string $clave, string $default = ''): string
    {
        $valor = $_ENV[$clave] ?? $_SERVER[$clave] ?? getenv($clave);
        if ($valor === false || $valor === null || $valor === '') {
            return $default;
        }

        return (string) $valor;
    }
}
