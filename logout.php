<?php

require_once "api/v1/structure.php";

session_start();

if (isset($_SESSION["credential"])) {
    $credential = \Lamipay\Credential::get($_SESSION["credential"]);
    if (!$credential->is_permanent) {
        $credential->delete();
    }
}

// Cookie 削除
setcookie("PHPSESSID", "", 1);
setcookie("PHPSESSID", false);
unset($_COOKIE["PHPSESSID"]);

// セッション ID リセット
session_regenerate_id(true);

// セッション削除
$_SESSION = array();
session_destroy();

header("Location: login");

?>
