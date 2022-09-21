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
            "account" => $account->serialize()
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
            if ($request_json["type"] == "password") {
                $account->change_password($request_json["value"]);
                \Lamipay\Util\output(array(
                    "status" => "SUCCESS"
                ), 200);
            } else if ($request_json["type"] == "can_play_gacha") {
                $account->change_can_play_gacha($request_json["value"]);
                \Lamipay\Util\output(array(
                    "status" => "SUCCESS"
                ), 200);
            } else if ($request_json["type"] == "color") {
                $account->change_color($request_json["value"]);
                \Lamipay\Util\output(array(
                    "status" => "SUCCESS"
                ), 200);
            } else if ($request_json["type"] == "prefecture") {
                $account->change_prefecture($request_json["value"]);
                \Lamipay\Util\output(array(
                    "status" => "SUCCESS"
                ), 200);
            } else if ($request_json["type"] == "gacha_limit_per_day") {
                $account->change_gacha_limit_per_day($request_json["value"]);
                \Lamipay\Util\output(array(
                    "status" => "SUCCESS"
                ), 200);
            } else if ($request_json["type"] == "name") {
                if (strlen($request_json["value"]) > 256) {
                    \Lamipay\Util\output(array(
                        "status" => "TOO_LARGE_VALUE"
                    ), 413);
                } else {
                    if ($account->change_name($request_json["value"])) {
                        \Lamipay\Util\output(array(
                            "status" => "SUCCESS"
                        ), 200);
                    } else {
                        \Lamipay\Util\output(array(
                            "status" => "CONFLICT_NAME"
                        ), 409);
                    }
                }
            } else {
                \Lamipay\Util\output(array(
                    "status" => "BAD_REQUEST"
                ), 400);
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
            $account->delete();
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
