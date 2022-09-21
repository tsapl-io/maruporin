<!DOCTYPE html>
<html>
  <head>
    <meta charset="utf-8">
    <script src="https://code.createjs.com/preloadjs-0.6.2.min.js"></script>
    <script src="https://unpkg.com/three@0.131.3/build/three.min.js"></script>
    <script src="/assets/script.js?app.gacha.OrbitControls|app.gacha.SceneUtils"></script>
    <title></title>
  </head>
  <body style="margin: 0px; overflow: hidden;">
    <canvas id="myCanvas"></canvas>
  </body>
  <script>
    class Particle {
        constructor(texture, geometry, color = 0x4169e1, opacity = 0.7, z = -1, speedRatio = 1) {
            var material = new THREE.MeshBasicMaterial({
                map: texture,
                color: color,
                transparent: true,
                opacity: opacity,
                blending: THREE.AdditiveBlending
            });

            this.firstOpacity = opacity;

            this.mesh = new THREE.Mesh(geometry, material);
            this.mesh.position.z = z;

            this.reset();
            let randomSize = Math.random() * 5;
            this.mesh.scale.x = randomSize;
            this.mesh.scale.y = randomSize;
            this.xDirection = Math.random() - 0.5;
            this.yDirection = Math.random() - 0.5;
            this.xMoveSpeed = 0.5 * speedRatio * Math.random();
            this.yMoveSpeed = 0.5 * speedRatio * Math.random();
            this.opacityReduceCount = Math.random() * 0.001;

            this.liveCount = 0;
            this.removed = false;
        }

        reset() {
            this.mesh.position.x = (Math.random() - 0.5) * 4.5;
            this.mesh.position.y = (Math.random() - 0.5) * 7.2;
            this.mesh.material.opacity = this.firstOpacity;
        }
    }
    class GachaPerformance {
        constructor(card_ids) {
            this.card_ids = card_ids;
            this.card_id = 0;
            this._particles = [];

            var manifest = [
                {id: "sound-summon-begin", src: "/assets/sounds/summon-begin.mp3"},
                {id: "sound-summon", src: "/assets/sounds/summon.mp3"},
                {id: "card-back", src: "/assets/images/gacha/back.png"},
                {id: "particle", src: "/assets/images/gacha/particle.png"}
            ].concat(card_ids.map((id, i) => {
                return {id: "card-" + i, src: "/assets/images/items/coupons/" + id + "-banner.png"};
            }));

            this.loadQueue = new createjs.LoadQueue();

            this.loadQueue.on("progress", (e) => {
                console.log(e.loaded);
            });
            this.loadQueue.on("complete", () => {
                this._init();
            });
            this.loadQueue.loadManifest(manifest);
        }

        click() {
            if (this._rotatingCard) {
                this._rotationSpeed = 0;
            } else if (this._flashingCard) {
                this._flashingCard = false;
                this._hidingCard = true;
            }
        }

        _init() {
            var width = window.innerWidth;
            var height = window.innerHeight;

            this.renderer = new THREE.WebGLRenderer({
              canvas: document.querySelector('#myCanvas')
            });

            this.scene = new THREE.Scene();

            var cardShow = (card_id) => {
                var texture = new THREE.Texture(this.loadQueue.getResult("card-" + card_id));
                texture.needsUpdate = true;
                var backTexture = new THREE.Texture(this.loadQueue.getResult("card-back"));
                backTexture.needsUpdate = true;
                var cardGeometry = new THREE.PlaneGeometry(9.00, 14.40, 1, 1);
                var frontMaterial = new THREE.MeshPhongMaterial({map: texture, side: THREE.FrontSide});
                var backMaterial = new THREE.MeshPhongMaterial({map: backTexture, side: THREE.BackSide});

                this._cardObject = THREE.SceneUtils.createMultiMaterialObject(cardGeometry, [frontMaterial, backMaterial]);
                this._cardObject.position.set(0, 0, 0);
                this._cardObject.rotation.set(0, Math.PI, 0);
                this.scene.add(this._cardObject);

                this._flashingCardTick = 0;
                this._rotationSpeed = 0.3;
                this._rotatingCard = true;
                this._flashingCard = false;

                var beginSound = this.loadQueue.getResult("sound-summon-begin");
                beginSound.currentTime = 0;
                beginSound.play();
            };
            var tick = () => {
                if (this._rotatingCard) {
                    if (this._rotationSpeed > 0.001) {
                        this._cardObject.rotation.y += this._rotationSpeed;
                        this._rotationSpeed /= 1.032769;
                        this._cardLight.intensity = (100 * this._rotationSpeed) ** 2;
                    } else {
                        this._cardObject.rotation.y = Math.PI * 2;
                        this._rotationSpeed = 0;
                        this._cardLight.intensity = 0;

                        this._rotatingCard = false;
                        this._flashingCard = true;

                        this._startCardBackParticle();
                        this._startCardFrontParticle();

                        var summonSound = this.loadQueue.getResult("sound-summon");
                        summonSound.currentTime = 0;
                        summonSound.play();

                        // var xhr = new XMLHttpRequest();
                        // xhr.open("POST", "/api/{{account.id}}/gacha/", false);
                        // xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                        // xhr.send("account_id={{account.id}}&coupon_id=" + this.card_ids[this.card_id]);

                    }
                } else if (this._flashingCard) {
                    this._flashingCardTick += 1;
                    var intensity = Math.abs(Math.sin(this._flashingCardTick / 50) / 4);
                    this._cardLight.intensity = intensity;
                    var scale = 1 + intensity / 5;
                    this._cardObject.scale.set(scale, scale, scale);
                } else if (this._hidingCard) {
                    this._cardObject.position.y -= 0.01 + Math.abs(this._cardObject.position.y);
                    if (this._cardObject.position.y < -30) {
                        this._hidingCard = false;
                        if (this.card_ids.length - 1 !== this.card_id) {
                            this._cardObject.children.forEach(o => {
                                o.material.dispose();
                                o.geometry.dispose();
                            });
                            this.scene.remove(this._cardObject);
                            this._cardObject = null;
                            this.card_id++;
                            cardShow(this.card_id);

                            for (var particle of this._particles) {
                                particle.mesh.visible = false;
                                this.scene.remove(particle.mesh);
                                particle.removed = true;
                            }
                            this._particles = [];
                        } else {
                            location.href = "/account" + location.pathname + "../";
                        }
                    }
                }

                var removed = false;
                for (var i = 0; i < this._particles.length; i++) {
                    this._particles[i].liveCount++;
                    this._particles[i].mesh.material.opacity -= this._particles[i].opacityReduceCount;

                    if (this._particles[i].liveCount > 1000 || this._particles[i].mesh.material.opacity <= 0) {
                        // this._particles[i].reset();
                        this._particles[i].mesh.visible = false;
                        this.scene.remove(this._particles[i].mesh);
                        this._particles[i].removed = true;
                        removed = true;
                    }

                    this._particles[i].mesh.position.x += this._particles[i].xMoveSpeed * this._particles[i].xDirection;
                    this._particles[i].mesh.position.y += this._particles[i].yMoveSpeed * this._particles[i].yDirection;
                }
                if (removed) this._particles = this._particles.filter(p => !p.removed);

                this.renderer.render(this.scene, camera);
                requestAnimationFrame(tick);
            }

            this.scene.add(new THREE.AmbientLight(0xFFFFFF, 1.0));
            // this.scene.add(new THREE.AxesHelper(10));











            this._cardLight = new THREE.SpotLight(0xFFFFFF, 4, 30, Math.PI / 4, 10, 0.5);
            this._cardLight.position.set(0, 0, 20);
            this._cardLight.rotation.set(0, 0, 0);
            this.scene.add(this._cardLight);

            // const lightHelper = new THREE.SpotLightHelper(this._cardLight);
            // this.scene.add(lightHelper);


            var camera = new THREE.PerspectiveCamera(45, width / height);
            camera.position.set(0, 0, 30);


            var clicked = false;
            window.addEventListener("click", () => {
                if (clicked) return;
                cardShow(0);
                clicked = true;
            });
            window.addEventListener("keydown", e => {
                if (clicked) return;
                if (e.key !== "Enter") return;
                cardShow(0);
                clicked = true;
            });


            // new THREE.OrbitControls(camera, document.body)

            const onResize = () => {
                width = window.innerWidth;
                height = window.innerHeight;
                this.renderer.setPixelRatio(window.devicePixelRatio);
                this.renderer.setSize(width, height);
                camera.aspect = width / height;
                camera.updateProjectionMatrix();
            }
            onResize();
            window.addEventListener('resize', onResize);

            this._initBackgroundParticle();

            tick();
        }

        _initBackgroundParticle() {
            // 形状データを作成
            const SIZE = 3000;
            // 配置する個数
            const LENGTH = 1000;
            // 頂点情報を格納する配列
            const vertices = [];
            for (let i = 0; i < LENGTH; i++) {
              const x = SIZE * (Math.random() - 0.5);
              const y = SIZE * (Math.random() - 0.5);
              const z = SIZE * (Math.random() - 0.5);

              vertices.push(x, y, z);
            }
            const geometry = new THREE.BufferGeometry();
            geometry.setAttribute('position', new THREE.Float32BufferAttribute(vertices, 3));
            const material = new THREE.PointsMaterial({
              // 一つ一つのサイズ
              size: 10,
              // 色
              color: 0xffffff,
            });
            const mesh = new THREE.Points(geometry, material);
            this.scene.add(mesh);
        }

        _startCardBackParticle() {
            if (this._particleTexture === undefined || this._particleGeometry === undefined) {
                this._particleTexture = new THREE.Texture(this.loadQueue.getResult("particle"));
                this._particleTexture.needsUpdate = true;
                this._particleGeometry = new THREE.PlaneGeometry(0.5, 0.5);
            }

            for (var i = 0; i < 500; i++) {
                var particle = new Particle(this._particleTexture, this._particleGeometry);

                this.scene.add(particle.mesh);
                this._particles.push(particle);
            }

            for (var i = 0; i < 500; i++) {
                var particle = new Particle(this._particleTexture, this._particleGeometry, 0xffffff, 0.2);

                this.scene.add(particle.mesh);
                this._particles.push(particle);
            }
        }

        _startCardFrontParticle() {
            if (this._particleTexture === undefined || this._particleGeometry === undefined) {
                this._particleTexture = new THREE.Texture(this.loadQueue.getResult("particle"));
                this._particleTexture.needsUpdate = true;
                this._particleGeometry = new THREE.PlaneGeometry(0.5, 0.5);
            }

            for (var i = 0; i < 500; i++) {
                var particle = new Particle(this._particleTexture, this._particleGeometry, 0xffcc00, 0.3, 1, 3);

                this.scene.add(particle.mesh);
                this._particles.push(particle);
            }
        }
    }

    (async function() {
        var coupons = (await (await fetch("/api/coupons")).json()).coupons.filter(coupon => coupon.id !== -1 && coupon.enable_gacha);
        var randomCouponIds = [];
        for (var coupon of coupons) {
            for (var _ = 0; _ < (6 - coupon.rank) ** 2 * coupon.rank; _++) {
                randomCouponIds.push(coupon.id);
            }
        }
        console.log("table", randomCouponIds);
        var storage = sessionStorage.getItem("gacha");
        var gachaCount = storage !== null ? parseInt(storage) : 1;
        var selectedIds = [];
        for (var _ = 0; _ < gachaCount; _++) {
            selectedIds.push(((array) => array[Math.floor(Math.random() * array.length)])(randomCouponIds));
        }
        console.log("selected", selectedIds);
        var gacha = new GachaPerformance(selectedIds);
        document.getElementById("myCanvas").onpointerup = e => {
            gacha.click();
        }
        window.onkeydown = e => {
            if (e.key === "Enter") gacha.click();
        }
    })();
  </script>
</html>
