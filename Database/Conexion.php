<?php

declare(strict_types=1);

final class Conexion
{
    public static function abrir(): PDO
    {
        $host = getenv('DB_HOST') ?: 'localhost';
        $puerto = getenv('DB_PORT') ?: '5432';
        $base = getenv('DB_NAME') ?: 'bdsalon';
        $usuario = getenv('DB_USER');
        $password = getenv('DB_PASSWORD');

        if ($usuario === false || $usuario === '' || $password === false || $password === '') {
            throw new RuntimeException(
                'Configura DB_USER y DB_PASSWORD en el entorno de PHP.'
            );
        }

        return new PDO(
            "pgsql:host={$host};port={$puerto};dbname={$base};connect_timeout=5",
            $usuario,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
}