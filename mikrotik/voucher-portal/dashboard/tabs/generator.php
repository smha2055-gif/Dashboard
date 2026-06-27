<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/constants.php';

if (!isRouterConnected()) {
    header("Location: ../../setup.php");
    exit;
}
?>

<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/generator.css">

<div class="generator-wrapper">
    <div class="generator-container">
        <form id="generatorForm" class="generator-form">
            <h4>Card Generation Settings</h4>

            <div class="form-row">
                <div class="field">
                    <label>User Count</label>
                    <input type="number" name="count" value="10" min="1" required>
                </div>

                <div class="field">
                    <label>Profile</label>
                    <select name="profile" id="profileSelect" required></select>
                </div>
            </div>

            <div class="form-row">
                <div class="field">
                    <label>Prefix</label>
                    <input type="text" name="prefix" placeholder="Optional username prefix">
                </div>

                <div class="field">
                    <label>Username Length</label>
                    <input type="number" name="username_length" value="5" min="3" max="20">
                </div>

                <div class="field">
                    <label>Username Type</label>
                    <select name="username_type">
                        <option value="numbers">Numbers</option>
                        <option value="letters">Letters</option>
                        <option value="mixed" selected>Mixed</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="field">
                    <label>Password Length</label>
                    <input type="number" name="password_length" value="6" min="4" max="20">
                </div>

                <div class="field">
                    <label>Password Type</label>
                    <select name="password_type">
                        <option value="numbers">Numbers</option>
                        <option value="letters">Letters</option>
                        <option value="mixed" selected>Mixed</option>
                    </select>
                </div>
            </div>

            <div class="field full">
                <label>Comment</label>
                <input type="text" name="comment" placeholder="Customer or batch reference">
            </div>

            <button type="button" id="generateBtn" class="submit-btn">Generate Cards</button>
        </form>

        <div id="loading" class="loading hidden">Generating cards...</div>

        <div class="action-stack">
            <button type="button" id="saveBtn" class="submit-btn export-action-btn">Export to MikroTik</button>
            <button type="button" id="goExportBtn" class="secondary-btn">Open Export Tab</button>
        </div>

        <div id="livePreview"></div>

        <button type="button" class="ghost-btn" onclick="exportTXT(window.lastGeneratedUsers)">Export TXT</button>
    </div>

    <div id="genResults"></div>
</div>

<style>
.generator-container {
    padding: 25px;
    background: #0b1220;
}

.generator-form {
    max-width: 950px;
    margin: auto;
    background: rgba(17, 24, 39, 0.9);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.06);
    border-radius: 8px;
    padding: 28px;
    box-shadow: 0 25px 70px rgba(0,0,0,0.6);
}

.generator-form h4 {
    margin-bottom: 20px;
    color: #f9fafb;
    font-size: 19px;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 16px;
}

.field {
    display: flex;
    flex-direction: column;
}

.field label {
    font-size: 13px;
    color: #9ca3af;
    margin-bottom: 6px;
}

.field input,
.field select {
    padding: 12px 14px;
    border-radius: 8px;
    border: 1px solid rgba(255,255,255,0.08);
    background: #0b1220;
    color: #e5e7eb;
    font-size: 14px;
    outline: none;
    transition: 0.25s ease;
}

.field input:focus,
.field select:focus {
    border-color: #38bdf8;
    box-shadow: 0 0 0 3px rgba(56,189,248,0.2);
}

.preview {
    margin-top: 15px;
    padding: 10px;
    background: #111827;
    border-radius: 8px;
    color: #9ca3af;
}

.submit-btn {
    width: 100%;
    margin-top: 12px;
    padding: 13px;
    border: none;
    border-radius: 8px;
    background: #2563eb;
    color: white;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: 0.25s ease;
    box-shadow: 0 10px 25px rgba(37,99,235,0.25);
}

.submit-btn:hover {
    transform: translateY(-2px);
}

.submit-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

#genResults {
    margin-top: 22px;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 12px;
}

#genResults .user-card {
    background: rgba(17,24,39,0.96);
    border: 1px solid rgba(148,163,184,0.18);
    border-radius: 8px;
    padding: 16px;
    color: #e5e7eb;
    box-shadow: 0 18px 35px rgba(15,23,42,0.45);
    transition: transform 0.2s ease, border-color 0.2s ease;
}

#genResults .user-card:hover {
    transform: translateY(-4px);
    border-color: rgba(56,189,248,0.35);
}

.user-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 10px;
}

.user-card-header h5 {
    margin: 4px 0 0;
    font-size: 17px;
    color: #f9fafb;
}

.eyebrow {
    text-transform: uppercase;
    letter-spacing: 0.18em;
    font-size: 11px;
    color: #67e8f9;
}

.credential-row {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-bottom: 10px;
    padding: 10px 12px;
    border-radius: 8px;
    background: rgba(148,163,184,0.08);
}

.credential-label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.18em;
    color: #94a3b8;
}

.copy-btn,
.secondary-btn,
.ghost-btn,
.export-action-btn {
    border: none;
    border-radius: 8px;
    padding: 10px 12px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.15s ease, opacity 0.15s ease;
}

.copy-btn:hover,
.secondary-btn:hover,
.ghost-btn:hover,
.export-action-btn:hover {
    transform: translateY(-1px);
}

.copy-btn {
    width: 100%;
    background: #0ea5e9;
    color: #eff6ff;
}

.secondary-btn,
.export-action-btn {
    background: #2563eb;
    color: #eff6ff;
}

.ghost-btn {
    background: rgba(148,163,184,0.12);
    color: #e5eefb;
    width: 100%;
    margin-top: 12px;
}

.action-stack {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 12px;
}

.status-badge {
    padding: 6px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.14em;
}

.status-badge.pending { background: rgba(251,191,36,0.14); color: #fcd34d; }
.status-badge.success { background: rgba(74,222,128,0.14); color: #bbf7d0; }
.status-badge.failed { background: rgba(248,113,113,0.14); color: #fecaca; }

.copy-feedback {
    position: fixed;
    right: 18px;
    bottom: 18px;
    z-index: 2000;
    background: rgba(15,23,42,0.96);
    color: #eff6ff;
    border: 1px solid rgba(148,163,184,0.18);
    border-radius: 999px;
    padding: 10px 14px;
    box-shadow: 0 18px 35px rgba(15,23,42,0.5);
}

#genResults:empty::before {
    content: "Generated users will appear here.";
    display: block;
    text-align: center;
    color: #6b7280;
    padding: 30px;
}

.loading {
    margin-top: 10px;
    color: #38bdf8;
    font-weight: 700;
}

.hidden {
    display: none;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>
