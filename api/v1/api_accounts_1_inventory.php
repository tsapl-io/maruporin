<?php
require_once "db.php";
require_once "structure.php";
require_once "util.php";

$credential = null;

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $account = \Lamipay\Account::getById($_GET["accountId"]);
    if ($account != null) {
        if ($credential->account->canModify($account)) {
            \Lamipay\Util\output(array(
                "status" => "SUCCESS",
                "items" => array_map(function($item) {
                    return $item->serialize();
                }, $account->getInventory())
            ), 200);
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
} else if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $request_json = \Lamipay\ApiUtil\getJsonBody(["item_id", "amount"]);
    $account = \Lamipay\Account::getById($_GET["accountId"]);
    if ($account != null) {
        if ($credential->account->canModify($account)) {
            $account->addItem(intval($request_json["item_id"]), intval($request_json["amount"]));
            \Lamipay\Util\output(array(
                "status" => "SUCCESS"
            ), 200);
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
