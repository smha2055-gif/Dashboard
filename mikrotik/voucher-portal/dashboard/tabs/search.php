<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/constants.php';

if (!isRouterConnected()) {
    header("Location: ../../setup.php");
    exit;
}
?>

<div class="card search-card">
    <div class="card-header">
        <h3>Search Users</h3>
        <button type="button" class="btn-refresh" onclick="SearchTab.runSearch()">Run Search</button>
    </div>

    <div class="card-body search-layout">
        <div class="search-panel">
            <label>Comment / user keyword
                <input id="searchComment" type="text" placeholder="Search by comment or username">
            </label>

            <fieldset class="criteria-box">
                <legend>Filter by condition</legend>
                <label><input type="checkbox" value="expired"> Expired</label>
                <label><input type="checkbox" value="transfer_limit"> Reached total transfer limit</label>
                <label><input type="checkbox" value="max_uptime"> Reached max uptime</label>
                <label><input type="checkbox" value="active"> Active</label>
                <label><input type="checkbox" value="new"> New (never logged in)</label>
                <label><input type="checkbox" value="disabled"> Disabled</label>
            </fieldset>

            <button type="button" class="btn-primary" onclick="SearchTab.runSearch()">Search</button>
            <button type="button" class="btn-secondary" onclick="SearchTab.exportSelectedUsers()">Export Selected</button>
        </div>

        <div class="results-panel">
            <div id="searchStatus" class="search-status">Use the filters above to inspect voucher users.</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Comment</th>
                        <th>Profile</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="searchResultsBody"></tbody>
            </table>
        </div>
    </div>
</div>

<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/search.css">
