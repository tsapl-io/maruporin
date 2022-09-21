<?php
require_once "db.php";
require_once "structure.php";
require_once "util.php";

$credential = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $request_json = \Lamipay\ApiUtil\getJsonBody(["parent_name", "parent_password", "parent_prefecture", "child_name", "child_password", "currency_name", "currency_unit", "supports", "rewards"]);
    if (\Lamipay\Account::getByName($request_json["parent_name"]) != null && \Lamipay\Account::getByName($request_json["child_name"]) != null) {
        \Lamipay\Util\output(array(
            "status" => "CONFLICT"
        ), 409);
    } else {
        if (strlen($request_json["parent_name"]) > 256 || strlen($request_json["child_name"]) > 256) {
            \Lamipay\Util\output(array(
                "status" => "TOO_LARGE_VALUE"
            ), 413);
        } else {
            $parent = \Lamipay\Account::create($request_json["parent_name"], $request_json["parent_password"], null);
            $child = \Lamipay\Account::create($request_json["child_name"], $request_json["child_password"], $parent->id);
            if ($request_json["parent_prefecture"] !== "") $parent->change_prefecture($request_json["parent_prefecture"]);
            $currency_id = $child->addCurrency($request_json["currency_name"], $request_json["currency_unit"]);
            foreach ($request_json["supports"] as $key => $value) $child->addProduct($currency_id, $key, -$value);
            foreach ($request_json["rewards"] as $key => $value) $child->addProduct($currency_id, $key, $value);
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
