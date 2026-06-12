<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser as PdfParser;
use PhpOffice\PhpWord\IOFactory as WordFactory;

class DocumentParser
{
    public static function parseFile(string $filePath, string $extension): string
    {
        if (!file_exists($filePath)) {
            return '';
        }

        try {
            return match (strtolower($extension)) {
                'pdf' => self::extractFromPdf($filePath),
                'docx' => self::extractFromDocx($filePath),
                'txt' => self::extractFromTxt($filePath),
                'csv' => self::extractFromCsv($filePath),
                'xlsx' => self::extractFromXlsx($filePath),
                'json' => self::extractFromJson($filePath),
                'md' => self::extractFromMd($filePath),
                default => '',
            };
        } catch (\Exception $e) {
            Log::error("DocumentParser error parsing file {$filePath}: " . $e->getMessage());
            return '';
        }
    }

    private static function extractFromPdf(string $filePath): string
    {
        if (class_exists(PdfParser::class)) {
            try {
                $parser = new PdfParser();
                $pdf = $parser->parseFile($filePath);
                $pages = $pdf->getPages();

                $text = '';
                foreach ($pages as $page) {
                    $text .= $page->getText() . "\n";
                }

                return $text;
            } catch (\Exception $e) {
                return self::extractPdfFallback($filePath);
            }
        }
        return self::extractPdfFallback($filePath);
    }

    private static function extractPdfFallback(string $filePath): string
    {
        $content = @file_get_contents($filePath);
        if ($content === false) {
            return '';
        }

        $text = '';
        preg_match_all('/stream(.*?)endstream/is', $content, $streams);
        foreach ($streams[1] as $stream) {
            preg_match_all('/\((.*?)\)/', $stream, $matches);
            foreach ($matches[1] as $match) {
                $cleaned = preg_replace('/[^\x20-\x7E]/', '', $match);
                if (strlen($cleaned) > 2) {
                    $text .= $cleaned . ' ';
                }
            }
        }

        if (strlen(trim($text)) < 50) {
            preg_match_all('/\((.*?)\)/', $content, $matches);
            foreach ($matches[1] as $match) {
                $cleaned = preg_replace('/[^\x20-\x7E]/', '', $match);
                if (strlen($cleaned) > 3 && !preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $match)) {
                    $text .= $cleaned . ' ';
                }
            }
        }

        return trim($text);
    }

    private static function extractFromDocx(string $filePath): string
    {
        if (class_exists(WordFactory::class)) {
            try {
                $doc = WordFactory::load($filePath);
                $text = '';

                foreach ($doc->getSections() as $section) {
                    foreach ($section->getElements() as $element) {
                        if (method_exists($element, 'getText')) {
                            $text .= $element->getText() . "\n";
                        }
                    }
                }

                return $text;
            } catch (\Exception $e) {
                return self::extractDocxFallback($filePath);
            }
        }
        return self::extractDocxFallback($filePath);
    }

    private static function extractDocxFallback(string $filePath): string
    {
        if (!class_exists('ZipArchive')) {
            return 'ZipArchive not available.';
        }
        $zip = new \ZipArchive();
        if ($zip->open($filePath) === true) {
            if (($index = $zip->locateName('word/document.xml')) !== false) {
                $data = $zip->getFromIndex($index);
                $zip->close();
                $text = strip_tags($data);
                return html_entity_decode($text, ENT_QUOTES, 'UTF-8');
            }
            $zip->close();
        }
        return '';
    }

    private static function extractFromTxt(string $filePath): string
    {
        return @file_get_contents($filePath) ?: '';
    }

    private static function extractFromCsv(string $filePath): string
    {
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return '';
        }
        $text = '';
        while (($row = fgetcsv($handle)) !== false) {
            $text .= implode(', ', array_filter($row)) . "\n";
        }
        fclose($handle);
        return trim($text);
    }

    private static function extractFromXlsx(string $filePath): string
    {
        if (class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            try {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
                $text = '';
                foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
                    foreach ($worksheet->getRowIterator() as $row) {
                        $cellValues = [];
                        $cellIterator = $row->getCellIterator();
                        $cellIterator->setIterateOnlyExistingCells(false);
                        foreach ($cellIterator as $cell) {
                            $cellValues[] = $cell->getValue();
                        }
                        $text .= implode(', ', array_filter($cellValues)) . "\n";
                    }
                }
                return $text;
            } catch (\Exception $e) {
                return self::extractXlsxFallback($filePath);
            }
        }
        return self::extractXlsxFallback($filePath);
    }

    private static function extractXlsxFallback(string $filePath): string
    {
        if (!class_exists('ZipArchive')) {
            return 'ZipArchive not available.';
        }
        $zip = new \ZipArchive();
        $text = '';
        if ($zip->open($filePath) === true) {
            $sharedStrings = [];
            if (($ssIndex = $zip->locateName('xl/sharedStrings.xml')) !== false) {
                $ssData = $zip->getFromIndex($ssIndex);
                preg_match_all('/<t[^>]*>(.*?)<\/t>/is', $ssData, $matches);
                if (!empty($matches[1])) {
                    $sharedStrings = array_map(function($s) {
                        return html_entity_decode(strip_tags($s), ENT_QUOTES, 'UTF-8');
                    }, $matches[1]);
                }
            }
            
            if (!empty($sharedStrings)) {
                $text = implode("\n", $sharedStrings);
            } else {
                for ($i = 1; $i <= 10; $i++) {
                    if (($sheetIndex = $zip->locateName("xl/worksheets/sheet{$i}.xml")) !== false) {
                        $sheetData = $zip->getFromIndex($sheetIndex);
                        preg_match_all('/<v>(.*?)<\/v>/is', $sheetData, $matches);
                        foreach ($matches[1] as $val) {
                            $text .= strip_tags($val) . ' ';
                        }
                    }
                }
            }
            $zip->close();
        }
        return trim($text);
    }

    private static function extractFromJson(string $filePath): string
    {
        $content = @file_get_contents($filePath);
        if ($content === false) {
            return '';
        }
        $data = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return '';
        }

        return self::formatJsonData($data);
    }

    private static function formatJsonData($data, $prefix = ''): string
    {
        if (!is_array($data)) {
            return $prefix . ': ' . $data . "\n";
        }
        $text = '';
        foreach ($data as $key => $val) {
            $currentPrefix = $prefix ? $prefix . '.' . $key : $key;
            if (is_array($val)) {
                $text .= self::formatJsonData($val, $currentPrefix);
            } else {
                $text .= $currentPrefix . ': ' . $val . "\n";
            }
        }
        return $text;
    }

    private static function extractFromMd(string $filePath): string
    {
        $content = @file_get_contents($filePath);
        if ($content === false) {
            return '';
        }

        $text = preg_replace('/[#*`_~]/', '', $content);
        $text = preg_replace('/\[(.*?)\]\((.*?)\)/', '$1', $text);
        return trim($text);
    }
}
