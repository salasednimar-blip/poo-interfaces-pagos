<?php

declare(strict_types=1);

/**
 * Interfaz MetodoPago
 *
 * Define el contrato común que deben cumplir todas las modalidades de pago
 * para permitir el cálculo polimórfico de ajustes y montos finales.
 */
interface MetodoPago
{
    /**
     * Calcula el ajuste (recargo positivo, descuento negativo o cero)
     * a partir del monto base.
     */
    public function calcularAjuste(float $montoBase): float;

    /**
     * Calcula el monto total final a pagar aplicando el ajuste correspondiente.
     */
    public function calcularTotal(float $montoBase): float;

    /**
     * Devuelve el nombre legible del método de pago.
     */
    public function obtenerNombre(): string;
}
