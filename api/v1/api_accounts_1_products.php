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
                "products" => array_map(function($product) {
                    return $product->serialize();
                }, $account->getProducts())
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
    $request_json = \Lamipay\ApiUtil\getJsonBody(["name", "currency", "cost"]);
    $account = \Lamipay\Account::getById($_GET["accountId"]);
    if ($account != null) {
        if ($credential->account->canModify($account)) {
            if (strlen($request_json["name"]) > 256 || (isset($request_json["description"]) && strlen($request_json["description"]) > 1024)) {
                \Lamipay\Util\output(array(
                    "status" => "TOO_LARGE_VALUE"
                ), 413);
            } else {
                $account->addProduct(intval($request_json["currency"]), $request_json["name"], intval($request_json["cost"]), $request_json["description"], $request_json["is_auto_accept"]);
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
