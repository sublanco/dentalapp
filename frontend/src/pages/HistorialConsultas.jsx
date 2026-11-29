import { useEffect, useState } from "react";
import { apiFetch } from "../api";
import "./HistorialConsultas.css";
import ConsultaDelDia from "./ConsultaDelDia";

function formatearFecha(fecha) {
  if (!fecha) return "";

  return fecha.slice(0, 10).split("-").reverse().join("/");
}
function HistorialConsultas({
  pacienteId,
  revision = 0,
  pacienteArchivado = false,
  onConsultaActualizada,
}) {
  const [consultas, setConsultas] = useState([]);
  const [cargando, setCargando] = useState(true);
  const [error, setError] = useState("");
  const [expandidas, setExpandidas] = useState([]);
  const [consultaEnEdicion, setConsultaEnEdicion] = useState(null);
  useEffect(() => {
    let cancelado = false;

    async function cargarConsultas() {
      setCargando(true);
      setError("");

      try {
        const respuesta = await apiFetch(
          `/api/consultas?paciente_id=${encodeURIComponent(pacienteId)}`
        );

        if (!respuesta.ok) {
          throw new Error(
            "No se pudo recuperar el historial."
          );
        }

        const datos = await respuesta.json();

        if (!cancelado) {
          setConsultas(datos);
        }
      } catch (error) {
        if (!cancelado) {
          setError(error.message);
        }
      } finally {
        if (!cancelado) {
          setCargando(false);
        }
      }
    }

    cargarConsultas();

    return () => {
      cancelado = true;
    };
  }, [pacienteId, revision]);

  function alternarDetalle(id) {
    setExpandidas((anteriores) =>
      anteriores.includes(id)
        ? anteriores.filter((item) => item !== id)
        : [...anteriores, id]
    );
  }

  function iniciarEdicion(consulta) {
    if (pacienteArchivado || consulta.anulada) {
      return;
    }

    if (consultaEnEdicion !== null) {
      return;
    }

    setConsultaEnEdicion(consulta.id);

    setExpandidas((anteriores) =>
      anteriores.includes(consulta.id)
        ? anteriores
        : [...anteriores, consulta.id]
    );
  }

  return (
    <div className="historial-consultas">

      <div className="historial-consultas-encabezado">
        <h3>Historial de consultas</h3>

        {!cargando && !error && (
          <span>
            {consultas.length} consultas registradas
          </span>
        )}
      </div>

      {cargando && (
        <p>Cargando historial...</p>
      )}

      {error && (
        <div className="historial-consultas-error" role="alert">
          {error}
        </div>
      )}

      {!cargando && !error && consultas.length === 0 && (
        <p className="historial-consultas-vacio">
          El paciente todavía no tiene consultas registradas.
        </p>
      )}

      {!cargando && !error && consultas.map((consulta) => {
        const expandida = expandidas.includes(consulta.id);

        return (
          <article
            key={consulta.id}
            className={`historial-consulta ${consulta.anulada
              ? "historial-consulta-anulada"
              : ""
              }`}
          >

            <div className="historial-consulta-cabecera">

              <div>
                <strong>
                  {formatearFecha(consulta.fecha_consulta)}
                </strong>

                <span className="historial-consulta-numero">
                  Consulta N° {consulta.id}
                </span>
              </div>

              <span
                className={
                  consulta.anulada
                    ? "historial-estado-anulada"
                    : "historial-estado-activa"
                }
              >
                {consulta.anulada ? "Anulada" : "Activa"}
              </span>


              <button
                type="button"
                className="historial-ver-detalle"
                aria-expanded={expandida}
                onClick={() => alternarDetalle(consulta.id)}
              >
                {expandida
                  ? "Ocultar detalle"
                  : "Ver detalle"}
              </button>

              {!pacienteArchivado && !consulta.anulada && (
                <button
                  type="button"
                  className="historial-modificar"
                  disabled={consultaEnEdicion !== null}
                  onClick={() => iniciarEdicion(consulta)}
                >
                  Modificar
                </button>
              )}


            </div>

            {consulta.anulada && (
              <div className="historial-aviso-anulacion">

                <strong>Consulta anulada</strong>

                <p>
                  Motivo: {consulta.motivo_anulacion || "No registrado"}
                </p>

                <p>
                  Fecha: {formatearFecha(consulta.fecha_anulacion)}
                </p>

                <p>
                  Responsable: {
                    consulta.usuario_anulacion?.name ||
                    "No registrado"
                  }
                </p>

              </div>
            )}

            {consultaEnEdicion === consulta.id &&
              !pacienteArchivado &&
              !consulta.anulada && (
                <div className="historial-formulario-edicion">

                  <h4>Modificar consulta N° {consulta.id}</h4>

                  <p>
                    Los datos anteriores se conservarán
                    automáticamente en el historial de modificaciones.
                  </p>

                  <ConsultaDelDia
                    key={`editar-${consulta.id}`}
                    pacienteId={pacienteId}
                    consultaEditar={consulta}
                    onCancelarEdicion={() =>
                      setConsultaEnEdicion(null)
                    }
                    onConsultaGuardada={() => {
                      setConsultaEnEdicion(null);
                      onConsultaActualizada?.();
                    }}
                  />

                </div>
              )}


            {expandida && (
              <div className="historial-consulta-detalle">

                <h4>Tratamientos realizados</h4>

                {consulta.detalles?.length > 0 ? (
                  <div className="historial-tabla-contenedor">

                    <table className="historial-tabla">

                      <thead>
                        <tr>
                          <th>Fecha</th>
                          <th>Diente N°</th>
                          <th>Cara</th>
                          <th>Código</th>
                        </tr>
                      </thead>

                      <tbody>
                        {consulta.detalles.map((detalle) => (
                          <tr key={detalle.id}>
                            <td>
                              {formatearFecha(consulta.fecha_consulta)}
                            </td>
                            <td>{detalle.numero_diente || "—"}</td>
                            <td>{detalle.cara || "—"}</td>
                            <td>{detalle.codigo}</td>
                          </tr>
                        ))}
                      </tbody>

                    </table>

                  </div>
                ) : (
                  <p>Sin tratamientos detallados.</p>
                )}

                {consulta.motivo_consulta && (
                  <>
                    <h4>Motivo de consulta</h4>
                    <p>{consulta.motivo_consulta}</p>
                  </>
                )}

                {consulta.diagnostico && (
                  <>
                    <h4>Diagnóstico</h4>
                    <p>{consulta.diagnostico}</p>
                  </>
                )}

                {consulta.tratamiento && (
                  <>
                    <h4>Tratamiento</h4>
                    <p>{consulta.tratamiento}</p>
                  </>
                )}

                <h4>Observaciones</h4>

                <div className="historial-observaciones">
                  {consulta.observaciones ||
                    "Sin observaciones registradas."}
                </div>

              </div>
            )}

          </article>
        );
      })}

    </div>
  );
}

export default HistorialConsultas;
