<?php
// lexer.php
class GomelLexer {
    public static function tokenize(string $source): array {
        $lines = explode("\n", $source);
        $tokens = [];

        foreach ($lines as $lineNumber => $line) {
            $lineNumber++; // нумерация с 1
            $line = trim($line);

            if ($line === '' || $line[0] === '#') {
                continue;
            }

            $eqPos = strpos($line, '=');
            if ($eqPos === false) {
                throw new RuntimeException("Syntax error at line $lineNumber: missing '='");
            }

            $keyPart = trim(substr($line, 0, $eqPos));
            $valuePart = trim(substr($line, $eqPos + 1));

            if ($keyPart === '') {
                throw new RuntimeException("Syntax error at line $lineNumber: empty key before '='");
            }

            $tokens[] = [
                'type'  => 'command',
                'key'   => $keyPart,
                'value' => $valuePart,
                'line'  => $lineNumber,
            ];
        }

        return $tokens;
    }
}
