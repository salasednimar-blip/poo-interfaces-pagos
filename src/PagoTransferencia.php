<?php

declare(strict_types=1);

require_once __DIR__ . '/MetodoPago.php';

/**
 * Clase PagoTransferencia
 *
 * Implementación de MetodoPago sin recargos ni descuentos (0%).
 */
class PagoTransferencia implements MetodoPago
{
    public function calcularAjuste(float $montoBase): float
    {
        return 0.0;
    }

    public function calcularTotal(float $montoBase): float
    {
        return round($montoBase, 2);
    }

    public function obtenerNombre(): string
    {
        return 'Transferencia';
    }
}
