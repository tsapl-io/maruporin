var accountData = null;
var imageCache = {};

function getDate(datetimeString) {
    if (datetimeString === null) return new Date("2000-01-01 00:00:00");
    return new Date(/(\d+\-\d+\-\d+)/g.exec(datetimeString)[1] + " 00:00:00");
}

async function refreshGachaAvailable() {
    const gachaAvailable = document.querySelector(".gachaAvailable");
    const gachaRemaining = gachaAvailable.querySelector(".remaining");
    const gachaAvailableData = (await customFetch("/api/web/accounts/" + accountId + "/gacha")).body;
    gachaAvailable.style.display = gachaAvailableData.can_play_gacha ? "block" : "none";
    gachaRemaining.style.display = accountData.gacha_limit_per_day === 0 ? "none" : "";
    gachaAvailable.onclick = openGachaDialog;
    gachaAvailable.querySelector(".remaining").textContent = `今日はあと ${accountData.gacha_limit_per_day - gachaAvailableData.today_count} 回`;
}
async function openGachaDialog() {
    function closeDialog() {
        document.querySelector(".dialog.gachaDialog").classList.remove("open");
        Array.from(document.querySelectorAll("main > section > div button")).map(e => e.disabled = false);
        document.querySelector(".confetti").style.display = "none";
    }
    // document.querySelector(".dialog.gachaDialog .cancelBtn").onclick = closeDialog;

    document.querySelector(".dialog.gachaDialog").classList.add("open");

    document.querySelector(".dialog.gachaDialog video").style.display = "block";
    document.querySelector(".confetti").style.display = "none";
    document.querySelector(".dialog.gachaDialog .prizes").style.display = "none";
    await new Promise((resolve, reject) => {
        setTimeout(() => {
            var playing = true;
            document.querySelector(".dialog.gachaDialog video").oncontextmenu = () => false;
            document.querySelector(".dialog.gachaDialog video").onclick = () => {
                if (playing) {
                    playing = false;
                    document.querySelector(".dialog.gachaDialog video").pause();
                    document.querySelector(".dialog.gachaDialog video").style.display = "none";
                    resolve();
                }
            };
            document.querySelector(".dialog.gachaDialog video").onended = () => {
                playing = false;
                document.querySelector(".dialog.gachaDialog video").style.display = "none";
                resolve();
            };
            document.querySelector(".dialog.gachaDialog video").play();
        }, 500);
    });

    document.querySelector(".confetti").style.display = "block";
    document.querySelector(".dialog.gachaDialog .prizes").style.display = "flex";
    document.querySelector(".dialog.gachaDialog .prizes").innerHTML = `<img src="/assets/images/cracker.png"><h3>景品ゲット！</h3>` + (await customFetch("/api/web/accounts/" + accountId + "/gacha", {method: "POST"})).body.prizes.map(prize => {
        return `<p class="prize">${prize}</p>`;
    }).join("") + `<button type="button">閉じる</button>`;
    document.querySelector(".dialog.gachaDialog button").onclick = closeDialog;
    new Audio("/assets/sounds/summon2.mp3").play();

    await refreshGachaAvailable();
}

async function refreshUserData() {
    accountData = (await customFetch("/api/web/accounts/" + accountId)).body.account;

    await refreshGachaAvailable();

    (function refreshCurrenciesData() {
        document.querySelector("div.currencies").querySelector(".container").innerHTML = "";
        var fragment = document.createDocumentFragment();
        for (const currency of accountData.currencies) {
            var currencyElement = document.createElement("div");
            currencyElement.classList.add("currency");

            var leftDivElement = document.createElement("div");
            leftDivElement.classList.add("left");

            if (currency.icon !== null && currency.icon !== "") {
                if (!(currency.icon in imageCache)) {
                    imageCache[currency.icon] = new Image();
                    imageCache[currency.icon].width = imageCache[currency.icon].height = "1em";
                    imageCache[currency.icon].src = "/assets/images/" + currency.icon;
                    imageCache[currency.icon].classList.add("icon");
                }
                leftDivElement.appendChild(imageCache[currency.icon]);
            }

            var pointTitleTextElement = document.createElement("span");
            pointTitleTextElement.textContent = currency.name;
            pointTitleTextElement.classList.add("name");
            if (currency.icon === null || currency.icon === "") {
                pointTitleTextElement.classList.add("no-icon");
            }
            leftDivElement.appendChild(pointTitleTextElement);

            currencyElement.appendChild(leftDivElement);

            var rightDivElement = document.createElement("div");
            rightDivElement.classList.add("right");

            var pointValueTextElement = document.createElement("span");
            pointValueTextElement.textContent = currency.value;
            pointValueTextElement.classList.add("value");
            rightDivElement.appendChild(pointValueTextElement);

            var pointUnitTextElement = document.createElement("span");
            pointUnitTextElement.textContent = currency.unit;
            pointUnitTextElement.classList.add("unit");
            rightDivElement.appendChild(pointUnitTextElement);

            currencyElement.appendChild(rightDivElement);

            fragment.appendChild(currencyElement);
        }
        document.querySelector("div.currencies").querySelector(".container").appendChild(fragment);
    })();

    (function refreshProductsData() {
        const goodsElement = document.querySelector("div.goods");
        goodsElement.innerHTML = "<h3>ごほうび</h3>";
        const helpsElement = document.querySelector("div.helps");
        helpsElement.innerHTML = "<h3>お手伝い</h3>";

        if (accountData.products.filter(p => p.cost > 0).length === 0) {
            goodsElement.appendChild(new DOMParser().parseFromString("<p>まだごほうびが設定されていません。</p>", "text/html").body.children[0]);
        }
        if (accountData.products.filter(p => p.cost < 0).length === 0) {
            helpsElement.appendChild(new DOMParser().parseFromString("<p>まだお手伝いが設定されていません。</p>", "text/html").body.children[0]);
        }

        for (const product of accountData.products) {
            const currency = accountData.currencies.filter(c => c.id === product.currency)[0];
            if (product.cost > 0) {
                goodsElement.appendChild(...Array.from(new DOMParser().parseFromString(`
                <div data-product="${product.id}">
                    <div class="container">
                        <div class="left">
                            <span class="name">${product.name}</span>
                            ${currency.icon !== null ? `<img src="/assets/images/${currency.icon}">` : ""}
                            <span class="cost">${product.cost}</span>
                            <span class="unit">${currency.unit}</span>
                        </div>
                        <button class="buyBtn">ごほうびをお願いする</button>
                    </div>
                </div>
                `, "text/html").body.children));
                goodsElement.querySelector(`div[data-product="${product.id}"]`).querySelector("button.buyBtn").onclick = async () => {
                    Array.from(document.querySelectorAll("main > section > div button")).map(e => e.disabled = true);
                    const fetchResult = await customFetch("/api/web/accounts/" + accountData.id + "/requests", {
                        method: "POST",
                        body: JSON.stringify({
                            product: product.id
                        })
                    });
                    if (fetchResult.status === 200) {
                        Toast.add(`${accountData.parent.name} さんに、ごほうびをお願いしました！`, Toast.STATUS_SUCCESS);
                    } else if (fetchResult.status === 403) {
                        Toast.add(`ポイントが足りません！`, Toast.STATUS_ERROR);
                    } else {
                        Toast.add(`${accountData.parent.name} さんに、ごほうびをお願いしました！`, Toast.STATUS_ERROR);
                    }
                    Array.from(document.querySelectorAll("main > section > div button")).map(e => e.disabled = false);
                };
            } else {
                helpsElement.appendChild(...Array.from(new DOMParser().parseFromString(`
                <div data-product="${product.id}">
                    <div class="container">
                        <div class="left">
                            <span class="name">${product.name}</span>
                            ${currency.icon !== null ? `<img src="/assets/images/${currency.icon}">` : ""}
                            <span class="cost">${-product.cost}</span>
                            <span class="unit">${currency.unit}</span>
                        </div>
                        <button class="helpBtn">お手伝いをする</button>
                    </div>
                </div>
                `, "text/html").body.children));
                helpsElement.querySelector(`div[data-product="${product.id}"]`).querySelector("button.helpBtn").onclick = async () => {
                    Array.from(document.querySelectorAll("main > section > div button")).map(e => e.disabled = true);
                    await customFetch("/api/web/accounts/" + accountData.id + "/requests", {
                        method: "POST",
                        body: JSON.stringify({
                            product: product.id
                        })
                    });
                    Toast.add(`${accountData.parent.name} さんと、お手伝いすることを約束しました！`, Toast.STATUS_SUCCESS);
                    Array.from(document.querySelectorAll("main > section > div button")).map(e => e.disabled = false);
                };
            }
        }
    })();

    (function refreshColorConfig() {
        document.querySelector("div.color").innerHTML = `
        <form>
            <label style="background-color: #ff9292;"><input type="radio" name="child-color-${accountData.id}" value="ff9292">${checkIcon}</label>
            <label style="background-color: #ffcab1;"><input type="radio" name="child-color-${accountData.id}" value="ffcab1">${checkIcon}</label>
            <label style="background-color: #fff0a7;"><input type="radio" name="child-color-${accountData.id}" value="fff0a7">${checkIcon}</label>
            <label style="background-color: #d9ffb1;"><input type="radio" name="child-color-${accountData.id}" value="d9ffb1">${checkIcon}</label>
            <label style="background-color: #b1fff5;"><input type="radio" name="child-color-${accountData.id}" value="b1fff5">${checkIcon}</label>
            <label style="background-color: #bab1ff;"><input type="radio" name="child-color-${accountData.id}" value="bab1ff">${checkIcon}</label>
            <label style="background-color: #e5b1ff;"><input type="radio" name="child-color-${accountData.id}" value="e5b1ff">${checkIcon}</label>
            <label style="background-color: #ffb1c8;"><input type="radio" name="child-color-${accountData.id}" value="ffb1c8">${checkIcon}</label>
            <label style="background-color: #ffffff;"><input type="radio" name="child-color-${accountData.id}" value="ffffff">${checkIcon}</label>
        </form>
        `;
        const formElement = document.querySelector("div.color").querySelector("form");
        const radio = formElement.querySelector(`input[type="radio"][value="${accountData.color}"]`);
        if (radio) radio.checked = true;
        Color.setDisplayColor(accountData.color);
        Array.from(formElement.querySelectorAll("input")).map(e => e.onchange = async () => {
            Color.setDisplayColor(formElement.querySelector(":checked").value);
            await customFetch("/api/web/accounts/" + accountData.id, {method: "PATCH", body: JSON.stringify({type: "color", value: formElement.querySelector(":checked").value})});
        });
    })();

    (async function refreshRanking() {
        const rankingData = (await customFetch("/api/web/ranking")).body;

        const rankingElement = document.querySelector("div.ranking");
        rankingElement.innerHTML = "<h3>お手伝い成功ランキング</h3><p>今週、お手伝いを成功させた数を競うランキングです。</p><p>ランキングは毎週日曜日0時に更新されます。</p>";

        var isMeInRanking = false;
        var nowDisplayRank = 0;
        for (let i = 0; i < Math.min(10, rankingData.ranking.length); i++) {
            const row = rankingData.ranking[i];
            const prevRowCount = i - 1 >= 0 ? rankingData.ranking[i - 1].count : Infinity;
            if (row.count !== prevRowCount) {
                nowDisplayRank = i + 1;
            }

            if (row.account.id === accountData.id) isMeInRanking = true;
            rankingElement.appendChild(...Array.from(new DOMParser().parseFromString(`
            <div ${row.account.id === accountData.id ? "class=\"self\"" : ""} data-rank="${row.count === prevRowCount ? nowDisplayRank : i + 1}">
                <div class="left">
                    <span class="name">${row.account.name}</span>
                </div>
                <div class="right">
                    <span class="count">${row.count}回</span>
                </div>
            </div>
            `, "text/html").body.children));
        }

        if (!isMeInRanking) {
            rankingElement.appendChild(...Array.from(new DOMParser().parseFromString(`
            <div class="self">
                <div class="left">
                    <span class="name">${accountData.name}</span>
                </div>
                <div class="right">
                    <span class="count">${rankingData.me}回</span>
                </div>
            </div>
            `, "text/html").body.children));
        }
    })();

    // (function refreshInventoryData() {
    //     const inventoryElement = document.querySelector("div.inventory");
    //     inventoryElement.innerHTML = "";
    //     for (const inventory of accountData.inventory) {
    //         var image = new Image();
    //         image.loading = "lazy";
    //         if (inventory.thumbnail !== "") {
    //             image.src = `/assets/images/${inventory.thumbnail}`;
    //             image.onerror = () => {
    //                 if (!image.src.endsWith("/assets/images/items/unknown.svg"))
    //                     image.src = "/assets/images/items/unknown.svg";
    //             };
    //         } else {
    //             image.src = "/assets/images/items/unknown.svg";
    //         }

    //         var itemElement = document.createElement("div");
    //         itemElement.appendChild(image);
    //         inventoryElement.appendChild(itemElement);
    //     }
    // })();
}

window.addEventListener("load", async () => {
    await refreshUserData();
});