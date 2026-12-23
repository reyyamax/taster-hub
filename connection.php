<?php
if (!class_exists("Database")) {
    class Database
    {
        public static $connection;

        public static function setUpConnection()
        {
            if (!isset(Database::$connection)) {
                Database::$connection = new mysqli(
                    "localhost",
                    "root",
                    "!2005?Raihan!",
                    "tasetehub",
                    "3306"
                );

                if (Database::$connection->connect_error) {
                    die("Database connection failed: " . Database::$connection->connect_error);
                }
            }
        }

        public static function iud($q)
        {
            Database::setUpConnection();
            $result = Database::$connection->query($q);

            if ($result === false) {
            }

            return $result;
        }


        public static function search($q)
        {
            Database::setUpConnection();
            $resultset = Database::$connection->query($q);

            if ($resultset === false) {
            }

            return $resultset;
        }
    }
}