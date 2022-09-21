<?php

session_start();

require_once "../assets/libraries/polyfill.php";
require_once "v1/structure.php";


function getClientIpAddress() {
    if (array_key_exists("HTTP_X_FORWARDED_FOR", $_SERVER)) {
        $xForwardedFor = explode(",", $_SERVER["HTTP_X_FORWARDED_FOR"]);
        if (!empty($xForwardedFor)) {
            return trim($xForwardedFor[0]);
        }
    }
    if (isset($_SERVER["REMOTE_ADDR"])) {
        return (string)$_SERVER["REMOTE_ADDR"];
    }
    return "";
}
function getReferer() {
    $headers = getallheaders();
    if ($headers["Referer"] != null) {
        return $headers["Referer"];
    } else if ($headers["referer"] != null) {
        return $headers["referer"];
    } else {
        return "";
    }
}

if (isset($_GET["path"])) {
    if (!str_starts_with(getReferer(), (empty($_SERVER['HTTPS']) ? "http://" : "https://") . str_replace($_SERVER["DOCUMENT_ROOT"], $_SERVER["SERVER_NAME"])) && preg_match("/^asciiart\/[a-zA-Z0-9\-]+$/", $_GET["path"]) == 0) {
        http_response_code(404);
        exit;
    }
    if ($_GET["path"] == "_/credential") {
        $cr = file_get_contents("php://input");
        $_SESSION["credential"] = $cr;
        var_dump($cr);
        http_response_code(200);
        exit;
    }

    header("Content-Type: application/json");

    $headers = array(
        "HTTP/1.1",
        "X-Lamipay-Client: Session-Proxy",
        "X-Forwarded-For: " . getClientIpAddress() . ", localhost"
    );
    if (isset($_SESSION["credential"])) {
        array_push($headers, "Authorization: Bearer " . $_SESSION["credential"]);
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://" . $_SERVER["SERVER_NAME"] . "/api/v1/" . $_GET["path"]);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $_SERVER["REQUEST_METHOD"]);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    if ($_SERVER["REQUEST_METHOD"] != "GET") {
        curl_setopt($ch, CURLOPT_POSTFIELDS, file_get_contents("php://input"));
    }
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $result = curl_exec($ch);
    curl_close($ch);

    $body_raw = explode("\n\n", str_replace(array("\r\n", "\r", "\n"), "\n", $result));
    $header = explode("\n", str_replace(array("\r\n", "\r", "\n"), "\n", $body_raw[0]));
    $body = $body_raw[1];

    preg_match("/HTTP\/[0-9\.]* ([0-9]{3}) [A-Za-z ]*/", $header[0], $matches_rc);
    preg_match("/Content-Type: ([a-zA-Z0-9\/\._\-]+)/", $body_raw[0], $matches_ct);

    $response_code = intval($matches_rc[1]);

    http_response_code($response_code);
    header("Content-Type: $matches_ct[1]");

    echo $body;

    if ($_GET["path"] == "credential" && $response_code === 200) {
        $_SESSION["credential"] = json_decode($body, true)["credential"]["token"];
    }
} else {
    function is_require_login() {
        if (str_ends_with($_SERVER["PHP_SELF"], "login.php")) return false;
        if (str_ends_with($_SERVER["PHP_SELF"], "console/index.php")) return false;
        if (!isset($_SESSION["credential"])) return true;
        if (\Lamipay\Credential::get($_SESSION["credential"]) == null) return true;
        return false;
    }

    if (is_require_login()) {
        header("Location: /login");
    }
}

?>
