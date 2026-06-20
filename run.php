<?php
// run.php
require_once __DIR__ . '/lexer.php';
require_once __DIR__ . '/parser.php';
require_once __DIR__ . '/interpreter.php';
require_once __DIR__ . '/validator.php';

$scriptFile = $argv[1] ?? null;

if (!$scriptFile) {
    echo "Ошибка: не указан файл скрипта.\n";
    echo "Использование: php run.php путь/к/файлу.gomel\n";
    exit(1);
}

if (!file_exists($scriptFile)) {
    echo "Ошибка: файл не найден: $scriptFile\n";
    exit(1);
}

echo "=== Запуск скрипта: $scriptFile ===\n\n";

$code = file_get_contents($scriptFile);
if ($code === false) {
    echo "Ошибка: не удалось прочитать файл.\n";
    exit(1);
}

// [1/3] Парсинг
echo "[1/3] Парсинг скрипта...\n";
try {
    $parseResult = GomelParser::parseWithLabels($code);
    echo "✅ Парсинг завершён. Найдено команд: " . count($parseResult['ast']) . ", меток: " . count($parseResult['labels']) . "\n\n";
} catch (RuntimeException $e) {
    echo "❌ Ошибка парсинга: " . $e->getMessage() . "\n";
    exit(1);
}

// [2/3] Валидация (на основе уже готового AST)
echo "[2/3] Валидация скрипта...\n";
$validator = new GomelValidator();
$validationResult = $validator->validateFromParse($parseResult);

if (!$validationResult['ok']) {
    echo "\n--- ОШИБКИ ВАЛИДАЦИИ ---\n";
    foreach ($validationResult['errors'] as $err) {
        echo "❌ $err\n";
    }
    if (!empty($validationResult['warnings'])) {
        echo "\n--- ПРЕДУПРЕЖДЕНИЯ ---\n";
        foreach ($validationResult['warnings'] as $warn) {
            echo "⚠️ $warn\n";
        }
    }
    echo "\nСкрипт не запущен из-за ошибок валидации.\n";
    exit(1);
} else {
    echo "✅ Валидация пройдена.\n\n";
}

// [3/3] Выполнение
echo "[3/3] Выполнение скрипта...\n-------------------------------------------\n";
$interpreter = new GomelInterpreter();

try {
    // Передаём AST и labels напрямую
    $interpreter->execute($validationResult['ast'], $validationResult['labels']);
    echo "-------------------------------------------\n✅ Скрипт успешно выполнен.\n";
} catch (Exception $e) {
    echo "❌ Критическая ошибка во время выполнения: " . $e->getMessage() . "\n";
    exit(1);
}
