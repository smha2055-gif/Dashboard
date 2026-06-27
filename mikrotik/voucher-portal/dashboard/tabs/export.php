<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/constants.php';

if (!isRouterConnected()) {
    header("Location: ../../setup.php");
    exit;
}
?>

<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/export.css">

<div class="export-card">
    <div class="card-header">
        <h3>Export Center</h3>
    </div>

    <div class="export-grid">
        <div class="export-panel">
            <label>Filter by comment
                <input id="exportComment" type="text" placeholder="Search by comment or username">
            </label>

            <label>Template
                <select id="templateSelect">
                    <option value="basic.html">Basic</option>
                    <option value="modern.html">Modern</option>
                </select>
            </label>

            <p class="export-note">Use the Search tab or this comment filter to select users, then export them in the format defined by the chosen template.</p>

            <div class="export-actions">
                <button type="button" class="btn-primary" onclick="ExportTab.runExport()">Export HTML</button>
                <button type="button" class="btn-secondary" onclick="ExportTab.exportPdf()">Export PDF</button>
                <button type="button" class="btn-secondary" id="previewBtn">Preview</button>
                <button type="button" class="btn-refresh" onclick="document.querySelector('[data-tab=\'search\']')?.click()">Open Search</button>
            </div>
        </div>
    </div>

    <div id="exportPreview" class="export-preview">
        <div class="export-preview-empty">Select a template and click Preview to see the output here.</div>
    </div>
</div>
