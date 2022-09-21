<?php
require_once "db.php";
require_once "structure.php";
require_once "util.php";

$credential = null;

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $parent = \Lamipay\Account::getById($_GET["accountId"]);
    \Lamipay\Util\output(array(
        "status" => "SUCCESS",
        "parent" => $parent->serialize(),
        "children" => array_map(function($account) {
            return $account->serialize();
        }, $parent->getChildren())
    ), 200);
} else if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $request_json = \Lamipay\ApiUtil\getJsonBody(["name"]);
    if ($credential->account->parent == null) {
        if (\Lamipay\Account::getByName($request_json["name"]) != null) {
            \Lamipay\Util\output(array(
                "status" => "CONFLICT"
            ), 409);
        } else {
            if (strlen($request_json["name"]) > 64) {
                \Lamipay\Util\output(array(
                "status" => "TOO_LARGE_VALUE"
            ), 413);
            } else {
                $password = isset($request_json["password"]) ? $request_json["password"] : \Lamipay\Util\nameSafeRandom(10);
                $currency_name = isset($request_json["currency_name"]) ? $request_json["currency_name"] : $request_json["name"] . "ポイント";
                $currency_unit = isset($request_json["currency_unit"]) ? $request_json["currency_unit"] : "pt";
                $account = \Lamipay\Account::create($request_json["name"], $password, $credential->account->id);
                $account->addCurrency($currency_name, $currency_unit);
                \Lamipay\Util\output(array(
                    "status" => "SUCCESS",
                    "name" => $request_json["name"],
                    "password" => $password
                ), 200);
            }
        }
    } else {
        \Lamipay\Util\output(array(
            "status" => "CHILD_IS_CANNOT_CREATE_CHILD"
        ), 403);
    }
} else {
    \Lamipay\Util\output(array(
        "status" => "METHOD_NOT_ALLOWED"
    ), 405);
}

\Lamipay\AccessHistory::add($credential);

?>
