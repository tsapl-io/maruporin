<?php
require_once "db.php";
require_once "structure.php";
require_once "util.php";

$credential = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $request_json = \Lamipay\ApiUtil\getJsonBody(["name", "password"]);
    if (\Lamipay\Account::getByName($request_json["name"]) != null) {
        \Lamipay\Util\output(array(
            "status" => "CONFLICT"
        ), 409);
    } else {
        if (strlen($request_json["name"]) > 256) {
            \Lamipay\Util\output(array(
                "status" => "TOO_LARGE_VALUE"
            ), 413);
        } else {
            \Lamipay\Account::create($request_json["name"], $request_json["password"], null);
            \Lamipay\Util\output(array(
                "status" => "SUCCESS"
            ), 201);
        }
    }
} else {
    \Lamipay\Util\output(array(
        "status" => "METHOD_NOT_ALLOWED"
    ), 405);
}

\Lamipay\AccessHistory::add($credential);

?>
