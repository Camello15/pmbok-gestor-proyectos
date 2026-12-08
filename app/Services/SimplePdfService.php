<?php

namespace App\Services;

/**
 * Generador ligero de documentos PDF 1.4 en PHP puro para reportes descargables.
 */
class SimplePdfService
{
    /**
     * Genera un binario PDF válido con paginación automática a partir de líneas de texto.
     *
     * @param  list<string>  $lines
     */
    public function fromLines(string $title, array $lines): string
    {
        $wrappedLines = [$title, str_repeat('=', 72), ''];
        foreach ($lines as $line) {
            if ($line === '') {
                $wrappedLines[] = '';

                continue;
            }
            foreach (explode("\n", wordwrap($line, 88, "\n", true)) as $part) {
                $wrappedLines[] = $part;
            }
        }

        $pages = array_chunk($wrappedLines, 46);
        if ($pages === []) {
            $pages = [[$title]];
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';

        $pageIds = [];
        $nextId = 4;

        foreach ($pages as $pageLines) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageIds[] = $pageId;

            $streamLines = ['BT', '/F1 10 Tf', '50 760 Td', '14 TL'];
            foreach ($pageLines as $idx => $textLine) {
                $encoded = $this->encodeWinAnsi($textLine);
                $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);
                if ($idx === 0) {
                    $streamLines[] = "({$escaped}) Tj";
                } else {
                    $streamLines[] = "T* ({$escaped}) Tj";
                }
            }
            $streamLines[] = 'ET';
            $stream = implode("\n", $streamLines);

            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R >> >> /Contents {$contentId} 0 R >>";
        }

        $kids = implode(' ', array_map(static fn (int $id): string => "{$id} 0 R", $pageIds));
        $objects[2] = "<< /Type /Pages /Kids [{$kids}] /Count ".count($pageIds).' >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $maxId = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maxId + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxId; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        $pdf .= "trailer\n<< /Size ".($maxId + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private function encodeWinAnsi(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);

        return $converted !== false ? $converted : $text;
    }
}
