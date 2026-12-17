/*
 * Ingresar con Google en la web (CU-31).
 *
 * El script oficial de Google (accounts.google.com/gsi/client) dibuja el
 * botón. Cuando la persona elige su cuenta, Google llama a esta función con
 * un "ID token" (respuesta.credential). Lo ponemos en un formulario oculto
 * que ya tiene el @csrf de Laravel y lo mandamos al servidor, que es quien
 * verifica el token (ServicioGoogle). El navegador nunca decide quién entra.
 */
window.cocoIngresarConGoogle = function (respuesta) {
    var formulario = document.getElementById('formulario-google');
    formulario.elements.credential.value = respuesta.credential;
    formulario.submit();
};
