$(document).ready(function () {

    const API_URL = "api.php";
    let currentUser = null;

    const TOKEN_KEY = "jwt_token_splitweb";

    function saveToken(token) {
        localStorage.setItem(TOKEN_KEY, token);
    }

    function getToken() {
        return localStorage.getItem(TOKEN_KEY);
    }

    function removeToken() {
        localStorage.removeItem(TOKEN_KEY);
    }

    $.ajaxSetup({
        beforeSend: function (xhr) {
            const token = getToken();
            if (token) {
                xhr.setRequestHeader("Authorization", "Bearer " + token);
            }
        }
    });

    function showAlert(message, type) {
        const $alert = $('<div class="alert" role="alert"></div>')
            .addClass("alert-" + type)
            .text(message);
        $("#alerts").empty().append($alert);
    }

    function clearAlerts() {
        $("#alerts").empty();
    }

    function toFieldErrors(apiErrors, fieldNames) {
        const result = {};
        for (const key in fieldNames) {
            if (apiErrors[key]) {
                result[fieldNames[key]] = apiErrors[key];
            }
        }
        return result;
    }

    function formatDate(sqlDate) {
        const parts = sqlDate.split(" ");
        const date = parts[0].split("-");
        return date[2] + "/" + date[1] + "/" + date[0] + " " + parts[1].substring(0, 5);
    }

    function formatAmount(amount) {
        return Number(amount).toLocaleString("es-ES", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + " €";
    }

    function handleApiError(xhr, fallbackMessage) {
        const response = xhr.responseJSON || {};
        if (xhr.status === 401) {
            showLoggedOut("login");
            showAlert("Tu sesión ha caducado. Vuelve a iniciar sesión.", "warning");
            return;
        }
        showAlert(response.mensaje || fallbackMessage, "danger");
    }

    function showView(view) {
        $("#view-login, #view-register, #view-expenses, #view-balance").hide();
        $("#view-" + view).show();
    }

    function showLoggedIn(user) {
        currentUser = user;
        $("#nav-login, #nav-register").hide();
        $("#current-nickname").text(user.nickname);
        $("#nav-expenses, #nav-balance, #nav-logout").show();
        showView("expenses");
        loadExpenses();
    }

    function showLoggedOut(view) {
        removeToken();
        currentUser = null;
        $("#nav-expenses, #nav-balance, #nav-logout").hide();
        $("#balance-table").empty();
        $("#btn-settle").hide();
        $("#current-nickname").text("");
        $("#expenses-table").empty();
        $("#filterConcept").val("");
        $("#filterMine").prop("checked", false);
        $("#noResults").hide();
        $("#nav-login, #nav-register").show();
        showView(view);
    }

    function checkSession() {
        if (!getToken()) {
            showLoggedOut("login");
            return;
        }
        $.ajax({
            url: API_URL + "?recurso=auth&accion=miperfil",
            method: "GET",
            dataType: "json",
            success: function (response) {
                showLoggedIn(response.usuario);
            },
            error: function () {
                showLoggedOut("login");
            }
        });
    }

    $("#nav-login a").on("click", function (event) {
        event.preventDefault();
        clearAlerts();
        showView("login");
    });

    $("#nav-register a").on("click", function (event) {
        event.preventDefault();
        clearAlerts();
        showView("register");
    });

    $("#nav-expenses a").on("click", function (event) {
        event.preventDefault();
        clearAlerts();
        showView("expenses");
        loadExpenses();
    });

    $("#nav-balance a").on("click", function (event) {
        event.preventDefault();
        clearAlerts();
        showView("balance");
        loadBalance();
    });

    $.validator.setDefaults({
        errorElement: "span",
        errorClass: "error",
        highlight: function (element) {
            $(element).closest(".form-group").addClass("has-error");
        },
        unhighlight: function (element) {
            $(element).closest(".form-group").removeClass("has-error");
        }
    });

    $("#formLogin").validate({
        rules: {
            fEmail:    { required: true, email: true },
            fPassword: { required: true }
        },
        
        submitHandler: function (form) {
            clearAlerts();
            $.ajax({
                url: API_URL + "?recurso=auth&accion=login",
                method: "POST",
                contentType: "application/json; charset=UTF-8",
                dataType: "json",
                data: JSON.stringify({
                    email: $("#loginEmail").val(),
                    password: $("#loginPassword").val()
                }),
                success: function (response) {
                    saveToken(response.token);
                    form.reset();
                    showAlert(response.mensaje, "success");
                    showLoggedIn(response.usuario);
                },
                error: function (xhr) {
                    const response = xhr.responseJSON || {};
                    showAlert(response.mensaje || "No se pudo iniciar sesión.", "danger");
                }
            });
        }
    });

    const registerValidator = $("#formRegister").validate({
        rules: {
            fEmail:     { required: true, email: true, maxlength: 255 },
            fFullName:  { required: true, maxlength: 255 },
            fNickname:  { required: true, maxlength: 255 },
            fPassword:  { required: true, minlength: 8, maxlength: 72 },
            fPassword2: { required: true, equalTo: "#registerPassword" }
        },
        messages: {
            fPassword2: { equalTo: "Las contraseñas no coinciden." }
        },
        submitHandler: function (form) {
            clearAlerts();
            $.ajax({
                url: API_URL + "?recurso=auth&accion=registro",
                method: "POST",
                contentType: "application/json; charset=UTF-8",
                dataType: "json",
                data: JSON.stringify({
                    email: $("#registerEmail").val(),
                    fullName: $("#registerFullName").val(),
                    nickname: $("#registerNickname").val(),
                    password: $("#registerPassword").val(),
                    password2: $("#registerPassword2").val()
                }),
                success: function (response) {
                    form.reset();
                    showView("login");                  
                    showAlert(response.mensaje, "success");
                },
                error: function (xhr) {
                    const response = xhr.responseJSON || {};
                    if (xhr.status === 400 && response.errores) {
                        registerValidator.showErrors(toFieldErrors(response.errores, {
                            email: "fEmail",
                            fullName: "fFullName",
                            nickname: "fNickname",
                            password: "fPassword",
                            password2: "fPassword2"
                        }));
                    } else {
                        showAlert(response.mensaje || "No se pudo completar el registro.", "danger");
                    }
                }
            });
        }
    });

    function loadExpenses() {
        $.ajax({
            url: API_URL + "?recurso=gastos",
            method: "GET",
            dataType: "json",
            success: function (response) {
                renderExpenses(response.gastos);
            },
            error: function (xhr) {
                handleApiError(xhr, "No se pudieron cargar los gastos.");
            }
        });
    }

    function renderExpenses(expenses) {
        const $container = $("#expenses-table").empty();

        if (expenses.length === 0) {
            $container.append($('<p class="text-muted"></p>').text("No hay gastos activos."));
            $("#noResults").hide();
            return;
        }

        const $table = $('<table class="table table-striped"></table>');

        $table.append(
            '<thead><tr><th>Fecha</th><th>Pagador</th><th>Concepto</th>' +
            '<th class="text-right">Importe</th><th>Acciones</th></tr></thead>'
        );

        const $tbody = $("<tbody></tbody>");
        expenses.forEach(function (expense) {
            const isMine = currentUser && expense.payer_email === currentUser.email;
            const $tr = $("<tr></tr>").attr("data-mine", isMine ? "1" : "0");
            $tr.append($("<td></td>").text(formatDate(expense.registration_date)));
            $tr.append($("<td></td>").text(expense.nickname));
            $tr.append($('<td class="concept"></td>').text(expense.concept));
            $tr.append($('<td class="text-right"></td>').text(formatAmount(expense.amount)));

            const $actions = $("<td></td>");
            if (isMine) {
                $actions.append(
                    $('<button type="button" class="btn btn-sm btn-danger btn-cancel">Anular</button>')
                        .attr("data-id", expense.id)
                );
            } else {
                $actions.append($('<span class="text-muted">—</span>'));
            }
            $tr.append($actions);

            $tbody.append($tr);
        });

        $table.append($tbody);
        $container.append($('<div class="table-responsive"></div>').append($table));

        applyExpenseFilters();
    }

    function applyExpenseFilters() {
        const text = $("#filterConcept").val().trim().toLowerCase();
        const onlyMine = $("#filterMine").is(":checked");
        let visible = 0;

        $("#expenses-table tbody tr").each(function () {
            const $row = $(this);
            const concept = $row.find(".concept").text().toLowerCase();
            const matchesText = concept.includes(text);
            const matchesMine = !onlyMine || $row.attr("data-mine") === "1";
            const show = matchesText && matchesMine;
            $row.toggle(show);
            if (show) {
                visible++;
            }
        });

        $("#noResults").toggle(visible === 0);
    }

    $("#filterConcept").on("input", applyExpenseFilters);
    $("#filterMine").on("change", applyExpenseFilters);


    function loadBalance() {
        $.ajax({
            url: API_URL + "?recurso=balance",
            method: "GET",
            dataType: "json",
            success: function (response) {
                renderBalance(response);
            },
            error: function (xhr) {
                handleApiError(xhr, "No se pudo cargar el balance.");
            }
        });
    }

    function renderBalance(data) {
        const $container = $("#balance-table").empty();

        $container.append($("<p></p>").text(
            "Total de gastos activos: " + formatAmount(data.total) +
            " · Parte de cada usuario: " + formatAmount(data.share)
        ));

        const $table = $('<table class="table table-striped"></table>');
        $table.append(
            '<thead><tr><th>Usuario</th><th class="text-right">Pagado</th>' +
            '<th class="text-right">Balance</th><th>Estado</th></tr></thead>'
        );

        const $tbody = $("<tbody></tbody>");
        data.balances.forEach(function (row) {
            let cssClass = "text-muted";
            let sign = "";
            let status = "En paz";
            if (row.balance > 0) {
                cssClass = "text-success";
                sign = "+";
                status = "Le deben";
            } else if (row.balance < 0) {
                cssClass = "text-danger";
                sign = "-";
                status = "Debe";
            }

            const $tr = $("<tr></tr>");
            const $user = $("<td></td>").text(row.nickname);
            if (currentUser && row.email === currentUser.email) {
                $user.append(' <span class="label label-info">tú</span>');
            }
            $tr.append($user);
            $tr.append($('<td class="text-right"></td>').text(formatAmount(row.paid)));
            $tr.append($('<td class="text-right"></td>').addClass(cssClass).text(sign + formatAmount(Math.abs(row.balance))));
            $tr.append($("<td></td>").addClass(cssClass).text(status));
            $tbody.append($tr);
        });

        $table.append($tbody);
        $container.append($('<div class="table-responsive"></div>').append($table));

        $("#btn-settle").toggle(data.total > 0);
    }

    $("#btn-settle").on("click", function () {
        if (!confirm("¿Liquidar todos los gastos? Los balances volverán a 0.")) {
            return;
        }
        clearAlerts();
        $.ajax({
            url: API_URL + "?recurso=balance&accion=liquidar",
            method: "POST",
            dataType: "json",
            success: function (response) {
                showAlert(response.mensaje, response.liquidados > 0 ? "success" : "info");
                loadBalance();
            },
            error: function (xhr) {
                handleApiError(xhr, "No se pudieron liquidar los gastos.");
            }
        });
    });

    const expenseValidator = $("#formExpense").validate({
        rules: {
            fConcept: { required: true, maxlength: 100 },
            fAmount:  { required: true, number: true, min: 0.01 }
        },
        submitHandler: function (form) {
            clearAlerts();
            $.ajax({
                url: API_URL + "?recurso=gastos",
                method: "POST",
                contentType: "application/json; charset=UTF-8",
                dataType: "json",
                data: JSON.stringify({
                    concept: $("#expenseConcept").val(),
                    amount: $("#expenseAmount").val()
                }),
                success: function (response) {
                    form.reset();
                    showAlert(response.mensaje, "success");
                    loadExpenses();
                },
                error: function (xhr) {
                    const response = xhr.responseJSON || {};
                    if (xhr.status === 400 && response.errores) {
                        expenseValidator.showErrors(toFieldErrors(response.errores, {
                            concept: "fConcept",
                            amount: "fAmount"
                        }));
                    } else {
                        handleApiError(xhr, "No se pudo registrar el gasto.");
                    }
                }
            });
        }
    });

    $("#expenses-table").on("click", ".btn-cancel", function () {
        const id = $(this).attr("data-id");
        if (!confirm("¿Seguro que quieres anular este gasto?")) {
            return;
        }
        clearAlerts();
        $.ajax({
            url: API_URL + "?recurso=gastos&id=" + encodeURIComponent(id),
            method: "DELETE",
            dataType: "json",
            success: function (response) {
                showAlert(response.mensaje, "success");
                loadExpenses();
            },
            error: function (xhr) {
                handleApiError(xhr, "No se pudo anular el gasto.");
                loadExpenses();
            }
        });
    });

    $("#btn-logout").on("click", function () {
        clearAlerts();
        $.ajax({
            url: API_URL + "?recurso=auth&accion=logout",
            method: "POST",
            dataType: "json",
            success: function (response) {
                showLoggedOut("login");
                showAlert(response.mensaje, "info");
            },
            error: function () {
                showLoggedOut("login");
            }
        });
    });
    
    checkSession();
});