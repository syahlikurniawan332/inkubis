<?php

namespace App\Support;

use DOMDocument;
use DOMXPath;
use RuntimeException;
use ZipArchive;

class LearningQuestionWord
{
    public const HEADERS = [
        'No.',
        'Pertanyaan',
        'Pilihan A',
        'Pilihan B',
        'Pilihan C',
        'Pilihan D',
        'Jawaban',
        'Pembahasan',
    ];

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
        $loaded = @$document->loadXML($xml, LIBXML_NONET);
        if (! $loaded) {
            throw new RuntimeException('Isi dokumen Word tidak dapat dibaca.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $rows = $xpath->query('//w:tbl[1]/w:tr');
        if (! $rows || $rows->length < 2) {
            throw new RuntimeException('Tabel soal tidak ditemukan. Gunakan template resmi tanpa mengubah judul kolom.');
        }
        if ($rows->length > 501) {
            throw new RuntimeException('Satu dokumen hanya dapat memuat maksimal 500 soal.');
        }

        $header = $this->rowValues($xpath, $rows->item(0));
        $expected = array_map($this->normalizeHeader(...), self::HEADERS);
        if (array_map($this->normalizeHeader(...), $header) !== $expected) {
            throw new RuntimeException('Judul atau urutan kolom tidak sesuai template resmi.');
        }

        $questions = [];
        $errors = [];
        for ($index = 1; $index < $rows->length; $index++) {
            $values = array_pad($this->rowValues($xpath, $rows->item($index)), count(self::HEADERS), '');
            if (collect($values)->filter(fn ($value) => trim($value) !== '')->isEmpty()) {
                continue;
            }

            $row = $index + 1;
            $answer = strtoupper(trim($values[6]));
            $missing = [];
            foreach ([1, 2, 3, 4, 5] as $column) {
                if (trim($values[$column]) === '') {
                    $missing[] = self::HEADERS[$column];
                }
            }
            if ($missing) {
                $errors[] = ['row' => $row, 'message' => 'Kolom wajib kosong: '.implode(', ', $missing).'.'];

                continue;
            }
            if (! in_array($answer, ['A', 'B', 'C', 'D'], true)) {
                $errors[] = ['row' => $row, 'message' => 'Jawaban harus A, B, C, atau D.'];

                continue;
            }
            $questions[] = [
                'source_row' => $row,
                'prompt' => trim($values[1]),
                'option_a' => trim($values[2]),
                'option_b' => trim($values[3]),
                'option_c' => trim($values[4]),
                'option_d' => trim($values[5]),
                'correct_option' => $answer,
                'explanation' => trim($values[7]) ?: null,
            ];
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

    private function documentXml(): string
    {
        $rows = [
            self::HEADERS,
            ['1', 'Dokumen utama untuk mendaftarkan produk pangan ke BPOM adalah ...', 'KTP pemilik saja', 'Dokumen legalitas dan data produk', 'Foto tempat usaha saja', 'Rekening koran pribadi', 'B', 'Legalitas dan data produk menjadi bagian utama pengajuan.'],
        ];
        $tableRows = collect($rows)->map(fn ($row, $index) => '<w:tr>'.collect($row)->map(fn ($cell) => '<w:tc><w:tcPr><w:tcW w:w="1800" w:type="dxa"/></w:tcPr><w:p><w:r>'.($index === 0 ? '<w:rPr><w:b/></w:rPr>' : '').'<w:t xml:space="preserve">'.$this->escape($cell).'</w:t></w:r></w:p></w:tc>')->implode('').'</w:tr>')->implode('');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .'<w:p><w:r><w:rPr><w:b/><w:sz w:val="32"/></w:rPr><w:t>Template Bank Soal INBIS BDI Medan</w:t></w:r></w:p>'
            .'<w:p><w:r><w:t xml:space="preserve">Petunjuk: jangan mengubah judul atau urutan kolom. Satu baris untuk satu soal. Jawaban diisi A, B, C, atau D. Hapus baris contoh sebelum mengunggah soal resmi.</w:t></w:r></w:p>'
            .'<w:tbl><w:tblPr><w:tblBorders><w:top w:val="single" w:sz="4"/><w:left w:val="single" w:sz="4"/><w:bottom w:val="single" w:sz="4"/><w:right w:val="single" w:sz="4"/><w:insideH w:val="single" w:sz="4"/><w:insideV w:val="single" w:sz="4"/></w:tblBorders></w:tblPr>'.$tableRows.'</w:tbl>'
            .'<w:sectPr><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/><w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720"/></w:sectPr>'
            .'</w:body></w:document>';
    }

    private function rowValues(DOMXPath $xpath, $row): array
    {
        $values = [];
        foreach ($xpath->query('./w:tc', $row) as $cell) {
            $text = '';
            foreach ($xpath->query('.//w:t', $cell) as $node) {
                $text .= $node->textContent;
            }
            $values[] = trim($text);
        }

        return $values;
    }

    private function normalizeHeader(string $value): string
    {
        return strtolower(preg_replace('/[^a-zA-Z0-9]+/', '', $value));
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
