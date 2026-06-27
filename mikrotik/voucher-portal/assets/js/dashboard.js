"use strict";

const Dashboard = (() => {
    const TabRouter = {
        load(tabName) {
            document.querySelectorAll(".tab")
                .forEach(tab => tab.classList.remove("active"));

            const targetTab = document.getElementById(tabName);
            if (targetTab) targetTab.classList.add("active");

            document.querySelectorAll(".tab-btn")
                .forEach(btn => btn.classList.remove("active"));

            document.querySelector(`[data-tab="${tabName}"]`)
                ?.classList.add("active");

            if (tabName === "profiles") {
                window.ProfilesTab?.load();
            }

            if (tabName === "console") {
                window.ConsoleTab?.load();
            }

            if (tabName === "export") {
                window.ExportTab?.init();
            }
        }
    };

    const init = () => {
        document.querySelectorAll(".tab-btn").forEach(btn => {
            btn.addEventListener("click", (e) => {
                const tabName = e.currentTarget.getAttribute("data-tab");
                TabRouter.load(tabName);
            });
        });

        TabRouter.load("profiles");
    };

    return { init, TabRouter };
})();

window.Dashboard = Dashboard;

document.addEventListener("DOMContentLoaded", () => {
    Dashboard.init();

    const form = document.getElementById("generatorForm");
    if (form) {
        form.addEventListener("submit", (e) => {
            e.preventDefault();
        });
    }
});
