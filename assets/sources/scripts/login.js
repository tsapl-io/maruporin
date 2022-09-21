var storage = localStorage.getItem("easyLogin");
if (storage) {
    storage = JSON.parse(storage);
} else {
    storage = {users: []};
}

document.forms.easyLogin.style.display = storage.users.length !== 0 ? "" : "none";
for (const user of storage.users) {
    document.querySelector("#el-accounts").appendChild(new DOMParser().parseFromString(`
        <div class="account">
            <input type="radio" name="account" id="account-${user.id}" value="${user.token}" ${storage.users[0].id === user.id ? "checked" : ""}>
            <label for="account-${user.id}">${user.name}</label>
        </div>
    `, "text/html").body.children[0]);
}

document.forms.easyLogin.onsubmit = async (event) => {
    event.preventDefault();

    await fetch("/api/web/_/credential", {method: "POST", body: event.target.elements.account.value});
    console.log(event.target.elements.account.value);
    location.href = "app/";
};
document.forms.login.onsubmit = async (event) => {
    event.preventDefault();
    const name = document.forms.login.elements.name.value;
    const password = document.forms.login.elements.password.value;

    document.forms.login.elements.name.disabled = true;
    document.forms.login.elements.password.disabled = true;
    document.forms.login.elements.submit.disabled = true;

    const result = await (await fetch("/api/web/credential", {method: "POST", headers: {"Accept": "application/json", "Content-Type": "application/json"}, body: JSON.stringify({name, password})})).json();

    if (result.status === "SUCCESS") {
        location.href = "app/";
    } else {
        document.querySelector("#input-failed_login").style.display = "block";

        document.forms.login.elements.name.disabled = false;
        document.forms.login.elements.password.disabled = false;
        document.forms.login.elements.submit.disabled = false;
    }
};