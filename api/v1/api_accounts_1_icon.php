<?php
require_once "db.php";
require_once "structure.php";
require_once "util.php";

$credential = null;

if ($_SERVER["REQUEST_METHOD"] == "PATCH") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $request_json = \Lamipay\ApiUtil\getJsonBody(["url"]);
    $account = \Lamipay\Account::getById($_GET["accountId"]);
    if ($account != null) {
        $account->change_icon($request_json["url"]);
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
