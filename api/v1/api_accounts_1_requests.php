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
                "requests" => array_map(function($request) {
                    return $request->serialize();
                }, $account->getRequests(isset($_GET["all"]) ? boolval($_GET["all"]) : false))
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
    $request_json = \Lamipay\ApiUtil\getJsonBody(["product"]);
    $account = \Lamipay\Account::getById($_GET["accountId"]);
    if ($account != null) {
        if ($credential->account->canModify($account)) {
            $product = \Lamipay\Product::get($account, $request_json["product"]);
            if ($product->cost > 0 && $account->is_buyable($product->currency, $product->cost) || $product->cost < 0) {
                $request_id = $account->createRequest($product->id);
                if ($product->isAutoAccept) {
                    $account->getRequest($request_id)->accept();
                }
                \Lamipay\Util\output(array(
                    "status" => "SUCCESS"
                ), 200);
            } else {
                \Lamipay\Util\output(array(
                    "status" => "NOT_ENOUGH_POINT"
                ), 403);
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
