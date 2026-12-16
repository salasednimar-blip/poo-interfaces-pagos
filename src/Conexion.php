<?php

declare(strict_types=1);

/**
 * Clase Conexion
 *
 * Gestiona la conexión PDO hacia la base de datos MySQL `poo_pagos`.
 */
class Conexion
{
    private const HOST = 'localhost';
    private const DB_NAME = 'poo_pagos';
    private const USER = 'root';
    private const PASS = '';
    private const CHARSET = 'utf8mb4';

    private static ?PDO $instancia = null;

    /**
     * Devuelve una instancia PDO configurada con manejo de excepciones.
     *
     * @throws PDOException Si ocurre un error al conectar con MySQL.
     */
    public static function obtenerConexion(): PDO
    {
        if (self::$instancia === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                self::HOST,
                self::DB_NAME,
                self::CHARSET
            );

            self::$instancia = new PDO($dsn, self::USER, self::PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return self::$instancia;
    }
}
