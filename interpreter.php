<?php
// interpreter.php — GOMEL Interpreter (absolute strict mode: every line is key = value)

class GomelInterpreter {
    private $lines;
    private $currentLine = 0;
    private $labels = [];
    private $variables = [];
    private $selection = null;

    public function __construct($code) {
        // Разбиваем на строки, убираем пустые и комментарии
        $rawLines = explode("\n", $code);
        $this->lines = [];
        foreach ($rawLines as $index => $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || $trimmed[0] === '#') {
                continue;
            }
            $this->lines[] = [
                'content' => $trimmed,
                'number'  => $index + 1
            ];
        }
        $this->buildLabels();
    }

    private function buildLabels() {
        foreach ($this->lines as $index => $item) {
            $line = $item['content'];
            $lineNumber = $item['number'];

            // СТРОГО: label тоже обязан быть label = name
            if (preg_match('/^label\s*=\s*([A-Za-z_][A-Za-z0-9_]*)$/i', $line, $matches)) {
                $this->labels[strtolower($matches[1])] = $index;
            } else {
                // Если label без "=", это уже ошибка синтаксиса — но метки мы не строим
                continue;
            }
        }
    }

    public function run() {
        while ($this->currentLine < count($this->lines)) {
            $item = $this->lines[$this->currentLine];
            $line = $item['content'];
            $lineNumber = $item['number'];

            try {
                // АБСОЛЮТНАЯ СТРОГОСТЬ: каждая непустая строка (кроме комментариев) обязана иметь '='
                if (!preg_match('/=/', $line)) {
                    throw new Exception("Синтаксическая ошибка на строке $lineNumber: все строки должны быть в формате 'key = value'. Получено: '$line'");
                }

                // Разделяем строго по первому '='
                $eqPos = strpos($line, '=');
                $keyPart = trim(substr($line, 0, $eqPos));
                $valPart = trim(substr($line, $eqPos + 1));

                if ($keyPart === '') {
                    throw new Exception("Синтаксическая ошибка на строке $lineNumber: отсутствует ключ до '='");
                }
                if ($valPart === '') {
                    throw new Exception("Синтаксическая ошибка на строке $lineNumber: отсутствует значение после '='");
                }

                $command = $this->normalizeCommand($keyPart);
                $value = $this->parseValue($valPart, $lineNumber);

                $this->execute($command, $keyPart, $value, $lineNumber);

                // Если goto/jump не меняли currentLine, идём дальше
                if (!in_array($command, ['goto', 'jump'])) {
                    $this->currentLine++;
                }
            } catch (Exception $e) {
                echo $e->getMessage() . PHP_EOL;
                return; // останавливаем при первой ошибке
            }
        }
    }

    private function normalizeCommand($key) {
        $k = strtolower($key);
        if (strpos($k, 'say') !== false) return 'say';
        if (strpos($k, 'wait') !== false) return 'wait';
        if (strpos($k, 'import') !== false) return 'import';
        if (strpos($k, 'create') !== false) return 'create';
        if (strpos($k, 'set') !== false) return 'set';
        if (strpos($k, 'goto') !== false || strpos($k, 'jump') !== false) return 'goto';
        if (strpos($k, 'if') !== false) return 'if';
        if (strpos($k, 'select') !== false) return 'select';
        if (strpos($k, 'export') !== false) return 'export';
        if (strpos($k, 'label') !== false) return 'label'; // label тоже теперь ключ
        return 'unknown';
    }

    private function parseValue($raw, $lineNumber) {
        $t = trim($raw);
        if ($t === '') return '';

        // Строка в кавычках
        if (($t[0] === '"' && substr($t, -1) === '"') || ($t[0] === "'" && substr($t, -1) === "'")) {
            return substr($t, 1, -1);
        }

        // Массив в []
        if ($t[0] === '[' && substr($t, -1) === ']') {
            $inner = substr($t, 1, -1);
            $parts = array_map('trim', explode(',', $inner));
            return array_values(array_filter($parts, function($v) { return $v !== ''; }));
        }

        // HTML в <...>
        if ($t[0] === '<' && substr($t, -1) === '>') {
            return ['type' => 'html', 'content' => $t];
        }

        // Число
        if (is_numeric($t)) {
            return $t + 0;
        }

        return $t;
    }

    private function execute($command, $rawKey, $value, $lineNumber) {
        switch ($command) {
            case 'label':
                // label = имя — уже обработано в buildLabels, здесь ничего не делаем
                break;

            case 'say':
                if (!is_string($value)) {
                    throw new Exception("say ожидает строку на строке $lineNumber");
                }
                // Подставляем $selection в текст
                $text = str_replace('$selection', $this->selection === null ? 'null' : (string)$this->selection, $value);
                echo $text . PHP_EOL;
                break;

            case 'wait':
                $ms = is_numeric($value) ? (int)$value * 1000 : 1000;
                usleep($ms);
                break;

            case 'import':
                // import image = [...] или import sound = [...]
                if (is_array($value)) {
                    foreach ($value as $path) {
                        // В CLI просто печатаем, в реальном движке тут была бы загрузка
                        echo "[IMPORT] Ресурс: $path" . PHP_EOL;
                    }
                } else {
                    echo "[IMPORT] Ресурс: " . (string)$value . PHP_EOL;
                }
                break;

            case 'create':
                if (!is_array($value) || !isset($value['type']) || $value['type'] !== 'html') {
                    throw new Exception("create ожидает HTML в <...> на строке $lineNumber");
                }
                echo "[CREATE] HTML: " . $value['content'] . PHP_EOL;
                break;

            case 'set':
                // set var = value — имя переменной ищем в rawKey
                if (preg_match('/set\s+([A-Za-z_][A-Za-z0-9_]*)/i', $rawKey, $m)) {
                    $varName = $m[1];
                    $this->variables[$varName] = $value;
                } else {
                    throw new Exception("Неверный синтаксис set на строке $lineNumber. Используйте: set имя = значение");
                }
                break;

            case 'goto':
                $labelName = strtolower((string)$value);
                if (!isset($this->labels[$labelName])) {
                    throw new Exception("Метка '$labelName' не найдена на строке $lineNumber");
                }
                $this->currentLine = $this->labels[$labelName];
                break;

            case 'if':
                // if $var == value then label — теперь это тоже должно быть строго через =
                // Формат: if = "$var == value then label" (или можно сделать отдельный парсер, но для строгого режима так проще)
                // Для простоты оставим текущий формат, но он обязан содержать '=' уже на уровне строки
                $arg = (string)$value;
                if (preg_match('/^\$(\w+)\s*(==|!=)\s*(\w+)\s+then\s+(\w+)$/i', $arg, $m)) {
                    $var = $m[1];
                    $op = $m[2];
                    $val = $m[3];
                    $target = strtolower($m[4]);

                    $currentVal = $this->variables[$var] ?? null;
                    $condition = false;
                    if ($op === '==') $condition = ($currentVal == $val);
                    elseif ($op === '!=') $condition = ($currentVal != $val);

                    if ($condition && isset($this->labels[$target])) {
                        $this->currentLine = $this->labels[$target];
                    }
                } else {
                    throw new Exception("Неверный синтаксис if на строке $lineNumber. Ожидаемый формат: if = \"\$var == value then label\"");
                }
                break;

            case 'select':
                // СТРОГО: только select = none ИЛИ select = $var
                $rhs = (string)$value;
                if (strcasecmp($rhs, 'none') === 0) {
                    $this->selection = null;
                    echo "[SELECT] Выбор сброшен (null)" . PHP_EOL;
                    break;
                }
                if (preg_match('/^\$([A-Za-z_][A-Za-z0-9_]*)$/', $rhs, $m)) {
                    $varName = $m[1];
                    if (!isset($this->variables[$varName])) {
                        throw new Exception("Переменная '$varName' не определена на строке $lineNumber");
                    }
                    $this->selection = $this->variables[$varName];
                    echo "[SELECT] Выбрано: " . $this->selection . PHP_EOL;
                    break;
                }
                throw new Exception("select принимает только 'none' или '$variable' на строке $lineNumber");

            case 'export':
                $filename = (string)$value;
                if ($filename === '') {
                    throw new Exception("export требует имя файла на строке $lineNumber");
                }
                $state = [
                    'variables' => $this->variables,
                    'selection' => $this->selection,
                    'timestamp' => time()
                ];
                $json = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                file_put_contents($filename, $json);
                echo "[EXPORT] Состояние сохранено в: $filename" . PHP_EOL;
                break;

            default:
                throw new Exception("Неизвестная команда '$command' на строке $lineNumber");
        }
    }
}

// --- Пример использования (теперь label тоже строго с =) ---
$code = <<<'CODE'
# Строгий GOMEL: каждая строка — key = value

label = start
say = "Привет! Это строгий GOMEL."
create = <h3>HTML внутри GOMEL</h3>
import image = ["https://via.placeholder.com/150?text=GOMEL"]
wait = 1
say = "Подождали 1 сек."

set myVar = 99
select = $myVar
say = "Выбран элемент: $selection"

select = none
say = "Выбор сброшен."

# goto = start          # можно раскомментировать для зацикливания
export = state.json
CODE;

$interpreter = new GomelInterpreter($code);
$interpreter->run();
