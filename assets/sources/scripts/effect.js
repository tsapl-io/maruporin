var initEffect = (function(canvases) {
    var unit = 100,
    canvasList, // キャンバスの配列
    info = {}, // 全キャンバス共通の描画情報
    colorList,  // 各キャンバスの色情報
    updateTimeout; // レンダリングタイムアウト

    /**
    * Init function.
    *
    * Initialize variables and begin the animation.
    */
    function init() {
        info.seconds = 0;
        info.t = 0;
        canvasList = [];
        colorList = [];

        canvases.forEach(canvas => {
            canvasList.push(canvas.element);
            colorList.push(canvas.colors);
        });

        for (var canvasIndex in canvasList) {
            var canvas = canvasList[canvasIndex];
            canvas.width = canvas.getBoundingClientRect().width;
            canvas.height = canvas.getBoundingClientRect().height;
            canvas.contextCache = canvas.getContext("2d");
        }
        update();
    }

    function update() {
        for (var canvasIndex in canvasList) {
            var canvas = canvasList[canvasIndex];
            draw(canvas, colorList[canvasIndex]);
        }
        info.seconds = info.seconds + 0.014;
        info.t = info.seconds * Math.PI;
        updateTimeout = setTimeout(update, 35);
    }

    /**
    * Draw animation function.
    *
    * This function draws one frame of the animation, waits 20ms, and then calls
    * itself again.
    */
    function draw(canvas, color) {
        // 対象のcanvasのコンテキストを取得
        var context = canvas.contextCache;
        // キャンバスの描画をクリア
        context.clearRect(0, 0, canvas.width, canvas.height);

        //波の重なりを描画 drawWave(canvas, color[数字（波の数を0から数えて指定）], 透過, 波の幅のzoom,波の開始位置の遅れ )
        drawWave(canvas, color[0], 0.5, 3, 0);
        drawWave(canvas, color[1], 0.4, 2, 250);
        drawWave(canvas, color[2], 0.2, 1.6, 100);
    }

    /**
    * 波を描画
    * drawWave(色, 不透明度, 波の幅のzoom, 波の開始位置の遅れ)
    */
    function drawWave(canvas, color, alpha, zoom, delay) {
        var context = canvas.contextCache;
        context.fillStyle = color;
        context.globalAlpha = alpha;
        context.beginPath();
        drawSine(canvas, info.t / 0.5, zoom, delay);
        context.lineTo(canvas.width + 10, canvas.height);
        context.lineTo(0, canvas.height);
        context.closePath();
        context.fill();
    }

    /**
    * Function to draw sine
    *
    * The sine curve is drawn in 10px segments starting at the origin.
    * drawSine(時間, 波の幅のzoom, 波の開始位置の遅れ)
    */
    function drawSine(canvas, t, zoom, delay) {
        var xAxis = Math.floor(canvas.height / 2);
        var yAxis = 0;
        var context = canvas.contextCache;
        var x = t;
        var y = Math.sin(x) / zoom;
        context.moveTo(yAxis, unit * y + xAxis);

        for (i = yAxis; i <= canvas.width + 10; i += 10) {
            x = t + (-yAxis + i) / unit / zoom;
            y = Math.sin(x - delay)/3;
            context.lineTo(i, unit * y + xAxis);
        }
    }

    init();
    return {
      stop: () => {
        clearTimeout(updateTimeout);
      },
      start: () => {
        setTimeout(update, 35);
      }
    };
});

initEffect([{
    element: document.getElementById("canvas"),
    colors: [getComputedStyle(document.documentElement).getPropertyValue("--flow-color")]
}]);