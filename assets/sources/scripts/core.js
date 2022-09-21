setTimeout(() => {
    document.body.classList.add("dialog-ready");
}, 500);

if ("serviceWorker" in navigator) {
    navigator.serviceWorker.register('/worker.js').then(registration => {
        console.log("Service Worker registration successful.");
    }).catch(error => {
        console.error("Service Worker registration failed.", error);
    });
}

String.prototype.bytes = function() {
    return encodeURIComponent(this).replace(/%../g,"x").length;
};

async function customFetch() {
    const response = await fetch(...arguments);
    const responseText = await response.text();
    var responseJson;
    var canUseJson = true;
    try {
        responseJson = JSON.parse(responseText);
    } catch {
        canUseJson = false;
    }
    if (response.ok) {
        if (response.status === 204) {
            console.debug(arguments[0], response.status);
            return {ok: response.ok, status: response.status, body: null};
        } else {
            console.debug(arguments[0], response.status, canUseJson ? responseJson : responseText);
            return {ok: response.ok, status: response.status, body: canUseJson ? responseJson : {}};
        }
    } else {
        if (responseText === "") {
            console.error(arguments[0], response.status);
            return {ok: response.ok, status: response.status, body: null};
        } else {
            console.error(arguments[0], response.status, canUseJson ? responseJson : responseText);
            return {ok: response.ok, status: response.status, body: canUseJson ? responseJson : {}};
        }
    }
}

const childrenLimit = 10;
const enableIcon = true;
const enableIconUpload = true;
const enableIconPreset = true;
const enableProductIcon = false;
const penIcon = `<svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 512 512" xml:space="preserve">
    <g>
        <path d="M494.56,55.774l-38.344-38.328c-23.253-23.262-60.965-23.253-84.226,0l-35.878,35.878l122.563,122.563 l35.886-35.878C517.814,116.747,517.814,79.044,494.56,55.774z"></path>
        <polygon points="0,389.435 0,511.998 122.571,511.998 425.246,209.314 302.691,86.751"></polygon>
    </g>
</svg>`;
const inputIcon = `<svg version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" width="512px" height="512px" viewBox="0 0 512 512" xml:space="preserve">
    <path d="M422.002,6.017C315.33,20.736,213.205,220.861,162.939,313.486c-12.641,23.297,9.422,35.406,22.422,13.125
        c9.344-16.016,32.109-62.5,44.422-60.094c58.797,9.797,90.156-28.547,67.891-52.672c74.797,1.531,111.875-39.609,90.656-64.609
        c22.313,7.063,55.078,6.031,83.766-9.609C533.33,106.22,529.627-8.827,422.002,6.017z"></path>
    <path d="M409.189,207.048c-9.719,9.141-27.031,22.141-41.547,27.813v207.062c-0.016,4.609-1.781,8.531-4.781,11.563
        c-3.031,3-6.953,4.766-11.547,4.781H65.361c-4.594-0.016-8.531-1.781-11.563-4.781c-3-3.031-4.766-6.953-4.781-11.563V155.986
        c0.016-4.594,1.781-8.531,4.781-11.563c3.031-3,6.969-4.766,11.563-4.781h160.391c11.234-17.125,22.734-33.578,34.484-49.016
        H65.361c-17.969-0.016-34.469,7.344-46.219,19.141c-11.781,11.75-19.156,28.25-19.141,46.219v285.937
        c-0.016,17.969,7.359,34.469,19.141,46.234c11.75,11.781,28.25,19.156,46.219,19.141h285.953
        c17.953,0.016,34.453-7.359,46.219-19.141c11.781-11.766,19.156-28.266,19.141-46.234V206.017
        C416.674,206.017,414.002,202.517,409.189,207.048z"></path>
</svg>`;
const plusIcon = `<svg width="16" height="16" viewBox="0 0 16 16" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:svg="http://www.w3.org/2000/svg">
    <path d="M 0.44619524,8 H 15.553805" />
    <path d="M 8,0.44619514 V 15.553805" />
</svg>`;
const crossIcon = `<svg width="16" height="16" viewBox="0 0 16 16" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:svg="http://www.w3.org/2000/svg">
    <path d="M 1.3146602,1.3146601 14.685822,14.685823" />
    <path d="M 14.685823,1.3221599 1.3146602,14.693323" />
</svg>`;
const redCrossIcon = `<svg class="redCross stroke" width="16" height="16" viewBox="0 0 16 16" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:svg="http://www.w3.org/2000/svg">
    <path style="stroke: #990000;" d="M 1.3146602,1.3146601 14.685822,14.685823" />
    <path style="stroke: #990000;" d="M 14.685823,1.3221599 1.3146602,14.693323" />
</svg>`;
const checkIcon = `<svg class="check stroke" width="16" height="16" viewBox="0 0 16 16.000001" version="1.1" xmlns="http://www.w3.org/2000/svg" xmlns:svg="http://www.w3.org/2000/svg">
    <path style="stroke: #007700;" d="M 1.9833874,7.4706159 5.9938328,11.481061 14.016613,3.4582791" />
</svg>`;
const presetIcons = [
    "/assets/images/icons/icon-0.png",
    "/assets/images/icons/icon-1.png",
    "/assets/images/icons/icon-2.png",
    "/assets/images/icons/coin-4.png",
    "/assets/images/icons/coin-0.png",
    "/assets/images/icons/coin-2.png",
    "/assets/images/icons/coin-1.png",
    "/assets/images/icons/coin-3.png",
    "/assets/images/icons/medal-0.png",
    "/assets/images/icons/medal-1.png",
    "/assets/images/icons/medal-2.png",
    "/assets/images/icons/ticket-0.png",
    "/assets/images/icons/ticket-1.png",
    "/assets/images/icons/ticket-2.png",
    "/assets/images/icons/ticket-3.png",
    "/assets/images/icons/ticket-4.png",
    "/assets/images/icons/ticket-5.png",
    "/assets/images/icons/ticket-6.png",
    "/assets/images/icons/ticket-7.png",
    "/assets/images/icons/crystal-l-0.png",
    "/assets/images/icons/crystal-l-1.png",
    "/assets/images/icons/crystal-l-2.png",
    "/assets/images/icons/crystal-l-3.png",
    "/assets/images/icons/crystal-l-4.png",
    "/assets/images/icons/crystal-l-5.png",
    "/assets/images/icons/crystal-s-0.png",
    "/assets/images/icons/crystal-s-1.png",
    "/assets/images/icons/crystal-s-2.png",
    "/assets/images/icons/crystal-s-3.png",
    "/assets/images/icons/crystal-s-4.png",
    "/assets/images/icons/crystal-s-5.png",
    "/assets/images/icons/crystal-n-0.png",
    "/assets/images/icons/crystal-n-1.png",
    "/assets/images/icons/crystal-n-2.png",
    "/assets/images/icons/crystal-n-3.png"
];

/* 色ユーティリティ関数 */
const Color = {
    saturate: function(color, percent) {
        function maxIndex(a) {
            let index = 0;
            let value = -Infinity;
            for (let i = 0, l = a.length; i < l; i++) {
                if (value < a[i]) {
                    value = a[i];
                    index = i;
                }
            }
            return index;
        }
        var colorArray = color.slice();
        if (!colorArray.every(value => value === colorArray[0])) {
            const maxValueIndex = maxIndex(color);
            for (let i = 0; i < colorArray.length; i++) {
                if (i !== maxValueIndex) {
                    colorArray[i] = Math.min(Math.floor(colorArray[i] * (2 - percent)), 255);
                }
            }
        }
        return colorArray;
    },
    brightness: function(color, percent) {
        var colorArray = color.slice();
        for (let i = 0; i < colorArray.length; i++) {
            colorArray[i] = Math.min(Math.floor(colorArray[i] * percent), 255);
        }
        return colorArray;
    },
    setDisplayColor: function(color) {
        const colorSplitted = /^([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/g.exec(color).slice(1).map(c => parseInt(c, 16));
        const darkenUserColor = Color.brightness(Color.saturate(colorSplitted, 1.6), 0.5).map(c => c.toString(16)).join("");
        const lightenUserColor = Color.brightness(Color.saturate(colorSplitted, 1.1), 1.25).map(c => c.toString(16)).join("");
        const superLightenUserColor = Color.brightness(colorSplitted, 1.3).map(c => c.toString(16)).join("");

        document.body.style.setProperty("--user-color", `#${color}`);
        document.body.style.setProperty("--user-color-darken", `#${colorSplitted.every(value => value === 255) ? "000000" : darkenUserColor}`);
        document.body.style.setProperty("--user-color-lighten", `#${lightenUserColor}`);
        document.body.style.setProperty("--user-color-super-lighten", `#${superLightenUserColor}`);
    }
};

/* トースト表示関数群 */
const Toast = {
    STATUS_SUCCESS: 0,
    STATUS_ERROR: 1,
    add: function(text, status = 0, duration = 4000) {
        const classNames = ["success", "error"];
        const popupElement = document.querySelector("popup").appendChild(new DOMParser().parseFromString(`
        <div class="${classNames[status]}">
            <span>${text}</span>
        </div>
        `, "text/html").body.children[0]);

        setTimeout(() => {
            popupElement.classList.add("hide");
            setTimeout(() => {
                popupElement.remove();
            }, 250);
        }, duration);
    }
};

/* 再表示 */
window.addEventListener("focus", async () => {
    if (typeof accountId === "undefined" || accountId === "") return;
    const result = await customFetch("/api/web/credential");
    if (result.ok) {
        if (accountId !== result.body.credential.account.id.toString()) {
            location.reload();
        }
    } else {
        if (!location.href.endsWith("/login")) {
            location.href = "/login";
        }
    }
});

if (WebFont) WebFont.load({google: {families: ["Noto Sans JP"]}});