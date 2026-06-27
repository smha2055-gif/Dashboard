"use strict";

const APP_BASE_URL = window.APP_BASE_URL || "../";

const GeneratorState = {
    users: [],
    profilePrices: {},
    profilesLoaded: false
};

const GeneratorTab = (() => {

    const state = GeneratorState;

    const $ = (id) => document.getElementById(id);

    function init() {

        const btn = $("generateBtn");
        const saveBtn = $("saveBtn");
        const exportBtn = $("goExportBtn");

        btn?.addEventListener("click", generate);
        saveBtn?.addEventListener("click", saveToRouter);
        exportBtn?.addEventListener("click", () => document.querySelector('[data-tab="export"]')?.click());

        loadProfilePrices();
        bindLivePreview();
    }

    /* =========================
       GENERATE USERS
    ========================= */
    async function generate(e) {
        e?.preventDefault();

        const btn = $("generateBtn");
        const loading = $("loading");

        await loadProfilePrices();

        const countValue = Number(document.querySelector('[name="count"]').value);
        const selectedProfile = document.querySelector('[name="profile"]').value;

        if (!selectedProfile) {
            alert('Please select a profile before generating users.');
            return;
        }

        if (!Number.isInteger(countValue) || countValue <= 0) {
            alert('User count must be a positive whole number.');
            return;
        }

        const price = Number(state.profilePrices[selectedProfile] ?? 0);
        const commentInput = (document.querySelector('[name="comment"]').value || '').trim();
        const today = new Date().toISOString().slice(0, 10);
        const commentDetails = `Price: ${price.toFixed(2)} NIS - Date: ${today}`;
        const comment = commentInput ? `${commentInput} - ${commentDetails}` : commentDetails;

        const payload = {
            count: countValue,
            profile: selectedProfile,
            prefix: document.querySelector('[name="prefix"]').value,
            username_length: Number(document.querySelector('[name="username_length"]').value),
            username_type: document.querySelector('[name="username_type"]').value,
            password_length: Number(document.querySelector('[name="password_length"]').value),
            password_type: document.querySelector('[name="password_type"]').value,
            comment
        };

        try {
            btn.disabled = true;
            loading?.classList.remove("hidden");

            const res = await fetch(`${APP_BASE_URL}api/users/generate_batch.php`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(payload)
            });

            const text = await res.text();

            let json;
            try {
                json = JSON.parse(text);
            } catch (err) {
                console.error("RAW RESPONSE:", text);
                throw new Error("Server returned invalid JSON");
            }

            if (json.status !== "success") {
                alert(json.message || "User generation failed.");
                return;
            }

            state.users = json.data;
            window.lastGeneratedUsers = json.data;
            try {
                localStorage.setItem('mikrotik_generated_users', JSON.stringify(json.data));
            } catch (storageError) {
                console.warn('Could not store generated users:', storageError);
            }

            render(json.data);

        } catch (err) {
            console.error(err);
            alert(err.message || "User generation failed.");

        } finally {
            btn.disabled = false;
            loading?.classList.add("hidden");
        }
    }

    /* =========================
       SAVE TO ROUTER
    ========================= */
    async function saveToRouter() {

        if (!state.users.length) {
            alert("Generate users before exporting them to MikroTik.");
            return;
        }

        try {
            const res = await fetch(`${APP_BASE_URL}api/users/add_batch_users.php`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({ users: state.users })
            });

            const text = await res.text();

            if (!res.ok) {
                throw new Error(`HTTP ${res.status}: ${text || 'Request failed'}`);
            }

            let json;
            try {
                json = JSON.parse(text);
            } catch (e) {
                console.error('RAW RESPONSE:', text);
                throw new Error('Server returned invalid JSON. Check PHP error logs for details.');
            }

            if (json.status === "error") {
                alert(json.message || "Unable to save users to MikroTik.");
                return;
            }

            updateStatus(json.data || []);

            if (json.status === "partial") {
                const summary = json.summary || {};
                alert(`Save completed with partial results. Success: ${summary.success ?? 0}, Failed: ${summary.failed ?? 0}`);
            }

        } catch (err) {
            console.error('Save error:', err);
            alert(err.message || "Unable to save users to MikroTik.");
        }
    }

    /* =========================
       RENDER
    ========================= */
    function render(users) {

        const box = $("genResults");
        box.innerHTML = "";

        users.forEach((u) => {
            const card = document.createElement("article");
            card.className = "user-card";

            card.innerHTML = `
                <div class="user-card-header">
                    <div>
                        <span class="eyebrow">Generated user</span>
                        <h5>${escapeHtml(u.username)}</h5>
                    </div>
                    <span class="status-badge pending">Pending</span>
                </div>
                <div class="credential-row">
                    <span class="credential-label">Username</span>
                    <strong>${escapeHtml(u.username)}</strong>
                </div>
                <div class="credential-row">
                    <span class="credential-label">Password</span>
                    <strong>${escapeHtml(u.password)}</strong>
                </div>
            `;

            const copyBtn = document.createElement("button");
            copyBtn.type = "button";
            copyBtn.className = "copy-btn";
            copyBtn.textContent = "Copy credentials";
            copyBtn.addEventListener("click", () => copyCredentials(u));

            card.appendChild(copyBtn);
            box.appendChild(card);
        });
    }

    function updateStatus(results) {

        document.querySelectorAll(".user-card").forEach((card, i) => {

            const statusBox = card.querySelector(".status-badge");

            if (!results[i]) return;

            const status = results[i].status === "success" ? "Saved" : "Failed";
            statusBox.innerText = status;
            statusBox.classList.remove("pending", "success", "failed");
            statusBox.classList.add(results[i].status === "success" ? "success" : "failed");
        });
    }

    function bindLivePreview() {
        const inputs = document.querySelectorAll("#generatorForm input, #generatorForm select");

        inputs.forEach(el => {
            el.addEventListener("input", updatePreview);
        });
    }

    function updatePreview() {
        const box = document.getElementById("livePreview");
        if (!box) return;

        box.innerHTML = `
            <div class="preview">
                Count: ${document.querySelector('[name="count"]').value}
            </div>
        `;
    }

    return { init };

})();

function loadProfilePrices() {
    return fetch(`${APP_BASE_URL}api/profiles/get_profiles.php`)
        .then(res => res.ok ? res.json() : Promise.reject(new Error('Profile load failed')))
        .then(json => {
            if (json.status === 'success' && Array.isArray(json.data)) {
                const profiles = json.data.map(profile => ({
                    name: profile.name || profile['profile'] || '',
                    price: Number(profile.price || 0)
                })).filter(profile => profile.name);

                GeneratorState.profilePrices = Object.fromEntries(
                    profiles.map(profile => [profile.name, profile.price])
                );
                GeneratorState.profilesLoaded = true;
                populateProfileSelect(profiles);
            }
            return GeneratorState.profilePrices;
        })
        .catch(err => {
            console.error('Profile price load failed:', err);
            populateProfileSelect([]);
        });
}

function populateProfileSelect(profiles) {
    const select = document.getElementById('profileSelect');
    if (!select) return;

    if (!profiles.length) {
        select.innerHTML = '<option value="">No profiles available</option>';
        select.disabled = true;
        return;
    }

    select.disabled = false;
    select.innerHTML = profiles.map(profile =>
        `<option value="${escapeHtml(profile.name)}">${escapeHtml(profile.name)}</option>`
    ).join('');
}

function exportTXT(users) {
    const selectedProfile = document.querySelector('[name="profile"]').value;
    const price = Number(GeneratorState.profilePrices[selectedProfile] ?? 0);

    const content = (users || []).map(user => [
        `> ${price.toFixed(2)} NIS X Net`,
        `User: ${user.username}`,
        `Pass: ${user.password}`,
        ''
    ].join('\n')).join('\n');

    const blob = new Blob([content], { type: 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'generated-users.txt';
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
}

window.exportTXT = exportTXT;

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
}

function copyCredentials(user) {
    const text = `username: ${user.username}, password: ${user.password}`;

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text)
            .then(() => showCopyFeedback('Credentials copied'))
            .catch(() => fallbackCopy(text));
        return;
    }

    fallbackCopy(text);
}

function fallbackCopy(text) {
    const area = document.createElement('textarea');
    area.value = text;
    document.body.appendChild(area);
    area.select();
    document.execCommand('copy');
    area.remove();
    showCopyFeedback('Credentials copied');
}

function showCopyFeedback(message) {
    const existing = document.getElementById('copyFeedback');
    if (existing) existing.remove();

    const toast = document.createElement('div');
    toast.id = 'copyFeedback';
    toast.className = 'copy-feedback';
    toast.textContent = message;
    document.body.appendChild(toast);

    setTimeout(() => toast.remove(), 1800);
}

window.copyCredentials = copyCredentials;

document.addEventListener("DOMContentLoaded", GeneratorTab.init);
