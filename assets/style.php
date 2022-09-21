<?php
require "libraries/polyfill.php";
require "libraries/share-contents.php";

if (str_ends_with($_SERVER["REQUEST_URI"], ".php")) {
    header("Location: style.css");
} else {
    if ($_SERVER["QUERY_STRING"] != "") {
        header("Content-Type: text/css");
        require "libraries/minimizer.php";
        print(get_minimized_css(explode("|", str_replace(".", "/", $_SERVER["QUERY_STRING"]))));
    }
}
?>
