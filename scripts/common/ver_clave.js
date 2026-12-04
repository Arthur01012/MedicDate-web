document.querySelectorAll(".js-ver-clave").forEach(function (botonOjo) {
    botonOjo.addEventListener("click", function () {
        const txtClave = document.getElementById(botonOjo.dataset.clave);
        if (!txtClave) {
            return;
        }
        const oculta = txtClave.type === "password";
        txtClave.type = oculta ? "text" : "password";
        botonOjo.setAttribute("aria-pressed", String(oculta));
        botonOjo.setAttribute("aria-label", oculta ? "Ocultar contraseña" : "Mostrar contraseña");
    });
});
