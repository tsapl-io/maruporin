<?php
require_once "db.php";
require_once "structure.php";
require_once "util.php";

$credential = null;

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $account = \Lamipay\Account::getById($_GET["accountId"]);

    $ranking = [];
    foreach (\Lamipay\DB\getConnection()->query("SELECT requests.account_id, COUNT(requests.account_id) AS fulfilled_count FROM requests INNER JOIN products ON requests.product_id = products.product_id WHERE products.cost < 0 AND requests.status = \"ACCEPTED\" AND WEEK(NOW()) = WEEK(requests.fulfilled_at) GROUP BY requests.account_id ORDER BY fulfilled_count DESC;") as $row) {
        if ($account = \Lamipay\Account::getById($row["account_id"])) {
            $ranking[] = array(
                "account" => $account->serialize(),
                "count" => (int)$row["fulfilled_count"]
            );
        }
    }

    $me_count = null;
    $query = \Lamipay\DB\getConnection()->prepare("SELECT COUNT(account_id) FROM requests WHERE status = \"ACCEPTED\" AND WEEK(NOW()) = WEEK(fulfilled_at) AND account_id = :account_id;");
    $query->bindValue(":account_id", $credential->account->id, \PDO::PARAM_INT);
    $query->execute();
    if ($row = $query->fetch()) {
        $me_count = (int)$row[0];
    }

    \Lamipay\Util\output(array(
        "status" => "SUCCESS",
        "ranking" => $ranking,
        "me" => $me_count
    ), 200);
} else {
    \Lamipay\Util\output(array(
        "status" => "METHOD_NOT_ALLOWED"
    ), 405);
}

\Lamipay\AccessHistory::add($credential);

?>
