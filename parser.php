<?php
// parser.php
require_once 'lexer.php';

class GomelParser {
    private static function normalizeCommand(string $key): string {
        $k = strtolower(trim($key));
        $commands = [
            'say', 'wait', 'import', 'create', 'set', 'goto', 'jump',
            'if', 'select', 'export', 'label'
        ];
        return in_array($k, $commands, true) ? $k : 'unknown';
    }

    private static function parseValue(string $raw, int $lineNumber): mixed {
        $raw = trim($raw);
        if ($raw === '') return '';

        // Строка в кавычках
        if (preg_match('/^["\'](.*)["\']$/s', $raw, $m)) {
            return str_replace("\\\"", '"', str_replace("\\'", "'", $m[1]));
        }

        // Массив [a, b, c]
        if (preg_match('/^\[(.*)\]$/s', $raw, $m)) {
            $items = array_map('trim', explode(',', $m[1]));
            return array_values(array_filter($items, fn($v) => $v !== ''));
        }

        // HTML <tag>...</tag>
        if (preg_match('/^<([^>]+)>.*<\/[^>]+>$/s', $raw)) {
            return ['type' => 'html', 'content' => $raw];
        }

        // Число
        if (is_numeric($raw)) {
            return (float)$raw == (int)$raw ? (int)$raw : (float)$raw;
        }

        // Остальное — как есть (переменные, идентификаторы и т.п.)
        return $raw;
    }

    /**
     * Возвращает ['ast' => [...], 'labels' => [...]]
     */
    public static function parseWithLabels(string $code): array {
        $tokens = GomelLexer::tokenize($code);
        $ast = [];
        $labels = [];
        $cmdIndex = 0;

        foreach ($tokens as $token) {
            if ($token['key'] === 'label') {
                $labelName = strtolower($token['value']);
                // Метка указывает на индекс следующей команды
                $labels[$labelName] = $cmdIndex;
                continue;
            }

            $command = self::normalizeCommand($token['key']);
            $parsedValue = self::parseValue($token['value'], $token['line']);

            $ast[] = [
                'command' => $command,
                'rawKey'  => $token['key'],
                'value'   => $parsedValue,
                'line'    => $token['line'],
            ];

            $cmdIndex++;
        }

        return [
            'ast'     => $ast,
            'labels'  => $labels,
        ];
    }
}
