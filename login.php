<?php
require_once __DIR__ . '/includes/seguridad.php';

// Si ya hay una sesión activa, no tiene sentido mostrar el login de nuevo
if (isset($_SESSION['id_usuario'])) {
    header('Location: dashboard.php');
    exit;
}

// Mensaje de error dejado por procesar_login.php (patrón Post/Redirect/Get)
$error = $_SESSION['error_login'] ?? null;
unset($_SESSION['error_login']);

$tituloPagina = 'Iniciar sesión';
$layout       = 'auth';
require __DIR__ . '/includes/cabecera.php';
?>

<div class="ts-tema-flotante">
    <button type="button" class="btn btn-sm btn-outline-secondary" data-alternar-tema aria-pressed="false">
        <span data-tema-icono aria-hidden="true">🌙</span>
        <span data-tema-texto>Modo oscuro</span>
    </button>
</div>

<div class="card">
    <div class="card-body p-4">
        <div class="text-center mb-4">
            <span class="ts-logo mb-2" style="width:3rem;height:3rem;font-size:1.1rem;" aria-hidden="true">TS</span>
            <h1 class="h3 mb-1">TecnoStock</h1>
            <p class="text-body-secondary mb-0">Sistema de inventario · Inicia sesión para continuar</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form action="procesar_login.php" method="POST" class="needs-validation" novalidate>
            <?= csrf_campo() ?>

            <div class="mb-3">
                <label for="correo" class="form-label required">Correo electrónico</label>
                <input type="email" class="form-control" id="correo" name="correo"
                       autocomplete="username" placeholder="nombre@correo.cl" required autofocus>
                <div class="invalid-feedback">Ingresa un correo electrónico válido.</div>
            </div>

            <div class="mb-4">
                <label for="clave" class="form-label required">Contraseña</label>
                <div class="input-group has-validation">
                    <input type="password" class="form-control" id="clave" name="clave"
                           autocomplete="current-password" required minlength="6">
                    <button type="button" class="btn btn-outline-secondary" data-mostrar-clave="#clave"
                            aria-pressed="false" aria-label="Mostrar u ocultar la contraseña">Mostrar</button>
                    <div class="invalid-feedback">La contraseña debe tener al menos 6 caracteres.</div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2">Ingresar</button>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/pie.php'; ?>
