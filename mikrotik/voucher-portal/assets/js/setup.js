const APP_BASE_URL = window.APP_BASE_URL || "/";

document.getElementById("connectBtn").addEventListener("click", async () => {
    const data = {
        router_ip: document.getElementById("ip").value,
        router_user: document.getElementById("user").value,
        router_pass: document.getElementById("pass").value
    };

    const statusBox = document.getElementById("statusBox");
    statusBox.innerText = "Connecting...";

    try {
        const res = await fetch(`${APP_BASE_URL}api/router/connect.php`, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(data)
        });

        const json = await res.json();
        if (json.status === "success") {
            statusBox.innerText = "Connected. Redirecting...";
            setTimeout(() => { window.location.href = `${APP_BASE_URL}dashboard/dashboard.php`; }, 1000);
        } else {
            statusBox.innerText = json.message || "Connection failed.";
        }
    } catch (e) {
        statusBox.innerText = "Network error. Verify the router address and try again.";
    }
});
