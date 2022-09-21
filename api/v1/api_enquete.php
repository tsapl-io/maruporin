<?php
require_once "db.php";
require_once "structure.php";
require_once "util.php";

$credential = null;

const NH_KEY = "NOTIFY_HUB_KEY";
const NH_SECRET = "NOTIFY_HUB_SECRET";
const NH_TO = "NOTIFY_HUB_TO";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $credential = \Lamipay\ApiUtil\getCredential();
    $request_json = \Lamipay\ApiUtil\getJsonBody(["content"]);

    function read_socket($sock) {
        $contents = '';
        while (true) {
            $content = fread($sock, 8192);
            if (strlen($content) !== 8192) {
                $contents .= $content;
                break;
            } else {
                $contents .= $content;
            }
        }
        return $contents;
    }

    $fp = fsockopen("unix:///run/notify_hub.sock");
    if (!$fp) {
        http_response_code(500);
        die;
    } else {
        fwrite($fp, json_encode(array("request" => "SET_DOMAIN", "domain" => "maruporin"), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        fread($fp, 1024);
        fwrite($fp, json_encode(array("request" => "AUTHENTICATE", "key" => NH_KEY, "secret" => NH_SECRET), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        fread($fp, 1024);
        fwrite($fp, json_encode(array("request" => "SEND_MESSAGE", "to" => NH_TO, "body" => json_encode(array(
            "body" => $request_json["content"],
            "ip" => \Lamipay\Util\getClientIpAddress()
        ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        fread($fp, 1024);
        fclose($fp);
    }
} else {
    \Lamipay\Util\output(array(
        "status" => "METHOD_NOT_ALLOWED"
    ), 405);
}

\Lamipay\AccessHistory::add($credential);

?>
