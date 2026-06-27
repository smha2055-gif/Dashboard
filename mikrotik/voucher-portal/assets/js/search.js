"use strict";

const SearchTab = (() => {
    async function fetchAllUsers(comment = "", criteria = [], options = {}) {
        const batchSize = options.batchSize || 1000;
        const delayMs = options.delayMs || 100;
        const status = document.getElementById("searchStatus");
        let cursor = 0;
        let allUsers = [];

        if (status) status.textContent = "Loading users in batches...";

        while (true) {
            const res = await fetch("../api/users/search_users.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ comment, criteria, batch_size: batchSize, cursor, delay_ms: delayMs })
            });

            const json = await res.json();
            if (!res.ok || json.status !== "success") {
                throw new Error(json.message || "Search failed.");
            }

            const chunk = Array.isArray(json.data) ? json.data : [];
            allUsers = allUsers.concat(chunk);

            if (status) {
                const loaded = Math.min(allUsers.length, json.total || allUsers.length);
                status.textContent = `Loaded ${loaded} of ${json.total ?? allUsers.length} users...`;
            }

            if (!json.has_more) {
                break;
            }

            cursor = json.next_cursor ?? cursor + chunk.length;
        }

        return { users: allUsers, total: allUsers.length };
    }

    async function exportSelectedUsers() {
        const comment = document.getElementById("searchComment")?.value?.trim() || "";
        const criteria = Array.from(document.querySelectorAll('.criteria-box input[type="checkbox"]:checked'))
            .map((checkbox) => checkbox.value);
        const status = document.getElementById("searchStatus");

        try {
            if (status) status.textContent = "Preparing export for the filtered users...";
            const { users } = await fetchAllUsers(comment, criteria, { batchSize: 1000, delayMs: 100 });
            if (!users.length) {
                throw new Error("No users matched the selected filters.");
            }

            const template = document.getElementById("templateSelect")?.value || "basic.html";
            await window.ExportTab.exportUsers(users, { comment, template, format: 'html' });
        } catch (error) {
            console.error(error);
            if (status) status.textContent = error.message || "Export failed.";
        }
    }

    function runSearch() {
        const comment = document.getElementById("searchComment")?.value?.trim() || "";
        const criteria = Array.from(document.querySelectorAll('.criteria-box input[type="checkbox"]:checked'))
            .map((checkbox) => checkbox.value);

        const status = document.getElementById("searchStatus");
        const body = document.getElementById("searchResultsBody");

        if (body) body.innerHTML = '<tr><td colspan="4" style="text-align:center; padding: 18px;">Searching ...</td></tr>';
        if (status) status.textContent = "Searching MikroTik users...";

        fetchAllUsers(comment, criteria, { batchSize: 1000, delayMs: 100 })
            .then(({ users }) => {
                renderResults(users);
                if (status) status.textContent = `Found ${users.length} users.`;
            })
            .catch((error) => {
                console.error(error);
                if (body) body.innerHTML = '<tr><td colspan="4" style="text-align:center; padding: 18px;">No users matched your filters.</td></tr>';
                if (status) status.textContent = error.message || "Unable to search users.";
            });
    }

    function renderResults(users) {
        const body = document.getElementById("searchResultsBody");
        if (!body) return;

        if (!users.length) {
            body.innerHTML = '<tr><td colspan="4" style="text-align:center; padding: 18px;">No users matched your filters.</td></tr>';
            return;
        }

        body.innerHTML = users.map((user) => {
            const name = escapeHtml(user.name || user.username || "Unnamed");
            const comment = escapeHtml(user.comment || "");
            const profile = escapeHtml(user.profile || user['profile-name'] || "");
            const flags = Object.entries(user.status_flags || {})
                .filter(([, value]) => value)
                .map(([key]) => key.replace(/_/g, " "))
                .join(", ") || "none";

            return `<tr>
                <td>${name}</td>
                <td>${comment || "—"}</td>
                <td>${profile || "—"}</td>
                <td>${escapeHtml(flags)}</td>
            </tr>`;
        }).join("");
    }

    function escapeHtml(value) {
        return String(value ?? "")
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;")
            .replaceAll('"', "&quot;")
            .replaceAll("'", "&#39;");
    }

    return { runSearch, fetchAllUsers, exportSelectedUsers };
})();

window.SearchTab = SearchTab;
window.runSearch = SearchTab.runSearch;
