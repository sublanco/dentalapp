import { useEffect, useState } from "react";
import { useNavigate, useParams } from "react-router";
import { apiFetch } from "../api";
import "./FichaIntegral.css";
import ConsultaDelDia from "./ConsultaDelDia";
import HistorialConsultas from "./HistorialConsultas";

function PacientePanel() {
    const { id } = useParams();
    const navigate = useNavigate();

    const [paciente, setPaciente] = useState(null);
    const [cargando, setCargando] = useState(true);
    const [error, setError] = useState("");
    const [revisionConsultas, setRevisionConsultas] = useState(0);

    useEffect(() => {
        async function obtenerPaciente() {
            try {
                setCargando(true);
                setError("");

                const respuesta = await apiFetch(
                    `/api/pacientes/${id}`
                );

                if (!respuesta.ok) {
                    throw new Error("No se pudo obtener el paciente");
                }

                const datos = await respuesta.json();
                setPaciente(datos);
            } catch (err) {
                console.error("Error al obtener paciente:", err);
                setError("No se pudo cargar el paciente.");
            } finally {
                setCargando(false);
            }
        }

        obtenerPaciente();
    }, [id]);

    if (cargando) {
        return (
            <div className="paciente-panel-page">
                <div className="paciente-panel-mensaje">
                    <h2>Cargando paciente...</h2>
                </div>
            </div>
        );
    }

    if (error || !paciente) {
        return (
            <div className="paciente-panel-page">
                <div className="paciente-panel-mensaje">
                    <h2>No se pudo cargar el paciente</h2>
                    <p>{error || "El paciente no existe."}</p>

                    <button
                        className="btn-panel-volver"
                        onClick={() => navigate("/pacientes")}
                    >
                        ← Volver a pacientes
                    </button>
                </div>
            </div>
        );
    }

    return (
        <div className="ficha-integral">

            <header className="ficha-encabezado">
                <div>
                    <h1>Ficha integral del paciente</h1>
                    <p>Información y gestión odontológica</p>
                </div>

                <button
                    type="button"
                    className="ficha-boton"
                    onClick={() => navigate("/pacientes")}
                >
                    ← Volver a pacientes
                </button>
            </header>

            {/* Identificación del paciente */}

            <section className="ficha-identificacion">

                <div className="ficha-identidad">
                    <span>PACIENTE</span>

                    <h2>
                        {paciente.apellido}, {paciente.nombre}
                    </h2>

                    <p>
                        Obra social:{" "}
                        {paciente.obra_social || "No registrada"}
                    </p>

                    {Boolean(Number(paciente.archivado)) && (
                        <strong className="ficha-archivado">
                            Paciente archivado
                        </strong>
                    )}
                </div>

                <div className="ficha-afiliado">
                    <span>NÚMERO DE ASOCIADO</span>

                    <strong>
                        {paciente.numero_afiliado || "No registrado"}
                    </strong>
                </div>

            </section>

            {/* 1. Datos personales */}

            <section className="ficha-seccion">

                <h2>1. Datos personales y cobertura médica</h2>

                <div className="ficha-datos-grid">

                    <div className="ficha-dato">
                        <span>DNI</span>
                        <strong>
                            {paciente.dni || "No registrado"}
                        </strong>
                    </div>

                    <div className="ficha-dato">
                        <span>Fecha de nacimiento</span>
                        <strong>
                            {paciente.fecha_nacimiento
                                ? new Date(
                                    `${paciente.fecha_nacimiento.slice(0, 10)}T00:00:00`
                                ).toLocaleDateString("es-AR")
                                : "No registrada"}
                        </strong>
                    </div>

                    <div className="ficha-dato">
                        <span>Teléfono</span>
                        <strong>
                            {paciente.telefono || "No registrado"}
                        </strong>
                    </div>

                    <div className="ficha-dato">
                        <span>Correo electrónico</span>
                        <strong>
                            {paciente.email || "No registrado"}
                        </strong>
                    </div>

                    <div className="ficha-dato">
                        <span>Obra social / Mutual</span>
                        <strong>
                            {paciente.obra_social || "No registrada"}
                        </strong>
                    </div>

                    <div className="ficha-dato">
                        <span>Número de asociado</span>
                        <strong>
                            {paciente.numero_afiliado || "No registrado"}
                        </strong>
                    </div>

                </div>

                <div className="ficha-observaciones">
                    <h3>Observaciones del paciente</h3>
                    <p>
                        {paciente.observaciones ||
                            "Sin observaciones registradas."}
                    </p>
                </div>

            </section>

            {/* 2. Consulta del día */}

            <section className="ficha-seccion">

                <div className="ficha-seccion-encabezado">
                    <h2>2. Consulta del día</h2>
                </div>

                {Number(paciente.archivado) === 1 ? (
                    <p>
                        El paciente está archivado.
                        Reactivalo para registrar nuevas consultas.
                    </p>
                ) : (
                    <ConsultaDelDia
                        key={paciente.id}
                        pacienteId={paciente.id}
                        onConsultaGuardada={() =>
                            setRevisionConsultas((anterior) => anterior + 1)
                        }
                    />
                )}


                <HistorialConsultas
                    key={`historial-${paciente.id}`}
                    pacienteId={paciente.id}
                    revision={revisionConsultas}
                    pacienteArchivado={Number(paciente.archivado) === 1}
                    onConsultaActualizada={() =>
                        setRevisionConsultas((anterior) => anterior + 1)
                    }
                />

            </section>

            {/* 3. Historia clínica */}

            <section className="ficha-seccion">

                <div className="ficha-seccion-encabezado">
                    <h2>3. Historia clínica</h2>

                    <button
                        type="button"
                        className="ficha-boton"
                        onClick={() =>
                            navigate(`/historias-clinicas/${paciente.id}`)
                        }
                    >
                        Ver historia clínica
                    </button>
                </div>

                <p className="ficha-descripcion">
                    Antecedentes médicos, alergias, medicamentos
                    y demás información clínica.
                </p>

            </section>

            {/* 4. Odontograma */}

            <section className="ficha-seccion">

                <div className="ficha-seccion-encabezado">
                    <h2>4. Odontograma</h2>

                    <button
                        type="button"
                        className="ficha-boton"
                        onClick={() =>
                            navigate(`/pacientes/${paciente.id}/odontograma`)
                        }
                    >
                        Ver odontograma
                    </button>
                </div>

                <p className="ficha-descripcion">
                    Registro del estado de las piezas dentales.
                </p>

            </section>

        </div>
    );
}

export default PacientePanel;
