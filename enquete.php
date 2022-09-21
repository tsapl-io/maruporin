<?php
require_once "assets/libraries/minimizer.php";
require_once "assets/libraries/share-contents.php";
start_html_minimizer();

session_start();

require_once "api/v1/structure.php";
?>
<!DOCTYPE html>
<html lang="ja">
	<head>
		<meta charset="utf-8">
		<?php print_header(); ?>
		<link rel="stylesheet" href="/assets/style.css?core|effect|enquete">
		<script src="/assets/script.js?core|effect|enquete" defer></script>
		<title>まるぽりん</title>
	</head>
	<body>
		<div class="pattern-cross-dots-md"></div>
		<canvas id="canvas"></canvas>
		<div class="banner" id="bannerSuccess">
			送信しました！
		</div>
		<div class="page">
            <img src="/assets/images/logo-small.png" class="logo">
			<p>「まるぽりん」をご利用いただきありがとうございます。</p>
            <p>今後も「まるぽりん」をより良いサービスにしていくため、ぜひご意見ご感想等をお聞かせください。</p>
			<form>
				<textarea name="content" rows="20">
				</textarea>
				<button type="submit">送信</button>
			</form>
		</div>
		<p class="copyright">© 2022 Moltas</p>
	</body>
</html>
