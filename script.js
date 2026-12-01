/* Cotizador */

const formularioCotizador = document.getElementById("formularioCotizador");

if (formularioCotizador) {
    const campoFecha = document.getElementById("fecha");

    if (campoFecha) {
        const hoy = new Date();
        const anio = hoy.getFullYear();
        const mes = String(hoy.getMonth() + 1).padStart(2, "0");
        const dia = String(hoy.getDate()).padStart(2, "0");

        campoFecha.min = anio + "-" + mes + "-" + dia;
    }
}

/* Seguimiento */

// El seguimiento se conectará posteriormente con la base de datos.