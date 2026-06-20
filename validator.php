<?php
// validator.php
require_once 'parser.php';

class GomelValidator {
    private array $errors = [];
    private array $warnings = [];

    /**
     * Валидирует уже распарсенный результат.
     * Это избавляет от двойного парсинга.
     */
    public function validateFromParse(array $parseResult): array {
        $this->errors = [];
        $this->warnings = [];
        $ast = $parseResult['ast'];
        $labels = $parseResult['labels'];

        // 1. Неизвестные команды
        foreach ($ast as $node) {
            if ($node['command'] === 'unknown') {
                $this->errors[] = "Unknown command '{$node['rawKey']}' at line {$node['line']}";
            }
        }

        // 2. Проверка goto
        foreach ($ast as $node) {
            if ($node['command'] === 'goto' || $node['command'] === 'jump') {
                $labelName = (string)$node['value'];
                if (!isset($labels[$labelName])) {
                    $this->errors[] = "Goto to unknown label '{$labelName}' at line {$node['line']}";
                }
            }
        }

        // 3. Проверка if
        foreach ($ast as $node) {
            if ($node['command'] === 'if') {
                // Ожидаем формат: "$var == value then label"
                $arg = (string)$node['value'];
                if (!preg_match('/^\$(\w+)\s*(==|!=)\s*(\w+)\s+then\s+(\w+)$/i', $arg, $m)) {
                    $this->errors[] = "Invalid 'if' syntax at line {$node['line']}. Expected: \$var == value then label";
                } else {
                    [, $var, , , $target] = $m;
                    if (!isset($labels[strtolower($target)])) {
                        $this->errors[] = "If jumps to unknown label '{$target}' at line {$node['line']}";
                    }
                }
            }
        }

        // 4. Неиспользуемые метки (предупреждение)
        $usedLabels = [];
        foreach ($ast as $node) {
            if (in_array($node['command'], ['goto', 'jump'])) {
                $usedLabels[] = strtolower((string)$node['value']);
            } elseif ($node['command'] === 'if') {
                $arg = (string)$node['value'];
                if (preg_match('/\s+then\s+(\w+)$/i', $arg, $m)) {
                    $usedLabels[] = strtolower($m[1]);
                }
            }
        }

        foreach (array_keys($labels) as $lbl) {
            if (!in_array($lbl, $usedLabels, true)) {
                $this->warnings[] = "Label '{$lbl}' is defined but never used";
            }
        }

        return [
            'ok'      => empty($this->errors),
            'errors'  => $this->errors,
            'warnings'=> $this->warnings,
            'ast'     => $ast,
            'labels'  => $labels,
        ];
    }
}
