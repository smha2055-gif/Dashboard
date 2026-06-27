<div class="console-panel">
    <div class="console-header">
        <div>
            <h3>System Console</h3>
            <p>System events, API requests, and API responses.</p>
        </div>
        <div class="console-actions">
            <button type="button" class="btn-secondary" onclick="ConsoleTab.load()">Refresh</button>
            <label class="console-toggle">
                <input type="checkbox" id="consoleAutoRefresh" checked>
                Auto refresh
            </label>
        </div>
    </div>

    <div id="consoleEntries" class="console-entries">
        <div class="console-empty">Loading console entries...</div>
    </div>
</div>

<style>
.console-panel {
    background: rgba(17, 24, 39, 0.7);
    border: 1px solid rgba(255,255,255,0.06);
    border-radius: 8px;
    padding: 22px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.5);
}

.console-header {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    align-items: flex-start;
    margin-bottom: 18px;
}

.console-header h3 {
    color: #f9fafb;
    margin: 0 0 6px;
}

.console-header p {
    color: #94a3b8;
    margin: 0;
}

.console-actions {
    display: flex;
    align-items: center;
    gap: 12px;
}

.console-toggle {
    display: flex;
    align-items: center;
    gap: 6px;
    color: #cbd5e1;
    font-size: 13px;
}

.console-entries {
    display: grid;
    gap: 10px;
    max-height: 620px;
    overflow: auto;
}

.console-entry {
    display: grid;
    gap: 8px;
    padding: 12px;
    border: 1px solid rgba(148,163,184,0.18);
    border-radius: 8px;
    background: rgba(15,23,42,0.82);
}

.console-entry-meta {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    color: #94a3b8;
    font-size: 12px;
}

.console-type {
    color: #67e8f9;
    font-weight: 700;
    text-transform: uppercase;
}

.console-message {
    color: #e5e7eb;
    font-weight: 600;
}

.console-context {
    margin: 0;
    white-space: pre-wrap;
    overflow-x: auto;
    color: #cbd5e1;
    font-size: 12px;
    line-height: 1.5;
}

.console-empty {
    color: #94a3b8;
    padding: 18px;
    text-align: center;
}

@media (max-width: 768px) {
    .console-header,
    .console-actions {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>
