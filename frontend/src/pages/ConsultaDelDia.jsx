import { useId, useState } from "react";
import { apiFetch } from "../api";
import "./ConsultaDelDia.css";
const dientesPermanentes = [
    11, 12, 13, 14, 15, 16, 17, 18,
    21, 22, 23, 24, 25, 26, 27, 28,
    31, 32, 33, 34, 35, 36, 37, 38,
    41, 42, 43, 44, 45, 46, 47, 48
];

const dientesTemporales = [
    51, 52, 53, 54, 55,
    61, 62, 63, 64, 65,
    71, 72, 73, 74, 75,
    81, 82, 83, 84, 85
];


function fechaActual() {
    const hoy = new Date();

    const anio = hoy.getFullYear();
    const mes = String(hoy.getMonth() + 1).padStart(2, "0");
    const dia = String(hoy.getDate()).padStart(2, "0");

    return `${anio}-${mes}-${dia}`;
}

function filaVacia() {
    return {
        numero_diente: "",
        cara: "",
        codigo: "",
    };
}

function ConsultaDelDia({
    pacienteId,
    onConsultaGuardada,
    consultaEditar = null,
    onCancelarEdicion,
}) {
    const idFormulario = useId();

    const modoEdicion = consultaEditar !== null;

    const [fecha, setFecha] = useState(() =>
        consultaEditar?.fecha_consulta
            ? consultaEditar.fecha_consulta.slice(0, 10)
            : fechaActual()
    );

    const [detalles, setDetalles] = useState(() =>
        consultaEditar?.detalles?.length > 0
            ? consultaEditar.detalles.map((detalle) => ({
                numero_diente: String(
                    detalle.numero_diente ?? ""
                ),
                cara: detalle.cara ?? "",
                codigo: String(detalle.codigo ?? ""),
            }))
            : [filaVacia()]
    );

    const [observaciones, setObservaciones] = useState(
        consultaEditar?.observaciones ?? ""
    );

    const [guardando, setGuardando] = useState(false);
    const [error, setError] = useState("");
    const [mensaje, setMensaje] = useState("");

    function modificarFila(indice, campo, valor) {
        setMensaje("");

        setDetalles((anteriores) =>
            anteriores.map((fila, i) =>
                i === indice
                    ? { ...fila, [campo]: valor }
                    : fila
            )
        );
    }

    function quitarFila(indice) {
        setMensaje("");

        setDetalles((anteriores) =>
            anteriores.length === 1
                ? [filaVacia()]
                : anteriores.filter((_, i) => i !== indice)
        );
    }

    function limpiarFormulario() {
        setFecha(fechaActual());
        setDetalles([filaVacia()]);
        setObservaciones("");
    }
    function agregarFila() {
        setMensaje("");

        setDetalles((anteriores) => [
            ...anteriores,
            filaVacia(),
        ]);
    }

    async function guardarConsulta(e) {
        e.preventDefault();

        if (guardando) return;

        setError("");
        setMensaje("");

        const tratamientos = detalles
            .map((fila) => ({
                numero_diente: fila.numero_diente.trim(),
                cara: fila.cara.trim(),
                codigo: fila.codigo.trim(),
            }))
            .filter(
                (fila) =>
                    fila.numero_diente ||
                    fila.cara ||
                    fila.codigo
            );

        const tieneDatosAnteriores =
            modoEdicion &&
            Boolean(
                consultaEditar.motivo_consulta?.trim() ||
                consultaEditar.diagnostico?.trim() ||
                consultaEditar.tratamiento?.trim()
            );

        if (
            tratamientos.length === 0 &&
            !observaciones.trim() &&
            !tieneDatosAnteriores
        ) {
            setError(
                "Ingresá un tratamiento o una observación antes de guardar."
            );
            return;
        }



        if (tratamientos.some((fila) => !fila.codigo)) {
            setError(
                "Todos los tratamientos ingresados deben tener un código."
            );
            return;
        }

        const datos = {
            paciente_id: Number(pacienteId),
            fecha_consulta: fecha,
            observaciones: observaciones.trim() || null,
            detalles: tratamientos.map((fila) => ({
                numero_diente: fila.numero_diente || null,
                cara: fila.cara || null,
                codigo: fila.codigo,
            })),
        };

        try {
            setGuardando(true);


            const url = modoEdicion
                ? `/api/consultas/${consultaEditar.id}`
                : "/api/consultas";

            const metodo = modoEdicion ? "PUT" : "POST";

            const respuesta = await apiFetch(url, {
                method: metodo,
                body: JSON.stringify(datos),
            });


            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                const errores = resultado.errors
                    ? Object.values(resultado.errors).flat().join(" ")
                    : "";

                setError(
                    errores ||
                    resultado.mensaje ||
                    resultado.message ||
                    "No se pudo guardar la consulta."
                );

                return;
            }


            if (modoEdicion) {
                setMensaje("Consulta modificada correctamente.");
            } else {
                limpiarFormulario();
                setMensaje("Consulta guardada correctamente.");
            }


            if (onConsultaGuardada) {
                onConsultaGuardada();
            }
        } catch (error) {
            setError(
                "No se pudo confirmar el guardado. Revisá el historial antes de volver a intentarlo."
            );
        } finally {
            setGuardando(false);
        }
    }

    return (
        <div className="consulta-dia">

            <form onSubmit={guardarConsulta}>
                <fieldset
                    disabled={guardando}
                    className="consulta-dia-fieldset"
                >

                    <div className="consulta-dia-fecha">
                        <label htmlFor={`${idFormulario}-fecha`}>
                            Fecha de consulta
                        </label>

                        <input
                            id={`${idFormulario}-fecha`}
                            type="date"
                            value={fecha}
                            onChange={(e) => {
                                setMensaje("");
                                setFecha(e.target.value);
                            }}
                            required
                        />
                    </div>

                    <div className="consulta-dia-tabla-contenedor">

                        <table className="consulta-dia-tabla">

                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Diente N°</th>
                                    <th>Cara</th>
                                    <th>Código</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>

                            <tbody>
                                {detalles.map((fila, indice) => (
                                    <tr key={indice}>

                                        <td>
                                            {fecha.split("-").reverse().join("/")}
                                        </td>

                                        <td>
                                            <select
                                                className="consulta-dia-selector-diente"
                                                aria-label={`Diente del renglón ${indice + 1}`}
                                                value={fila.numero_diente}
                                                onChange={(e) =>
                                                    modificarFila(
                                                        indice,
                                                        "numero_diente",
                                                        e.target.value
                                                    )
                                                }
                                            >
                                                <option value=""></option>

                                                <optgroup label="Dentición permanente">
                                                    {dientesPermanentes.map((diente) => (
                                                        <option key={diente} value={diente}>
                                                            {diente}
                                                        </option>
                                                    ))}
                                                </optgroup>

                                                <optgroup label="Dentición temporal">
                                                    {dientesTemporales.map((diente) => (
                                                        <option key={diente} value={diente}>
                                                            {diente}
                                                        </option>
                                                    ))}
                                                </optgroup>
                                            </select>
                                        </td>

                                        <td>
                                            <input
                                                type="text"
                                                aria-label={`Cara del renglón ${indice + 1}`}
                                                value={fila.cara}
                                                maxLength={50}
                                                onChange={(e) =>
                                                    modificarFila(
                                                        indice,
                                                        "cara",
                                                        e.target.value.toUpperCase().replace(/[^A-Z]/g, "")
                                                    )
                                                }
                                            />
                                        </td>

                                        <td>
                                            <input
                                                type="text"
                                                aria-label={`Código del renglón ${indice + 1}`}
                                                value={fila.codigo}
                                                maxLength={30}
                                                onChange={(e) =>
                                                    modificarFila(
                                                        indice,
                                                        "codigo",
                                                        e.target.value
                                                    )
                                                }
                                            />
                                        </td>

                                        <td>
                                            <button
                                                type="button"
                                                className="consulta-dia-quitar"
                                                onClick={() => quitarFila(indice)}
                                            >
                                                Quitar
                                            </button>
                                        </td>

                                    </tr>
                                ))}
                            </tbody>

                        </table>

                    </div>

                    <button
                        type="button"
                        className="consulta-dia-agregar"
                        onClick={agregarFila}
                    >
                        + Agregar renglón
                    </button>
                    <div className="consulta-dia-observaciones">
                        <label htmlFor={`${idFormulario}-observaciones`}>
                            Observaciones
                        </label>
                        <textarea
                            id={`${idFormulario}-observaciones`}
                            rows={5}
                            value={observaciones}
                            onChange={(e) => {
                                setMensaje("");
                                setObservaciones(e.target.value);
                            }}
                            placeholder="Escribir observaciones de la consulta o del paciente..."
                        />

                    </div>

                    {error && (
                        <div
                            className="consulta-dia-error"
                            role="alert"
                        >
                            {error}
                        </div>
                    )}

                    {mensaje && (
                        <div
                            className="consulta-dia-exito"
                            role="status"
                        >
                            {mensaje}
                        </div>
                    )}

                    <div className="consulta-dia-acciones">

                        <button
                            type="submit"
                            className="consulta-dia-guardar"
                            disabled={guardando}
                        >
                            {guardando
                                ? "Guardando..."
                                : modoEdicion
                                    ? "Guardar cambios"
                                    : "Guardar consulta"}
                        </button>

                        <button
                            type="button"
                            className="consulta-dia-limpiar"
                            onClick={() => {
                                if (modoEdicion) {
                                    if (window.confirm("¿Cancelar la modificación?")) {
                                        onCancelarEdicion?.();
                                    }
                                } else {
                                    if (window.confirm("¿Limpiar los datos ingresados?")) {
                                        limpiarFormulario();
                                        setError("");
                                        setMensaje("");
                                    }
                                }
                            }}
                        >
                            {modoEdicion ? "Cancelar" : "Limpiar"}
                        </button>

                    </div>

                </fieldset>
            </form>

        </div>
    );
}

export default ConsultaDelDia;
