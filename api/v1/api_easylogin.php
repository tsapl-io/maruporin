<?php
require_once "db.php";
require_once "structure.php";
require_once "util.php";

$credential = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $credential = \Lamipay\ApiUtil\getCredential();
    \Lamipay\Util\output(array(
        "status" => "SUCCESS",
        "accounts" => array_map(function($c) {
            return array(
                "id" => $c->id,
                "name" => $c->name,
                "token" => $c->addCredential(true)->token
            );
        }, $credential->account->getChildren())
    ), 200);
} else if ($_SERVER["REQUEST_METHOD"] == "DELETE") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $request_json = \Lamipay\ApiUtil\getJsonBody(["tokens"]);
    foreach ($request_json["tokens"] as $token) {
        $child_credential = \Lamipay\Credential::get($token);
        if ($child_credential != null && ($child_credential->account->id == $credential->account->id || $child_credential->account->parent->id == $credential->account->id)) {
            $child_credential->delete();
        }
    }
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
