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

    public static function updateValues(string $path, array $values): string {
        $original = @file_get_contents($path);
        if (!is_string($original)) {
            throw new RuntimeException('No se pudo leer el archivo .env.');
        }

        foreach ($values as $key => $value) {
            if (!is_string($key) || !preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/', $key)) {
                throw new InvalidArgumentException('La clave del archivo .env no es válida.');
            }
            $values[$key] = self::quote((string)$value);
        }

        $lines = preg_split('/\r\n|\n|\r/', $original);
        $found = [];
        foreach ($lines as &$line) {
            if (preg_match('/^\s*([A-Za-z_][A-Za-z0-9_]*)\s*=/', $line, $matches)
                && array_key_exists($matches[1], $values)) {
                $key = $matches[1];
                $line = $key . '=' . $values[$key];
                $found[$key] = true;
            }
        }
        unset($line);

        foreach ($values as $key => $quotedValue) {
            if (!isset($found[$key])) {
                $lines[] = $key . '=' . $quotedValue;
            }
        }

        $separator = strpos($original, "\r\n") !== false ? "\r\n" : PHP_EOL;
        $contents = implode($separator, $lines);
        $written = @file_put_contents($path, $contents, LOCK_EX);
        if ($written !== strlen($contents)) {
            try {
                self::restoreContents($path, $original);
            } catch (RuntimeException $restoreError) {
                throw new RuntimeException(
                    'No se pudo actualizar .env y tampoco restaurar el contenido anterior.',
                    0,
                    $restoreError
                );
            }
            throw new RuntimeException('No se pudo actualizar el archivo .env; verifica los permisos de escritura.');
        }

        return $original;
    }

    public static function restoreContents(string $path, string $contents): void {
        $written = @file_put_contents($path, $contents, LOCK_EX);
        if ($written !== strlen($contents)) {
            throw new RuntimeException('No se pudo restaurar el contenido anterior del archivo .env.');
        }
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
