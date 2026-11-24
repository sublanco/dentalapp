
import { useState } from "react";

export default function Login({ onLogin }) {
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [cargando, setCargando] = useState(false);

  async function iniciarSesion(e) {
    e.preventDefault();
    setError("");
    setCargando(true);

    try {
      // Obtener la cookie de protección CSRF
      const csrf = await fetch(
        "http://localhost:8000/sanctum/csrf-cookie",
        { credentials: "include" }
      );

      if (!csrf.ok) {
        throw new Error("No se pudo iniciar la sesión.");
      }

      // Leer la cookie XSRF-TOKEN
      const token = decodeURIComponent(
        document.cookie
          .split("; ")
          .find((cookie) => cookie.startsWith("XSRF-TOKEN="))
          ?.split("=")[1] || ""
      );

      if (!token) {
        throw new Error("No se pudo obtener el token de seguridad.");
      }

      const respuesta = await fetch(
        "http://localhost:8000/api/login",
        {
          method: "POST",
          credentials: "include",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            "X-XSRF-TOKEN": token,
          },
          body: JSON.stringify({ email, password }),
        }
      );

      if (!respuesta.ok) {
        if (respuesta.status === 422) {
          throw new Error("Correo o contraseña incorrectos.");
        }
        throw new Error("No se pudo iniciar sesión.");
      }

      const datos = await respuesta.json();
      onLogin(datos.user);
    } catch (err) {
      setError(err.message);
    } finally {
      setCargando(false);
    }
  }

  return (
    <div className="login-contenedor">

      <div className="login-card">

        <div className="login-encabezado">
          <h1>Odontología Doliani</h1>
          <p>Sistema de gestión odontológica</p>
          <span>Dra. Laura Doliani</span>
        </div>

        <div className="login-cuerpo">

          <h2>Iniciar sesión</h2>

          <p className="login-subtitulo">
            Ingresá tus credenciales para acceder al sistema.
          </p>

          <form onSubmit={iniciarSesion}>

            <div className="login-campo">
              <label htmlFor="email">
                Correo electrónico
              </label>

              <input
                id="email"
                type="email"
                placeholder="Correo electrónico"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                required
                autoComplete="username"
              />
            </div>

            <div className="login-campo">
              <label htmlFor="password">
                Contraseña
              </label>

              <input
                id="password"
                type="password"
                placeholder="Contraseña"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                required
                autoComplete="current-password"
              />
            </div>

            {error && (
              <p className="login-error" role="alert">
                {error}
              </p>
            )}

            <button
              className="login-boton"
              type="submit"
              disabled={cargando}
            >
              {cargando ? "Ingresando..." : "Ingresar"}
            </button>

          </form>

          <div className="login-footer">
            Acceso exclusivo para personal autorizado
          </div>

        </div>

      </div>

    </div>
  );
}