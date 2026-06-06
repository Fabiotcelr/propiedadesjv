<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if (isset($_SESSION['admin'])) {
    if (empty($_SESSION['admin_last_activity'])) {
        $_SESSION['admin_last_activity'] = time();
    }
    header('Location: dashboard.php');
    exit;
}

$error = null;
$sesionExpirada = isset($_GET['expired']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Completa el email y la contraseña.';
    } else {
        try {
            $user = autenticar_usuario($conn, $email, $password);

            if ($user && !usuarioPuedeAccederPanel($user)) {
                $error = 'Tu cuenta no tiene acceso al panel. Si te registraste en el sitio, pronto nos contactaremos contigo.';
            } elseif ($user) {
                require_once __DIR__ . '/includes/bootstrap.php';
                adminIniciarSesion((int) $user['id'], (string) $user['nombre'], (string) ($user['rol'] ?? 'admin'));
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Credenciales incorrectas. Verifica tu email y contraseña.';
            }
        } catch (Throwable $e) {
            $error = 'Error de conexión con la base de datos. Revisa el archivo .env.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — Inmobiliaria JV</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-deep: #0f2744;
            --bg-card: rgba(255, 255, 255, 0.06);
            --border: rgba(255, 255, 255, 0.12);
            --text: #f8fafc;
            --text-muted: #94a3b8;
            --accent: #3b82f6;
            --accent-hover: #60a5fa;
            --accent-glow: rgba(59, 130, 246, 0.3);
            --error-bg: rgba(239, 68, 68, 0.12);
            --error-border: rgba(239, 68, 68, 0.35);
            --error-text: #fca5a5;
            --input-bg: rgba(15, 23, 42, 0.6);
            --radius: 14px;
            --shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'DM Sans', system-ui, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            color: var(--text);
            background: var(--bg-deep);
            background-image:
                radial-gradient(ellipse 80% 50% at 50% -20%, rgba(59, 130, 246, 0.2), transparent),
                radial-gradient(ellipse 60% 40% at 100% 100%, rgba(15, 39, 68, 0.5), transparent),
                linear-gradient(180deg, #0f2744 0%, #1a3a5c 100%);
        }

        .login-wrapper {
            width: 100%;
            max-width: 420px;
            animation: fadeUp 0.6s ease-out;
        }

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(16px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .brand {
            text-align: center;
            margin-bottom: 2rem;
        }

        .brand-icon {
            width: 56px;
            height: 56px;
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--accent), #2563eb);
            border-radius: 16px;
            box-shadow: 0 8px 24px var(--accent-glow);
        }

        .brand-icon svg {
            width: 28px;
            height: 28px;
            color: var(--bg-deep);
        }

        .brand h1 {
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        .brand p {
            margin-top: 0.35rem;
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        .login-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 2rem;
            backdrop-filter: blur(12px);
            box-shadow: var(--shadow);
        }

        .login-card h2 {
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }

        .alert {
            display: flex;
            align-items: flex-start;
            gap: 0.65rem;
            padding: 0.85rem 1rem;
            margin-bottom: 1.25rem;
            font-size: 0.875rem;
            line-height: 1.45;
            color: var(--error-text);
            background: var(--error-bg);
            border: 1px solid var(--error-border);
            border-radius: 10px;
        }

        .alert svg {
            flex-shrink: 0;
            width: 18px;
            height: 18px;
            margin-top: 1px;
        }

        .field {
            margin-bottom: 1.15rem;
        }

        .field label {
            display: block;
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--text-muted);
            margin-bottom: 0.4rem;
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap svg {
            position: absolute;
            left: 0.95rem;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            color: var(--text-muted);
            pointer-events: none;
        }

        .input-wrap input {
            width: 100%;
            padding: 0.8rem 2.75rem 0.8rem 2.65rem;
            font-family: inherit;
            font-size: 0.95rem;
            color: var(--text);
            background: var(--input-bg);
            border: 1px solid var(--border);
            border-radius: 10px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .input-wrap input::placeholder {
            color: #64748b;
        }

        .input-wrap input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-glow);
        }

        .toggle-password {
            position: absolute;
            right: 0.65rem;
            top: 50%;
            transform: translateY(-50%);
            padding: 0.35rem;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-muted);
            line-height: 0;
            border-radius: 6px;
            transition: color 0.2s;
        }

        .toggle-password:hover {
            color: var(--text);
        }

        .toggle-password svg {
            position: static;
            transform: none;
            width: 18px;
            height: 18px;
        }

        .btn-submit {
            width: 100%;
            margin-top: 0.5rem;
            padding: 0.9rem 1.25rem;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--bg-deep);
            background: linear-gradient(135deg, var(--accent), #2563eb);
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: transform 0.15s, box-shadow 0.2s, filter 0.2s;
            box-shadow: 0 4px 14px var(--accent-glow);
        }

        .btn-submit:hover {
            filter: brightness(1.08);
            box-shadow: 0 6px 20px var(--accent-glow);
        }

        .btn-submit:active {
            transform: scale(0.98);
        }

        .footer-note {
            margin-top: 1.5rem;
            text-align: center;
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .footer-note a {
            color: var(--accent);
            text-decoration: none;
        }

        .footer-note a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <header class="brand">
            <div class="brand-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                </svg>
            </div>
            <h1>Inmobiliaria JV</h1>
            <p>Panel de administración</p>
        </header>

        <main class="login-card">
            <h2>Iniciar sesión</h2>

            <?php if ($sesionExpirada): ?>
                <div class="alert" role="alert" style="color:#fde68a;background:rgba(251,191,36,0.12);border-color:rgba(251,191,36,0.35)">
                    <span>Tu sesión expiró por inactividad (20 minutos). Vuelve a iniciar sesión.</span>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert" role="alert">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" novalidate>
                <div class="field">
                    <label for="email">Correo electrónico</label>
                    <div class="input-wrap">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                        </svg>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="tu@email.com"
                            autocomplete="email"
                            required
                            value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                </div>

                <div class="field">
                    <label for="password">Contraseña</label>
                    <div class="input-wrap">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="••••••••"
                            autocomplete="current-password"
                            required
                        >
                        <button type="button" class="toggle-password" aria-label="Mostrar contraseña" title="Mostrar contraseña">
                            <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <svg class="icon-eye-off" hidden xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639a10.45 10.45 0 01-4.006 5.337m-2.322 2.322a4.5 4.5 0 00-6.586-6.586l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Entrar al panel</button>
            </form>
        </main>

        <p class="footer-note">
            <a href="../index.php">← Volver al sitio público</a>
        </p>
    </div>

    <script>
        (function () {
            var toggle = document.querySelector('.toggle-password');
            var input = document.getElementById('password');
            var eye = toggle.querySelector('.icon-eye');
            var eyeOff = toggle.querySelector('.icon-eye-off');

            toggle.addEventListener('click', function () {
                var visible = input.type === 'text';
                input.type = visible ? 'password' : 'text';
                eye.hidden = !visible;
                eyeOff.hidden = visible;
                toggle.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
                toggle.setAttribute('title', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
            });
        })();
    </script>
</body>
</html>
