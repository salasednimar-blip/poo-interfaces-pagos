<?php

declare(strict_types=1);

require_once __DIR__ . '/MetodoPago.php';

/**
 * Clase PagoTarjeta
 *
 * Implementación de MetodoPago que aplica un recargo del +5%.
 */
class PagoTarjeta implements MetodoPago
{
    private const PORCENTAJE_RECARGO = 0.05;

    public function calcularAjuste(float $montoBase): float
    {
        return round($montoBase * self::PORCENTAJE_RECARGO, 2);
    }

    public function calcularTotal(float $montoBase): float
    {
        return round($montoBase + $this->calcularAjuste($montoBase), 2);
    }

    public function obtenerNombre(): string
    {
        return 'Tarjeta';
    }
}
