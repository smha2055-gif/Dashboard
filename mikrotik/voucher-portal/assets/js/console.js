"use strict";

const ConsoleTab = (() => {
    let refreshTimer = null;

    async function load() {
        const box = document.getElementById("consoleEntries");
        if (!box) return;

        try {
            const res = await fetch("../api/logs/get_console_logs.php");
            const json = await res.json();

            if (!res.ok || json.status !== "success" || !Array.isArray(json.data)) {
                throw new Error(json.message || "Unable to load console entries.");
            }

            render(box, json.data);
            bindAutoRefresh();
        } catch (error) {
            console.error(error);
            box.innerHTML = `<div class="console-empty">${escapeHtml(error.message || "Unable to load console entries.")}</div>`;
        }
    }

    function render(box, entries) {
        if (!entries.length) {
            box.innerHTML = '<div class="console-empty">No console entries are available.</div>';
            return;
        }

        box.innerHTML = entries.map(entry => `
            <article class="console-entry">
                <div class="console-entry-meta">
                    <span class="console-type">${escapeHtml(entry.type || "log")}</span>
                    <span>${escapeHtml(entry.time || "")}</span>
                </div>
                <div class="console-message">${escapeHtml(entry.message || "")}</div>
                ${entry.context ? `<pre class="console-context">${escapeHtml(formatContext(entry.context))}</pre>` : ""}
            </article>
        `).join("");
    }

    function bindAutoRefresh() {
        const checkbox = document.getElementById("consoleAutoRefresh");
        if (!checkbox || checkbox.dataset.bound === "true") return;

        checkbox.dataset.bound = "true";
        checkbox.addEventListener("change", configureTimer);
        configureTimer();
    }

    function configureTimer() {
        const checkbox = document.getElementById("consoleAutoRefresh");
        if (refreshTimer) {
            clearInterval(refreshTimer);
            refreshTimer = null;
        }

        if (checkbox?.checked) {
            refreshTimer = setInterval(load, 5000);
        }
    }

    function formatContext(context) {
        if (typeof context === "string") return context;
        return JSON.stringify(context, null, 2);
    }

    function escapeHtml(value) {
        return String(value ?? "")
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;")
            .replaceAll('"', "&quot;")
            .replaceAll("'", "&#39;");
    }

    return { load };
})();

window.ConsoleTab = ConsoleTab;
