<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/src/Conexion.php';
require_once __DIR__ . '/src/MetodoPago.php';
require_once __DIR__ . '/src/PagoTarjeta.php';
require_once __DIR__ . '/src/PagoTransferencia.php';
require_once __DIR__ . '/src/PagoEfectivo.php';

/**
 * Redirige a index.php almacenando un mensaje flash en la sesión.
 */
function redirigirConMensaje(string $tipo, string $mensaje): void
{
    $_SESSION['flash'] = [
        'tipo'    => $tipo,
        'mensaje' => $mensaje,
    ];
    header('Location: index.php');
    exit;
}

/**
 * Instancia dinámicamente la clase concreta que implementa MetodoPago.
 *
 * @throws InvalidArgumentException Si el método de pago no es válido.
 */
function crearMetodoPago(string $metodo): MetodoPago
{
    switch ($metodo) {
        case 'tarjeta':
            return new PagoTarjeta();
        case 'transferencia':
            return new PagoTransferencia();
        case 'efectivo':
            return new PagoEfectivo();
        default:
            throw new InvalidArgumentException('El método de pago seleccionado no es válido.');
    }
}

/**
 * Procesa el pago de forma polimórfica usando únicamente el contrato MetodoPago
 * y guarda la transacción en MySQL mediante consultas preparadas PDO.
 */
function procesarYGuardarPago(MetodoPago $metodoPago, float $montoBase): array
{
    $montoBaseNormalizado = round($montoBase, 2);
    $ajuste               = $metodoPago->calcularAjuste($montoBaseNormalizado);
    $montoFinal           = $metodoPago->calcularTotal($montoBaseNormalizado);
    $nombreMetodo         = $metodoPago->obtenerNombre();

    $pdo = Conexion::obtenerConexion();
    $sql = 'INSERT INTO pagos (metodo, monto_base, ajuste, monto_final)
            VALUES (:metodo, :monto_base, :ajuste, :monto_final)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':metodo'      => $nombreMetodo,
        ':monto_base'  => $montoBaseNormalizado,
        ':ajuste'      => $ajuste,
        ':monto_final' => $montoFinal,
    ]);

    return [
        'metodo'      => $nombreMetodo,
        'monto_base'  => $montoBaseNormalizado,
        'ajuste'      => $ajuste,
        'monto_final' => $montoFinal,
    ];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigirConMensaje('danger', 'Acceso no permitido. Envía el formulario para registrar un pago.');
}

$montoRaw = $_POST['monto_base'] ?? '';
$metodo   = strtolower(trim((string) ($_POST['metodo'] ?? '')));

if ($montoRaw === '' || !is_numeric($montoRaw)) {
    redirigirConMensaje('danger', 'Por favor ingresa un monto base numérico válido.');
}

$montoBase = (float) $montoRaw;

if ($montoBase <= 0) {
    redirigirConMensaje('danger', 'El monto base debe ser mayor a 0.');
}

if ($montoBase > 90000000.00) {
    redirigirConMensaje('danger', 'El monto base excede el límite permitido por la base de datos.');
}

try {
    $estrategiaPago = crearMetodoPago($metodo);
    $resultado      = procesarYGuardarPago($estrategiaPago, $montoBase);

    $mensajeExito = sprintf(
        'Pago registrado con éxito (%s). Base: $%s | Ajuste: %s$%s | Total final: $%s.',
        $resultado['metodo'],
        number_format($resultado['monto_base'], 2, '.', ','),
        $resultado['ajuste'] > 0 ? '+' : ($resultado['ajuste'] < 0 ? '-' : ''),
        number_format(abs($resultado['ajuste']), 2, '.', ','),
        number_format($resultado['monto_final'], 2, '.', ',')
    );

    redirigirConMensaje('success', $mensajeExito);
} catch (InvalidArgumentException $e) {
    redirigirConMensaje('danger', $e->getMessage());
} catch (PDOException $e) {
    redirigirConMensaje(
        'danger',
        'Error al guardar en MySQL. Verifica que el servidor esté activo y que hayas importado database.sql.'
    );
}
