<?php
require_once "db.php";
require_once "structure.php";
require_once "util.php";

$credential = null;

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $account = \Lamipay\Account::getById($_GET["accountId"]);
    if ($account != null) {
        \Lamipay\Util\output(array(
            "status" => "SUCCESS",
            "prizes" => array_map(function($prize) {
                return $prize->serialize();
            }, $account->getPrizes())
        ), 200);
    } else {
        \Lamipay\Util\output(array(
            "status" => "NOT_FOUND"
        ), 404);
    }
} else if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $request_json = \Lamipay\ApiUtil\getJsonBody(["name", "weight"]);
    $account = \Lamipay\Account::getById($_GET["accountId"]);
    if ($account != null) {
        if ($credential->account->canModify($account)) {
            if (strlen($request_json["name"]) > 256) {
                \Lamipay\Util\output(array(
                    "status" => "TOO_LARGE_VALUE"
                ), 413);
            } else {
                $account->addPrize($request_json["name"], $request_json["weight"]);
                \Lamipay\Util\output(array(
                    "status" => "SUCCESS"
                ), 200);
            }
        } else {
            \Lamipay\Util\output(array(
                "status" => "CANNOT_MODIFY_UNRELATED_USER"
            ), 403);
        }
    } else {
        \Lamipay\Util\output(array(
            "status" => "NOT_FOUND"
        ), 404);
    }
} else {
    \Lamipay\Util\output(array(
        "status" => "METHOD_NOT_ALLOWED"
    ), 405);
}

\Lamipay\AccessHistory::add($credential);

?>
