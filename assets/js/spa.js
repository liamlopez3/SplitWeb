$(document).ready(function () {

    const API_URL = "api.php";

    // 1. UTILIDADES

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

    // 2. ALTERNANCIA DE VISTAS

    function showView(view) {
        $("#view-login, #view-register, #view-expenses").hide();
        $("#view-" + view).show();
    }

    function showLoggedIn(user) {
        $("#nav-login, #nav-register").hide();
        $("#current-nickname").text(user.nickname);
        $("#nav-expenses, #nav-logout").show();
        showView("expenses");
        // loadExpenses();   → paso 4
    }

    function showLoggedOut(view) {
        $("#nav-expenses, #nav-logout").hide();
        $("#current-nickname").text("");
        $("#nav-login, #nav-register").show();
        showView(view);
    }

    // 3. COMPROBACIÓN INICIAL DE SESIÓN

    function checkSession() {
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

    // 4. MENÚ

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
    });

    // 5. VALIDACIÓN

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

    // 6. LOGIN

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

    // 7. REGISTRO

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

    // 8. LOGOUT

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

    // 9. ARRANQUE

    checkSession();
});