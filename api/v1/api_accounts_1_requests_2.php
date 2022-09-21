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
            "product" => $account->getRequest($_GET["requestId"])
        ), 200);
    } else {
        \Lamipay\Util\output(array(
            "status" => "NOT_FOUND"
        ), 404);
    }
} else if ($_SERVER["REQUEST_METHOD"] == "PATCH") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $request_json = \Lamipay\ApiUtil\getJsonBody(["status"]);
    $account = \Lamipay\Account::getById($_GET["accountId"]);
    if ($account != null) {
        if ($credential->account->canModify($account)) {
            $request = $account->getRequest(intval($_GET["requestId"]));
            if ($request != null) {
                if ($request_json["status"] == "accept") {
                    $request->accept();
                    \Lamipay\Util\output(array(
                        "status" => "SUCCESS"
                    ), 200);
                } else if ($request_json["status"] == "reject") {
                    $request->reject();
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
} else {
    \Lamipay\Util\output(array(
        "status" => "METHOD_NOT_ALLOWED"
    ), 405);
}

\Lamipay\AccessHistory::add($credential);

?>
