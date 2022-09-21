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
                "account" => $account->serialize(),
                "transactions" => array_map(function($transaction) {
                    return $transaction->serialize();
                }, $account->getTransactions())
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
    $token = \Lamipay\Util\getBearerToken();
    if ($token != null) {
        $request_json = \Lamipay\ApiUtil\getJsonBody(["currency", "cost"]);
        $credential = \Lamipay\Credential::get($token);
        if ($credential != null) {
            $account = \Lamipay\Account::getById($_GET["accountId"]);
            if ($credential->account->canModify($account)) {
                if (strlen($request_json["reason"]) > 256) {
                    \Lamipay\Util\output(array(
                        "status" => "TOO_LARGE_VALUE"
                    ), 413);
                } else {
                    $result = $account->transact_confiscation($request_json["currency"], $request_json["cost"], $request_json["reason"]);
                    if ($result["status"] == 0) {
                        \Lamipay\Util\output(array(
                            "status" => "SUCCESS"
                        ), 200);
                    } else if ($result["status"] == 3) {
                        \Lamipay\Util\output(array(
                            "status" => "CURRENCY_NOT_FOUND"
                        ), 403);
                    } else if ($result["status"] == 4) {
                        \Lamipay\Util\output(array(
                            "status" => "PAYMENT_FAILED"
                        ), 500);
                    } else {
                        \Lamipay\Util\output(array(
                            "status" => "UNKNOWN_ERROR"
                        ), 500);
                    }
                }
                // ユーザー同士の送金、お金の没収・付与、購入、換金

                // 自分たちが使いたい機能を盛り込めばもうなんか良いような気がしてきた。

            } else {
                \Lamipay\Util\output(array(
                    "status" => "CANNOT_MODIFY_UNRELATED_USER"
                ), 403);
                exit;
            }
        } else {
            \Lamipay\Util\output(array(
                "status" => "INVALID_CREDENTIAL"
            ), 401);
        }
    } else {
        \Lamipay\Util\output(array(
            "status" => "BAD_REQUEST"
        ), 400);
    }
} else {
    \Lamipay\Util\output(array(
        "status" => "METHOD_NOT_ALLOWED"
    ), 405);
}

\Lamipay\AccessHistory::add($credential);

?>
