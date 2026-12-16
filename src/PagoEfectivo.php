<?php

declare(strict_types=1);

require_once __DIR__ . '/MetodoPago.php';

/**
 * Clase PagoEfectivo
 *
 * Implementación de MetodoPago que aplica un descuento del -3%.
 */
class PagoEfectivo implements MetodoPago
{
    private const PORCENTAJE_DESCUENTO = 0.03;

    public function calcularAjuste(float $montoBase): float
    {
        return round(-($montoBase * self::PORCENTAJE_DESCUENTO), 2);
    }

    public function calcularTotal(float $montoBase): float
    {
        return round($montoBase + $this->calcularAjuste($montoBase), 2);
    }

    public function obtenerNombre(): string
    {
        return 'Efectivo';
    }
}
