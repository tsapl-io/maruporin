<?php
require_once "assets/libraries/minimizer.php";
require_once "assets/libraries/share-contents.php";
start_html_minimizer();

session_start();

require_once "api/v1/structure.php";

if (\Lamipay\Credential::get($_SESSION["credential"]) != null) header("Location: /app/");
?>
<!DOCTYPE html>
<html lang="ja">
	<head>
		<meta charset="utf-8">
		<?php print_header(); ?>
		<link rel="stylesheet" href="/assets/style.css?core|effect|login">
		<script src="/assets/script.js?core|effect|login" defer></script>
		<script>const accountId="";</script>
		<title>まるぽりん - ログイン</title>
	</head>
	<body class="centering">
		<canvas id="canvas"></canvas>
		<img src="/assets/images/logo-small.png" class="logo">
		<form action="#" name="easyLogin" method="post">
			<div id="el-accounts">
			</div>
			<div class="input-flex">
				<button type="submit" name="submit" id="input-easylogin-submit">かんたんログイン</button>
			</div>
		</form>
		<hr>
		<form action="#" name="login" method="post">
			<div class="input-flex">
				<label for="input-name">名前</label>
				<input type="text" name="name" id="input-name" autocomplete="username">
			</div>
			<div class="input-flex">
				<label for="input-password">パスワード</label>
				<input type="password" name="password" id="input-password" autocomplete="current-password">
			</div>
			<p id="input-failed_login">ログインに失敗しました。</p>
			<div class="input-flex">
				<button type="submit" name="submit" id="input-submit">ログイン</button>
			</div>
			<div class="input-flex link">
				<a href="console/">新規登録</a>
				<a href="./">トップに戻る</a>
			</div>
		</form>
		<script>
		window.addEventListener("load", function() {
			document.forms.login.onsubmit = async (event) => {
				event.preventDefault();
				const name = document.forms.login.elements.name.value;
				const password = document.forms.login.elements.password.value;

				document.forms.login.elements.name.disabled = true;
				document.forms.login.elements.password.disabled = true;
				document.forms.login.elements.submit.disabled = true;

				const result = await (await fetch("/api/web/credential", {method: "POST", headers: {"Accept": "application/json", "Content-Type": "application/json"}, body: JSON.stringify({name, password})})).json();

				if (result.status === "SUCCESS") {
					if ("parent" in result.credential.account && result.credential.account.parent !== null) {
						location.href = "app/";
					} else {
						location.href = "console/";
					}
				} else {
					document.querySelector("#input-failed_login").style.display = "block";

					document.forms.login.elements.name.disabled = false;
					document.forms.login.elements.password.disabled = false;
					document.forms.login.elements.submit.disabled = false;
				}
			};
		});
		</script>
	</body>
</html>
