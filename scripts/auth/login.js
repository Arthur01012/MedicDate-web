const txtClave = document.getElementById("clave");
const botonOjo = document.getElementById("botonOjo");

function verOcultarClave() {
    if (!txtClave || !botonOjo) {
        return;
    }
    const oculta = txtClave.type === "password";
    txtClave.type = oculta ? "text" : "password";
    botonOjo.setAttribute("aria-pressed", String(oculta));
    botonOjo.setAttribute("aria-label", oculta ? "Ocultar contraseña" : "Mostrar contraseña");
}

if (botonOjo && txtClave) {
    botonOjo.addEventListener("click", verOcultarClave);
}
