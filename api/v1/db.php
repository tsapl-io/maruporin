<?php
namespace Lamipay\DB {
    $cachePdo = null;
    function getConnection() {
        global $cachePdo;
        if ($cachePdo == null) {
            $cachePdo = new \PDO("mysql:host=localhost;dbname=DBNAME;charset=utf8", "DBUSER", "DBPASSWORD");
        }
        return $cachePdo;
    }
}
?>
