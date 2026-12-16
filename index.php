<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/src/Conexion.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pagos     = [];
$errorBd   = null;
$totalCaja = 0.0;

try {
    $pdo  = Conexion::obtenerConexion();
    $stmt = $pdo->query(
        'SELECT id, metodo, monto_base, ajuste, monto_final, creado_en
         FROM pagos
         ORDER BY creado_en DESC, id DESC'
    );
    $pagos = $stmt->fetchAll();

    foreach ($pagos as $fila) {
        $totalCaja += (float) $fila['monto_final'];
    }
} catch (PDOException $e) {
    $errorBd = 'No se pudo conectar a la base de datos `poo_pagos`. Asegúrate de iniciar MySQL e importar el archivo `database.sql`.';
}

function escapar(string $texto): string
{
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

function formatearMoneda(float $valor): string
{
    return '$' . number_format($valor, 2, '.', ',');
}

function formatearAjuste(float $ajuste): string
{
    if ($ajuste > 0) {
        return '+$' . number_format($ajuste, 2, '.', ',');
    }
    if ($ajuste < 0) {
        return '-$' . number_format(abs($ajuste), 2, '.', ',');
    }
    return '$0.00';
}

function claseBadgeMetodo(string $metodo): string
{
    switch (strtolower($metodo)) {
        case 'tarjeta':
            return 'bg-warning text-dark';
        case 'transferencia':
            return 'bg-info text-dark';
        case 'efectivo':
            return 'bg-success';
        default:
            return 'bg-secondary';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Pagos | POO Interfaces en PHP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <span class="navbar-brand fw-semibold">Sistema de Pagos &mdash; POO con Interfaces</span>
            <span class="navbar-text text-white-50 small">PHP &bull; PDO &bull; MySQL &bull; Bootstrap 5</span>
        </div>
    </nav>

    <main class="container py-4">
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= $flash['tipo'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show shadow-sm" role="alert">
                <?= escapar((string) $flash['mensaje']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <?php if ($errorBd !== null): ?>
            <div class="alert alert-warning shadow-sm" role="alert">
                <strong>Atención:</strong> <?= escapar($errorBd) ?>
            </div>
        <?php endif; ?>

        <div class="row justify-content-center g-4">
            <div class="col-lg-10">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3">
                        <h1 class="h5 mb-0 fw-semibold">Registrar nuevo pago</h1>
                    </div>
                    <div class="card-body">
                        <form action="procesar.php" method="POST">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-5">
                                    <label for="monto_base" class="form-label fw-medium">Monto base ($)</label>
                                    <input
                                        type="number"
                                        class="form-control"
                                        id="monto_base"
                                        name="monto_base"
                                        step="0.01"
                                        min="0.01"
                                        placeholder="Ej. 100.00"
                                        required
                                    >
                                </div>

                                <div class="col-md-4">
                                    <label for="metodo" class="form-label fw-medium">Modalidad de pago</label>
                                    <select class="form-select" id="metodo" name="metodo" required>
                                        <option value="" selected disabled>Selecciona un método...</option>
                                        <option value="tarjeta">Tarjeta (+5% de recargo)</option>
                                        <option value="transferencia">Transferencia (0% de ajuste)</option>
                                        <option value="efectivo">Efectivo (-3% de descuento)</option>
                                    </select>
                                </div>

                                <div class="col-md-3 d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        Procesar pago
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="card-footer bg-white border-top">
                        <div class="small text-muted d-flex flex-wrap gap-3">
                            <span><strong>Contrato <code>MetodoPago</code>:</strong></span>
                            <span><strong>PagoTarjeta:</strong> +5% recargo</span>
                            <span><strong>PagoTransferencia:</strong> 0% ajuste</span>
                            <span><strong>PagoEfectivo:</strong> -3% descuento</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-10">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h2 class="h5 mb-0 fw-semibold">Historial de transacciones</h2>
                        <div class="d-flex gap-2">
                            <span class="badge text-bg-secondary">Registros: <?= count($pagos) ?></span>
                            <span class="badge text-bg-primary">Total acumulado: <?= formatearMoneda($totalCaja) ?></span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($pagos)): ?>
                            <div class="p-4 text-center text-muted">
                                <p class="mb-1 fw-medium">Aún no hay transacciones registradas.</p>
                                <p class="small mb-0">Completa el formulario para procesar el primer pago.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th scope="col">#</th>
                                            <th scope="col">Método</th>
                                            <th scope="col" class="text-end">Monto base</th>
                                            <th scope="col" class="text-end">Ajuste</th>
                                            <th scope="col" class="text-end">Monto final</th>
                                            <th scope="col">Fecha</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pagos as $pago): ?>
                                            <?php
                                                $ajuste = (float) $pago['ajuste'];
                                                $claseAjuste = $ajuste > 0
                                                    ? 'text-danger'
                                                    : ($ajuste < 0 ? 'text-success' : 'text-muted');
                                            ?>
                                            <tr>
                                                <td class="text-muted"><?= (int) $pago['id'] ?></td>
                                                <td>
                                                    <span class="badge <?= claseBadgeMetodo((string) $pago['metodo']) ?>">
                                                        <?= escapar((string) $pago['metodo']) ?>
                                                    </span>
                                                </td>
                                                <td class="text-end"><?= formatearMoneda((float) $pago['monto_base']) ?></td>
                                                <td class="text-end fw-medium <?= $claseAjuste ?>">
                                                    <?= formatearAjuste($ajuste) ?>
                                                </td>
                                                <td class="text-end fw-semibold">
                                                    <?= formatearMoneda((float) $pago['monto_final']) ?>
                                                </td>
                                                <td class="small text-muted text-nowrap">
                                                    <?= escapar((string) $pago['creado_en']) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="container py-3 text-center text-muted small">
        Proyecto <code>poo-interfaces-pagos</code> &mdash; Implementación de Interfaces y Polimorfismo en PHP.
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>
