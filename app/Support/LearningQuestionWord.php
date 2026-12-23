<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;
use RuntimeException;
use ZipArchive;

class LearningQuestionWord
{
    private const OPTION_KEYS = ['A', 'B', 'C', 'D', 'E'];

    public function parse(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Dokumen Word tidak dapat dibuka.');
        }

        $documentStats = $zip->statName('word/document.xml');
        if (($documentStats['size'] ?? 0) > 10_000_000) {
            $zip->close();
            throw new RuntimeException('Isi dokumen terlalu besar untuk diproses.');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if (! $xml) {
            throw new RuntimeException('Struktur dokumen Word tidak dikenali. Gunakan template resmi.');
        }

        $document = new DOMDocument;
        if (! @$document->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('Isi dokumen Word tidak dapat dibaca.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $paragraphs = $xpath->query('//w:body/w:p');
        if (! $paragraphs || $paragraphs->length === 0) {
            throw new RuntimeException('Blok soal tidak ditemukan. Unduh dan gunakan template terbaru.');
        }

        $questions = [];
        $errors = [];
        $current = null;
        $questionNumber = null;

        foreach ($paragraphs as $paragraph) {
            $text = $this->paragraphValue($xpath, $paragraph);
            if ($text === '') {
                continue;
            }

            if (preg_match('/^SOAL\s+(\d+)\s*$/iu', $text, $match)) {
                $this->finishQuestion($current, $questionNumber, $questions, $errors);
                $questionNumber = (int) $match[1];
                $current = $this->emptyQuestion();

                continue;
            }

            if (preg_match('/^PERTANYAAN\s*:\s*(.*)$/iu', $text, $match)) {
                if ($current === null) {
                    $questionNumber = count($questions) + count($errors) + 1;
                    $current = $this->emptyQuestion();
                } elseif ($current['prompt'] !== '') {
                    $this->finishQuestion($current, $questionNumber, $questions, $errors);
                    $questionNumber = count($questions) + count($errors) + 1;
                    $current = $this->emptyQuestion();
                }
                $current['prompt'] = trim($match[1]);

                continue;
            }

            if (preg_match('/^([A-E])\s*[.\):\-]\s*(.*)$/iu', $text, $match)) {
                if ($current !== null) {
                    $current['option_'.strtolower($match[1])] = trim($match[2]);
                }

                continue;
            }

            if (preg_match('/^JAWABAN(?:\s+BENAR)?\s*:\s*([A-E])\s*$/iu', $text, $match)) {
                if ($current !== null) {
                    $current['correct_option'] = strtoupper($match[1]);
                }

                continue;
            }
        }

        $this->finishQuestion($current, $questionNumber, $questions, $errors);

        if (count($questions) + count($errors) === 0) {
            throw new RuntimeException('Blok soal tidak ditemukan. Format tabel lama tidak lagi digunakan; unduh template terbaru.');
        }
        if (count($questions) + count($errors) > 500) {
            throw new RuntimeException('Satu dokumen hanya dapat memuat maksimal 500 soal.');
        }

        return compact('questions', 'errors');
    }

    public function makeTemplate(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'inkubis-soal-');
        if ($path === false) {
            throw new RuntimeException('Template tidak dapat dibuat.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Template tidak dapat dibuat.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"/>');
        $zip->addFromString('word/document.xml', $this->documentXml());
        $zip->close();

        return $path;
    }

    private function emptyQuestion(): array
    {
        return [
            'prompt' => '',
            'option_a' => '',
            'option_b' => '',
            'option_c' => '',
            'option_d' => '',
            'option_e' => '',
            'correct_option' => '',
        ];
    }

    private function finishQuestion(?array &$current, ?int $number, array &$questions, array &$errors): void
    {
        if ($current === null) {
            return;
        }

        $number ??= count($questions) + count($errors) + 1;
        $missing = [];
        foreach ([
            'prompt' => 'Pertanyaan',
            'option_a' => 'Pilihan A',
            'option_b' => 'Pilihan B',
            'option_c' => 'Pilihan C',
            'option_d' => 'Pilihan D',
            'option_e' => 'Pilihan E',
            'correct_option' => 'Jawaban',
        ] as $field => $label) {
            if (trim($current[$field]) === '') {
                $missing[] = $label;
            }
        }

        if ($missing) {
            $errors[] = [
                'question' => $number,
                'row' => $number,
                'message' => 'Bagian wajib belum diisi: '.implode(', ', $missing).'.',
            ];
        } elseif (! in_array($current['correct_option'], self::OPTION_KEYS, true)) {
            $errors[] = [
                'question' => $number,
                'row' => $number,
                'message' => 'Jawaban harus A, B, C, D, atau E.',
            ];
        } else {
            $questions[] = ['source_question' => $number, 'source_row' => $number] + $current;
        }

        $current = null;
    }

    private function documentXml(): string
    {
        $content = $this->paragraph('Template Bank Soal INBIS BDI Medan', true, 32, 0, 180)
            .$this->paragraph('Gunakan satu blok untuk satu soal. Salin seluruh blok saat menambah soal. Jangan mengubah label Pertanyaan, A–E, dan Jawaban. Isi Jawaban dengan satu huruf A, B, C, D, atau E.', false, 22, 0, 260)
            .$this->paragraph('SOAL 1', true, 26, 160, 100)
            .$this->paragraph('Pertanyaan: Dokumen utama untuk mendaftarkan produk pangan ke BPOM adalah ...', false, 22, 0, 80)
            .$this->paragraph('A. KTP pemilik saja', false, 22, 0, 60)
            .$this->paragraph('B. Dokumen legalitas dan data produk', false, 22, 0, 60)
            .$this->paragraph('C. Foto tempat usaha saja', false, 22, 0, 60)
            .$this->paragraph('D. Rekening koran pribadi', false, 22, 0, 60)
            .$this->paragraph('E. Kartu anggota', false, 22, 0, 100)
            .$this->paragraph('Jawaban: B', true, 22, 0, 180);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .$content
            .'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1080" w:right="1080" w:bottom="1080" w:left="1080"/></w:sectPr>'
            .'</w:body></w:document>';
    }

    private function paragraph(string $text, bool $bold, int $size, int $before, int $after): string
    {
        $runProperties = '<w:rPr>'.($bold ? '<w:b/>' : '').'<w:sz w:val="'.$size.'"/><w:szCs w:val="'.$size.'"/></w:rPr>';

        return '<w:p><w:pPr><w:spacing w:before="'.$before.'" w:after="'.$after.'"/></w:pPr><w:r>'
            .$runProperties.'<w:t xml:space="preserve">'.$this->escape($text).'</w:t></w:r></w:p>';
    }

    private function paragraphValue(DOMXPath $xpath, $paragraph): string
    {
        $text = '';
        foreach ($xpath->query('.//w:t', $paragraph) as $node) {
            $text .= $node->textContent;
        }

        return trim($text);
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
