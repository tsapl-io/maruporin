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
		<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css" integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
		<link rel="stylesheet" href="/assets/style.css?core|effect|top">
		<script src="/assets/script.js?core|effect" defer></script>
		<title>まるぽりん</title>
	</head>
	<body>
		<div class="pattern-cross-dots-md"></div>
		<canvas id="canvas"></canvas>
		<div class="page">
			<img src="/assets/images/logo-small.png" class="logo">
			<div class="container" data-screen="/assets/images/top/background-parent-ui.png">
				<p>まるぽりん は、親子のごほうび・お手伝いのコミュニケーションを"ポイント"を通じて円滑にするアプリです。</p>
				<br>
				<p>親と子どもで約束したお手伝いをすると子どもにポイントが振り込まれます。そのポイントを使用して、ごほうびに設定されたものがもらえます。</p>
				<br>
				<p>お手伝いとごほうび、ポイントのアイコンや単位に至るまで、すべて親が自由に設定できます。</p>
				<br>
				<p>どうしてもお手伝いをしない子どもに困っていらっしゃる方、一度使ってみませんか？</p>
			</div>
			<?php if (!isset($_SESSION["credential"])): ?>
			<button type="button" onclick="location.href='console/';">新規登録</button>
			<?php endif; ?>
			<button type="button" onclick="location.href='login';">ログイン</button>
			<div class="container" data-screen="/assets/images/top/background-child-ui.png">
				<i class="fa-solid fa-window-restore"></i>
				<h3>親しみやすい画面</h3>
				<p>子どもにもわかりやすく、親しみやすいUIになるよう、背景やボタンの色は好きな色に変更可能。</p>
				<p>かんたんログインを有効にすると、有効にした端末でのみ、子どもは名前とパスワードなしでログインできます。</p>
			</div>
			<div class="container" data-screen="/assets/images/top/background-gacha.png">
				<i class="fa-solid fa-circle-half-stroke gacha-rotate"></i>
				<h3>子どもが喜ぶガチャ機能</h3>
				<p>子どもが大好きな"ガチャ"。</p>
				<p>まるぽりんでは、そんなガチャに好きな景品を入れて、子どもがガチャを回すことができます。</p>
				<p>1日に回す回数を制限することもできます。</p>
			</div>
			<div class="container" data-screen="/assets/images/top/background-products.png">
				<i class="fa-solid fa-pen-to-square"></i>
				<h3>ごほうび・お手伝いのカスタマイズ</h3>
				<p>子どもに対してそれぞれにお手伝いしてほしいこと、ポイントが溜まったらもらえるごほうびを設定できます。</p>
				<p>また、ポイント通貨を複数作ることができます。各通貨に対してアイコンを設定し、子どもがすぐにアプリを使用しやすいようになっています。</p>
				<p>もちろん、名前や単位も変更することができます。</p>
			</div>
			<div class="container" data-screen="/assets/images/top/background-register.png">
				<i class="fa-solid fa-rectangle-ad"></i>
				<h3>完全無料・広告なし・メールアドレス不要</h3>
				<p>まるぽりん は完全無料です。また、広告も一切ありません。</p>
				<p>登録時の名前もニックネームでOK！</p>
				<p>メールアドレスも不要で、名前とパスワードを入力し、子どもの情報を入力すれば、すぐ始められます。</p>
			</div>
			<div class="buttons">
				<?php if (!isset($_SESSION["credential"])): ?>
				<button type="button" onclick="location.href='console/';">新規登録</button>
				<?php endif; ?>
				<button type="button" onclick="location.href='login';">ログイン</button>
			</div>
		</div>
		<p class="copyright">© 2022 Moltas</p>
		<img src="/assets/images/top/background-parent-ui.png" class="screen">
		<script>
		window.onscroll = () => {
			const container = Array.from(document.querySelectorAll("[data-screen]")).filter(e => window.pageYOffset >= e.offsetTop - 150).at(-1);
			if (container) {
				if (container.dataset.screen !== "") {
					document.querySelector(".screen").classList.remove("hide");
					document.querySelector(".screen").src = container.dataset.screen;
				} else {
					document.querySelector(".screen").classList.add("hide");
				}
			}
        };
		</script>
	</body>
</html>
