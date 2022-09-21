<?php
require_once "db.php";
require_once "structure.php";
require_once "util.php";

$credential = null;

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    $credential = \Lamipay\ApiUtil\getCredential();
    \Lamipay\Util\output(array(
        "status" => "SUCCESS",
        "credential" => $credential->serialize()
    ), 200);
} else if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $request_json = \Lamipay\ApiUtil\getJsonBody(["name", "password"]);
    $account = \Lamipay\Account::getByName($request_json["name"]);
    if ($account != null && $account->verify_password($request_json["password"])) {
        \Lamipay\Util\output(array(
            "status" => "SUCCESS",
            "credential" => $account->addCredential()->serialize(),
        ), 200);
    } else {
        \Lamipay\Util\output(array(
            "status" => "UNAUTHORIZED"
        ), 401);
    }
} else if ($_SERVER["REQUEST_METHOD"] == "DELETE") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $credential->delete();
    \Lamipay\Util\output(array(
        "status" => "SUCCESS"
    ), 200);
} else {
    \Lamipay\Util\output(array(
        "status" => "METHOD_NOT_ALLOWED"
    ), 405);
}

\Lamipay\AccessHistory::add($credential);

?>
