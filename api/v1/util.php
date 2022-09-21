<?php
namespace Lamipay\Util {
    class UuidV4Factory {
        const PATTERN = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx';

        /**
         * UUID 生成
         * @return string
         * @throws \Exception
         */
        public static function generate(): string
        {
            $chars = str_split(self::PATTERN);

            foreach ($chars as $i => $char) {
                if ($char === 'x') {
                    $chars[$i] = dechex(random_int(0, 15));
                } elseif ($char === 'y') {
                    $chars[$i] = dechex(random_int(8, 11));
                }
            }

            return implode('', $chars);
        }
    }

    function output($result, $response_code = 200) {
        header("Content-Type: application/json");
        http_response_code($response_code);
        if ($result != null && count($result) > 0) {
            print(json_encode($result, JSON_UNESCAPED_UNICODE));
        }
    }

    function getEmptyNumber($table, $column) {
        $query = \Lamipay\DB\getConnection()->prepare("SELECT $column FROM $table");
        $query->execute();
        if ($rows = $query->fetchAll()) {
            $fomatted_rows = array_map(function($row) {
                return $row[0];
            }, $rows);
            while (true) {
                $new_id = random_int(0, 4294967294);
                if (!in_array($new_id, $fomatted_rows)) {
                    return $new_id;
                } else {
                    continue;
                }
            }
        } else {
            return null;
        }
    }

    function getAuthorizationHeader() {
        $headers = null;
        if (isset($_SERVER['Authorization'])) {
            $headers = trim($_SERVER["Authorization"]);
        } else if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $headers = trim($_SERVER["HTTP_AUTHORIZATION"]);
        } else if (function_exists('apache_request_headers')) {
            $requestHeaders = apache_request_headers();
            $requestHeaders = array_combine(array_map('ucwords', array_keys($requestHeaders)), array_values($requestHeaders));
            if (isset($requestHeaders['Authorization'])) {
                $headers = trim($requestHeaders['Authorization']);
            }
        }
        return $headers;
    }
    function getBearerToken() {
        $headers = getAuthorizationHeader();
        if (!empty($headers)) {
            if (preg_match('/Bearer\s(\S+)/', $headers, $matches)) {
                return $matches[1];
            }
        }
        return null;
    }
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

    function nameSafeRandom($length) {
        $str = "";
        $characters = array_merge(range('A','Z'), range('a','z'), range('0','9'));
        $max = count($characters) - 1;
        for ($i = 0; $i < $length; $i++) {
            $rand = mt_rand(0, $max);
            $str .= $characters[$rand];
        }
        return $str;
    }
}
namespace Lamipay\ApiUtil {
    function getJsonBody($needs_property) {
        $rawBody = file_get_contents("php://input");
        $body = json_decode($rawBody, true);
        foreach ($needs_property as $property) {
            if (!isset($body[$property])) {
                \Lamipay\Util\output(array(
                    "status" => "BAD_REQUEST"
                ), 400);
                die;
            }
        }
        return $body;
    }
    function getCredential() {
        $token = \Lamipay\Util\getBearerToken();
        if ($token == null) {
            \Lamipay\Util\output(array(
                "status" => "BAD_REQUEST"
            ), 400);
            die;
        }

        $credential = \Lamipay\Credential::get($token);
        if ($credential == null) {
            \Lamipay\Util\output(array(
                "status" => "INVALID_CREDENTIAL"
            ), 401);
            die;
        }

        return $credential;
    }
}
?>
