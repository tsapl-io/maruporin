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
            "prizes" => $account->getPrize($_GET["prizeId"])->serialize()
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
            $prize = $account->getPrize(intval($_GET["prizeId"]));
            if ($prize != null) {
                if ($request_json["type"] == "name") {
                    if (strlen($request_json["value"]) > 256) {
                        \Lamipay\Util\output(array(
                            "status" => "TOO_LARGE_VALUE"
                        ), 413);
                    } else {
                        $prize->change_name($request_json["value"]);
                        \Lamipay\Util\output(array(
                            "status" => "SUCCESS"
                        ), 200);
                    }
                } else if ($request_json["type"] == "weight") {
                    if ($request_json["value"] > 255) {
                        \Lamipay\Util\output(array(
                            "status" => "TOO_LARGE_VALUE"
                        ), 413);
                    } else {
                        $prize->change_weight($request_json["value"]);
                        \Lamipay\Util\output(array(
                            "status" => "SUCCESS"
                        ), 200);
                    }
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
            $prize = $account->getPrize($_GET["prizeId"]);
            if ($prize != null) {
                $prize->delete();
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
