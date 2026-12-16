
document.addEventListener("DOMContentLoaded", function () {

    const api = window.DD_ADMIN_API;

    if (!api) return;

    const headers = {
        "Content-Type": "application/json",
        "X-WP-Nonce": api.nonce
    };

    async function request(endpoint, options = {}) {

        const response = await fetch(api.root + endpoint, {
            ...options,
            headers: {
                ...headers,
                ...(options.headers || {})
            },
            credentials: "same-origin"
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(result.message || "Request failed");
        }

        return result;
    }

    function showMessage(id, message) {
        document.getElementById(id).textContent = message;
    }

    // SIDEBAR NAVIGATION

    document.querySelectorAll("[data-page]").forEach(link => {

        link.addEventListener("click", function (event) {

            event.preventDefault();

            const page = this.dataset.page;

            document.querySelectorAll(".dd-page").forEach(section => {
                section.classList.remove("active");
            });

            document.querySelectorAll(".dd-navigation a").forEach(item => {
                item.classList.remove("active");
            });

            document.getElementById("page-" + page)
                .classList.add("active");

            this.classList.add("active");

            document.getElementById("dd-page-title").textContent =
                this.textContent.trim();

        });

    });

    document.querySelectorAll("[data-open]").forEach(button => {

        button.addEventListener("click", function () {

            const page = this.dataset.open;

            document.querySelector(
                '[data-page="' + page + '"]'
            ).click();

        });

    });


    // DASHBOARD STATISTICS

    async function loadStats() {

        try {

            const data = await request("admin/stats");

            document.getElementById("dd-employees").textContent = data.employees;
            document.getElementById("dd-managers").textContent = data.managers;
            document.getElementById("dd-total-tasks").textContent = data.total_tasks;
            document.getElementById("dd-completed").textContent = data.completed_tasks;
            document.getElementById("dd-pending").textContent = data.pending_tasks;

        } catch (error) {
            console.error(error);
        }

    }


    // LOAD EMPLOYEES

    async function loadEmployees() {

        try {

            const employees = await request("admin/employees");

            const list = document.getElementById("dd-employee-list");
            const select = document.getElementById("dd-task-employee");

            list.replaceChildren();

            select.replaceChildren(
                new Option("Select Employee", "")
            );

            employees.forEach(employee => {

                const row = document.createElement("tr");

                [
                    employee.code || employee.id,
                    employee.name,
                    employee.email,
                    employee.rate || "0"
                ].forEach(value => {

                    const cell = document.createElement("td");
                    cell.textContent = value;
                    row.appendChild(cell);

                });

                list.appendChild(row);

                select.add(new Option(
                    employee.name + " (" + (employee.code || employee.id) + ")",
                    employee.id
                ));

            });

        } catch (error) {
            showMessage("dd-employee-message", error.message);
        }

    }


    // LOAD MANAGERS

    async function loadManagers() {

        try {

            const managers = await request("admin/managers");

            const list = document.getElementById("dd-manager-list");
            const select = document.getElementById("dd-task-manager");

            list.replaceChildren();

            select.replaceChildren(
                new Option("Select Manager", "")
            );

            managers.forEach(manager => {

                const row = document.createElement("tr");

                [
                    manager.code || manager.id,
                    manager.name,
                    manager.email
                ].forEach(value => {

                    const cell = document.createElement("td");
                    cell.textContent = value;
                    row.appendChild(cell);

                });

                list.appendChild(row);

                select.add(new Option(
                    manager.name,
                    manager.id
                ));

            });

        } catch (error) {
            showMessage("dd-manager-message", error.message);
        }

    }


    // CREATE EMPLOYEE

    document.getElementById("dd-employee-form")
        .addEventListener("submit", async function (event) {

            event.preventDefault();

            const data = Object.fromEntries(new FormData(this));

            try {

                const result = await request("admin/employees", {
                    method: "POST",
                    body: JSON.stringify(data)
                });

                showMessage("dd-employee-message", result.message);

                this.reset();

                await loadEmployees();
                await loadStats();

            } catch (error) {

                showMessage("dd-employee-message", error.message);

            }

        });


    // CREATE MANAGER

    document.getElementById("dd-manager-form")
        .addEventListener("submit", async function (event) {

            event.preventDefault();

            const data = Object.fromEntries(new FormData(this));

            try {

                const result = await request("admin/managers", {
                    method: "POST",
                    body: JSON.stringify(data)
                });

                showMessage("dd-manager-message", result.message);

                this.reset();

                await loadManagers();
                await loadStats();

            } catch (error) {

                showMessage("dd-manager-message", error.message);

            }

        });


    // ALLOCATE TASK

    document.getElementById("dd-task-form")
        .addEventListener("submit", async function (event) {

            event.preventDefault();

            const data = Object.fromEntries(new FormData(this));

            data.employee_id = Number(data.employee_id);
            data.manager_id = Number(data.manager_id);
            data.deliverable_count = Number(data.deliverable_count);

            try {

                const result = await request("admin/tasks", {
                    method: "POST",
                    body: JSON.stringify(data)
                });

                showMessage("dd-task-message", result.message);

                this.reset();

                await loadStats();

            } catch (error) {

                showMessage("dd-task-message", error.message);

            }

        });


    loadStats();
    loadEmployees();
    loadManagers();

});
