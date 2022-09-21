<?php
require_once "db.php";
require_once "structure.php";
require_once "util.php";

$credential = null;

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    if (\Lamipay\Account::canUseName($_GET["accountName"])) {
        \Lamipay\Util\output(array(
            "status" => "SUCCESS"
        ), 200);
    } else {
        \Lamipay\Util\output(array(
            "status" => "CANNOT_USE_NAME"
        ), 403);
    }
} else {
    \Lamipay\Util\output(array(
        "status" => "METHOD_NOT_ALLOWED"
    ), 405);
}

\Lamipay\AccessHistory::add($credential);

?>
