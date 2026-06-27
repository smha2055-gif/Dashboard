<?php
require_once __DIR__ . '/../../config/session.php';

if (!isRouterConnected()) {
    header("Location: ../../setup.php");
    exit;
}
?>

<div class="card templates-card">
    <div class="card-header">
        <h3>Voucher Templates</h3>
    </div>

    <div class="card-body">
        <p class="templates-note">
            Upload a TXT voucher list for processing by the template tools.
        </p>

        <form class="template-upload" id="templateUploadForm">
            <label>Voucher List File
                <input type="file" name="file" accept=".txt" required>
            </label>
            <button type="submit" class="btn-primary">Upload Template</button>
        </form>

        <div id="templateStatus" class="template-status" aria-live="polite"></div>
    </div>
</div>

<style>
.templates-card {
    background: rgba(17, 24, 39, 0.7);
    backdrop-filter: blur(10px);
    padding: 25px;
    border-radius: 8px;
    border: 1px solid rgba(255,255,255,0.06);
    box-shadow: 0 20px 40px rgba(0,0,0,0.5);
}

.templates-note {
    color: #cbd5e1;
    margin: 0 0 16px;
}

.template-upload {
    display: grid;
    gap: 14px;
    max-width: 520px;
}

.template-upload label {
    display: grid;
    gap: 8px;
    color: #e5e7eb;
    font-size: 13px;
}

.template-upload input {
    padding: 10px 12px;
    border-radius: 8px;
    border: 1px solid rgba(255,255,255,0.08);
    background: #0b1220;
    color: #e5e7eb;
}

.template-status {
    margin-top: 14px;
    color: #94a3b8;
}
</style>

<script>
document.getElementById("templateUploadForm")?.addEventListener("submit", async (event) => {
    event.preventDefault();

    const form = event.currentTarget;
    const status = document.getElementById("templateStatus");
    const payload = new FormData(form);

            if (status) status.textContent = "Uploading voucher list...";

    try {
        const res = await fetch("../api/templates/upload.php", {
            method: "POST",
            body: payload
        });
        const json = await res.json();

        if (!res.ok || json.status !== "success") {
            throw new Error(json.message || "Voucher list upload failed.");
        }

        if (status) status.textContent = "Voucher list uploaded successfully.";
    } catch (error) {
        console.error(error);
        if (status) status.textContent = error.message || "Voucher list upload failed.";
    }
});
</script>
