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
            "product" => $account->getProduct($_GET["productId"])
        ), 200);
    } else {
        \Lamipay\Util\output(array(
            "status" => "NOT_FOUND"
        ), 404);
    }
} else if ($_SERVER["REQUEST_METHOD"] == "PATCH") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $request_json = \Lamipay\ApiUtil\getJsonBody(["type", "value"]);
    $account = \Lamipay\Account::getById($_GET["accountId"]);
    if ($account != null) {
        if ($credential->account->canModify($account)) {
            $product = $account->getProduct(intval($_GET["productId"]));
            if ($product != null) {
                if ($request_json["type"] == "name") {
                    if (strlen($request_json["value"]) > 256) {
                        \Lamipay\Util\output(array(
                            "status" => "TOO_LARGE_VALUE"
                        ), 413);
                    } else {
                        $product->change_name($request_json["value"]);
                        \Lamipay\Util\output(array(
                            "status" => "SUCCESS"
                        ), 200);
                    }
                } else if ($request_json["type"] == "currency") {
                    $product->change_currency($request_json["value"]);
                    \Lamipay\Util\output(array(
                        "status" => "SUCCESS"
                    ), 200);
                } else if ($request_json["type"] == "description") {
                    if (strlen($request_json["value"]) > 1024) {
                        \Lamipay\Util\output(array(
                            "status" => "TOO_LARGE_VALUE"
                        ), 413);
                    } else {
                        $product->change_description($request_json["value"]);
                        \Lamipay\Util\output(array(
                            "status" => "SUCCESS"
                        ), 200);
                    }
                } else if ($request_json["type"] == "icon") {
                    $product->change_icon($request_json["value"]);
                    \Lamipay\Util\output(array(
                        "status" => "SUCCESS"
                    ), 200);
                } else if ($request_json["type"] == "cost") {
                    $product->change_cost(intval($request_json["value"]));
                    \Lamipay\Util\output(array(
                        "status" => "SUCCESS"
                    ), 200);
                } else if ($request_json["type"] == "can_use_coupon") {
                    $product->change_can_use_coupon(boolval($request_json["value"]));
                    \Lamipay\Util\output(array(
                        "status" => "SUCCESS"
                    ), 200);
                } else if ($request_json["type"] == "is_auto_accept") {
                    $product->change_is_auto_accept(boolval($request_json["value"]));
                    \Lamipay\Util\output(array(
                        "status" => "SUCCESS"
                    ), 200);
                } else {
                    \Lamipay\Util\output(array(
                        "status" => "BAD_REQUEST"
                    ), 400);
                }
            } else {
                \Lamipay\Util\output(array(
                    "status" => "NOT_FOUND"
                ), 404);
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
} else if ($_SERVER["REQUEST_METHOD"] == "DELETE") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $account = \Lamipay\Account::getById($_GET["accountId"]);
    if ($account != null) {
        if ($credential->account->canModify($account)) {
            $product = $account->getProduct($_GET["productId"]);
            if ($product != null) {
                $product->delete();
                \Lamipay\Util\output(array(
                    "status" => "SUCCESS"
                ), 200);
            } else {
                \Lamipay\Util\output(array(
                    "status" => "NOT_FOUND"
                ), 404);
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
