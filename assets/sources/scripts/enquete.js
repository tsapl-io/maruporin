var timeout = null;
document.querySelector("form").onsubmit = async (event) => {
    event.preventDefault();
    if (timeout) clearTimeout(timeout);
    document.querySelector("button").disabled = true;
    document.querySelector("#bannerSuccess").style.display = "block";
    await customFetch("/api/web/enquete", {
        method: "POST",
        body: JSON.stringify({
            content: event.target.elements.content.value
        })
    });
    document.querySelector("button").disabled = false;
    event.target.elements.content.value = "";
    timeout = setTimeout(() => {
        document.querySelector("#bannerSuccess").style.display = "none";
    }, 3000);
};