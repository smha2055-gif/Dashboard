"use strict";

const ExportTab = (() => {
    let initialized = false;

    function loadStoredUsers() {
        try {
            const stored = localStorage.getItem('mikrotik_generated_users');
            return stored ? JSON.parse(stored) : [];
        } catch (error) {
            console.warn('Unable to read generated users from storage.', error);
            return [];
        }
    }

    function normalizeUsers(users) {
        return (Array.isArray(users) ? users : [])
            .filter((user) => (user.name || user.username || user.comment || "").toString().trim())
            .map((user) => ({
                ...user,
                username: user.username || user.name || "",
                name: user.name || user.username || "",
                profile: user.profile || user['profile-name'] || user['profile'] || "",
                comment: user.comment || ""
            }));
    }

    function matchesComment(user, comment) {
        const haystack = [user.name, user.username, user.comment, user.profile].filter(Boolean).join(" ").toLowerCase();
        return haystack.includes(comment.toLowerCase());
    }

    async function resolveUsers(comment = "") {
        const generatedUsers = normalizeUsers(window.lastGeneratedUsers || []);

        if (generatedUsers.length > 0 && (!comment || generatedUsers.some((user) => matchesComment(user, comment)))) {
            return { users: generatedUsers, source: "generated" };
        }

        const { users } = await window.SearchTab.fetchAllUsers(comment, [], { batchSize: 1000, delayMs: 100 });
        return { users: normalizeUsers(users), source: "search" };
    }

    async function renderTemplatePreview(template, users) {
        const renderRes = await fetch("../api/templates/render.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ template, users })
        });

        const renderJson = await renderRes.json();

        if (!renderRes.ok || renderJson.status !== "success") {
            throw new Error(renderJson.message || "Template render failed.");
        }

        return renderJson;
    }

    async function previewTemplate() {
        const comment = document.getElementById("exportComment")?.value?.trim() || "";
        const template = document.getElementById("templateSelect")?.value || "basic.html";
        const status = document.getElementById("exportStatus");

        try {
            if (status) status.textContent = "Preparing template preview...";

            const { users } = await resolveUsers(comment);
            if (!users.length) {
                throw new Error("No users found for the selected comment.");
            }

            const renderJson = await renderTemplatePreview(template, users);
            document.getElementById("exportPreview")?.innerHTML = renderJson.html || "";

            if (status) status.textContent = `Preview updated for ${users.length} user(s) using ${template}.`;
        } catch (error) {
            console.error(error);
            if (status) status.textContent = error.message || "Template preview failed.";
        }
    }

    async function exportUsers(users, options = {}) {
        const template = options.template || document.getElementById("templateSelect")?.value || "basic.html";
        const comment = (options.comment || document.getElementById("exportComment")?.value || "").trim();
        const status = document.getElementById("exportStatus");
        const format = options.format || "html";

        if (!users.length) {
            throw new Error("No users available for export.");
        }

        if (status) status.textContent = `Exporting ${users.length} user(s) with ${template} (${format.toUpperCase()})...`;

        const renderJson = await renderTemplatePreview(template, users);
        const exportRes = await fetch("../api/users/export_batch.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                users,
                comment: comment || template,
                template,
                format,
                html: renderJson.html || ""
            })
        });
        const exportJson = await exportRes.json();

        if (!exportRes.ok || exportJson.status !== "success") {
            throw new Error(exportJson.message || "Export failed.");
        }

        document.getElementById("exportPreview")?.innerHTML = renderJson.html || "";
        window.open(exportJson.download_url, "_blank", "noopener,noreferrer");

        if (status) {
            status.textContent = format === "pdf"
                ? "PDF-ready HTML page opened. Use your browser's Print → Save as PDF option."
                : "Export generated successfully.";
        }

        return exportJson;
    }

    async function runExport() {
        const comment = document.getElementById("exportComment")?.value?.trim() || "";
        const template = document.getElementById("templateSelect")?.value || "basic.html";
        const status = document.getElementById("exportStatus");

        if (status) status.textContent = "Searching users...";

        try {
            const { users } = await resolveUsers(comment);
            await exportUsers(users, { comment, template, format: 'html' });
        } catch (error) {
            console.error(error);
            if (status) status.textContent = error.message || "Export failed.";
        }
    }

    async function exportPdf() {
        const comment = document.getElementById("exportComment")?.value?.trim() || "";
        const template = document.getElementById("templateSelect")?.value || "basic.html";
        const status = document.getElementById("exportStatus");

        if (status) status.textContent = "Preparing PDF export...";

        try {
            const { users } = await resolveUsers(comment);
            await exportUsers(users, { comment, template, format: 'html' });
        } catch (error) {
            console.error(error);
            if (status) status.textContent = error.message || "PDF export failed.";
        }
    }

    function init() {
        if (initialized) {
            return;
        }

        const select = document.getElementById("templateSelect");
        const previewBtn = document.getElementById("previewBtn");

        if (select) {
            const storedTemplate = localStorage.getItem('mikrotik_export_template') || 'basic.html';
            select.value = storedTemplate;
            select.addEventListener('change', () => {
                localStorage.setItem('mikrotik_export_template', select.value);
                previewTemplate();
            });
        }

        if (previewBtn) {
            previewBtn.addEventListener('click', previewTemplate);
        }

        const storedUsers = loadStoredUsers();
        if (storedUsers.length) {
            window.lastGeneratedUsers = storedUsers;
            void previewTemplate();
        }

        initialized = true;
    }

    return { init, runExport, exportPdf, previewTemplate, exportUsers };
})();

window.ExportTab = ExportTab;
