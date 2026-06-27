<?php require_once __DIR__ . '/../../config/constants.php'; ?>

<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/profiles.css">

<div class="card profiles-card">
    <div class="card-header">
        <h3>Profile List</h3>
        <button onclick="ProfilesTab.load()" class="btn-refresh">Refresh Data</button>
    </div>

    <div class="card-body">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Profile Name</th>
                    <th>Price</th>
                    <th>Shared Users</th>
                    <th>Total Transfer Limit</th>
                    <th>Uptime Limit</th>
                    <th>Validity Limit</th>
                </tr>
            </thead>
            <tbody id="profilesBody">
                <tr>
                    <td colspan="6" style="text-align: center; padding: 20px;">Loading profile data...</td>
                </tr>
            </tbody>
        </table>

        <div class="profile-actions">
            <button type="button" class="btn-primary" onclick="openCreateProfileModal()">Create New Profile</button>
        </div>
    </div>
</div>

<div id="createProfileModal" class="modal hidden" aria-hidden="true" style="display:none;">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3>Create New Profile</h3>
            <button type="button" class="modal-close" onclick="closeCreateProfileModal()" aria-label="Close">x</button>
        </div>
        <div class="modal-body">
            <div class="modal-grid">
                <label>Name
                    <input id="profileName" type="text" placeholder="Profile name">
                </label>
                <label>Validity
                    <input id="profileValidity" type="text" placeholder="e.g. 30d, 1h, 1w">
                </label>
                <label>Name for Users
                    <input id="profileNameForUsers" type="text" placeholder="Optional user-facing label">
                </label>
                <label>Starts When
                    <select id="profileStartsWhen" aria-label="Starts when">
                        <option value="">Default</option>
                        <option value="on-assignment">On assignment</option>
                        <option value="on-first-use">On first use</option>
                    </select>
                </label>
                <label>Price
                    <input id="profilePrice" type="number" step="0.01" min="0" value="0">
                </label>
                <label>Override Shared Users
                    <select id="profileOverrideSharedUsers" aria-label="Override shared users">
                        <option value="">Default</option>
                        <option value="unlimited">Unlimited</option>
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="5">5</option>
                        <option value="10">10</option>
                    </select>
                </label>
            </div>

            <label>Limitation
                <select id="limitationSelect" disabled>
                    <option value="">Loading limitations...</option>
                </select>
            </label>

            <div class="modal-actions">
                <button type="button" class="btn-primary full" onclick="createProfileFromForm()">Create Profile</button>
                <button type="button" class="btn-secondary full" onclick="linkSelectedLimitation()">Link Selected Limitation</button>
            </div>
        </div>
    </div>
</div>

