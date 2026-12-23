<?php

namespace App\Services\Workspace\Finance;

use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use ZipArchive;

class XlsxReader
{
    private function reject(): never
    {
        throw ValidationException::withMessages(['file' => 'Use a valid, unencrypted XLSX workbook with at most 2,000 data rows per sheet, 50 columns, and 40 MiB of expanded XML. Macros and external references are not supported.']);
    }

    private function xml(ZipArchive $zip, string $path): SimpleXMLElement
    {
        if (str_contains($path, '..') || ! preg_match('#^[a-zA-Z0-9_./-]+$#D', $path)) {
            $this->reject();
        }
        $value = $zip->getFromName($path);
        if ($value === false || strlen($value) > 16000000 || preg_match('/<!DOCTYPE|<!ENTITY/i', $value)) {
            $this->reject();
        }
        $old = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($value, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            if ($xml === false) {
                $this->reject();
            }

            return $xml;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($old);
        }
    }

    private function text(SimpleXMLElement $element): string
    {
        return implode('', array_map(fn ($node) => (string) $node, $element->xpath('.//*[local-name()="t"]') ?: []));
    }

    public function read(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            $this->reject();
        }
        try {
            if ($zip->numFiles > 2000) {
                $this->reject();
            }
            $expanded = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $expanded += $stat['size'];
                if ($expanded > 40 * 1024 * 1024 || preg_match('/vbaProject|externalLinks/i', $stat['name']) || ($stat['encryption_method'] ?? 0) !== 0) {
                    $this->reject();
                }
            }
            $book = $this->xml($zip, 'xl/workbook.xml');
            $rels = $this->xml($zip, 'xl/_rels/workbook.xml.rels');
            $targets = [];
            foreach ($rels->xpath('//*[local-name()="Relationship"]') ?: [] as $rel) {
                if ((string) $rel['TargetMode'] === 'External') {
                    continue;
                }
                $target = ltrim((string) $rel['Target'], '/');
                $targets[(string) $rel['Id']] = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            }
            $strings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                foreach ($this->xml($zip, 'xl/sharedStrings.xml')->xpath('//*[local-name()="si"]') ?: [] as $si) {
                    $strings[] = $this->text($si);
                }
            }
            $dateStyles = [];
            if ($zip->locateName('xl/styles.xml') !== false) {
                $styles = $this->xml($zip, 'xl/styles.xml');
                $custom = [];
                foreach ($styles->xpath('//*[local-name()="numFmt"]') ?: [] as $format) {
                    $code = preg_replace('/"[^"]*"|\[[^\]]*\]|\\\\./', '', (string) $format['formatCode']);
                    if (preg_match('/[dy]/i', $code)) {
                        $custom[] = (int) $format['numFmtId'];
                    }
                }
                foreach ($styles->xpath('//*[local-name()="cellXfs"]/*[local-name()="xf"]') ?: [] as $index => $xf) {
                    if (in_array((int) $xf['numFmtId'], array_merge(range(14, 22), range(45, 47), $custom), true)) {
                        $dateStyles[] = $index;
                    }
                }
            }
            $properties = $book->xpath('//*[local-name()="workbookPr"]');
            $date1904 = isset($properties[0]) && in_array((string) $properties[0]['date1904'], ['true', '1'], true);
            $sheets = [];
            foreach ($book->xpath('//*[local-name()="sheet"]') ?: [] as $sheet) {
                $name = (string) $sheet['name'];
                if (! in_array($name, ['Projects', 'Billing', 'Payments'], true)) {
                    continue;
                }
                $attributes = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $target = $targets[(string) $attributes['id']] ?? '';
                $xml = $this->xml($zip, $target);
                $rows = [];
                $count = 0;
                foreach ($xml->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [] as $row) {
                    if (++$count > 5000) {
                        $this->reject();
                    } $cells = [];
                    $nonFormula = false;
                    foreach ($row->xpath('./*[local-name()="c"]') ?: [] as $cell) {
                        if (! preg_match('/^([A-Z]{1,2})\d+$/D', (string) $cell['r'], $match)) {
                            $this->reject();
                        }
                        $column = $match[1];
                        $number = 0;
                        foreach (str_split($column) as $character) {
                            $number = $number * 26 + ord($character) - 64;
                        } if ($number > 50) {
                            $this->reject();
                        }
                        $values = $cell->xpath('./*[local-name()="v"]');
                        $formula = count($cell->xpath('./*[local-name()="f"]') ?: []) > 0;
                        $value = isset($values[0]) ? (string) $values[0] : '';
                        if ((string) $cell['t'] === 's') {
                            $value = $strings[(int) $value] ?? '';
                        } elseif ((string) $cell['t'] === 'inlineStr') {
                            $value = $this->text($cell);
                        } elseif ((string) $cell['t'] === 'e') {
                            $value = '';
                        }
                        if (in_array((int) $cell['s'], $dateStyles, true) && preg_match('/^\d+(?:\.\d+)?$/D', $value)) {
                            $serial = (int) explode('.', $value)[0];
                            if ($serial > 0 && $serial < 150000) {
                                $base = $date1904 ? '1904-01-01' : ($serial < 60 ? '1899-12-31' : '1899-12-30');
                                $value = (new \DateTimeImmutable($base))->modify('+'.$serial.' days')->format('Y-m-d');
                            }
                        }
                        if (mb_strlen($value) > 10000) {
                            $this->reject();
                        } if (trim($value) !== '' && ! $formula) {
                            $nonFormula = true;
                        }
                        $cells[$column] = ['value' => trim($value), 'formula' => $formula];
                    }
                    if ($nonFormula) {
                        $rows[] = ['number' => (int) $row['r'], 'cells' => $cells];
                    } if (count($rows) > 2030) {
                        $this->reject();
                    }
                }
                $sheets[$name] = $rows;
            }
            if ($sheets === []) {
                $this->reject();
            }

            return $sheets;
        } finally {
            $zip->close();
        }
    }
}
