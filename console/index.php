<?php
require_once "../api/web.php";
require_once "../assets/libraries/minimizer.php";
require_once "../assets/libraries/share-contents.php";
start_html_minimizer();

require_once "../api/v1/structure.php";

$credential = \Lamipay\Credential::get($_SESSION["credential"]);
if ($credential->account->parent != null) {
	header("Location: /app/");
}
?>
<!DOCTYPE html>
<html lang="ja">
	<head>
		<meta charset="utf-8">
		<?php print_header(); ?>
		<script>
		const accountId = "<?php echo $credential->account->id; ?>";
		</script>
		<link rel="stylesheet" href="/assets/style.css?core|checkbox|console.main">
		<script src="/assets/script.js?core|console.main" defer></script>
		<style>
		div.loader {
			position: fixed;
			top: 0px;
			left: 0px;
			right: 0px;
			bottom: 0px;

			background-color: #ffffff;

			z-index: 10000;

			transition: opacity 0.25s;
		}
		body.loaded div.loader {
			opacity: 0;
			pointer-events: none;
		}
		div.loader .container {
			width: 4em;
			height: 4em;

			position: absolute;
			top: 50%;
			left: 50%;
			transform: translateY(-50%) translateX(-50%);
		}
		div.loader .loader {
			width: 4em;
			height: 4em;
			border: 5px solid #ffb1c8;
			border-bottom-color: transparent;
			border-radius: 50%;
			box-sizing: border-box;
			animation: rotation 1s linear infinite;
			background: fade(#000000, 1%);
		}
		@keyframes rotation {
			0% {
				transform: rotate(0deg);
			}

			100% {
				transform: rotate(360deg);
			}
		}
		</style>
		<title>まるぽりん</title>
	</head>
	<body>
		<popup></popup>
		<div class="enquete">
			<a href="/enquete" target="_blank">ご意見ご感想などありましたら、ぜひアンケートにご回答ください。</a>
		</div>
		<div class="loader">
			<div class="container">
				<div class="loader"></div>
			</div>
		</div>
		<div class="dialog deleteDialog">
			<div class="container">
				<span></span>
				<div class="buttons">
					<button class="cancel">キャンセル</button>
					<button class="deleteConfirm">削除</button>
				</div>
			</div>
		</div>
		<div class="dialog changePointDialog"></div>
		<div class="dialog changeIconDialog">
			<div class="container">
				<h3>アイコンを変更する</h3>
				<div class="file">
					<input type="file" accept="image/*">
					<p>アップロードされたアイコンは縦横比が1:1にリサイズされます。</p>
				</div>
				<div class="preset"></div>
				<div class="buttons">
					<button class="cancel">キャンセル</button>
					<button class="changeConfirm">変更</button>
				</div>
			</div>
		</div>
	</body>
</html>
