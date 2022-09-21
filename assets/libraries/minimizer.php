<?php
function start_html_minimizer() {
    function sanitize_output($buffer) {
      $search = array(
        '/\>[\s ]+/s',
        '/[\s ]+\</s',
        '/(\s\t)+/s',
        '/<!--[\s\S]*?-->/s'
      );
      $replace = array(
          '>',
          '<',
          '\\1',
          ''
      );
      $buffer = preg_replace($search, $replace, $buffer);
      return $buffer;
    }
    ob_start("sanitize_output");
}
function get_minimized_css($styles) {
    require_once "less.php-3.1.0/lib/Less/Autoloader.php";
    require_once "../api/v1/structure.php";
    Less_Autoloader::register();
    $parser = new Less_Parser(["compress" => true]);

    session_start();
    $credential = \Lamipay\Credential::get($_SESSION["credential"]);
    $parser->ModifyVars(["user-color" => "#" . $credential->account->color]);

    foreach ($styles as $style) {
        if (file_exists(dirname(__DIR__) . "/sources/styles/" . $style . ".less")) {
            $parser->parseFile(dirname(__DIR__) . "/sources/styles/" . $style . ".less", (empty($_SERVER['HTTPS']) ? "http://" : "https://") . str_replace($_SERVER["DOCUMENT_ROOT"], $_SERVER['SERVER_NAME'], dirname(__DIR__)));
        }
    }
    return $parser->getCss();
}
function get_minimized_js($scripts) {
    function minify_js($input) {
        if (trim($input) === "") return $input;
        return preg_replace(
            array(
                // Remove comment(s)
                '#\s*("(?:[^"\\\]++|\\\.)*+"|\'(?:[^\'\\\\]++|\\\.)*+\')\s*|\s*\/\*(?!\!|@cc_on)(?>[\s\S]*?\*\/)\s*|\s*(?<![\:\=])\/\/.*(?=[\n\r]|$)|^\s*|\s*$#',
                // Remove white-space(s) outside the string and regex
                '#("(?:[^"\\\]++|\\\.)*+"|\'(?:[^\'\\\\]++|\\\.)*+\'|\/\*(?>.*?\*\/)|\/(?!\/)[^\n\r]*?\/(?=[\s.,;]|[gimuy]|$))|\s*([!%&*\(\)\-=+\[\]\{\}|;:,.<>?\/])\s*#s',
                // Remove the last semicolon
                '#;+\}#',
                // Minify object attribute(s) except JSON attribute(s). From `{'foo':'bar'}` to `{foo:'bar'}`
                '#([\{,])([\'])(\d+|[a-z_][a-z0-9_]*)\2(?=\:)#i',
                // --ibid. From `foo['bar']` to `foo.bar`
                '#([a-z0-9_\)\]])\[([\'"])([a-z_][a-z0-9_]*)\2\]#i'
            ),
            array(
                '$1',
                '$1$2',
                '}',
                '$1$3',
                '$1.$3'
            ),
        $input);
    }

    $result = [];
    foreach ($scripts as $script) {
        if (file_exists(dirname(__DIR__) . "/sources/scripts/" . $script . ".js")) {
            array_push($result, minify_js(file_get_contents(dirname(__DIR__) . "/sources/scripts/" . $script . ".js")));
        } else {
            array_push($result, 'console.warn("' . $script . ' は見つかりませんでした。");');
        }
    }
    print(implode(PHP_EOL, $result));
}
?>
