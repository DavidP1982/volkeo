<?php

declare(strict_types=1);

namespace App\Domain\Billing\Support;

/**
 * Valores del SAT que pide la pantalla de datos fiscales (COM-05): régimen
 * fiscal (c_RegimenFiscal) y uso del CFDI (c_UsoCFDI) más comunes para
 * empresas y personas que contratan un servicio.
 */
final class SatCatalog
{
    /**
     * Las claves son numéricas: PHP las guarda como enteros (601, 612...).
     *
     * @return array<int, string>
     */
    public static function fiscalRegimes(): array
    {
        return [
            '601' => '601 · General de Ley Personas Morales',
            '603' => '603 · Personas Morales con Fines no Lucrativos',
            '605' => '605 · Sueldos y Salarios',
            '606' => '606 · Arrendamiento',
            '612' => '612 · Personas Físicas con Actividades Empresariales y Profesionales',
            '616' => '616 · Sin obligaciones fiscales',
            '620' => '620 · Sociedades Cooperativas de Producción',
            '621' => '621 · Incorporación Fiscal',
            '622' => '622 · Actividades Agrícolas, Ganaderas, Silvícolas y Pesqueras',
            '623' => '623 · Opcional para Grupos de Sociedades',
            '624' => '624 · Coordinados',
            '625' => '625 · Actividades Empresariales con ingresos a través de Plataformas Tecnológicas',
            '626' => '626 · Régimen Simplificado de Confianza',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function cfdiUses(): array
    {
        return [
            'G03' => 'G03 · Gastos en general',
            'G01' => 'G01 · Adquisición de mercancías',
            'I04' => 'I04 · Equipo de cómputo y accesorios',
            'S01' => 'S01 · Sin efectos fiscales',
        ];
    }
}
