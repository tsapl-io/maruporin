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
            "currency" => $account->getCurrency($_GET["currencyId"])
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
            $currency = $account->getCurrency($_GET["currencyId"]);
            if ($currency != null) {
                if ($request_json["type"] == "name") {
                    if (strlen($request_json["value"]) > 256) {
                        \Lamipay\Util\output(array(
                            "status" => "TOO_LARGE_VALUE"
                        ), 413);
                    } else {
                        $currency->change_name($request_json["value"]);
                        \Lamipay\Util\output(array(
                            "status" => "SUCCESS"
                        ), 200);
                    }
                } else if ($request_json["type"] == "unit") {
                    if (strlen($request_json["value"]) > 64) {
                        \Lamipay\Util\output(array(
                            "status" => "TOO_LARGE_VALUE"
                        ), 413);
                    } else {
                        $currency->change_unit($request_json["value"]);
                        \Lamipay\Util\output(array(
                            "status" => "SUCCESS"
                        ), 200);
                    }
                } else if ($request_json["type"] == "icon") {
                    if ($request_json["value"] == "") {
                        $currency->change_icon(null);
                    } else {
                        $currency->change_icon($request_json["value"]);
                    }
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
            if (count($account->currencies) > 1) {
                $currency = $account->getCurrency($_GET["currencyId"]);
                if ($currency != null) {
                    $currency->delete();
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
                    "status" => "CANNOT_DELETE_LAST_CURRENCY"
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
