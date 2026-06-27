"use strict";

const ProfilesTab = (() => {
    const state = {
        data: []
    };

    async function load() {
        const tbody = document.getElementById("profilesBody");

        try {
            const res = await fetch("../api/profiles/get_profiles.php");

            if (!res.ok) {
                throw new Error("HTTP Error: " + res.status);
            }

            const json = await res.json();

            if (json.status === "success" && Array.isArray(json.data)) {
                state.data = json.data;
                renderTable(tbody, state.data);
                populateSelect();
            } else if (tbody) {
                tbody.innerHTML = emptyRow("No profile data is available.");
            }
        } catch (e) {
            console.error("Profiles Load Error:", e);
            if (tbody) {
                tbody.innerHTML = emptyRow("Unable to load profile data.");
            }
        }
    }

    function renderTable(tbody, profiles) {
        if (!tbody) return;

        tbody.innerHTML = profiles.map(profile => {
            const name = getProfileValue(profile, ["name", "profile"]) || "Unnamed";
            const price = getProfileValue(profile, ["price"]);
            const sharedUsers = getProfileValue(profile, ["shared-users", "sharedUsers", "shared_users"]) || "1";
            const transferLimit = getProfileValue(profile, ["transfer-limit", "transfer_limit"]);
            const uptimeLimit = getProfileValue(profile, ["uptime-limit", "uptime_limit", "uptime"]);
            const validityLimit = getProfileValue(profile, ["validity", "validity-limit", "validity_limit"]);

            return `
                <tr>
                    <td>${escapeHtml(name)}</td>
                    <td>${escapeHtml(formatPrice(price))}</td>
                    <td>${escapeHtml(sharedUsers)}</td>
                    <td>${escapeHtml(formatTransferLimit(transferLimit, profile))}</td>
                    <td>${escapeHtml(formatUptimeLimit(uptimeLimit))}</td>
                    <td>${escapeHtml(formatValidity(validityLimit))}</td>
                </tr>
            `;
        }).join("");
    }

    function populateSelect() {
        const select = document.getElementById("profileSelect");
        if (!select) return;

        select.innerHTML = state.data.map(profile => {
            const name = getProfileValue(profile, ["name", "profile"]);
            return `<option value="${escapeHtml(name)}">${escapeHtml(name)}</option>`;
        }).join("");
    }


    async function loadLimitations() {
        const select = document.getElementById("limitationSelect");
        if (!select) return;

        try {
            const res = await fetch("../api/profiles/get_limitation.php");
            const json = await res.json();
            if (!res.ok || json.status !== "success" || !Array.isArray(json.data)) {
                throw new Error(json.message || "Failed to load limitations.");
            }

            select.innerHTML = '<option value="">Select a limitation</option>' + json.data.map(item => `
                <option value="${escapeHtml(item.name || "")}">${escapeHtml(item.name || "Unnamed limitation")}</option>
            `).join("");
            select.disabled = false;
        } catch (e) {
            console.error(e);
            select.innerHTML = '<option value="">No limitations available</option>';
            select.disabled = true;
        }
    }

    function openCreateProfileModal() {
        const modal = document.getElementById("createProfileModal");
        if (!modal) return;

        modal.style.display = "flex";
        modal.classList.remove("hidden");
        modal.setAttribute("aria-hidden", "false");
        loadLimitations();
    }

    function closeCreateProfileModal() {
        const modal = document.getElementById("createProfileModal");
        if (!modal) return;

        modal.style.display = "none";
        modal.classList.add("hidden");
        modal.setAttribute("aria-hidden", "true");
    }

    function validateProfileForm(payload) {
        if (!payload.name) {
            alert("Profile name is required.");
            return false;
        }

        if (!payload.validity) {
            alert("Validity is required for MikroTik profile creation.");
            return false;
        }

        if (!/^(\d+([smhdw]|ms))+$|^\d+(\.\d+)?[smhdw]$/i.test(payload.validity)) {
            alert("Validity must use MikroTik duration syntax such as 30d, 4w2d, or 1h.");
            return false;
        }

        if (payload.starts_when && !['on-assignment', 'on-first-use'].includes(payload.starts_when)) {
            alert("Starts When must be either 'On assignment' or 'On first use'.");
            return false;
        }

        const sharedValue = String(payload.override_shared_users || '').trim().toLowerCase();
        if (sharedValue && sharedValue !== 'unlimited' && !/^\d+$/.test(sharedValue)) {
            alert("Override Shared Users must be a number or 'Unlimited'.");
            return false;
        }

        return true;
    }

    async function createProfileFromForm() {
        const payload = {
            name: document.getElementById("profileName")?.value?.trim() || "",
            price: document.getElementById("profilePrice")?.value || "0",
            validity: document.getElementById("profileValidity")?.value?.trim() || "",
            name_for_users: document.getElementById("profileNameForUsers")?.value?.trim() || "",
            starts_when: document.getElementById("profileStartsWhen")?.value?.trim() || "",
            override_shared_users: document.getElementById("profileOverrideSharedUsers")?.value || ""
        };

        if (!validateProfileForm(payload)) {
            return;
        }

        try {
            const res = await fetch("../api/profiles/create_profile.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(payload)
            });
            const json = await res.json();
            if (!res.ok || json.status !== "success") {
                throw new Error(json.message || "Profile creation failed.");
            }
            alert("Profile created successfully. Select a limitation and link it to the profile.");
            load();
        } catch (e) {
            console.error(e);
            alert(e.message || "Profile creation failed.");
        }
    }

    async function linkSelectedLimitation() {
        const profileName = document.getElementById("profileName")?.value?.trim();
        const limitationName = document.getElementById("limitationSelect")?.value;

        if (!profileName) {
            alert("Enter a profile name before linking a limitation.");
            return;
        }

        if (!limitationName) {
            alert("Select a limitation to link.");
            return;
        }

        try {
            const res = await fetch("../api/profiles/link_profile_limitation.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ profile: profileName, limitation: limitationName })
            });
            const json = await res.json();

            if (!res.ok || json.status !== "success") {
                throw new Error(json.message || "Limitation linking failed.");
            }

            alert("Limitation linked successfully.");
            closeCreateProfileModal();
            load();
        } catch (e) {
            console.error(e);
            alert(e.message || "Limitation linking failed.");
        }
    }

    function formatPrice(value) {
        const amount = Number(value ?? 0);
        if (!Number.isFinite(amount)) return "0.00 NIS";
        return `${amount.toFixed(2)} NIS`;
    }

    function formatTransferLimit(transferLimit, profile) {
        const value = getProfileValue(profile, ["transfer-limit", "transfer_limit"]);
        if (value && value !== "0" && value !== 0) return formatGigabits(value);

        const downloadLimit = getProfileValue(profile, ["download-limit", "download_limit"]);
        const uploadLimit = getProfileValue(profile, ["upload-limit", "upload_limit"]);

        if (downloadLimit || uploadLimit) {
            return `${formatGigabits(downloadLimit || "0")} / ${formatGigabits(uploadLimit || "0")}`;
        }

        return transferLimit ? formatGigabits(transferLimit) : "Unlimited";
    }

    function formatGigabits(value) {
        const bits = Number(String(value ?? "").replace(/[^0-9.]/g, ""));
        if (!Number.isFinite(bits) || bits <= 0) return "Unlimited";

        const gigabits = bits / 1000000000;
        if (gigabits >= 1) return `${trimNumber(gigabits)} Gb`;

        return `${trimNumber(gigabits)} Gb`;
    }

    function trimNumber(value) {
        return Number(value.toFixed(3)).toString();
    }

    function formatUptimeLimit(value) {
        return value || "Unlimited";
    }

    function formatValidity(value) {
        return value || "Unlimited";
    }

    function normalizeProfileKey(key) {
        return String(key ?? "")
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, "_")
            .replace(/^_+|_+$/g, "");
    }

    function getProfileValue(profile, keys) {
        const normalizedProfile = Object.fromEntries(
            Object.entries(profile || {}).map(([key, value]) => [normalizeProfileKey(key), value])
        );

        const candidates = keys.flatMap(key => [key, normalizeProfileKey(key)]);

        for (const candidate of candidates) {
            const value = normalizedProfile[candidate];
            if (value !== "" && value !== null && value !== undefined) {
                return value;
            }
        }

        return "";
    }

    function escapeHtml(value) {
        return String(value ?? "")
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;")
            .replaceAll('"', "&quot;")
            .replaceAll("'", "&#39;");
    }

    function emptyRow(message) {
        return `<tr><td colspan="6" style="text-align: center; padding: 20px;">${escapeHtml(message)}</td></tr>`;
    }

    return {
        load,
        openCreateProfileModal,
        closeCreateProfileModal,
        createProfileFromForm,
        linkSelectedLimitation
    };
})();

window.ProfilesTab = ProfilesTab;
window.openCreateProfileModal = ProfilesTab.openCreateProfileModal;
window.closeCreateProfileModal = ProfilesTab.closeCreateProfileModal;
window.createProfileFromForm = ProfilesTab.createProfileFromForm;
window.linkSelectedLimitation = ProfilesTab.linkSelectedLimitation;
