<?php

namespace App;

class Database {
    private static $connection = null;

    public static function getConnection() {
        if (self::$connection === null) {
            try {
                self::$connection = new \mysqli(
                    DB_HOST,
                    DB_USER,
                    DB_PASSWORD,
                    DB_NAME
                );

                if (self::$connection->connect_error) {
                    throw new \Exception('Connection failed: ' . self::$connection->connect_error);
                }

                // Set charset to utf8
                self::$connection->set_charset('utf8mb4');
            } catch (\Exception $e) {
                die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
            }
        }

        return self::$connection;
    }

    public static function closeConnection() {
        if (self::$connection !== null) {
            self::$connection->close();
            self::$connection = null;
        }
    }
}
