<?php
// exporter.php
require_once 'parser.php';

class GomelExporter {
    public static function exportScript(string $inputPath, string $outputPath): void {
        if (!file_exists($inputPath)) {
            throw new RuntimeException("Input file not found: $inputPath");
        }

        $code = file_get_contents($inputPath);
        $result = GomelParser::parseWithLabels($code);

        $json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        file_put_contents($outputPath, $json);
    }

    public static function exportBatch(array $pairs): void {
        foreach ($pairs as $pair) {
            self::exportScript($pair['input'], $pair['output']);
        }
    }
}
