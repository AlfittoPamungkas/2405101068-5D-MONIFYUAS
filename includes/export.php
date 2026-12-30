<?php
// Utilitas export data (CSV, XLSX, PDF) — murni PHP, tanpa library/composer.
// XLSX membutuhkan ekstensi PHP "zip" (aktif secara default di XAMPP).
require_once __DIR__ . '/auth.php';

const EXPORT_MAX_ROWS = 10000;

/* ------------------------------------------------------------------ */
/*  Respons                                                           */
/* ------------------------------------------------------------------ */

function export_fail(int $code, string $msg): void
{
    while (ob_get_level()) ob_end_clean();
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo $msg;
    exit;
}

function export_send(string $body, string $filename, string $mime): void
{
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $filename . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
    header('Content-Length: ' . strlen($body));
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    echo $body;
    exit;
}

/** Endpoint export wajib login; balas 401 (bukan redirect) agar bisa ditangani JS. */
function export_user(): array
{
    ini_set('display_errors', '0');
    $u = current_user();
    if (!$u) { try_remember_login(); $u = current_user(); }
    if (!$u) export_fail(401, 'Sesi berakhir. Silakan login kembali.');
    return $u;
}

function export_format(): string
{
    $f = strtolower((string)($_GET['format'] ?? ''));
    if (!in_array($f, ['pdf', 'xlsx', 'csv'], true)) export_fail(400, 'Format export tidak dikenal.');
    return $f;
}

function export_exported_at(): string { return tgl(date('Y-m-d')) . ', ' . date('H:i') . ' WIB'; }

/* ------------------------------------------------------------------ */
/*  Data transaksi (logika filter sama dengan halaman Transactions)   */
/* ------------------------------------------------------------------ */

function tx_filters(array $g): array
{
    $date = fn($v) => (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) ? $v : '';
    return [
        'q'        => is_string($g['q'] ?? null) ? trim($g['q']) : '',
        'category' => (int)($g['category'] ?? 0),
        'type'     => in_array($g['type'] ?? '', ['income', 'expense'], true) ? $g['type'] : '',
        'from'     => $date($g['from'] ?? ''),
        'to'       => $date($g['to'] ?? ''),
        'sort'     => (($g['sort'] ?? 'desc') === 'asc') ? 'ASC' : 'DESC',
    ];
}

function tx_fetch(PDO $pdo, int $uid, array $f): array
{
    $where = ['t.user_id = ?']; $p = [$uid];
    if ($f['q'] !== '')  { $where[] = '(t.title LIKE ? OR t.description LIKE ?)'; $p[] = '%' . $f['q'] . '%'; $p[] = '%' . $f['q'] . '%'; }
    if ($f['category'])  { $where[] = 't.category_id = ?'; $p[] = $f['category']; }
    if ($f['type'])      { $where[] = 't.type = ?'; $p[] = $f['type']; }
    if ($f['from'])      { $where[] = 't.transaction_date >= ?'; $p[] = $f['from']; }
    if ($f['to'])        { $where[] = 't.transaction_date <= ?'; $p[] = $f['to']; }
    $w = implode(' AND ', $where);

    $st = $pdo->prepare("SELECT COUNT(*) FROM transactions t WHERE $w");
    $st->execute($p);
    if ((int)$st->fetchColumn() > EXPORT_MAX_ROWS) {
        export_fail(413, 'Data terlalu banyak (lebih dari ' . number_format(EXPORT_MAX_ROWS, 0, ',', '.') . ' transaksi). Persempit filter lalu coba lagi.');
    }
    $sort = $f['sort'];
    $st = $pdo->prepare("SELECT t.*, c.name cat FROM transactions t JOIN categories c ON c.id = t.category_id
                          WHERE $w ORDER BY t.transaction_date $sort, t.id $sort");
    $st->execute($p);
    return $st->fetchAll();
}

function tx_totals(array $rows): array
{
    $t = ['income' => 0.0, 'expense' => 0.0, 'count' => count($rows)];
    foreach ($rows as $r) $t[$r['type']] += (float)$r['amount'];
    $t['net'] = $t['income'] - $t['expense'];
    return $t;
}

function tx_type_label(string $t): string { return $t === 'income' ? 'Income' : 'Expense'; }

/** Keterangan filter yang aktif, untuk ditampilkan di dokumen. */
function tx_filter_lines(PDO $pdo, int $uid, array $f): array
{
    $parts = [];
    if ($f['q'] !== '') $parts[] = 'Pencarian "' . $f['q'] . '"';
    if ($f['type'])     $parts[] = 'Jenis ' . tx_type_label($f['type']);
    if ($f['category']) {
        $st = $pdo->prepare('SELECT name FROM categories WHERE id = ? AND user_id = ?');
        $st->execute([$f['category'], $uid]);
        $n = $st->fetchColumn();
        if ($n) $parts[] = 'Kategori ' . $n;
    }
    if ($f['from']) $parts[] = 'Dari ' . tgl($f['from']);
    if ($f['to'])   $parts[] = 'Sampai ' . tgl($f['to']);
    $parts[] = $f['sort'] === 'ASC' ? 'Urutan terlama dulu' : 'Urutan terbaru dulu';
    return $parts;
}

function export_filename(string $base, string $ext): string { return 'monify-' . $base . '-' . date('Ymd-His') . '.' . $ext; }

/* ------------------------------------------------------------------ */
/*  CSV                                                               */
/* ------------------------------------------------------------------ */

/** CSV UTF-8 (dengan BOM agar Excel membaca karakter dengan benar). */
function csv_build(array $rows): string
{
    $h = fopen('php://temp', 'r+');
    fwrite($h, "\xEF\xBB\xBF");
    foreach ($rows as $row) {
        $row = array_map(function ($v) {
            // Cegah formula injection saat dibuka di Excel/Sheets.
            if (is_string($v) && $v !== '' && strpbrk($v[0], "=+@\t\r") !== false) return "'" . $v;
            if (is_string($v) && preg_match('/^-[^0-9.,\s]/', $v)) return "'" . $v;
            return $v;
        }, $row);
        fputcsv($h, $row, ',', '"', '');
    }
    rewind($h);
    $out = stream_get_contents($h);
    fclose($h);
    return $out;
}

/* ------------------------------------------------------------------ */
/*  XLSX (minimal writer, OOXML)                                      */
/* ------------------------------------------------------------------ */

class XlsxWriter
{
    // Indeks gaya (cellXfs) di styles.xml
    const S_DEFAULT = 0, S_HEADER = 1, S_TEXT = 2, S_DATE = 3, S_MONEY = 4, S_TITLE = 5,
          S_LABEL = 6, S_MONEY_B = 7, S_MUTED = 8, S_HEADER_R = 9, S_SUBHEAD = 10, S_INT = 11, S_PCT = 12;

    private array $sheets = [];

    /**
     * @param array $rows   baris; sel = skalar (string/angka) atau ['v'=>nilai,'s'=>gaya,'t'=>'s'|'n'|'d']
     * @param array $widths lebar kolom (karakter)
     */
    public function addSheet(string $name, array $rows, array $widths = [], bool $freezeHeader = false, bool $filter = false): void
    {
        $name = trim(preg_replace('/[\[\]\:\*\?\/\\\\]/', ' ', $name));
        $this->sheets[] = compact('name', 'rows', 'widths', 'freezeHeader', 'filter');
    }

    private static function col(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) $s = chr(65 + ($i - 1) % 26) . $s;
        return $s;
    }

    private static function esc(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function sheetXml(array $sh): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
             '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"' . '>';
        if ($sh['freezeHeader']) $x .= '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft"/>';
        $x .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/>';
        if ($sh['widths']) {
            $x .= '<cols>';
            foreach ($sh['widths'] as $i => $w) $x .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
            $x .= '</cols>';
        }
        $x .= '<sheetData>';
        $maxCol = 0;
        foreach ($sh['rows'] as $r => $row) {
            $x .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($row) as $c => $cell) {
                $maxCol = max($maxCol, $c + 1);
                if ($cell === null || $cell === '') continue;
                if (!is_array($cell)) $cell = ['v' => $cell];
                $v = $cell['v'];
                $t = $cell['t'] ?? (is_int($v) || is_float($v) ? 'n' : 's');
                $s = $cell['s'] ?? ($t === 's' ? self::S_TEXT : self::S_DEFAULT);
                $ref = self::col($c) . ($r + 1);
                if ($t === 'd') {   // tanggal Y-m-d -> serial Excel
                    $serial = (int)floor(strtotime($v . ' 00:00:00 UTC') / 86400) + 25569;
                    $x .= '<c r="' . $ref . '" s="' . $s . '"><v>' . $serial . '</v></c>';
                } elseif ($t === 'n') {
                    $x .= '<c r="' . $ref . '" s="' . $s . '"><v>' . rtrim(rtrim(sprintf('%.2F', (float)$v), '0'), '.') . '</v></c>';
                } else {
                    $x .= '<c r="' . $ref . '" s="' . $s . '" t="inlineStr"><is><t xml:space="preserve">' . self::esc((string)$v) . '</t></is></c>';
                }
            }
            $x .= '</row>';
        }
        $x .= '</sheetData>';
        if ($sh['filter'] && $maxCol && count($sh['rows']) > 1) {
            $x .= '<autoFilter ref="A1:' . self::col($maxCol - 1) . count($sh['rows']) . '"/>';
        }
        return $x . '<pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>' .
               '<pageSetup orientation="landscape" fitToHeight="0"/></worksheet>';
    }

    private function stylesXml(): string
    {
        $b = '<border><left style="thin"><color rgb="FFE5E5E5"/></left><right style="thin"><color rgb="FFE5E5E5"/></right><top style="thin"><color rgb="FFE5E5E5"/></top><bottom style="thin"><color rgb="FFE5E5E5"/></bottom><diagonal/></border>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
        '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
        '<numFmts count="3"><numFmt numFmtId="164" formatCode="dd\ mmm\ yyyy"/><numFmt numFmtId="165" formatCode="&quot;Rp&quot;#,##0"/><numFmt numFmtId="166" formatCode="0.0&quot;%&quot;"/></numFmts>' .
        '<fonts count="5">' .
          '<font><sz val="11"/><name val="Calibri"/></font>' .
          '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' .
          '<font><b/><sz val="11"/><name val="Calibri"/></font>' .
          '<font><b/><sz val="14"/><name val="Calibri"/></font>' .
          '<font><sz val="10"/><color rgb="FF737373"/><name val="Calibri"/></font>' .
        '</fonts>' .
        '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>' .
          '<fill><patternFill patternType="solid"><fgColor rgb="FF171717"/><bgColor indexed="64"/></patternFill></fill>' .
          '<fill><patternFill patternType="solid"><fgColor rgb="FFF5F5F5"/><bgColor indexed="64"/></patternFill></fill></fills>' .
        '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>' . $b . '</borders>' .
        '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' .
        '<cellXfs count="13">' .
          '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' .                                                                                   // 0 default
          '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>' .       // 1 header
          '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>' .       // 2 text
          '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top"/></xf>' . // 3 date
          '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="top"/></xf>' .  // 4 money
          '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>' .                                                                     // 5 title
          '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>' .                                                                     // 6 label
          '<xf numFmtId="165" fontId="2" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>' .                                             // 7 money bold
          '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1"/>' .                                                                     // 8 muted
          '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' . // 9 header right
          '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>' .                                       // 10 subhead
          '<xf numFmtId="1" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>' . // 11 int
          '<xf numFmtId="166" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="top"/></xf>' .  // 12 pct
        '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    public function build(): string
    {
        if (!class_exists('ZipArchive')) export_fail(500, 'Ekstensi PHP "zip" belum aktif. Aktifkan extension=zip di php.ini (XAMPP) lalu restart Apache.');
        $tmp = tempnam(sys_get_temp_dir(), 'mnf');
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) export_fail(500, 'Gagal membuat file Excel.');

        $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
              '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>' .
              '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
              '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
              '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>';
        $wb = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        $rel = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($this->sheets as $i => $sh) {
            $n = $i + 1;
            $ct  .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $wb  .= '<sheet name="' . self::esc($sh['name']) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
            $rel .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
            $zip->addFromString('xl/worksheets/sheet' . $n . '.xml', $this->sheetXml($sh));
        }
        $rel .= '<Relationship Id="rIdS" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
        $zip->addFromString('[Content_Types].xml', $ct . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/></Relationships>');
        $zip->addFromString('docProps/core.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><dc:creator>MONIFY</dc:creator><dcterms:created xsi:type="dcterms:W3CDTF">' . gmdate('Y-m-d\TH:i:s\Z') . '</dcterms:created></cp:coreProperties>');
        $zip->addFromString('xl/workbook.xml', $wb . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $rel);
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->close();
        $data = file_get_contents($tmp);
        @unlink($tmp);
        return $data;
    }
}

/* ------------------------------------------------------------------ */
/*  PDF (minimal writer: Helvetica, A4 portrait)                      */
/* ------------------------------------------------------------------ */

class SimplePdf
{
    const W = 595.28, H = 841.89;

    private array $pages = [];
    private int $cur = -1;
    private $footer = null;
    private string $title;

    // Lebar glyph Helvetica / Helvetica-Bold untuk ASCII 32..126 (per 1000 unit).
    private const HV = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
    private const HB = [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584];

    public function __construct(string $title) { $this->title = $title; }
    public function setFooter(callable $fn): void { $this->footer = $fn; }
    public function addPage(): void { $this->pages[] = ''; $this->cur = count($this->pages) - 1; }

    /** UTF-8 -> Windows-1252 (karakter di luar set ini menjadi "?"). */
    private static function enc(string $s): string
    {
        $s = str_replace(["\u{2212}", "\u{00A0}"], ['-', ' '], $s);
        return mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
    }

    private static function n(float $v): string { return rtrim(rtrim(sprintf('%.2F', $v), '0'), '.'); }
    private static function rgb(array $c): string { return self::n($c[0] / 255) . ' ' . self::n($c[1] / 255) . ' ' . self::n($c[2] / 255); }

    public function width(string $s, float $size, bool $bold = false): float
    {
        $w = 0;
        $t = $bold ? self::HB : self::HV;
        foreach (str_split(self::enc($s)) as $ch) {
            $o = ord($ch);
            $w += ($o >= 32 && $o <= 126) ? $t[$o - 32] : ($o < 32 ? 0 : 556);
        }
        return $w * $size / 1000;
    }

    /** Pecah teks menjadi baris-baris yang muat dalam $maxW. */
    public function wrap(string $text, float $maxW, float $size, bool $bold = false): array
    {
        $lines = [];
        foreach (preg_split('/\R/u', trim($text)) as $para) {
            $cur = '';
            foreach (preg_split('/\s+/u', $para, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                $try = $cur === '' ? $word : $cur . ' ' . $word;
                if ($this->width($try, $size, $bold) <= $maxW) { $cur = $try; continue; }
                if ($cur !== '') { $lines[] = $cur; $cur = ''; }
                // kata terlalu panjang: potong per karakter
                $chunk = '';
                foreach (mb_str_split($word) as $ch) {
                    if ($this->width($chunk . $ch, $size, $bold) > $maxW && $chunk !== '') { $lines[] = $chunk; $chunk = ''; }
                    $chunk .= $ch;
                }
                $cur = $chunk;
            }
            $lines[] = $cur;
        }
        return $lines ?: [''];
    }

    private function put(string $ops): void { $this->pages[$this->cur] .= $ops . "\n"; }

    /** Teks dengan titik acuan baseline $y (koordinat dari atas halaman). */
    public function text(float $x, float $y, string $s, float $size = 9, bool $bold = false, array $color = [23, 23, 23],
                         string $align = 'L', float $w = 0, float $charSpace = 0): void
    {
        $tw = $this->width($s, $size, $bold);
        if ($align === 'R') $x += $w - $tw; elseif ($align === 'C') $x += ($w - $tw) / 2;
        $str = strtr(self::enc($s), ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
        $this->put('BT /' . ($bold ? 'F2' : 'F1') . ' ' . self::n($size) . ' Tf ' . self::rgb($color) . ' rg ' .
                   self::n($charSpace) . ' Tc ' . self::n($x) . ' ' . self::n(self::H - $y) . ' Td (' . $str . ') Tj ET');
    }

    public function rect(float $x, float $y, float $w, float $h, ?array $fill = null, ?array $stroke = null, float $lw = 0.5): void
    {
        $op = $fill && $stroke ? 'B' : ($fill ? 'f' : 'S');
        $this->put(($fill ? self::rgb($fill) . ' rg ' : '') . ($stroke ? self::rgb($stroke) . ' RG ' . self::n($lw) . ' w ' : '') .
                   self::n($x) . ' ' . self::n(self::H - $y - $h) . ' ' . self::n($w) . ' ' . self::n($h) . ' re ' . $op);
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $color = [229, 229, 229], float $lw = 0.5): void
    {
        $this->put(self::rgb($color) . ' RG ' . self::n($lw) . ' w ' . self::n($x1) . ' ' . self::n(self::H - $y1) . ' m ' . self::n($x2) . ' ' . self::n(self::H - $y2) . ' l S');
    }

    public function pageCount(): int { return count($this->pages); }

    public function output(): string
    {
        $total = count($this->pages);
        if ($this->footer) {
            foreach ($this->pages as $i => $_) { $this->cur = $i; ($this->footer)($this, $i + 1, $total); }
        }
        $objs = [];   // 1-based ids
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objs[5] = '<< /Title (' . strtr(self::enc($this->title), ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']) . ') /Producer (MONIFY) /Creator (MONIFY) /CreationDate (D:' . date('YmdHis') . ') >>';
        $id = 6;
        $z = function_exists('gzcompress');
        foreach ($this->pages as $content) {
            $data = $z ? gzcompress($content, 6) : $content;
            $objs[$id] = '<< /Length ' . strlen($data) . ($z ? ' /Filter /FlateDecode' : '') . " >>\nstream\n" . $data . "\nendstream";
            $objs[$id + 1] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::n(self::W) . ' ' . self::n(self::H) . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $id . ' 0 R >>';
            $kids[] = ($id + 1) . ' 0 R';
            $id += 2;
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objs);

        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $off = [];
        foreach ($objs as $n => $body) { $off[$n] = strlen($out); $out .= $n . " 0 obj\n" . $body . "\nendobj\n"; }
        $xref = strlen($out);
        $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($off as $o) $out .= sprintf("%010d 00000 n \n", $o);
        return $out . 'trailer << /Size ' . (count($objs) + 1) . ' /Root 1 0 R /Info 5 0 R >>' . "\nstartxref\n" . $xref . "\n%%EOF";
    }
}

/** Tata letak laporan: header, kotak ringkasan, judul seksi, tabel dengan header berulang tiap halaman. */
class PdfReport
{
    const M = 40;
    const GRAY = [115, 115, 115], LINE = [229, 229, 229], SOFT = [245, 245, 245], INK = [23, 23, 23], INC = [63, 143, 102], EXP = [194, 84, 85];

    public SimplePdf $pdf;
    public float $y = 0;
    private string $docTitle;

    public function __construct(string $docTitle)
    {
        $this->docTitle = $docTitle;
        $this->pdf = new SimplePdf($docTitle);
        $this->pdf->setFooter(function (SimplePdf $p, int $i, int $n) {
            $y = SimplePdf::H - 34;
            $p->line(self::M, $y, SimplePdf::W - self::M, $y);
            $p->text(self::M, $y + 14, 'MONIFY  -  ' . $this->docTitle, 8, false, self::GRAY);
            $p->text(self::M, $y + 14, 'Halaman ' . $i . ' dari ' . $n, 8, false, self::GRAY, 'R', $this->w());
        });
        $this->pdf->addPage();
        $this->y = self::M;
    }

    public function w(): float { return SimplePdf::W - 2 * self::M; }
    private function limit(): float { return SimplePdf::H - 52; }

    private function ensure(float $h): bool
    {
        if ($this->y + $h <= $this->limit()) return false;
        $this->pdf->addPage();
        $this->y = self::M;
        return true;
    }

    public function header(string $title, array $metaLines, string $exportedAt): void
    {
        $p = $this->pdf;
        $p->text(self::M, $this->y + 10, 'MONIFY', 13, true, self::INK, 'L', 0, 3);
        $p->text(self::M, $this->y + 10, 'Diekspor ' . $exportedAt, 8.5, false, self::GRAY, 'R', $this->w());
        $p->line(self::M, $this->y + 22, self::M + $this->w(), $this->y + 22);
        $this->y += 46;
        $p->text(self::M, $this->y, $title, 19, true);
        $this->y += 18;
        foreach ($metaLines as [$label, $value]) {
            $lw = $p->width($label . '  ', 9, true);
            $lines = $p->wrap($value, $this->w() - $lw, 9);
            $p->text(self::M, $this->y + 6, $label, 9, true, self::GRAY);
            foreach ($lines as $i => $ln) {
                if ($i) $this->y += 12;
                $p->text(self::M + $lw, $this->y + 6, $ln, 9);
            }
            $this->y += 14;
        }
        $this->y += 8;
    }

    /** @param array $items [[label, value, color?], ...] */
    public function boxes(array $items): void
    {
        $this->ensure(60);
        $gap = 10; $n = count($items);
        $bw = ($this->w() - $gap * ($n - 1)) / $n;
        foreach ($items as $i => $it) {
            $x = self::M + $i * ($bw + $gap);
            $this->pdf->rect($x, $this->y, $bw, 50, self::SOFT, self::LINE);
            $this->pdf->text($x + 10, $this->y + 18, $it[0], 8, false, self::GRAY);
            $size = 12;
            while ($size > 7.5 && $this->pdf->width($it[1], $size, true) > $bw - 20) $size -= .5;
            $this->pdf->text($x + 10, $this->y + 38, $it[1], $size, true, $it[2] ?? self::INK);
        }
        $this->y += 66;
    }

    public function heading(string $text): void
    {
        $this->ensure(48);
        $this->pdf->text(self::M, $this->y + 10, $text, 11.5, true);
        $this->y += 20;
    }

    public function paragraph(string $text, float $size = 9.5): void
    {
        foreach ($this->pdf->wrap($text, $this->w(), $size) as $ln) {
            $this->ensure(14);
            $this->pdf->text(self::M, $this->y + 9, $ln, $size, false, self::GRAY);
            $this->y += 14;
        }
        $this->y += 8;
    }

    private function headRow(array $cols): void
    {
        $x = self::M;
        $this->pdf->rect(self::M, $this->y, $this->w(), 22, self::SOFT);
        foreach ($cols as [$label, $w, $al]) {
            $this->pdf->text($x + 6, $this->y + 14.5, $label, 8, true, self::GRAY, $al, $w - 12);
            $x += $w;
        }
        $this->pdf->line(self::M, $this->y + 22, self::M + $this->w(), $this->y + 22);
        $this->y += 22;
    }

    /**
     * @param array $cols [[label, lebar, 'L'|'R'|'C'], ...] — total lebar = w()
     * @param array $rows tiap sel: string atau ['t'=>teks, 'sub'=>teks kecil, 'c'=>[r,g,b], 'b'=>bold]
     */
    public function table(array $cols, array $rows, float $size = 8.5): void
    {
        $this->ensure(22 + 30);
        $this->headRow($cols);
        if (!$rows) {
            $this->pdf->text(self::M, $this->y + 20, 'Tidak ada data.', 9, false, self::GRAY, 'C', $this->w());
            $this->y += 34;
            return;
        }
        foreach ($rows as $row) {
            // hitung tinggi baris
            $cells = []; $h = 0;
            foreach ($cols as $i => [$label, $w, $al]) {
                $c = is_array($row[$i]) ? $row[$i] : ['t' => (string)$row[$i]];
                $main = $this->pdf->wrap($c['t'], $w - 12, $size, !empty($c['b']));
                $sub = isset($c['sub']) && $c['sub'] !== '' ? $this->pdf->wrap($c['sub'], $w - 12, 7.5) : [];
                $cells[$i] = [$c, $main, $sub];
                $h = max($h, count($main) * 11.5 + count($sub) * 10);
            }
            $h += 11;
            if ($this->ensure($h)) $this->headRow($cols);
            $x = self::M;
            foreach ($cols as $i => [$label, $w, $al]) {
                [$c, $main, $sub] = $cells[$i];
                $ty = $this->y + 6 + $size;
                foreach ($main as $ln) {
                    $this->pdf->text($x + 6, $ty, $ln, $size, !empty($c['b']), $c['c'] ?? self::INK, $al, $w - 12);
                    $ty += 11.5;
                }
                foreach ($sub as $ln) {
                    $this->pdf->text($x + 6, $ty - 1, $ln, 7.5, false, self::GRAY, $al, $w - 12);
                    $ty += 10;
                }
                $x += $w;
            }
            $this->y += $h;
            $this->pdf->line(self::M, $this->y, self::M + $this->w(), $this->y);
        }
        $this->y += 16;
    }

    public function output(): string { return $this->pdf->output(); }
}

/* ------------------------------------------------------------------ */
/*  Komponen UI: modal pilihan format                                 */
/* ------------------------------------------------------------------ */

/**
 * Modal "Export Data" (memakai komponen .modal yang sudah ada).
 * @param string $endpoint path export (mis. 'transactions/export.php')
 * @param array  $params   parameter query (filter aktif)
 */
function export_modal(string $id, string $endpoint, array $params, string $desc, bool $hasData, string $csvNote = 'Data mentah, cocok untuk diimpor'): string
{
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null && $v !== 0 && $v !== '0');
    $opts = [
        ['pdf',  'file-text',        'PDF',            'Dokumen rapi, siap dicetak'],
        ['xlsx', 'file-spreadsheet', 'Excel (.xlsx)',  'Bisa diedit di Excel & Google Sheets'],
        ['csv',  'file-down',        'CSV',            $csvNote],
    ];
    ob_start(); ?>
<div class="modal" id="<?= e($id) ?>" hidden>
  <div class="modal-box modal-sm" role="dialog" aria-labelledby="<?= e($id) ?>Title">
    <div class="modal-head"><h3 id="<?= e($id) ?>Title">Export Data</h3><button type="button" class="icon-btn" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div>
    <p class="muted export-desc"><?= e($desc) ?></p>
    <div class="export-opts">
      <?php foreach ($opts as [$fmt, $icon, $label, $hint]): ?>
        <a class="export-opt <?= $hasData ? '' : 'disabled' ?>" data-export data-label="<?= e($label) ?>" href="<?= e(url($endpoint) . '?' . http_build_query($params + ['format' => $fmt])) ?>"<?= $hasData ? '' : ' aria-disabled="true" tabindex="-1"' ?>>
          <span class="export-ico"><i data-lucide="<?= $icon ?>"></i></span>
          <span class="export-txt"><strong><?= e($label) ?></strong><small><?= e($hint) ?></small></span>
          <i data-lucide="download"></i>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Tutup</button></div>
  </div>
</div>
<?php
    return ob_get_clean();
}
