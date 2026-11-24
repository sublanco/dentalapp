
import { useState, useEffect } from "react";
import { apiFetch } from "./api";
import "./Agenda.css";

function fechaLocal(fecha) {
    const anio = fecha.getFullYear();
    const mes = String(fecha.getMonth() + 1).padStart(2, "0");
    const dia = String(fecha.getDate()).padStart(2, "0");

    return `${anio}-${mes}-${dia}`;
}

export default function Agenda() {
    const [abierta, setAbierta] = useState(true);
    const [fecha, setFecha] = useState(new Date());
    const [turnos, setTurnos] = useState([]);
    const [hora, setHora] = useState("");
    const [paciente, setPaciente] = useState("");
    const [motivo, setMotivo] = useState("");
    const [editando, setEditando] = useState(null);
    const [error, setError] = useState("");
    const [cargando, setCargando] = useState(true);
    const [guardando, setGuardando] = useState(false);
    const [revision, setRevision] = useState(0);

    const diaSeleccionado = fechaLocal(fecha);

    useEffect(() => {
        let vigente = true;

        async function cargarTurnos() {
            setCargando(true);
            setError("");
            setTurnos([]);

            try {
                const respuesta = await apiFetch(
                    `/api/turnos?fecha=${diaSeleccionado}`
                );

                if (!respuesta.ok) {
                    throw new Error("No se pudo consultar la agenda.");
                }

                const datos = await respuesta.json();

                if (vigente) setTurnos(datos);
            } catch (e) {
                if (vigente) setError(e.message);
            } finally {
                if (vigente) setCargando(false);
            }
        }

        cargarTurnos();

        return () => {
            vigente = false;
        };
    }, [diaSeleccionado, revision]);

    function limpiarFormulario() {
        setHora("");
        setPaciente("");
        setMotivo("");
        setEditando(null);
        setError("");
    }

    function cambiarDia(cantidad) {
        const nuevaFecha = new Date(fecha);
        nuevaFecha.setDate(nuevaFecha.getDate() + cantidad);
        setFecha(nuevaFecha);
        limpiarFormulario();
    }

    function seleccionarFecha(valor) {
        if (!valor) return;

        const [anio, mes, dia] = valor.split("-").map(Number);
        setFecha(new Date(anio, mes - 1, dia));
        limpiarFormulario();
    }

    function seleccionarTurno(horario, turno) {
        setError("");
        setHora(horario);
        setPaciente(turno?.paciente || "");
        setMotivo(turno?.motivo || "");
        setEditando(turno?.id || null);
    }

    async function guardarTurno(e) {
        e.preventDefault();
        setError("");
        setGuardando(true);

        const datos = {
            fecha: diaSeleccionado,
            hora,
            paciente: paciente.trim(),
            motivo: motivo.trim(),
        };

        try {
            const respuesta = await apiFetch(
                editando
                    ? `/api/turnos/${editando}`
                    : "/api/turnos",
                {
                    method: editando ? "PUT" : "POST",
                    body: JSON.stringify(datos),
                }
            );

            if (!respuesta.ok) {
                const resultado = await respuesta.json();

                throw new Error(
                    Object.values(resultado.errors || {}).flat()[0] ||
                    resultado.message ||
                    "No se pudo guardar el turno."
                );
            }

            limpiarFormulario();
            setRevision((anterior) => anterior + 1);
        } catch (e) {
            setError(e.message);
        } finally {
            setGuardando(false);
        }
    }

    async function borrarTurno() {
        if (!editando) return;

        if (!window.confirm("¿Deseás borrar este turno?")) {
            return;
        }

        setGuardando(true);
        setError("");

        try {
            const respuesta = await apiFetch(
                `/api/turnos/${editando}`,
                { method: "DELETE" }
            );

            if (!respuesta.ok) {
                throw new Error("No se pudo borrar el turno.");
            }

            limpiarFormulario();
            setRevision((anterior) => anterior + 1);
        } catch (e) {
            setError(e.message);
        } finally {
            setGuardando(false);
        }
    }

    const horariosBase = Array.from(
        { length: 25 },
        (_, i) =>
            `${String(8 + Math.floor(i / 2)).padStart(2, "0")}:${i % 2 === 0 ? "00" : "30"}`
    );

    const horarios = [
        ...new Set([
            ...horariosBase,
            ...turnos.map((turno) => turno.hora.slice(0, 5)),
        ]),
    ].sort();

    if (!abierta) {
        return (
            <button
                className="agenda-boton-flotante"
                onClick={() => setAbierta(true)}
            >
                📒 Agenda
            </button>
        );
    }

    return (
        <aside className="agenda-panel">
            <header className="agenda-portada">
                <h2>📒 Mi agenda</h2>

                <button
                    onClick={() => setAbierta(false)}
                    aria-label="Minimizar agenda"
                >
                    −
                </button>
            </header>

            <div className="agenda-espirales">
                {Array.from({ length: 12 }, (_, i) => (
                    <span key={i}></span>
                ))}
            </div>

            <div className="agenda-hoja">
                <div className="agenda-navegacion">
                    <button
                        disabled={guardando}
                        onClick={() => cambiarDia(-1)}
                    >
                        ❮
                    </button>

                    <div className="agenda-fecha">
                        <span className="agenda-dia">
                            {fecha.getDate()}
                        </span>

                        <h3>
                            {fecha.toLocaleDateString("es-AR", {
                                month: "long",
                                year: "numeric",
                            })}
                        </h3>

                        <p>
                            {fecha.toLocaleDateString("es-AR", {
                                weekday: "long",
                            })}
                        </p>
                    </div>

                    <button
                        disabled={guardando}
                        onClick={() => cambiarDia(1)}
                    >
                        ❯
                    </button>
                </div>

                <div className="agenda-calendario">
                    <input
                        type="date"
                        value={diaSeleccionado}
                        disabled={guardando}
                        onChange={(e) =>
                            seleccionarFecha(e.target.value)
                        }
                    />

                    <button
                        disabled={guardando}
                        onClick={() => {
                            setFecha(new Date());
                            limpiarFormulario();
                        }}
                    >
                        Hoy
                    </button>

                    <button
                        disabled={guardando || cargando}
                        onClick={() => seleccionarTurno("08:00", null)}
                    >
                        + Turno
                    </button>
                </div>
                {error && !hora && !paciente && !editando && (
                    <p className="agenda-error" role="alert">
                        {error}
                    </p>
                )}

                {cargando && <p>Cargando agenda...</p>}

                <div className="agenda-encabezado">
                    <span>Hora</span>
                    <span>Paciente y motivo</span>
                </div>

                {!cargando && horarios.map((horario) => {
                    const turno = turnos.find(
                        (t) => t.hora.slice(0, 5) === horario
                    );

                    return (
                        <button
                            key={horario}
                            className="agenda-renglon"
                            disabled={guardando}
                            onClick={() =>
                                seleccionarTurno(horario, turno)
                            }
                        >
                            <span className="agenda-hora">
                                {horario}
                            </span>

                            <span className="agenda-anotacion">
                                <strong>{turno?.paciente}</strong>
                                <em>{turno?.motivo}</em>
                            </span>
                        </button>
                    );
                })}

                {(hora || paciente || editando || hora === "00:00") && (
                    <form
                        className="agenda-formulario"
                        onSubmit={guardarTurno}
                    >
                        <h3>
                            {editando ? "Modificar turno" : "Nuevo turno"}
                        </h3>

                        <label>Hora</label>
                        <input
                            type="time"
                            value={hora}
                            onChange={(e) => setHora(e.target.value)}
                            required
                        />

                        <label>Paciente</label>
                        <input
                            type="text"
                            value={paciente}
                            onChange={(e) => setPaciente(e.target.value)}
                            placeholder="Nombre y apellido"
                            maxLength={150}
                            autoFocus
                            required
                        />
                        <label>Motivo</label>
                        <input
                            type="text"
                            value={motivo}
                            onChange={(e) => setMotivo(e.target.value)}
                            placeholder="Motivo de la visita"
                            maxLength={255}
                        />
                        {error && (
                            <p className="agenda-error" role="alert">
                                {error}
                            </p>
                        )}

                        <div className="agenda-acciones">
                            <button type="submit" disabled={guardando}>
                                Guardar
                            </button>

                            <button
                                type="button"
                                disabled={guardando}
                                onClick={limpiarFormulario}
                            >
                                Cerrar
                            </button>

                            {editando && (
                                <button
                                    type="button"
                                    disabled={guardando}
                                    onClick={borrarTurno}
                                >
                                    Borrar
                                </button>
                            )}
                        </div>
                    </form>
                )}
            </div>
        </aside>
    );
}
