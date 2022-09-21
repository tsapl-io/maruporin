window.addEventListener("load", () => {
    var lastClickMenu = null;
    window.addEventListener("click", () => {
        Array.from(document.querySelectorAll("header .dropdown")).map(element => {
            if (element !== lastClickMenu) {
                element.classList.remove("show");
            }
        });
        lastClickMenu = null;
    });
    Array.from(document.querySelectorAll("header .dropdown")).map(element => {
        element.onclick = event => {
            lastClickMenu = event.target;
            if (!event.target.classList.contains("show")) {
                event.target.classList.add("show");
            } else {
                event.target.classList.remove("show");
            }
        };
    });

    document.querySelector("#menu-logout").onclick = async () => {
        await fetch("logout");
        location.href = "login";
    };
});
