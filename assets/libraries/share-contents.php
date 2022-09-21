<?php

header( 'Expires: Thu, 01 Jan 1970 00:00:00 GMT' );
header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s' ) . ' GMT' );
header( 'Cache-Control: no-store, no-cache, must-revalidate' );
header( 'Cache-Control: post-check=0, pre-check=0', FALSE );
header( 'Pragma: no-cache' );

function print_header() {
    echo <<<EOH
    <!-- <meta name="viewport" content="width=device-width,initial-scale=1"> -->
    <meta name="viewport" content="width=480">
    <meta name="format-detection" content="email=no,telephone=no,address=no,date=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="title" content="まるぽりん">
    <meta name="description" content="まるぽりんは、親子のごほうび・お手伝いのコミュニケーションをポイントを通じて円滑にするアプリです。PCでもスマホからでも使用できます。">
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://maruporin.com/">
    <meta property="og:title" content="まるぽりん">
    <meta property="og:description" content="まるぽりんは、親子のごほうび・お手伝いのコミュニケーションをポイントを通じて円滑にするアプリです。PCでもスマホからでも使用できます。">
    <meta property="og:image" content="/assets/images/banner.png">
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="https://maruporin.com/">
    <meta property="twitter:title" content="まるぽりん">
    <meta property="twitter:description" content="まるぽりんは、親子のごほうび・お手伝いのコミュニケーションをポイントを通じて円滑にするアプリです。PCでもスマホからでも使用できます。">
    <meta property="twitter:image" content="/assets/images/banner.png">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" sizes="16x16" href="/assets/images/favicon.png" />
    <link rel="apple-touch-icon" href="/assets/images/favicon.png">
    <script src="https://ajax.googleapis.com/ajax/libs/webfont/1.6.26/webfont.js" defer></script>
    <!-- Google tag (gtag.js) -->
    <script src="https://www.googletagmanager.com/gtag/js?id=G-T5ZPY8Y9RJ" defer></script>
    <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());

    gtag('config', 'G-T5ZPY8Y9RJ');
    </script>
    <meta name="theme-color" content="#ffb1c8">
    EOH;
}
?>
