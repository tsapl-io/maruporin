(async function() {
    "use strict";

    var accountData = null;
    var childrenData = null;
    var showWaitPromise = null;

    async function wait(milliseconds) {
        return new Promise((resolve, reject) => {
            setTimeout(resolve, milliseconds);
        })
    }
    function textValidator(onchange, limitSize = 256) {
        var timeoutId = null;
        return function() {
            if (timeoutId !== null) {
                this.classList.remove("complete", "error");
                clearTimeout(timeoutId);
                timeoutId = null;
            }
            if (this.value.bytes() > limitSize) {
                Toast.add(`半角${limitSize}文字、全角${Math.floor(limitSize / 2)}文字以内で入力してください。`, Toast.STATUS_ERROR);
                this.classList.add("error");
                timeoutId = setTimeout(() => {
                    this.classList.remove("complete", "error");
                    timeoutId = null;
                }, 3000);
            } else if (this.value === "") {
                this.classList.add("error");
                timeoutId = setTimeout(() => {
                    this.classList.remove("complete", "error");
                    timeoutId = null;
                }, 3000);
            } else {
                this.classList.add("complete");
                showWaitPromise = new Promise(async (resolve, reject) => {
                    resolve(await onchange(this));
                });
                timeoutId = setTimeout(() => {
                    this.classList.remove("complete", "error");
                    timeoutId = null;
                }, 3000);
            }
        };
    }
    async function _showSection(className, dataList = {}) {
        var dataAttribute = dataList.length !== 0 ? Object.entries(dataList).map(dataListRow => `[data-${dataListRow[0]}="${dataListRow[1]}"]`).join(" ") : "";

        if (showWaitPromise !== null) {
            await showWaitPromise;
            showWaitPromise = null;
        }

        var nextSection = document.querySelector(`section.${className}${dataAttribute}`);
        var otherSection = document.querySelector("section:not(.hide)");
        if (nextSection !== otherSection) {
            if (nextSection !== null) {
                if (otherSection !== null) otherSection.classList.add("hide");
                await wait(100);
                if (otherSection !== null) otherSection.style.display = "none";
                nextSection.style.display = "block";
                await wait(100);
                nextSection.classList.remove("hide");
            } else {
                console.error(`section.${className}${dataAttribute} は見つかりませんでした。`);
            }
        }
    }
    function getStorage() {
        var storage = localStorage.getItem("easyLogin");
        if (storage) {
            storage = JSON.parse(storage);
        } else {
            storage = {users: []};
        }
        return storage;
    }
    function isEnabledEasyLogin() {
        var storageAccountIds = getStorage().users.map(a => a.id);
        var childrenIds = childrenData.map(c => c.id);
        return childrenIds.some(id => storageAccountIds.includes(id));
    }
    async function changeEasyLogin(enable) {
        var storage = getStorage();
        var isEnabled = isEnabledEasyLogin();

        if (enable === true && isEnabled === false) {
            for (const account of (await customFetch("/api/web/easylogin", {method: "POST"})).body.accounts) {
                storage.users.push(account);
            }
        } else if (enable === false && isEnabled === true) {
            var childIds = childrenData.map(c => c.id);
            await customFetch("/api/web/easylogin", {method: "DELETE", body: JSON.stringify({tokens: storage.users.filter(c => childIds.includes(c.id)).map(c => c.token)})});
            storage.users = storage.users.filter(c => !childIds.includes(c.id));
        }

        localStorage.setItem("easyLogin", JSON.stringify(storage));
    }

    /* ダイアログ表示関数群 */
    const Dialog = {
        delete: async function(text) {
            const dialogElement = document.querySelector(".dialog.deleteDialog");
            dialogElement.querySelector("span").innerHTML = text;
            dialogElement.classList.add("open");
            return new Promise((resolve, reject) => {
                dialogElement.querySelector("button.deleteConfirm").onclick = () => {
                    dialogElement.classList.remove("open");
                    resolve(true);
                };
                dialogElement.querySelector("button.cancel").onclick = () => {
                    dialogElement.classList.remove("open");
                    resolve(false);
                };
            });
        },
        changePoint: function(child, currency) {
            const dialogElement = document.querySelector(".dialog.changePointDialog");
            dialogElement.classList.add("open");
            dialogElement.innerHTML = "";
            dialogElement.appendChild(...Array.from(new DOMParser().parseFromString(`
                <div class="container">
                    ${currency.icon !== null ? `<img src="/assets/images/${currency.icon}">` : ""}
                    <p>${child.name}&nbsp;さんの&nbsp;${currency.name}&nbsp;の数を設定します。</p>
                    <form>
                        <div class="value">
                            <input type="number" value="0">
                            <span>${currency.unit}</span>
                        </div>
                        <select>
                            <option value="+">増やす</option>
                            <option value="-">減らす</option>
                            <option value="=">にする</option>
                        </select>
                    </form>
                    <input type="text" placeholder="理由（任意）">
                    <div class="buttons">
                        <button class="cancel">キャンセル</button>
                        <button class="changeConfirm">確定</button>
                    </div>
                </div>
            `, "text/html").body.children));
            dialogElement.querySelector("button.changeConfirm").onclick = async (event) => {
                event.target.disabled = true;
                const operation = dialogElement.querySelector("select").value;
                const reason = dialogElement.querySelector("input[type=\"text\"]").value;
                var rawValue = parseInt(dialogElement.querySelector("input[type=\"number\"]").value);
                var value = rawValue;

                dialogElement.querySelector("input[type=\"text\"]").classList.remove("error");

                if (operation !== "=" && rawValue === 0) {
                    dialogElement.classList.remove("open");
                    return;
                }

                if (operation === "+") {
                    dialogElement
                    value = rawValue;
                    Toast.add(`${child.name}&nbsp;さんの&nbsp;${currency.name}&nbsp;を&nbsp;${rawValue}${currency.unit}&nbsp;増やしました`, Toast.STATUS_SUCCESS);
                } else if (operation === "-") {
                    value = -rawValue;
                    Toast.add(`${child.name}&nbsp;さんの&nbsp;${currency.name}&nbsp;を&nbsp;${rawValue}${currency.unit}&nbsp;減らしました`, Toast.STATUS_SUCCESS);
                } else if (operation === "=") {
                    value = rawValue - currency.value;
                    Toast.add(`${child.name}&nbsp;さんの&nbsp;${currency.name}&nbsp;を&nbsp;${rawValue}${currency.unit}&nbsp;にしました`, Toast.STATUS_SUCCESS);
                }

                if (reason.bytes() > 256) {
                    dialogElement.querySelector("input[type=\"text\"]").classList.add("error");
                    Toast.add("理由は半角256文字までしか登録できません。", Toast.STATUS_ERROR);
                    return;
                }

                await customFetch("/api/web/accounts/" + child.id + "/transactions", {
                    method: "POST",
                    body: JSON.stringify({
                        currency: currency.id,
                        cost: value,
                        reason: reason === "" ? null : reason
                    })
                });
                document.querySelector("section:not(.hide)").classList.add("hide");
                await wait(250);
                await generateAllSection();
                event.target.disabled = false;
                ShowSection.childConfig(child.id);
                dialogElement.classList.remove("open");
            };
            dialogElement.querySelector("button.cancel").onclick = () => {
                dialogElement.classList.remove("open");
            };
        },
        icon: async function(child, onsubmit, prevSection, icons) {
            return new Promise(async (resolve, reject) => {
                const dialogElement = document.querySelector(".dialog.changeIconDialog");
                const presetElement = dialogElement.querySelector(".preset");
                const fileAreaElement = dialogElement.querySelector(".file");
                const fileElement = dialogElement.querySelector("input[type=\"file\"]");
                dialogElement.classList.add("open");
                presetElement.innerHTML = `<label><input type="radio" name="presetIcons"><img src="/assets/images/empty.png"></label>` + icons.map(i => `<label><input type="radio" name="presetIcons"><img src="${i}"></label>`).join("");
                presetElement.style.display = enableIconPreset ? "flex" : "none";
                fileAreaElement.style.display = enableIconUpload ? "block" : "none";

                fileElement.value = "";
                fileElement.onchange = () => {
                    var checkedPreset = presetElement.querySelector("input:checked");
                    if (checkedPreset) checkedPreset.checked = false;
                };

                dialogElement.querySelector("button.changeConfirm").onclick = async (event) => {
                    event.target.disabled = true;
                    if (enableIconUpload && fileElement.files.length !== 0) {
                        const formData = new FormData();
                        formData.append("image", fileElement.files[0]);
                        const url = "a/" + (await (await fetch("/api/img/post", {method: "POST", body: formData})).text());
                        await onsubmit(url);
                        document.querySelector("section:not(.hide)").classList.add("hide");
                        await wait(250);
                        await generateAllSection();
                        ShowSection[prevSection](child.id);
                        resolve(url);
                    } else if (enableIconPreset && presetElement.querySelector("input:checked") !== null) {
                        var presetSrc = presetElement.querySelector("input:checked + img").src.replace(`${location.protocol}\/\/${location.host}`, "");
                        if (presetSrc === "/assets/images/empty.png") presetSrc = "";
                        dialogElement.classList.remove("open");
                        await onsubmit(presetSrc.replace("/assets/images/", ""));
                        document.querySelector("section:not(.hide)").classList.add("hide");
                        await wait(250);
                        await generateAllSection();
                        ShowSection[prevSection](child.id);
                        resolve(presetSrc);
                    } else {
                        resolve(null);
                    }
                    dialogElement.classList.remove("open");
                    event.target.disabled = false;
                };
                dialogElement.querySelector("button.cancel").onclick = () => {
                    dialogElement.classList.remove("open");
                    resolve(null);
                };
            })
        }
    };

    /* 共有パーツ（名前編集欄・所持ポイント数 etc）生成関数群 */
    const GenerateSharedParts = {
        name: function(output, child) {
            const uniqueId = Math.floor(Math.random() * 10000000).toString().padStart(8, "0");
            const nameElement = output.appendChild(new DOMParser().parseFromString(`
            <div class="name">
                <input type="text" id="child-name-${child.id}-${uniqueId}" placeholder="名前を入力" value="${child.name}">
                <label for="child-name-${child.id}-${uniqueId}">${inputIcon}</label>
            </div>
            `, "text/html").body.children[0]);
            nameElement.querySelector('input[type="text"]').onchange = textValidator(async (element) => {
                if ((await customFetch(`/api/web/accounts/canuse/${element.value}`)).status === 403) {
                    element.classList.add("error");
                    Toast.add("その名前は既に使用されています。", Toast.STATUS_ERROR);
                } else {
                    await customFetch("/api/web/accounts/" + child.id, {method: "PATCH",
                        body: JSON.stringify({
                            type: "name",
                            value: element.value
                        })
                    });
                    await generateAllSection();
                }
            }, 64);
            return nameElement;
        },
        currencies: function(output, child, editable = false) {
            const currenciesElement = output.appendChild(new DOMParser().parseFromString(`
            <div class="datas"></div>
            `, "text/html").body.children[0]);
            for (const currency of child.currencies) {
                currenciesElement.appendChild(new DOMParser().parseFromString(`
                <div data-currency="${currency.id}">
                    <div class="left">
                        ${currency.icon !== null ? `<img src="/assets/images/${currency.icon}">` : ""}
                        <span class="name">${currency.name}</span>
                    </div>
                    <div class="right">
                        <span class="value">${currency.value}</span>
                        <span class="unit">${currency.unit}</span>
                        ${editable ? penIcon : ""}
                    </div>
                </div>
                `, "text/html").body.children[0]);
                if (currenciesElement.querySelector(`div[data-currency="${currency.id}"]`).querySelector("svg")) {
                    currenciesElement.querySelector(`div[data-currency="${currency.id}"]`).querySelector("svg").onclick = () => {
                        Dialog.changePoint(child, currency);
                    };
                }
            }
            return currenciesElement;
        },
        requests: function(output, child, editable = false, className) {
            const supportsElement = output.appendChild(new DOMParser().parseFromString(`
            <div class="datas">
                <p class="title">進行中のお手伝い</p>
            </div>
            `, "text/html").body.children[0]);
            const rewardsElement = output.appendChild(new DOMParser().parseFromString(`
            <div class="datas">
                <p class="title">お願いされたごほうび</p>
            </div>
            `, "text/html").body.children[0]);

            function isSupport(request) {
                const productData = child.products.filter(p => p.id === request.product)[0];
                // const currencyData = child.currencies.filter(c => c.id === productData.currency)[0];
                return productData.cost < 0;
            }
            const supports = child.requests.filter(isSupport);
            if (supports.length !== 0) {
                for (const request of supports) {
                    const productData = child.products.filter(p => p.id === request.product)[0];
                    const currencyData = child.currencies.filter(c => c.id === productData.currency)[0];
                    const supportElement = supportsElement.appendChild(new DOMParser().parseFromString(`
                    <div data-request="${request.id}">
                        <div class="left">
                            <span class="name">${productData.name}</span>
                        </div>
                        <div class="right">
                            <img src="/assets/images/${currencyData.icon}">
                            <span class="value">${-productData.cost}</span>
                            <span class="unit">${currencyData.unit}</span>
                            ${editable ? checkIcon : ""}
                            ${editable ? redCrossIcon : ""}
                        </div>
                    </div>
                    `, "text/html").body.children[0]);
                    if (supportElement.querySelector("svg.redCross")) {
                        supportElement.querySelector("svg.redCross").onclick = async () => {
                            await customFetch("/api/web/accounts/" + child.id + "/requests/" + request.id, {
                                method: "PATCH",
                                body: JSON.stringify({
                                    status: "reject"
                                })
                            });
                            document.querySelector("section:not(.hide)").classList.add("hide");
                            await wait(250);
                            await generateAllSection();
                            ShowSection[className](child.id);
                        };
                    }
                    if (supportElement.querySelector("svg.check")) {
                        supportElement.querySelector("svg.check").onclick = async () => {
                            await customFetch("/api/web/accounts/" + child.id + "/requests/" + request.id, {
                                method: "PATCH",
                                body: JSON.stringify({
                                    status: "accept"
                                })
                            });
                            document.querySelector("section:not(.hide)").classList.add("hide");
                            await wait(250);
                            await generateAllSection();
                            ShowSection[className](child.id);
                        };
                    }
                }
            } else {
                supportsElement.appendChild(new DOMParser().parseFromString(`
                    <div>
                        進行中のお手伝いはありません。
                    </div>
                    `, "text/html").body.children[0]);
            }

            const rewards = child.requests.filter(r => !isSupport(r));
            if (rewards.length !== 0) {
                for (const request of rewards) {
                    const productData = child.products.filter(p => p.id === request.product)[0];
                    const currencyData = child.currencies.filter(c => c.id === productData.currency)[0];
                    const rewardElement = rewardsElement.appendChild(new DOMParser().parseFromString(`
                    <div data-request="${request.id}">
                        <div class="left">
                            <span class="name">${productData.name}</span>
                        </div>
                        <div class="right">
                            <img src="/assets/images/${currencyData.icon}">
                            <span class="value">${productData.cost}</span>
                            <span class="unit">${currencyData.unit}</span>
                            ${editable ? checkIcon : ""}
                        </div>
                    </div>
                    `, "text/html").body.children[0]);
                    if (rewardElement.querySelector("svg")) {
                        rewardElement.querySelector("svg").onclick = async () => {
                            await customFetch("/api/web/accounts/" + child.id + "/requests/" + request.id, {
                                method: "PATCH",
                                body: JSON.stringify({
                                    status: "accept"
                                })
                            });
                            document.querySelector("section:not(.hide)").classList.add("hide");
                            await wait(250);
                            await generateAllSection();
                            ShowSection[className](child.id);
                        };
                    }
                }
            } else {
                rewardsElement.appendChild(new DOMParser().parseFromString(`
                    <div>
                        お願いされたごほうびはないか、全て承認済みです。
                    </div>
                    `, "text/html").body.children[0]);
            }
        },
        back: function(output, title, onclick) {
            const titleElement = output.appendChild(new DOMParser().parseFromString(`
            <div class="title">
                <button type="button">
                    <svg width="16" height="16" viewBox="0 0 16 16" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:svg="http://www.w3.org/2000/svg">
                        <path d="m 2.8378906,6.1386719 v 1.5 h 8.4882814 c 0.006,4.65e-4 0.606365,0.046347 1.195312,0.359375 0.591861,0.3145757 1.109375,0.7577716 1.109375,1.9023437 0,1.1451664 -0.515857,1.5856744 -1.105468,1.8984374 -0.5867,0.311219 -1.185451,0.356969 -1.191407,0.357422 H 8.5371094 v 1.5 h 2.8613286 l 0.02148,-0.002 c 0,0 0.895273,-0.04482 1.808594,-0.529297 0.913321,-0.484477 1.902343,-1.54701 1.902343,-3.2246094 0,-1.6781934 -0.989867,-2.7405404 -1.904296,-3.2265625 C 12.312133,6.1878061 11.416016,6.140625 11.416016,6.140625 l -0.02539,-0.00195 z" />
                        <path d="M 5.4199219,2.34375 0.86914063,6.8945312 5.3984375,11.423828 6.4609375,10.363281 2.9921875,6.8945312 6.4804687,3.4042969 Z" />
                    </svg>
                </button>
                <span>${title}</span>
            </div>
            `, "text/html").body.children[0]);
            titleElement.onclick = onclick;
            return titleElement;
        },
        productConfig: function(output, child, className, typeName, costMultiplier, createSection, icons, enableAutoAccept) {
            const productConfig = output.appendChild(new DOMParser().parseFromString(`
            <section class="${className} hide" style="display: none;" data-account="${child.id}"></section>
            `, "text/html").body.children[0]);

            GenerateSharedParts.back(productConfig, "アカウントページ へ戻る", () => ShowSection.childConfig(child.id));

            const formElement = productConfig.appendChild(new DOMParser().parseFromString(`
            <form>
                <h2>${child.name}&nbsp;さんの${typeName}一覧</h2>
                <p>${child.name}&nbsp;さんに表示される${typeName}を編集できます。</p>
                ${enableIcon ? "<p>アイコンをタップするとアイコンが編集できます。</p>" : ""}
                <div class="border-box">
                    <button type="button" class="add">
                        ${plusIcon}
                        ${typeName}を作成
                    </button>
                </div>
                <div class="datas-big border-box"></div>
            </form>
            `, "text/html").body.children[0]);
            const datasElement = formElement.querySelector("div.datas-big");
            formElement.querySelector("button.add").onclick = () => ShowSection[createSection](child.id);

            const products = child.products.filter(product => product.cost * (costMultiplier < 0 ? -1 : 1) > 0);
            if (products.length !== 0) {
                for (const product of products) {
                    const productElement = datasElement.appendChild(new DOMParser().parseFromString(`
                    <div data-product="${product.id}">
                        <div class="left">
                            ${enableIcon && enableProductIcon ? `<div class="icon icon-changeable">
                                <img src="${product.icon !== null ? "/assets/images/" + product.icon : "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAoMBgDTD2qgAAAAASUVORK5CYII="}">
                                <div class="overlay">変更</div>
                            </div>` : ""}
                            <div class="information">
                                <div class="name">
                                    <input type="text" id="product-name-${product.id}" placeholder="${product.name}" value="${product.name}">
                                    <label for="product-name-${product.id}">${inputIcon}</label>
                                </div>
                                <div class="value productReward" style="font-size: 0.9em;">
                                    <select></select>
                                    <input type="number" id="product-cost-${product.id}" placeholder="${product.cost * costMultiplier}" value="${product.cost * costMultiplier}" style="width: 5em;">
                                    <div class="unit">${child.currencies.filter(c => c.id === product.currency)[0].unit}</div>
                                </div>
                                ${enableAutoAccept ? `
                                <div class="can-toggle">
                                    <input id="auto-accept-${child.id}-${product.id}" type="checkbox" ${product.isAutoAccept ? "checked" : ""}>
                                    <label for="auto-accept-${child.id}-${product.id}">
                                        <div class="can-toggle__label-text">お願いを自動承認する</div>
                                        <div class="can-toggle__switch" data-checked="On" data-unchecked="Off"></div>
                                    </label>
                                </div>
                                ` : ""}
                            </div>
                        </div>
                        <div class="right">
                            <button type="button" class="blank delete">
                                ${crossIcon}
                            </button>
                        </div>
                    </div>
                    `, "text/html").body.children[0]);
                    const currencyData = child.currencies.filter(c => c.id === product.currency)[0];
                    productElement.querySelector(".productReward select").style.backgroundImage = `url(/assets/images/${currencyData.icon})`;
                    productElement.querySelector(".productReward select").onchange = async (event) => {
                        event.target.disabled = true;
                        const currencyData = child.currencies.filter(c => c.id.toString() === event.target.value)[0];
                        productElement.querySelector(".productReward .unit").textContent = currencyData.unit;
                        event.target.style.backgroundImage = `url(/assets/images/${currencyData.icon})`;

                        await customFetch("/api/web/accounts/" + child.id + "/products/" + product.id, {
                            method: "PATCH",
                            body: JSON.stringify({
                                type: "currency",
                                value: event.target.value
                            })
                        });
                        await generateAllSection();
                        event.target.disabled = false;
                    };
                    if (enableAutoAccept) {
                        productElement.querySelector(`#auto-accept-${child.id}-${product.id}`).onchange = async (event) => {
                            event.target.disabled = true;
                            await customFetch("/api/web/accounts/" + child.id + "/products/" + product.id, {
                                method: "PATCH",
                                body: JSON.stringify({
                                    type: "is_auto_accept",
                                    value: event.target.checked
                                })
                            });
                            await generateAllSection();
                            event.target.disabled = false;
                        };
                    }
                    for (const currency of child.currencies) {
                        productElement.querySelector(".productReward select").appendChild(new DOMParser().parseFromString(`
                        <option value="${currency.id}" ${currency.id === product.currency ? "selected" : ""}>${currency.name}</option>
                        `, "text/html").body.children[0]);
                    }
                    productElement.querySelector(`#product-name-${product.id}`).onchange = textValidator(async (element) => {
                        await customFetch("/api/web/accounts/" + child.id + "/products/" + product.id, {
                            method: "PATCH",
                            body: JSON.stringify({
                                type: "name",
                                value: element.value
                            })
                        });
                        await generateAllSection();
                    }, 256);
                    productElement.querySelector(`#product-cost-${product.id}`).onchange = textValidator(async (element) => {
                        await customFetch("/api/web/accounts/" + child.id + "/products/" + product.id, {
                            method: "PATCH",
                            body: JSON.stringify({
                                type: "cost",
                                value: parseInt(element.value) * costMultiplier
                            })
                        }, 16);
                        await generateAllSection();
                    });
                    productElement.querySelector(`button.delete`).onclick = async () => {
                        if (await Dialog.delete(`${typeName}&nbsp;${product.name}&nbsp;を削除します。<br>よろしいですか？`)) {
                            await customFetch("/api/web/accounts/" + child.id + "/products/" + product.id, {method: "DELETE"});
                            document.querySelector("section:not(.hide)").classList.add("hide");
                            await wait(250);
                            await generateAllSection();
                            ShowSection[className](child.id);
                        }
                    };
                    if (enableIcon && enableProductIcon) {
                        productElement.querySelector(".overlay").onclick = async () => {
                            await Dialog.icon(child, async (file) => {
                                await customFetch("/api/web/accounts/" + child.id + "/products/" + product.id, {method: "PATCH", body: JSON.stringify({
                                    type: "icon",
                                    value: file
                                })});
                            }, className, icons);
                        };
                    }
                }
            } else {
                datasElement.appendChild(new DOMParser().parseFromString(`
                <div style="justify-content: center;">
                    まだ${typeName}が作成されていません。
                </div>
                `, "text/html").body.children[0]);
            }
        },
        productAdd: function(output, child, className, typeName, costMultiplier, configSection) {
            const addProduct = output.appendChild(new DOMParser().parseFromString(`
            <section class="${className} hide" style="display: none;" data-account="${child.id}"></section>
            `, "text/html").body.children[0]);

            GenerateSharedParts.back(addProduct, `${typeName}設定 へ戻る`, () => ShowSection[configSection](child.id));

            const formElement = addProduct.appendChild(new DOMParser().parseFromString(`
            <form>
                <h2>新規${typeName}作成</h2>
                <p>${child.name}&nbsp;さんに対して新しい${typeName}を作成します。</p>
                <input type="text" class="name" placeholder="${typeName}の名前">
                <div class="productReward">
                    <select></select>
                    <div class="label-group">
                        <input type="number" placeholder="1" min="1" max="1000000000">
                        <div class="unit">${child.currencies[0].unit}</div>
                    </div>
                </div>
                <!--<textarea placeholder="説明文（任意）"></textarea>-->
                <button type="submit">作成</button>
            </form>
            `, "text/html").body.children[0]);
            formElement.querySelector(".productReward select").style.backgroundImage = `url(/assets/images/${child.currencies[0].icon})`;
            formElement.querySelector(".productReward select").onchange = (event) => {
                const currencyData = child.currencies.filter(c => c.id.toString() === event.target.value)[0];
                formElement.querySelector(".productReward .unit").textContent = currencyData.unit;
                event.target.style.backgroundImage = `url(/assets/images/${currencyData.icon})`;
            };
            for (const currency of child.currencies) {
                formElement.querySelector(".productReward select").appendChild(new DOMParser().parseFromString(`
                <option value="${currency.id}">${currency.name}</option>
                `, "text/html").body.children[0]);
            }
            formElement.onsubmit = async (event) => {
                event.preventDefault();
                const name = formElement.querySelector(`input.name`).value;
                const currency = formElement.querySelector("select").value;
                const cost = formElement.querySelector(`input[type="number"]`).value;
                // const description = formElement.querySelector("textarea").value;
                const description = "";
                if (name === "" || cost === "" || cost <= 0) {
                    Toast.add("名前と金額を指定してください。", Toast.STATUS_ERROR);
                    return;
                }
                if (cost > 1000000000) {
                    Toast.add("金額の最大は10億です。", Toast.STATUS_ERROR);
                    return;
                }
                await customFetch("/api/web/accounts/" + child.id + "/products", {
                    method: "POST",
                    body: JSON.stringify({name, cost: parseInt(cost) * costMultiplier, currency, description})
                });
                await generateAllSection();
                ShowSection[configSection](child.id);
            };
        },
        color: function(output, child) {
            const formElement = output.appendChild(new DOMParser().parseFromString(`
            <div class="color">
                <form>
                    <label style="background-color: #ff9292;"><input type="radio" name="child-color-${child.id}" value="ff9292">${checkIcon}</label>
                    <label style="background-color: #ffcab1;"><input type="radio" name="child-color-${child.id}" value="ffcab1">${checkIcon}</label>
                    <label style="background-color: #fff0a7;"><input type="radio" name="child-color-${child.id}" value="fff0a7">${checkIcon}</label>
                    <label style="background-color: #d9ffb1;"><input type="radio" name="child-color-${child.id}" value="d9ffb1">${checkIcon}</label>
                    <label style="background-color: #b1fff5;"><input type="radio" name="child-color-${child.id}" value="b1fff5">${checkIcon}</label>
                    <label style="background-color: #bab1ff;"><input type="radio" name="child-color-${child.id}" value="bab1ff">${checkIcon}</label>
                    <label style="background-color: #e5b1ff;"><input type="radio" name="child-color-${child.id}" value="e5b1ff">${checkIcon}</label>
                    <label style="background-color: #ffb1c8;"><input type="radio" name="child-color-${child.id}" value="ffb1c8">${checkIcon}</label>
                    <label style="background-color: #ffffff;"><input type="radio" name="child-color-${child.id}" value="ffffff">${checkIcon}</label>
                </form>
            </div>
            `, "text/html").body.children[0]);
            const radio = formElement.querySelector(`input[type="radio"][value="${child.color}"]`);
            if (radio) radio.checked = true;
            Color.setDisplayColor(child.color);
            Array.from(formElement.querySelectorAll("input")).map(e => e.onchange = async () => {
                Color.setDisplayColor(formElement.querySelector(":checked").value);
                await customFetch("/api/web/accounts/" + child.id, {method: "PATCH", body: JSON.stringify({type: "color", value: formElement.querySelector(":checked").value})});
            });
        }
    };

    /* セクション生成関数群 */
    const GenerateSection = {
        childList: function() {
            if (document.querySelector("section.childList.hide")) document.querySelector("section.childList").remove();

            const childList = document.body.appendChild(new DOMParser().parseFromString(`
            <section class="childList hide" style="display: none;"></section>
            `, "text/html").body.children[0]);

            GenerateSharedParts.back(childList, "ログアウト", () => location.href = "/logout");

            GenerateSharedParts.name(childList, accountData);
            childList.appendChild(new DOMParser().parseFromString(`<hr>`, "text/html").body.children[0]);
            childList.appendChild(new DOMParser().parseFromString(`<p class="childAccountTitle">子どもアカウント&nbsp;(${childrenData.length}&nbsp;/&nbsp;${childrenLimit})</p>`, "text/html").body.children[0]);

            for (const child of childrenData) {
                const button = childList.appendChild(new DOMParser().parseFromString(`
                <button class="child">
                    <span class="name">${child.name}</span>
                </button>
                `, "text/html").body.children[0]);
                button.onclick = () => ShowSection.childConfig(child.id);
            }
            if (childrenData.length !== childrenLimit) {
                const button = childList.appendChild(new DOMParser().parseFromString(`
                <button class="child add">
                    <span class="name">${plusIcon}子どもを追加</span>
                </button>
                `, "text/html").body.children[0]);
                button.onclick = () => ShowSection.childCreate();
            }

            childList.appendChild(new DOMParser().parseFromString(`<hr>`, "text/html").body.children[0]);
            childList.appendChild(new DOMParser().parseFromString(`
            <div class="buttons">
                <button type="button" class="easyLogin">かんたんログイン設定</button>
                <button type="button" class="passwordChange">パスワード変更</button>
                <button type="button" class="delete">退会</button>
            </div>
            `, "text/html").body.children[0]);
            childList.querySelector("button.easyLogin").onclick = () => ShowSection.easyLogin();
            childList.querySelector("button.passwordChange").onclick = () => ShowSection.passwordConfig();
            childList.querySelector("button.delete").onclick = () => ShowSection.deleteSection();
        },
        passwordConfig: function() {
            if (document.querySelector("section.passwordConfig.hide")) document.querySelector("section.passwordConfig").remove();

            const passwordConfig = document.body.appendChild(new DOMParser().parseFromString(`
            <section class="passwordConfig hide" style="display: none;"></section>
            `, "text/html").body.children[0]);

            GenerateSharedParts.back(passwordConfig, "子どもアカウント一覧 へ戻る", ShowSection.childList);

            const formElement = passwordConfig.appendChild(new DOMParser().parseFromString(`
            <form>
                <h2>${accountData.name}&nbsp;さんのパスワードを変更</h2>
                <p>${accountData.name}&nbsp;さんのパスワードを変更します。</p>
                <input type="text" autocomplete="username" value="" style="display: none;">
                <input type="password" name="new_password" placeholder="新しいパスワード" autocomplete="new-password">
                <input type="password" name="re_new_password" placeholder="新しいパスワードを再入力" autocomplete="new-password">
                <button type="submit">パスワードを変更</button>
            </form>
            `, "text/html").body.children[0]);
            formElement.onsubmit = async (event) => {
                event.preventDefault();

                if (event.target.new_password.value !== event.target.re_new_password.value) {
                    Toast.add("再入力されたパスワードが違います。", Toast.STATUS_ERROR);
                    return;
                }
                if (event.target.new_password.value === "") {
                    Toast.add("新規パスワードが空です。", Toast.STATUS_ERROR);
                    return;
                }

                const newPassword = event.target.new_password.value;
                await customFetch("/api/web/accounts/" + accountData.id, {
                    method: "PATCH",
                    body: JSON.stringify({
                        type: "password",
                        value: newPassword
                    })
                });
                Toast.add("パスワードを変更しました。", Toast.STATUS_SUCCESS);
            };
        },
        easyLogin: function() {
            if (document.querySelector("section.easyLogin.hide")) document.querySelector("section.easyLogin").remove();

            const easyLogin = document.body.appendChild(new DOMParser().parseFromString(`
            <section class="easyLogin hide" style="display: none;"></section>
            `, "text/html").body.children[0]);

            GenerateSharedParts.back(easyLogin, "子どもアカウント一覧 へ戻る", ShowSection.childList);

            const formElement = easyLogin.appendChild(new DOMParser().parseFromString(`
            <form>
                <h2>かんたんログイン設定</h2>
                <p>かんたんログインを有効にすると、<b>有効にした端末でのみ</b>、子どもは名前とパスワードなしでログインできます。</p>
                <p></p>
                <p>下記の子どもアカウントにかんたんログインが適用されます。</p>
                <div class="datas">
                ${childrenData.map(c => `<p>${c.name}</p>`).join("")}
                </div>
            </form>
            `, "text/html").body.children[0]);

            formElement.appendChild(new DOMParser().parseFromString(`
                <div class="can-toggle easy-login-config">
                    <input id="easy-login" type="checkbox" ${isEnabledEasyLogin() ? "checked" : ""}>
                    <label for="easy-login">
                        <div class="can-toggle__label-text">かんたんログインを有効にする</div>
                        <div class="can-toggle__switch" data-checked="On" data-unchecked="Off"></div>
                    </label>
                </div>
            `, "text/html").body.children[0]).querySelector(`input[type="checkbox"]`).onchange = async (event) => {
                event.target.disabled = true;
                await changeEasyLogin(event.target.checked);
                event.target.disabled = false;
            };
        },
        deleteSection: function() {
            if (document.querySelector("section.deleteSection.hide")) document.querySelector("section.deleteSection").remove();

            const deleteSection = document.body.appendChild(new DOMParser().parseFromString(`
            <section class="deleteSection hide" style="display: none;"></section>
            `, "text/html").body.children[0]);

            GenerateSharedParts.back(deleteSection, "子どもアカウント一覧 へ戻る", ShowSection.childList);

            const formElement = deleteSection.appendChild(new DOMParser().parseFromString(`
            <form>
                <h2>退会</h2>
                <p>${accountData.name}&nbsp;さんのアカウントを削除し、退会します。</p>
                <div class="warning-box">
                    <p>退会すると、以下の子どもアカウントを含む全てのデータが閲覧・編集できなくなります。</p>
                    <div class="data-container"></div>
                    <p>この操作は元に戻すことができません。</p>
                    <p>本当に退会してもよろしいですか？</p>
                </div>
                <button type="button" class="deleteConfirm" type="button">退会</button>
                <button type="button" class="cancel" type="button">キャンセル</button>
            </form>
            `, "text/html").body.children[0]);

            for (const child of childrenData) {
                const datasElement = formElement.querySelector(".data-container").appendChild(new DOMParser().parseFromString(`<div class="datas"><div>${child.name}</div></div>`, "text/html").body.children[0]);
                for (const currency of child.currencies) {
                    datasElement.appendChild(new DOMParser().parseFromString(`
                    <div data-currency="${currency.id}">
                        <div class="left">
                            ${currency.icon !== null ? `<img src="/assets/images/${currency.icon}">` : ""}
                            <span class="name">${currency.name}</span>
                        </div>
                        <div class="right">
                            <span class="value">${currency.value}</span>
                            <span class="unit">${currency.unit}</span>
                        </div>
                    </div>
                    `, "text/html").body.children[0]);
                }
                datasElement.appendChild(new DOMParser().parseFromString(`
                <div>
                    <div class="left">ごほうび・お手伝いデータ</div>
                    <div class="right">${child.products.length}&nbsp;件</div>
                </div>
                `, "text/html").body.children[0]);
            }

            formElement.querySelector("button.deleteConfirm").onclick = async () => {
                await changeEasyLogin(false);
                await customFetch("/api/web/accounts/" + accountData.id, {method: "DELETE"});
                location.href = "../";
            };
            formElement.querySelector("button.cancel").onclick = () => ShowSection.childList();

        },
        childCreate: function() {
            if (document.querySelector("section.childCreate.hide")) document.querySelector("section.childCreate").remove();

            const childCreate = document.body.appendChild(new DOMParser().parseFromString(`
            <section class="childCreate hide" style="display: none;"></section>
            `, "text/html").body.children[0]);

            GenerateSharedParts.back(childCreate, "子どもアカウント一覧 へ戻る", () => ShowSection.childList());

            const formElement = childCreate.appendChild(new DOMParser().parseFromString(`
            <form>
                <h2>子どもアカウント作成</h2>
                <p>新しい子どもアカウントを作成します。</p>
                <input type="text" name="name" autocomplete="name" placeholder="名前">
                <input type="password" name="password" autocomplete="new-password" placeholder="パスワード">
                <input type="text" name="currency_name" autocomplete="name" placeholder="通貨名（例：〇〇ポイント）">
                <input type="text" name="currency_unit" autocomplete="name" placeholder="通貨単位（例：pt）">
                <button type="submit">作成</button>
            </form>
            `, "text/html").body.children[0]);
            formElement.onsubmit = async (event) => {
                event.preventDefault();
                const name = formElement.name.value;
                const password = formElement.password.value;
                const currency_name = formElement.currency_name.value;
                const currency_unit = formElement.currency_unit.value;
                if (name === "" || password === "") {
                    Toast.add("名前とパスワードを指定してください。", Toast.STATUS_ERROR);
                    return;
                }
                if ((await customFetch(`/api/web/accounts/canuse/${formElement.name.value}`)).status === 403) {
                    formElement.name.classList.add("error");
                    Toast.add("その名前は既に使用されています。", Toast.STATUS_ERROR);
                } else {
                    await customFetch("/api/web/accounts/" + accountData.id + "/children", {
                        method: "POST",
                        body: JSON.stringify({name, password, currency_name, currency_unit})
                    });
                    if (isEnabledEasyLogin()) {
                        await changeEasyLogin(false);
                        await changeEasyLogin(true);
                    }
                    await generateAllSection();
                    ShowSection.childList();
                }
            }
        },
        childConfig: function() {
            Array.from(document.querySelectorAll("section.childConfig.hide")).map(element => element.remove());

            for (const child of childrenData) {
                const childConfig = document.body.appendChild(new DOMParser().parseFromString(`
                <section class="childConfig hide" style="display: none;" data-account="${child.id}"></section>
                `, "text/html").body.children[0]);

                GenerateSharedParts.back(childConfig, "子どもアカウント一覧 へ戻る", ShowSection.childList);
                GenerateSharedParts.name(childConfig, child);
                GenerateSharedParts.color(childConfig, child);
                GenerateSharedParts.currencies(childConfig, child, true);
                GenerateSharedParts.requests(childConfig, child, true, "childConfig");

                const buttonsElement = childConfig.appendChild(new DOMParser().parseFromString(`
                <div class="buttons">
                    <button type="button" class="supportConfig">お手伝い設定</button>
                    <p class="description">お手伝いの設定や削除</p>
                    <button type="button" class="rewardConfig">ごほうび設定</button>
                    <p class="description">ごほうびの設定や削除</p>
                    <button type="button" class="currencyConfig">通貨設定</button>
                    <p class="description">アカウントの通貨の追加・変更・削除やポイント付与・剥奪</p>
                    <button type="button" class="gachaConfig">ガチャ設定</button>
                    <p class="description">ガチャの有効・無効の設定や景品などの設定</p>
                    <button type="button" class="accountConfig">アカウント設定</button>
                    <p class="description">アカウントの名前・パスワードなどの設定や削除</p>
                    <button type="button" class="transactions">履歴</button>
                    <p class="description">ポイント増減の履歴の確認</p>
                </div>
                `, "text/html").body.children[0]);
                buttonsElement.querySelector("button.rewardConfig").onclick = () => ShowSection.childRewardConfig(child.id);
                buttonsElement.querySelector("button.supportConfig").onclick = () => ShowSection.childSupportConfig(child.id);
                buttonsElement.querySelector("button.gachaConfig").onclick = () => ShowSection.childGachaConfig(child.id);
                buttonsElement.querySelector("button.currencyConfig").onclick = () => ShowSection.childCurrencyConfig(child.id);
                buttonsElement.querySelector("button.accountConfig").onclick = () => ShowSection.childAccountConfig(child.id);
                buttonsElement.querySelector("button.transactions").onclick = () => ShowSection.childTransactions(child.id);
            }
        },
        childAccountConfig: function() {
            Array.from(document.querySelectorAll("section.childAccountConfig.hide")).map(element => element.remove());

            for (const child of childrenData) {
                const childAccountConfig = document.body.appendChild(new DOMParser().parseFromString(`
                <section class="childAccountConfig hide" style="display: none;" data-account="${child.id}"></section>
                `, "text/html").body.children[0]);

                GenerateSharedParts.back(childAccountConfig, `アカウントページへ戻る`, () => ShowSection.childConfig(child.id));

                const formElement = childAccountConfig.appendChild(new DOMParser().parseFromString(`
                <form>
                    <h2>${child.name}&nbsp;さんのアカウント設定</h2>
                    <p>子どもアカウントの情報を変更できます。</p>
                </form>
                `, "text/html").body.children[0]);

                GenerateSharedParts.name(formElement, child);

                const buttonsElement = formElement.appendChild(new DOMParser().parseFromString(`
                <div class="buttons">
                    <button type="button" class="passwordChange">パスワード変更</button>
                    <button type="button" class="delete">アカウント削除</button>
                </div>
                `, "text/html").body.children[0]);
                buttonsElement.querySelector("button.passwordChange").onclick = () => ShowSection.childPasswordConfig(child.id);
                buttonsElement.querySelector("button.delete").onclick = () => ShowSection.childDelete(child.id);
            }
        },
        childPasswordConfig: function() {
            Array.from(document.querySelectorAll("section.childPasswordConfig.hide")).map(element => element.remove());

            for (const child of childrenData) {
                const childPasswordConfig = document.body.appendChild(new DOMParser().parseFromString(`
                <section class="childPasswordConfig hide" style="display: none;" data-account="${child.id}"></section>
                `, "text/html").body.children[0]);

                GenerateSharedParts.back(childPasswordConfig, `アカウント設定へ戻る`, () => ShowSection.childAccountConfig(child.id));

                const formElement = childPasswordConfig.appendChild(new DOMParser().parseFromString(`
                <form>
                    <h2>${child.name}&nbsp;さんのパスワードを変更</h2>
                    <p>${child.name}&nbsp;さんのパスワードを変更します。</p>
                    <input type="text" autocomplete="username" value="" style="display: none;">
                    <input type="password" name="new_password" placeholder="新しいパスワード" autocomplete="new-password">
                    <input type="password" name="re_new_password" placeholder="新しいパスワードを再入力" autocomplete="new-password">
                    <button type="submit">パスワードを変更</button>
                </form>
                `, "text/html").body.children[0]);
                formElement.onsubmit = async (event) => {
                    event.preventDefault();

                    if (event.target.new_password.value !== event.target.re_new_password.value) {
                        Toast.add("再入力されたパスワードが違います。", Toast.STATUS_ERROR);
                        return;
                    }
                    if (event.target.new_password.value === "") {
                        Toast.add("新規パスワードが空です。", Toast.STATUS_ERROR);
                        return;
                    }

                    const newPassword = event.target.new_password.value;
                    await customFetch("/api/web/accounts/" + child.id, {
                        method: "PATCH",
                        body: JSON.stringify({
                            type: "password",
                            value: newPassword
                        })
                    });
                    Toast.add("パスワードを変更しました。", Toast.STATUS_SUCCESS);
                };
            }
        },
        childDelete: function() {
            Array.from(document.querySelectorAll("section.childDelete.hide")).map(element => element.remove());

            for (const child of childrenData) {
                const childDelete = document.body.appendChild(new DOMParser().parseFromString(`
                <section class="childDelete hide" style="display: none;" data-account="${child.id}"></section>
                `, "text/html").body.children[0]);

                GenerateSharedParts.back(childDelete, `アカウント設定へ戻る`, () => ShowSection.childAccountConfig(child.id));

                const formElement = childDelete.appendChild(new DOMParser().parseFromString(`
                <form>
                    <h2>${child.name}&nbsp;さんのアカウントを削除</h2>
                    <p>${child.name}&nbsp;さんのアカウントを削除します。</p>
                    <div class="warning-box">
                        <p>${child.name}&nbsp;さんのアカウントを削除すると、${child.name}&nbsp;さんのアカウントの、以下のデータを含む全てのデータが閲覧・編集できなくなります。</p>
                        <div class="data-container"></div>
                        <p>この操作は元に戻すことができません。</p>
                        <p>本当にアカウントを削除してもよろしいですか？</p>
                    </div>
                    <button type="button" class="deleteConfirm" type="button">削除</button>
                    <button type="button" class="cancel" type="button">キャンセル</button>
                </form>
                `, "text/html").body.children[0]);
                GenerateSharedParts.currencies(formElement.querySelector(".data-container"), child);
                formElement.querySelector(".data-container").appendChild(new DOMParser().parseFromString(`
                <div class="datas">
                    <div>
                        <div class="left">ごほうび・お手伝いデータ</div>
                        <div class="right">${child.products.length}&nbsp;件</div>
                    </div>
                </div>
                `, "text/html").body.children[0]);

                formElement.querySelector("button.deleteConfirm").onclick = async () => {
                    await customFetch("/api/web/accounts/" + child.id, {method: "DELETE"});
                    if (isEnabledEasyLogin()) {
                        await changeEasyLogin(false);
                        await changeEasyLogin(true);
                    }
                    Toast.add(`${child.name} を削除しました。`, Toast.STATUS_SUCCESS);
                    await generateAllSection();
                    ShowSection.childList();
                };
                formElement.querySelector("button.cancel").onclick = () => ShowSection.childAccountConfig(child.id);
            }
        },
        childCurrencyConfig: function() {
            Array.from(document.querySelectorAll("section.childCurrencyConfig.hide")).map(element => element.remove());

            for (const child of childrenData) {
                const childCurrencyConfig = document.body.appendChild(new DOMParser().parseFromString(`
                <section class="childCurrencyConfig hide" style="display: none;" data-account="${child.id}"></section>
                `, "text/html").body.children[0]);

                GenerateSharedParts.back(childCurrencyConfig, "アカウントページ へ戻る", () => ShowSection.childConfig(child.id));

                const formElement = childCurrencyConfig.appendChild(new DOMParser().parseFromString(`
                <form>
                    <h2>${child.name}&nbsp;さんの通貨一覧</h2>
                    ${enableIcon ? "<p>アイコンをタップするとアイコンが編集できます。</p>" : ""}
                    <div class="border-box">
                        <button type="button" class="addCurrency">
                            ${plusIcon}
                            通貨を作成
                        </button>
                    </div>
                    <div class="datas-big border-box"></div>
                </form>
                `, "text/html").body.children[0]);
                formElement.querySelector("button.addCurrency").onclick = () => ShowSection.childAddCurrency(child.id);
                const currenciesElement = formElement.querySelector("div.datas-big");

                for (const currency of child.currencies) {
                    const currencyElement = currenciesElement.appendChild(new DOMParser().parseFromString(`
                    <div data-currency="${currency.id}">
                        <div class="left">
                            <div class="icon icon-changeable">
                                <img src="/assets/images/${currency.icon !== null ? currency.icon : "empty.png"}">
                                <div class="overlay">変更</div>
                            </div>
                            <div class="information">
                                <div class="name">
                                    <input type="text" id="currency-name-${currency.id}" placeholder="${currency.name}" value="${currency.name}">
                                    <label for="currency-name-${currency.id}">${inputIcon}</label>
                                </div>
                                <div class="value">
                                    <span>${currency.value}</span>
                                    <div class="unit">
                                        <input type="text" id="currency-unit-${currency.id}" placeholder="${currency.unit}" value="${currency.unit}">
                                        <label for="currency-unit-${currency.id}">${inputIcon}</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="right">
                            <button type="button" class="blank delete">
                                ${crossIcon}
                            </button>
                        </div>
                    </div>
                    `, "text/html").body.children[0]);
                    currencyElement.querySelector(`#currency-name-${currency.id}`).onchange = textValidator(async (element) => {
                        await customFetch("/api/web/accounts/" + child.id + "/currencies/" + currency.id, {
                            method: "PATCH",
                            body: JSON.stringify({
                                type: "name",
                                value: element.value
                            })
                        });
                        await generateAllSection();
                    }, 256);
                    currencyElement.querySelector(`#currency-unit-${currency.id}`).onchange = textValidator(async (element) => {
                        await customFetch("/api/web/accounts/" + child.id + "/currencies/" + currency.id, {
                            method: "PATCH",
                            body: JSON.stringify({
                                type: "unit",
                                value: element.value
                            })
                        });
                        await generateAllSection();
                    }, 64);
                    currencyElement.querySelector(`button.delete`).onclick = async () => {
                        if (child.currencies.length === 1) {
                            Toast.add("通貨を全て削除することはできません。", Toast.STATUS_ERROR);
                            return;
                        }
                        if (await Dialog.delete(`通貨&nbsp;${currency.name}&nbsp;を削除します。<br>よろしいですか？`)) {
                            await customFetch("/api/web/accounts/" + child.id + "/currencies/" + currency.id, {method: "DELETE"});
                            document.querySelector("section:not(.hide)").classList.add("hide");
                            await wait(250);
                            await generateAllSection();
                            ShowSection.childCurrencyConfig(child.id);
                        }
                    };
                    if (enableIcon) {
                        currencyElement.querySelector(".overlay").onclick = async () => {
                            await Dialog.icon(child, async (file) => {
                                await customFetch("/api/web/accounts/" + child.id + "/currencies/" + currency.id, {method: "PATCH", body: JSON.stringify({
                                    type: "icon",
                                    value: file
                                })});
                            }, "childCurrencyConfig", presetIcons);
                        };
                    }
                }
            }
        },
        childAddCurrency: function() {
            Array.from(document.querySelectorAll("section.childAddCurrency.hide")).map(element => element.remove());

            for (const child of childrenData) {
                const childAddCurrency = document.body.appendChild(new DOMParser().parseFromString(`
                <section class="childAddCurrency hide" style="display: none;" data-account="${child.id}"></section>
                `, "text/html").body.children[0]);

                GenerateSharedParts.back(childAddCurrency, "通貨設定 へ戻る", () => ShowSection.childCurrencyConfig(child.id));

                const formElement = childAddCurrency.appendChild(new DOMParser().parseFromString(`
                <form>
                    <h2>新規通貨作成</h2>
                    <p>${child.name}&nbsp;さんに対して新しい通貨を作成します。</p>
                    <input type="text" name="name" placeholder="名前">
                    <input type="text" name="unit" placeholder="単位">
                    <button type="submit">作成</button>
                </form>
                `, "text/html").body.children[0]);
                formElement.onsubmit = async (event) => {
                    event.preventDefault();
                    const name = formElement.name.value;
                    const unit = formElement.unit.value;
                    if (name === "" || unit === "") {
                        Toast.add("名前と単位を指定してください。", Toast.STATUS_ERROR);
                        return;
                    }
                    await customFetch("/api/web/accounts/" + child.id + "/currencies", {
                        method: "POST",
                        body: JSON.stringify({name, unit})
                    });
                    await generateAllSection();
                    ShowSection.childCurrencyConfig(child.id);
                }
            }
        },
        childSupportConfig: function() {
            Array.from(document.querySelectorAll("section.childSupportConfig.hide")).map(element => element.remove());

            for (const child of childrenData) {
                GenerateSharedParts.productConfig(document.body, child, "childSupportConfig", "お手伝い", -1, "childAddSupport", [
                    "/assets/images/nikuman_sd.png"
                ], false);
            }
        },
        childAddSupport: function() {
            Array.from(document.querySelectorAll("section.childAddSupport.hide")).map(element => element.remove());

            for (const child of childrenData) {
                GenerateSharedParts.productAdd(document.body, child, "childAddSupport", "お手伝い", -1, "childSupportConfig");
            }
        },
        childRewardConfig: function() {
            Array.from(document.querySelectorAll("section.childRewardConfig.hide")).map(element => element.remove());

            for (const child of childrenData) {
                GenerateSharedParts.productConfig(document.body, child, "childRewardConfig", "ごほうび", 1, "childAddReward", [
                    "/assets/images/nikuman_sd.png"
                ], true);
            }
        },
        childAddReward: function() {
            Array.from(document.querySelectorAll("section.childAddReward.hide")).map(element => element.remove());

            for (const child of childrenData) {
                GenerateSharedParts.productAdd(document.body, child, "childAddReward",  "ごほうび", 1, "childRewardConfig");
            }
        },
        childTransactions: async function() {
            Array.from(document.querySelectorAll("section.childTransactions.hide")).map(element => element.remove());

            for (const child of childrenData) {
                const childTransactions = document.body.appendChild(new DOMParser().parseFromString(`
                <section class="childTransactions hide" style="display: none;" data-account="${child.id}"></section>
                `, "text/html").body.children[0]);

                GenerateSharedParts.back(childTransactions, `アカウント設定へ戻る`, () => ShowSection.childConfig(child.id));

                const transactionsElement = childTransactions.appendChild(new DOMParser().parseFromString(`
                <div class="transactions">
                </div>
                `, "text/html").body.children[0]);
            }
        },
        childGachaConfig: async function() {
            Array.from(document.querySelectorAll("section.childGachaConfig.hide")).map(element => element.remove());

            for (const child of childrenData) {
                const childGachaConfig = document.body.appendChild(new DOMParser().parseFromString(`
                <section class="childGachaConfig hide" style="display: none;" data-account="${child.id}"></section>
                `, "text/html").body.children[0]);

                GenerateSharedParts.back(childGachaConfig, "アカウントページへ戻る", () => ShowSection.childConfig(child.id));

                const formElement = childGachaConfig.appendChild(new DOMParser().parseFromString(`
                <form>
                    <h2>${child.name}&nbsp;さんのガチャ設定</h2>
                    <p>${child.name}&nbsp;さんのガチャの設定を変更します。</p>
                </form>
                `, "text/html").body.children[0]);

                formElement.appendChild(new DOMParser().parseFromString(`
                    <div class="can-toggle gacha-enable-config">
                        <input id="gacha-enable-${child.id}" type="checkbox" ${child.can_play_gacha ? "checked" : ""}>
                        <label for="gacha-enable-${child.id}">
                            <div class="can-toggle__label-text">ガチャを有効にする</div>
                            <div class="can-toggle__switch" data-checked="On" data-unchecked="Off"></div>
                        </label>
                    </div>
                `, "text/html").body.children[0]).querySelector(`#gacha-enable-${child.id}`).onchange = async (event) => {
                    event.target.disabled = true;
                    await customFetch("/api/web/accounts/" + child.id, {
                        method: "PATCH",
                        body: JSON.stringify({
                            type: "can_play_gacha",
                            value: event.target.checked
                        })
                    });
                    Array.from(formElement.querySelectorAll(".config")).map(e => e.style.display = formElement.querySelector(`#gacha-enable-${child.id}`).checked ? "block" : "none");
                    event.target.disabled = false;
                };

                formElement.appendChild(new DOMParser().parseFromString(`<div class="config prize-config"><div class="prizes"></div><div class="config"></div></div>`, "text/html").body.children[0]);
                const addButton = formElement.querySelector(".prize-config").appendChild(new DOMParser().parseFromString(`
                <button type="button" class="add">
                    ${plusIcon}
                    景品を作成
                </button>
                `, "text/html").body.children[0]);
                addButton.onclick = () => ShowSection.childAddPrize(child.id);

                formElement.querySelector(".prize-config").style.display = formElement.querySelector(`input[type="checkbox"]`).checked ? "block" : "none";

                const gachaLimitConfig = formElement.appendChild(new DOMParser().parseFromString(`
                    <div class="config">
                        <div class="can-toggle">
                            <input id="gacha-limit-${child.id}" type="checkbox" ${child.can_play_gacha ? "checked" : ""}>
                            <label for="gacha-limit-${child.id}">
                                <div class="can-toggle__label-text">1日のガチャ回数を制限する</div>
                                <div class="can-toggle__switch" data-checked="On" data-unchecked="Off"></div>
                            </label>
                        </div>
                        <label class="gacha-limit-config gacha-limit-value">
                            1日に<input type="number" value="${child.gacha_limit_per_day}" placeholder="1" min="1" max="100">回まで
                        </label>
                        <p class="gacha-limit-config today-count">今日は<span class="today-count-value"></span>回ガチャをプレイしました</p>
                        <button type="button" class="gacha-limit-config gacha-count-reset">
                            1日のガチャ可能回数制限をリセットする
                        </button>
                    </div>
                `, "text/html").body.children[0]);
                gachaLimitConfig.querySelector(`#gacha-limit-${child.id}`).checked = child.gacha_limit_per_day !== 0;
                Array.from(gachaLimitConfig.querySelectorAll(".gacha-limit-config")).map(e => e.style.display = child.gacha_limit_per_day === 0 ? "none" : "");
                if (child.gacha_limit_per_day === 0) gachaLimitConfig.querySelector(`input[type="number"]`).value = 1;
                gachaLimitConfig.querySelector(`#gacha-limit-${child.id}`).onchange = async (event) => {
                    event.target.disabled = true;
                    await customFetch("/api/web/accounts/" + child.id, {
                        method: "PATCH",
                        body: JSON.stringify({
                            type: "gacha_limit_per_day",
                            value: event.target.checked ? 1 : 0
                        })
                    });
                    Array.from(gachaLimitConfig.querySelectorAll(".gacha-limit-config")).map(e => e.style.display = event.target.checked ? "" : "none");
                    event.target.disabled = false;
                };
                gachaLimitConfig.querySelector(".gacha-count-reset").onclick = async () => {
                    await customFetch("/api/web/accounts/" + child.id + "/gacha", {method: "DELETE"});
                    gachaLimitConfig.querySelector(".today-count-value").textContent = "0";
                    Toast.add("1日のガチャ可能回数制限をリセットしました。", Toast.STATUS_SUCCESS);
                };
                gachaLimitConfig.querySelector(`input[type="number"]`).onchange = async (event) => {
                    await customFetch("/api/web/accounts/" + child.id, {
                        method: "PATCH",
                        body: JSON.stringify({
                            type: "gacha_limit_per_day",
                            value: event.target.value
                        })
                    });
                };

                Array.from(formElement.querySelectorAll(".config")).map(e => e.style.display = formElement.querySelector(`#gacha-enable-${child.id}`).checked ? "block" : "none");
                Array.from(formElement.querySelectorAll(".gacha-limit-config")).map(e => e.style.display = formElement.querySelector(`#gacha-limit-${child.id}`).checked ? "" : "none");
            }
        },
        childAddPrize: function() {
            Array.from(document.querySelectorAll("section.childAddPrize.hide")).map(element => element.remove());

            for (const child of childrenData) {
                const childAddPrize = document.body.appendChild(new DOMParser().parseFromString(`
                <section class="childAddPrize hide" style="display: none;" data-account="${child.id}"></section>
                `, "text/html").body.children[0]);

                GenerateSharedParts.back(childAddPrize, `ガチャ設定 へ戻る`, () => ShowSection.childGachaConfig(child.id));

                const formElement = childAddPrize.appendChild(new DOMParser().parseFromString(`
                <form>
                    <h2>新規ガチャ景品作成</h2>
                    <p>${child.name}&nbsp;さんに対して新しいガチャ景品を作成します。</p>
                    <input type="text" class="name" placeholder="名前">
                    <div class="label-group">
                        <input type="number" class="weight" placeholder="個数の比率" value="1" min="1" max="99">個入れる
                    </div>
                    <button type="submit">作成</button>
                </form>
                `, "text/html").body.children[0]);
                formElement.onsubmit = async (event) => {
                    event.preventDefault();
                    const name = formElement.querySelector(`input.name`).value;
                    const weight = formElement.querySelector("input.weight").value;
                    if (name === "" || weight === "" || weight <= 0) {
                        Toast.add("名前と金額を指定してください。", Toast.STATUS_ERROR);
                        return;
                    }
                    await customFetch("/api/web/accounts/" + child.id + "/prizes", {
                        method: "POST",
                        body: JSON.stringify({name, weight: parseInt(weight)})
                    });
                    await generateAllSection();
                    ShowSection.childGachaConfig(child.id);
                }
            }
        }
    };

    /* セクション表示関数群 */
    const ShowSection = {
        childList: () => _showSection("childList"),
        easyLogin: () => _showSection("easyLogin"),
        passwordConfig: () => _showSection("passwordConfig"),
        deleteSection: () => _showSection("deleteSection"),
        childCreate: () => _showSection("childCreate"),
        childConfig: childId => {
            Color.setDisplayColor(childrenData.filter(a => a.id === childId)[0].color);
            _showSection("childConfig", {"account": childId});
        },
        childAccountConfig: childId => _showSection("childAccountConfig", {"account": childId}),
        childPasswordConfig: childId => _showSection("childPasswordConfig", {"account": childId}),
        childDelete: childId => _showSection("childDelete", {"account": childId}),
        childCurrencyConfig: childId => _showSection("childCurrencyConfig", {"account": childId}),
        childAddCurrency: childId => _showSection("childAddCurrency", {"account": childId}),
        childSupportConfig: childId => _showSection("childSupportConfig", {"account": childId}),
        childAddSupport: childId => _showSection("childAddSupport", {"account": childId}),
        childRewardConfig: childId => _showSection("childRewardConfig", {"account": childId}),
        childAddReward: childId => _showSection("childAddReward", {"account": childId}),
        childTransactions: async childId => {
            const transactionsElement = document.querySelector(`section.childTransactions[data-account="${childId}"]`).querySelector(".transactions");
            Array.from(transactionsElement.children).map(e => e.remove());

            const apiResult = (await customFetch("/api/web/accounts/" + childId + "/transactions")).body;

            if (apiResult.transactions.length !== 0) {
                for (const transaction of apiResult.transactions) {
                    const currencyData = apiResult.account.currencies.filter(c => c.id.toString() === transaction.currency)[0];
                    var reason = "不明";
                    if (transaction.reason === "BUY") {
                        reason = transaction.reason_detail;
                    } else if (transaction.reason === "CONFISCATION") {
                        reason = "ポイント増減" + (transaction.reason_detail === null ? "" : `：${transaction.reason_detail}`);
                    }
                    transactionsElement.appendChild(new DOMParser().parseFromString(`
                        <div data-transaction="${transaction.id}">
                            <img src="/assets/images/${currencyData.icon === null ? "empty.png" : currencyData.icon}">
                            <div>
                                <span>${reason}</span>
                                <span>${transaction.value < 0 ? transaction.value : "+" + transaction.value}&nbsp;${currencyData.unit}</span>
                                <span>${transaction.transacted_at}</span>
                            </div>
                        </div>
                    `, "text/html").body.children[0]);
                }
            } else {
                transactionsElement.appendChild(new DOMParser().parseFromString(`
                    <div>
                        履歴がありません。
                    </div>
                `, "text/html").body.children[0]);
            }

            _showSection("childTransactions", {"account": childId})
        },
        childGachaConfig: async childId => {
            const childGachaConfig = document.querySelector(`section.childGachaConfig[data-account="${childId}"]`);
            const prizesElement = childGachaConfig.querySelector(".prizes");
            Array.from(prizesElement.children).map(e => e.remove());

            for (const prize of (await customFetch("/api/web/accounts/" + childId + "/prizes")).body.prizes) {
                const prizeElement = prizesElement.appendChild(new DOMParser().parseFromString(`
                <div class="prize">
                    <input type="text" placeholder="名前" value="${prize.name}">
                    のガチャ玉を
                    <input type="number" placeholder="個数の比率" value="${prize.weight}" min="1" max="50">
                    個入れる
                    <button type="button" class="blank delete">${crossIcon}</button>
                </div>
                `, "text/html").body.children[0]);
                prizeElement.querySelector("input[type=\"text\"]").onchange = textValidator(async (element) => {
                    await customFetch("/api/web/accounts/" + childId + "/prizes/" + prize.id, {
                        method: "PATCH",
                        body: JSON.stringify({
                            type: "name",
                            value: element.value
                        })
                    });
                }, 64);
                prizeElement.querySelector("input[type=\"number\"]").onchange = textValidator(async (element) => {
                    await customFetch("/api/web/accounts/" + childId + "/prizes/" + prize.id, {
                        method: "PATCH",
                        body: JSON.stringify({
                            type: "weight",
                            value: parseInt(element.value)
                        })
                    });
                }, 2);
                prizeElement.querySelector("button.delete").onclick = async () => {
                    if (await Dialog.delete(`ガチャ景品&nbsp;${prize.name}&nbsp;を削除します。<br>よろしいですか？`)) {
                        await customFetch("/api/web/accounts/" + childId + "/prizes/" + prize.id, {method: "DELETE"});
                        document.querySelector("section:not(.hide)").classList.add("hide");
                        await wait(250);
                        await generateAllSection();
                        ShowSection.childGachaConfig(childId);
                    }
                };
            }

            childGachaConfig.querySelector(".today-count-value").textContent = (await customFetch("/api/web/accounts/" + childId + "/gacha")).body.today_count;

            _showSection("childGachaConfig", {"account": childId});
        },
        childAddPrize: childId => _showSection("childAddPrize", {"account": childId})
    };

    async function generateAllSection() {
        const apiResult = (await customFetch("/api/web/accounts/" + accountId + "/children")).body;
        accountData = apiResult.parent;
        childrenData = apiResult.children;
        Object.values(GenerateSection).map(generate => generate());
    }

    if (accountId !== "") {
        await generateAllSection();
        ShowSection.childList();
    } else {
        const registerBanner = document.body.appendChild(new DOMParser().parseFromString(`
        <div class="registerBanner">
            <div class="container">
                <div class="title">
                    <h3>${new Date().getHours() <= 9 ? "おはようございます！" : (new Date().getHours() >= 18 ? "こんばんは！" : "こんにちは！")}</h3>
                    <p class="count"></p>
                </div>
                <!--<div class="page" data-page="0">
                    <p>テキスト</p>
                    <p>テキスト</p>
                    <p>テキスト</p>
                    <p>テキスト</p>
                    <p>テキスト</p>
                    <p>テキスト</p>
                    <p>テキスト</p>
                </div>
                <div class="page hide" data-page="1" style="display: none;">
                    <p>最後に、上記以外にプリセットを選択してください。</p>
                    <p>今までの設定は保持され、プリセットで選択された設定が追加されます。</p>
                    <form class="preset">
                        <input type="radio" name="preset" id="register-preset-1" value="1">
                        <label for="register-preset-1">
                            <div class="title">小学校低学年用</div>
                            <div class="includes">
                                <ul>
                                    <li>お風呂掃除</li>
                                </ul>
                            </div>
                        </label>
                        <input type="radio" name="preset" id="register-preset-2" value="2">
                        <label for="register-preset-2">
                            <div class="title">小学校中学年用</div>
                        </label>
                        <input type="radio" name="preset" id="register-preset-3" value="3">
                        <label for="register-preset-3">
                            <div class="title">小学校高学年用</div>
                        </label>
                        <input type="radio" name="preset" id="register-preset-0" value="0">
                        <label for="register-preset-0">
                            <div class="title">なし</div>
                        </label>
                    </form>
                </div> -->
                <div class="page" data-page="0">
                    <p>まず、親アカウントの名前とパスワードを入力してください。</p>
                    <form>
                        <input type="text" class="parent_name username" autocomplete="name" placeholder="名前" data-autofocus data-maxlength="64" required>
                        <input type="password" class="parent_password" autocomplete="new-password" placeholder="パスワード" required>
                        <!-- <select class="parent_prefecture" required>
                            <option value="">未指定</option>
                            <option value="北海道">北海道</option>
                            <option value="青森県">青森県</option>
                            <option value="岩手県">岩手県</option>
                            <option value="宮城県">宮城県</option>
                            <option value="秋田県">秋田県</option>
                            <option value="山形県">山形県</option>
                            <option value="福島県">福島県</option>
                            <option value="茨城県">茨城県</option>
                            <option value="栃木県">栃木県</option>
                            <option value="群馬県">群馬県</option>
                            <option value="埼玉県">埼玉県</option>
                            <option value="千葉県">千葉県</option>
                            <option value="東京都">東京都</option>
                            <option value="神奈川県">神奈川県</option>
                            <option value="新潟県">新潟県</option>
                            <option value="富山県">富山県</option>
                            <option value="石川県">石川県</option>
                            <option value="福井県">福井県</option>
                            <option value="山梨県">山梨県</option>
                            <option value="長野県">長野県</option>
                            <option value="岐阜県">岐阜県</option>
                            <option value="静岡県">静岡県</option>
                            <option value="愛知県">愛知県</option>
                            <option value="三重県">三重県</option>
                            <option value="滋賀県">滋賀県</option>
                            <option value="京都府">京都府</option>
                            <option value="大阪府">大阪府</option>
                            <option value="兵庫県">兵庫県</option>
                            <option value="奈良県">奈良県</option>
                            <option value="和歌山県">和歌山県</option>
                            <option value="鳥取県">鳥取県</option>
                            <option value="島根県">島根県</option>
                            <option value="岡山県">岡山県</option>
                            <option value="広島県">広島県</option>
                            <option value="山口県">山口県</option>
                            <option value="徳島県">徳島県</option>
                            <option value="香川県">香川県</option>
                            <option value="愛媛県">愛媛県</option>
                            <option value="高知県">高知県</option>
                            <option value="福岡県">福岡県</option>
                            <option value="佐賀県">佐賀県</option>
                            <option value="長崎県">長崎県</option>
                            <option value="熊本県">熊本県</option>
                            <option value="大分県">大分県</option>
                            <option value="宮崎県">宮崎県</option>
                            <option value="鹿児島県">鹿児島県</option>
                            <option value="沖縄県">沖縄県</option>
                        </select> -->
                    </form>
                    <div>
                        <p>この名前はログインする時に必要です。</p>
                        <p>入力する名前はニックネームも可能です。</p>
                        <p>また、子どもアカウントごとに親の表示名を変更することはできません。</p>
                    </div>
                </div>
                <div class="page hide" data-page="1" style="display: none;">
                    <p>次に、子どもアカウントの名前とパスワードを入力してください。</p>
                    <form>
                        <input type="text" class="child_name username" autocomplete="name" placeholder="名前" data-autofocus data-maxlength="64" required>
                        <input type="password" class="child_password" autocomplete="new-password" placeholder="パスワード" required>
                        <div class="can-toggle easy-login-config">
                            <input id="easy-login" type="checkbox" checked>
                            <label for="easy-login">
                                <div class="can-toggle__label-text">かんたんログインを有効にする</div>
                                <div class="can-toggle__switch" data-checked="On" data-unchecked="Off"></div>
                            </label>
                        </div>
                    </form>
                    <div>
                        <p>入力する名前はニックネームも可能です。</p>
                        <p>2人目以降の子どもアカウントは、ログイン後に追加できます。</p>
                        <p>かんたんログインを有効にすると、<b>有効にした端末でのみ</b>、子どもは名前とパスワードなしでログインできます。</p>
                    </div>
                </div>
                <div class="page hide" data-page="2" style="display: none;">
                    <p>最初の通貨（ポイント）を作成してみましょう。</p>
                    <form>
                        通貨名<input type="text" class="currency_name" placeholder="通貨名" data-maxlength="256" autocomplete="off" required>
                        単位<input type="text" class="currency_unit" value="ポイント" placeholder="単位" data-maxlength="64" autocomplete="off" required>
                    </form>
                    <div>
                        <p>この通貨は、子供にしてほしい「お手伝い」の報酬や、親がしてあげる「ごほうび」の代金として使用される仮想的な通貨です。</p>
                        <p>この項目は、ログイン後に追加・設定変更・削除ができます。</p>
                    </div>
                </div>
                <div class="page hide" data-page="3" style="display: none;">
                    <p>してほしいお手伝いを選択してみましょう。</p>
                    <!-- 「おてつだい　がんばるます」 -->
                    <form class="products">
                        <label>
                            <input type="checkbox" class="support">
                            <div>
                                <span>帰ってきたら靴を揃えて手を洗う</span>
                                <div class="cost">
                                    <input type="number" value="10"><span class="currency_unit"></span>
                                </div>
                            </div>
                        </label>
                        <label>
                            <input type="checkbox" class="support">
                            <div>
                                <span>帰宅後にすぐ宿題をやる</span>
                                <div class="cost">
                                    <input type="number" value="20"><span class="currency_unit"></span>
                                </div>
                            </div>
                        </label>
                        <label>
                            <input type="checkbox" class="support">
                            <div>
                                <span>風呂掃除</span>
                                <div class="cost">
                                    <input type="number" value="30"><span class="currency_unit"></span>
                                </div>
                            </div>
                        </label>
                        <label>
                            <input type="checkbox" class="support">
                            <div>
                                <span>皿を洗う</span>
                                <div class="cost">
                                    <input type="number" value="30"><span class="currency_unit"></span>
                                </div>
                            </div>
                        </label>
                        <label>
                            <input type="checkbox" class="support">
                            <div>
                                <span>毎朝検温する</span>
                                <div class="cost">
                                    <input type="number" value="10"><span class="currency_unit"></span>
                                </div>
                            </div>
                        </label>
                        <label>
                            <input type="checkbox" class="support custom">
                            <div>
                                <span>カスタム</span>
                                <div class="cost">
                                    <input type="text" placeholder="名前" data-maxlength="256"><input type="number" value="10"><span class="currency_unit"></span>
                                </div>
                            </div>
                        </label>
                    </form>
                    <div>
                        <p>この項目は、ログイン後に追加・設定変更・削除ができます。</p>
                    </div>
                </div>
                <div class="page hide" data-page="4" style="display: none;">
                    <p>ポイントで交換できるごほうびを選択してみましょう。</p>
                    <!-- 「おとのでないピストル　ほしい」 -->
                    <form class="products">
                        <label>
                            <input type="checkbox" class="reward">
                            <div>
                                <span>一緒に遊ぶ</span>
                                <div class="cost">
                                    <input type="number" value="10"><span class="currency_unit"></span>
                                </div>
                            </div>
                        </label>
                        <label>
                            <input type="checkbox" class="reward custom">
                            <div>
                                <span>カスタム</span>
                                <div class="cost">
                                    <input type="text" placeholder="名前" data-maxlength="256"><input type="number" value="10"><span class="currency_unit"></span>
                                </div>
                            </div>
                        </label>
                    </form>
                    <div>
                        <p>この項目は、ログイン後に追加・設定変更・削除ができます。</p>
                    </div>
                </div>
                <div class="buttons">
                    <button type="button" class="prevButton">
                        <svg width="16" height="16" viewBox="0 0 16 16.000001" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:svg="http://www.w3.org/2000/svg">
                            <path d="M 4.7932297,2.6471197 10.146111,8.0000002 4.7932297,13.352881" />
                        </svg>
                        戻る
                    </button>
                    <button type="button" class="nextButton">
                        進む
                        <svg width="16" height="16" viewBox="0 0 16 16.000001" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:svg="http://www.w3.org/2000/svg">
                            <path d="M 4.7932297,2.6471197 10.146111,8.0000002 4.7932297,13.352881" />
                        </svg>
                    </button>
                </div>
            </div>
            <div class="loader" style="display: none;">
                <div class="container">
                    <div class="loader"></div>
                </div>
            </div>
        </div>
        `, "text/html").body.children[0]);

        (async function() {
            await new Promise((resolve, reject) => {
                let nowPage = 0;
                registerBanner.querySelector(".count").innerHTML = `(${nowPage + 1}&nbsp;/&nbsp;${registerBanner.querySelectorAll(".page").length})`;
                registerBanner.querySelector(".child_name").onchange = (event) => {
                    registerBanner.querySelector(".currency_name").value = event.target.value + "ポイント";
                };
                registerBanner.querySelector("button.prevButton").onclick = async () => {
                    const prevPage = registerBanner.querySelector(`.page[data-page="${nowPage}"]`);
                    const nextPage = registerBanner.querySelector(`.page[data-page="${nowPage - 1}"]`);

                    if (nowPage !== 0) {
                        nowPage--;
                        registerBanner.querySelector(".count").innerHTML = `(${nowPage + 1}&nbsp;/&nbsp;${registerBanner.querySelectorAll(".page").length})`;

                        if (prevPage) prevPage.classList.add("hide");
                        await wait(250);
                        if (prevPage) prevPage.style.display = "none";
                        if (nextPage) nextPage.style.display = "block";
                        await wait(250);
                        if (nextPage) {
                            if (nextPage.querySelector("[data-autofocus]")) {
                                nextPage.querySelector("[data-autofocus]").focus();
                            }
                        }
                        if (nextPage) nextPage.classList.remove("hide");
                    } else {
                        history.back();
                    }
                };
                registerBanner.querySelector("button.nextButton").onclick = async () => {
                    const prevPage = registerBanner.querySelector(`.page[data-page="${nowPage}"]`);
                    const nextPage = registerBanner.querySelector(`.page[data-page="${nowPage + 1}"]`);

                    Array.from(registerBanner.querySelectorAll("span.currency_unit")).map(e => e.textContent = registerBanner.querySelector("input.currency_unit").value);

                    var canForward = true;
                    if (prevPage.querySelector(".username") && prevPage.querySelector(".username").value !== "") {
                        const username = prevPage.querySelector(".username").value;
                        if ((await customFetch(`/api/web/accounts/canuse/${username}`)).status === 403 || Array.from(registerBanner.querySelectorAll(`.username`)).filter(e => e !== prevPage.querySelector(".username")).map(e => e.value).includes(username)) {
                            prevPage.querySelector(".username").classList.add("error");
                            Toast.add("その名前は既に使用されています。", Toast.STATUS_ERROR);
                            return;
                        }
                    }
                    if (!Array.from(prevPage.querySelectorAll("[data-maxlength]")).every(e => e.value.bytes() <= e.dataset.maxlength)) {
                        Toast.add("入力された文字数が多すぎます。", Toast.STATUS_ERROR);
                        return;
                    }

                    if (Array.from(prevPage.querySelectorAll("[required]")).every(e => e.value !== "") && canForward) {
                        if (nowPage + 1 === registerBanner.querySelectorAll(".page").length) {
                            registerBanner.querySelector(".loader").style.display = "";
                            resolve();
                        } else {
                            Array.from(prevPage.querySelectorAll("[required]")).map(e => e.classList.remove("error"));

                            nowPage++;
                            registerBanner.querySelector(".count").innerHTML = `(${nowPage + 1}&nbsp;/&nbsp;${registerBanner.querySelectorAll(".page").length})`;

                            if (prevPage) prevPage.classList.add("hide");
                            await wait(250);
                            if (prevPage) prevPage.style.display = "none";
                            if (nextPage) nextPage.style.display = "block";
                            await wait(250);
                            if (nextPage) {
                                if (nextPage.querySelector("[data-autofocus]")) {
                                    nextPage.querySelector("[data-autofocus]").focus();
                                }
                            }
                            if (nextPage) nextPage.classList.remove("hide");
                        }
                    } else {
                        Toast.add("必須項目が入力されていません。", Toast.STATUS_ERROR);
                        Array.from(prevPage.querySelectorAll("[required]")).map(e => e.classList.add("error"));
                    }
                };
            });

            registerBanner.querySelector(".container").classList.add("hide");

            var supports = Object.fromEntries(Array.from(registerBanner.querySelectorAll("input.support:not(.custom)")).filter(e => e.checked).map(e => [e.parentElement.querySelector("span").textContent, parseInt(e.parentElement.querySelector("input[type=\"number\"]").value)]).filter(e => e[0] !== ""));
            if (registerBanner.querySelector("input.support.custom:checked")) {
                const checkbox = registerBanner.querySelector("input.support.custom:checked");
                supports[checkbox.parentElement.querySelector("input[type=\"text\"]").value] = parseInt(checkbox.parentElement.querySelector("input[type=\"number\"]").value);
            }
            var rewards = Object.fromEntries(Array.from(registerBanner.querySelectorAll("input.reward:not(.custom)")).filter(e => e.checked).map(e => [e.parentElement.querySelector("span").textContent, parseInt(e.parentElement.querySelector("input[type=\"number\"]").value)]).filter(e => e[0] !== ""));
            if (registerBanner.querySelector("input.reward.custom:checked")) {
                const checkbox = registerBanner.querySelector("input.reward.custom:checked");
                rewards[checkbox.parentElement.querySelector("input[type=\"text\"]").value] = parseInt(checkbox.parentElement.querySelector("input[type=\"number\"]").value);
            }

            await customFetch("/api/web/register", {
                method: "POST",
                body: JSON.stringify({
                    parent_name: registerBanner.querySelector(".parent_name").value,
                    parent_password: registerBanner.querySelector(".parent_password").value,
                    // parent_prefecture: registerBanner.querySelector(".parent_prefecture").value,
                    parent_prefecture: "",
                    child_name: registerBanner.querySelector(".child_name").value,
                    child_password: registerBanner.querySelector(".child_password").value,
                    currency_name: registerBanner.querySelector(".currency_name").value,
                    currency_unit: registerBanner.querySelector(".currency_unit").value,
                    supports,
                    rewards
                })
            });
            await customFetch("/api/web/credential", {method: "POST", body: JSON.stringify({name: registerBanner.querySelector(".parent_name").value, password: registerBanner.querySelector(".parent_password").value})});

            const easyLoginCheck = registerBanner.querySelector(".easy-login-config input");
            if (easyLoginCheck.checked) {
                await changeEasyLogin(true);
            }

            location.reload();

        })();
    }

    await wait(100);
    document.body.classList.add("loaded");
})();