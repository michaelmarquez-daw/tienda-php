// Dos ayudas pequeñas para los formularios. La tienda funciona igual sin JavaScript:
// las comprobaciones que cuentan están en el servidor (PHP y la base de datos).

// 1. Pedir confirmación antes de enviar (al borrar un disco en el panel).
//    El texto de la pregunta va en el atributo data-confirmar del formulario.
document.querySelectorAll('form[data-confirmar]').forEach(function (formulario) {
    formulario.addEventListener('submit', function (evento) {
        if (!confirm(formulario.dataset.confirmar)) {
            evento.preventDefault();
        }
    });
});

// 2. Evitar el doble clic en "Confirmar pedido": al enviar se desactiva el botón.
document.querySelectorAll('form[data-un-envio]').forEach(function (formulario) {
    formulario.addEventListener('submit', function () {
        var boton = formulario.querySelector('button[type="submit"]');
        boton.disabled = true;
        boton.textContent = 'Enviando el pedido…';
    });
});
