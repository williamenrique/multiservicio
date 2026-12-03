<?php
class EnvFile {
    public static function read(string $path): array {
        if (!file_exists($path)) return [];

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('No se pudo leer el archivo .env.');
        }
        return self::parse($contents);
    }

    public static function parse(string $contents): array {
        $values = [];
        foreach (preg_split('/\r\n|\n|\r/', $contents) as $index => $line) {
            if ($index === 0) $line = ltrim($line, "\xEF\xBB\xBF");
            $trimmed = trim($line);
            if ($trimmed === '' || $trimmed[0] === '#') continue;
            if (!preg_match('/^\s*([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*?)\s*$/', $line, $matches)) continue;

            $raw = $matches[2];
            if ($raw !== '' && ($raw[0] === '"' || $raw[0] === "'")) {
                $quote = $raw[0];
                if (strlen($raw) < 2 || substr($raw, -1) !== $quote) {
                    throw new RuntimeException('Valor sin cerrar en .env, línea ' . ($index + 1) . '.');
                }
                $raw = self::unescape(substr($raw, 1, -1), $quote);
            }
            $values[$matches[1]] = $raw;
        }

        return $values;
    }

    public static function quote(string $value): string {
        if (preg_match('/[\r\n\x00]/', $value)) {
            throw new InvalidArgumentException('Los valores del archivo .env no pueden contener saltos de línea.');
        }
        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
    }

    private static function unescape(string $value, string $quote): string {
        $decoded = '';
        $length = strlen($value);
        for ($i = 0; $i < $length; $i++) {
            if ($value[$i] === '\\' && $i + 1 < $length
                && ($value[$i + 1] === '\\' || $value[$i + 1] === $quote)) {
                $decoded .= $value[++$i];
                continue;
            }
            $decoded .= $value[$i];
        }
        return $decoded;
    }
}
