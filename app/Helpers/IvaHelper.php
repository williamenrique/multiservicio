<?php
if (!class_exists('IvaHelper')) {
    class IvaHelper {
        private static $cached = null;

        public static function getRate(): float {
            if (self::$cached !== null) return self::$cached;
            try {
                $db = Database::getInstance();
                $stmt = $db->query("SELECT iva FROM table_company_settings WHERE id = 1 LIMIT 1");
                $row = $stmt ? $stmt->single() : null;
                self::$cached = ($row && isset($row->iva) && $row->iva !== null) ? (float)$row->iva : 0.0;
            } catch (Throwable $e) {
                self::$cached = 0.0;
            }
            return self::$cached;
        }

        public static function calcItem(float $precioUnit, int $cantidad, string $tipoItem, $aplicarIva = null, ?float $tasaOverride = null): array {
            $subtotal = round($precioUnit * $cantidad, 2);
            if ($aplicarIva === null) $aplicarIva = (strtoupper($tipoItem) === 'REPUESTO');
            $tasa = $tasaOverride !== null ? (float)$tasaOverride : self::getRate();
            $ivaMonto = $aplicarIva ? round($subtotal * ($tasa / 100), 2) : 0.0;
            return [
                'subtotal'       => $subtotal,
                'aplicar_iva'    => $aplicarIva ? 1 : 0,
                'iva_porcentaje' => $aplicarIva ? $tasa : 0.0,
                'iva_monto'      => $ivaMonto,
                'total'          => round($subtotal + $ivaMonto, 2),
            ];
        }

        public static function resetCache(): void { self::$cached = null; }
    }
}