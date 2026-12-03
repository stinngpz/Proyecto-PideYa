{{-- Envía con Fetch cualquier <form data-fetch> de la página.
     data-metodo: POST, PUT o DELETE (por defecto POST)
     data-confirmar: texto de confirmación antes de enviar (opcional)
     Los errores salen en #errores y el mensaje de éxito en #aviso. --}}
<script>
const tokenCsrf = document.querySelector('meta[name="csrf-token"]').content;
const cajaErrores = document.getElementById('errores');
const cajaAviso = document.getElementById('aviso');

function mostrarErrores(lista) {
    cajaAviso.classList.add('hidden');
    cajaErrores.replaceChildren();
    lista.forEach(function (texto) {
        const linea = document.createElement('p');
        linea.textContent = texto;
        cajaErrores.appendChild(linea);
    });
    cajaErrores.classList.remove('hidden');
    cajaErrores.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

document.querySelectorAll('form[data-fetch]').forEach(function (formulario) {
    formulario.addEventListener('submit', async function (evento) {
        evento.preventDefault();

        if (formulario.dataset.confirmar && !confirm(formulario.dataset.confirmar)) {
            return;
        }

        // FormData también toma los campos de la fila que usan form="id-del-formulario"
        const datos = new FormData(formulario);
        const metodo = (formulario.dataset.metodo || 'POST').toUpperCase();
        // Laravel recibe PUT y DELETE como POST con el campo _method
        if (metodo !== 'POST') {
            datos.append('_method', metodo);
        }

        // Mientras se envía, el botón avisa y no se puede volver a presionar
        const boton = formulario.querySelector('button:not([type="button"])');
        const textoOriginal = boton ? boton.textContent : '';
        if (boton) {
            boton.disabled = true;
            boton.textContent = 'Procesando...';
        }

        const respuesta = await fetch(formulario.action, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': tokenCsrf },
            body: datos,
        });
        const resultado = await respuesta.json().catch(function () { return {}; });

        if (!respuesta.ok) {
            if (boton) {
                boton.disabled = false;
                boton.textContent = textoOriginal;
            }
            const errores = resultado.errors ? Object.values(resultado.errors).flat() : [];
            mostrarErrores(errores.length ? errores : [resultado.message || 'No se pudo completar la acción.']);
            return;
        }

        cajaErrores.classList.add('hidden');

        // El botón cambia para que se note aunque el aviso de arriba no esté a la vista
        if (boton) {
            boton.textContent = 'Listo';
        }

        // El aviso flota abajo a la derecha para verlo desde cualquier parte de la página
        cajaAviso.textContent = resultado.mensaje || 'Listo.';
        cajaAviso.classList.add('fixed', 'bottom-6', 'right-6', 'z-50', 'shadow-lg');
        cajaAviso.classList.remove('hidden');
        // Si el servidor indica a dónde seguir (siguiente paso), va allá; si no, recarga
        setTimeout(function () {
            if (resultado.redirigir) {
                location.href = resultado.redirigir;
            } else {
                location.reload();
            }
        }, 1200);
    });
});

// En los formularios de edición el botón dice "Guardado" y queda apagado hasta que se cambie algún campo
document.querySelectorAll('form[data-fetch][data-metodo="PUT"]').forEach(function (formulario) {
    const boton = formulario.querySelector('button:not([type="button"])');
    // elements también incluye los campos de la fila que usan form="id-del-formulario"
    const campos = Array.from(formulario.elements).filter(function (campo) {
        return campo.name && campo.type !== 'hidden' && campo !== boton;
    });
    if (!boton || campos.length === 0) {
        return;
    }

    const valor = function (campo) {
        return campo.type === 'checkbox' || campo.type === 'radio' ? String(campo.checked) : campo.value;
    };
    const iniciales = campos.map(valor);
    const texto = boton.textContent.trim();

    function revisar() {
        const cambio = campos.some(function (campo, i) { return valor(campo) !== iniciales[i]; });
        boton.disabled = !cambio;
        boton.textContent = cambio ? texto : 'Guardado';
        boton.classList.toggle('opacity-40', !cambio);
        boton.classList.toggle('cursor-default', !cambio);
    }

    campos.forEach(function (campo) {
        campo.addEventListener('input', revisar);
        campo.addEventListener('change', revisar);
    });
    revisar();
});
</script>
