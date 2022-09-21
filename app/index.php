<?php
require_once "../api/web.php";
require_once "../assets/libraries/minimizer.php";
require_once "../assets/libraries/share-contents.php";
start_html_minimizer();

require_once "../api/v1/structure.php";

$credential = \Lamipay\Credential::get($_SESSION["credential"]);
if ($credential->account->parent == null) {
	header("Location: /console/");
}
?>
<!DOCTYPE html>
<html lang="ja">
	<head>
		<meta charset="utf-8">
		<?php print_header(); ?>
		<link href="https://fonts.googleapis.com/css2?family=Yusei+Magic&display=swap" rel="stylesheet">
		<link rel="stylesheet" href="/assets/style.css?core|app.main">
		<script src="/assets/script.js?core|app.main" defer></script>
		<title>まるぽりん</title>
	</head>
	<body>
		<popup></popup>
		<header>
			<nav>
				<div class="left">
					<p class="title"><?php echo $credential->account->name; ?> さん、ようこそ！</p>
				</div>
				<div class="right">
					<p><a href="/logout">ログアウト</a></p>
				</div>
			</nav>
		</header>
		<main>
			<section>
				<div class="gachaAvailable">
					<div class="container">
						<p>ガチャを回す！</p>
						<p class="remaining"></p>
						<?php echo file_get_contents("../assets/images/svg/gacha.svg"); ?>
					</div>
				</div>
				<div class="currencies">
					<div class="container"></div>
				</div>
				<div class="goods"></div>
				<div class="helps"></div>
				<div class="ranking"></div>
				<div class="color"></div>
			</section>
			<section>
				<div class="inventory">

				</div>
			</section>
		</main>
		<div class="dialog buyDialog">
			<div class="container">
				<div class="container">
					<section>
						<h3>購入内容</h3>
						<div class="products">

						</div>
					</section>
					<section>
						<h3>クーポンの使用</h3>
						<div class="coupons">

						</div>
					</section>
					<section>
						<h3>消費ポイント</h3>
						<div class="costs">

						</div>
					</section>
					<section>
						<button class="buyBtn">購入を申請する</button>
						<button class="cancelBtn">キャンセル</button>
					</section>
				</div>
			</div>
		</div>
		<div class="dialog helpDialog">
			<div class="container">
				<div class="container">
					<section>
						<h3>お手伝い内容</h3>
						<div class="products">

						</div>
					</section>
					<section>
						<h3>報酬ポイント</h3>
						<div class="costs">

						</div>
					</section>
					<section>
						<button class="helpBtn">お手伝いを申請する</button>
						<button class="cancelBtn">キャンセル</button>
					</section>
				</div>
			</div>
		</div>
		<div class="dialog gachaDialog">
			<div class="container">
				<video src="/assets/files/gacha.mp4"></video>
				<div class="prizes">

				</div>
			</div>
		</div>
		<div class="confetti">
			<span></span><span></span><span></span><span></span><span></span>
			<span></span><span></span><span></span><span></span><span></span>
			<span></span><span></span><span></span><span></span><span></span>
			<span></span><span></span><span></span><span></span><span></span>
			<span></span><span></span><span></span><span></span><span></span>
			<span></span><span></span><span></span><span></span><span></span>
			<span></span><span></span><span></span><span></span><span></span>
			<span></span><span></span><span></span><span></span><span></span>
			<span></span><span></span><span></span><span></span><span></span>
			<span></span><span></span><span></span><span></span><span></span>
		</div>
		<script>
		const accountId = "<?php echo $credential->account->id; ?>";
		</script>
	</body>
</html>
