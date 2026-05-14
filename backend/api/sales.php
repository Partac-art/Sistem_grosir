<?php
session_start();
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once __DIR__ . '/../../backend/config/database.php';

$method = $_SERVER['REQUEST_METHOD'];
$conn   = getDBConnection();

// ════════════════════════════════════════════════════════════
//  HELPER: Generate DOCX via PHP ZipArchive (tanpa library)
// ════════════════════════════════════════════════════════════
function buildDocx(array $sales, string $startDate, string $endDate): string {

    $storeName    = 'TOKO MATONDANG';
    $storeAddress = 'Jl. Mutiara, LK.II, Kelurahan Tambangan';
    $storePhone   = 'Telp: 0823-7037-3693';
    $printDate    = date('d/m/Y H:i');
    $periodStr    = date('d/m/Y', strtotime($startDate)) . ' s/d ' . date('d/m/Y', strtotime($endDate));

    $xe  = fn($s) => htmlspecialchars((string)($s ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $rp  = fn($n)  => 'Rp ' . number_format((int)($n ?? 0), 0, ',', '.');
    $tgl = function($str) {
        try {
            $d = new DateTime($str);
            $bln = ['','Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];
            return $d->format('d') . '/' . $bln[(int)$d->format('n')] . '/' . $d->format('Y');
        } catch (Exception $e) { return $str; }
    };
    $cap = fn($s) => ucfirst(strtolower($s ?: '-'));

    // Ringkasan
    $totAll    = (int)array_sum(array_column($sales, 'total_amount'));
    $totCash   = (int)array_sum(array_map(fn($s) => $s['payment_method']==='cash'     ? $s['total_amount'] : 0, $sales));
    $totTrf    = (int)array_sum(array_map(fn($s) => $s['payment_method']==='transfer' ? $s['total_amount'] : 0, $sales));
    $totCredit = (int)array_sum(array_map(fn($s) => $s['payment_method']==='credit'   ? $s['total_amount'] : 0, $sales));
    $totOther  = $totAll - $totCash - $totTrf - $totCredit;

    // Lebar kolom DXA: No|Invoice|Tanggal|Pelanggan|Metode|Kasir|Total → total 11000
    $cw = [500, 2200, 1400, 2000, 1300, 1600, 2000];
    $tW = array_sum($cw);

    // Buat satu sel tabel
    $mkCell = function(string $text, string $bg='FFFFFF', string $color='222222',
                       bool $bold=false, string $align='left', int $w=1000, int $span=1) use ($xe): string {
        $b   = $bold ? '<w:b/><w:bCs/>' : '';
        $spn = $span > 1 ? "<w:gridSpan w:val=\"{$span}\"/>" : '';
        return '<w:tc>' .
            "<w:tcPr><w:tcW w:w=\"{$w}\" w:type=\"dxa\"/>{$spn}" .
            "<w:shd w:val=\"clear\" w:color=\"auto\" w:fill=\"{$bg}\"/>" .
            '<w:tcMar><w:top w:w="60" w:type="dxa"/><w:left w:w="100" w:type="dxa"/>' .
            '<w:bottom w:w="60" w:type="dxa"/><w:right w:w="100" w:type="dxa"/></w:tcMar>' .
            '</w:tcPr>' .
            "<w:p><w:pPr><w:jc w:val=\"{$align}\"/><w:spacing w:before=\"0\" w:after=\"0\"/></w:pPr>" .
            "<w:r><w:rPr>{$b}<w:color w:val=\"{$color}\"/><w:sz w:val=\"18\"/><w:szCs w:val=\"18\"/></w:rPr>" .
            "<w:t xml:space=\"preserve\">{$xe($text)}</w:t></w:r>" .
            '</w:p></w:tc>';
    };

    // Header row
    $cols = [
        ['No','center',$cw[0]], ['Invoice','left',$cw[1]], ['Tanggal','center',$cw[2]],
        ['Pelanggan','left',$cw[3]], ['Metode','center',$cw[4]], ['Kasir','left',$cw[5]], ['Total','center',$cw[6]]
    ];
    $hRow = '<w:tr><w:trPr><w:tblHeader/></w:trPr>';
    foreach ($cols as [$h, $a, $w]) {
        $hRow .= $mkCell($h, '1A365D', 'FFFFFF', true, $a, $w);
    }
    $hRow .= '</w:tr>';

    // Data rows
    $dRows = '';
    foreach ($sales as $i => $s) {
        $bg = ($i % 2 === 1) ? 'EEF2F7' : 'FFFFFF';
        $dRows .= '<w:tr><w:trPr></w:trPr>';
        $dRows .= $mkCell((string)($i+1),                          $bg,'222222',false,'center',$cw[0]);
        $dRows .= $mkCell($s['invoice_number'] ?? '-',             $bg,'222222',true, 'left',  $cw[1]);
        $dRows .= $mkCell($tgl($s['sale_date']),                   $bg,'222222',false,'center',$cw[2]);
        $dRows .= $mkCell($s['customer_name']  ?? '-',             $bg,'222222',false,'left',  $cw[3]);
        $dRows .= $mkCell($cap($s['payment_method'] ?? 'cash'),    $bg,'222222',false,'center',$cw[4]);
        $dRows .= $mkCell($s['cashier_name']   ?? 'System',        $bg,'222222',false,'left',  $cw[5]);
        $dRows .= $mkCell($rp($s['total_amount']),                 $bg,'222222',true, 'right', $cw[6]);
        $dRows .= '</w:tr>';
    }

    // Grand total row (merge 6 kolom kiri)
    $grandRow =
        '<w:tr><w:trPr></w:trPr>' .
        $mkCell('TOTAL  ('.count($sales).' Transaksi)', '1A365D','FFFFFF',true,'right',$tW-$cw[6],6) .
        $mkCell($rp($totAll), '276749','FFFFFF',true,'right',$cw[6]) .
        '</w:tr>';

    // Ringkasan table rows
    $summData = [
        ['Jumlah Transaksi', count($sales).' transaksi', 'EBF8FF','1A365D'],
        ['Tunai (Cash)',      $rp($totCash),              'F0FFF4','276749'],
        ['Transfer Bank',    $rp($totTrf),               'FFFBEB','744210'],
        ['Kredit',           $rp($totCredit),            'FFF5F5','9B2335'],
        ['Lainnya',          $rp($totOther),             'FAF5FF','553C9A'],
        ['GRAND TOTAL',      $rp($totAll),               '1A365D','FFFFFF'],
    ];
    $summRows = '';
    foreach ($summData as [$lbl, $val, $bg, $clr]) {
        $summRows .= '<w:tr><w:trPr></w:trPr>' .
            $mkCell($lbl, $bg, $clr, true, 'left',  3000) .
            $mkCell($val, $bg, $clr, true, 'right', 3000) .
            '</w:tr>';
    }

    // ── document.xml ──
    $doc = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"
            xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
<w:body>

<w:p>
  <w:pPr><w:jc w:val="center"/><w:spacing w:before="0" w:after="80"/>
    <w:pBdr><w:bottom w:val="single" w:sz="12" w:space="1" w:color="1A365D"/></w:pBdr>
  </w:pPr>
  <w:r><w:rPr><w:b/><w:bCs/><w:sz w:val="28"/><w:szCs w:val="28"/></w:rPr>
    <w:t xml:space="preserve">' . $xe($storeName) . '</w:t></w:r>
  <w:r><w:rPr><w:color w:val="718096"/><w:sz w:val="18"/><w:szCs w:val="18"/></w:rPr>
    <w:t xml:space="preserve">   ·   ' . $xe($storeAddress) . '   ·   ' . $xe($storePhone) . '</w:t></w:r>
</w:p>

<w:p>
  <w:pPr><w:jc w:val="center"/><w:spacing w:before="200" w:after="60"/></w:pPr>
  <w:r><w:rPr><w:b/><w:bCs/><w:sz w:val="30"/><w:szCs w:val="30"/><w:color w:val="1A365D"/></w:rPr>
    <w:t>LAPORAN TRANSAKSI PENJUALAN</w:t></w:r>
</w:p>

<w:p>
  <w:pPr><w:jc w:val="center"/><w:spacing w:before="0" w:after="240"/></w:pPr>
  <w:r><w:rPr><w:color w:val="718096"/><w:sz w:val="20"/><w:szCs w:val="20"/></w:rPr>
    <w:t>Periode: ' . $xe($periodStr) . '</w:t></w:r>
</w:p>

<w:tbl>
  <w:tblPr>
    <w:tblStyle w:val="TableGrid"/>
    <w:tblW w:w="' . $tW . '" w:type="dxa"/>
    <w:tblLayout w:type="fixed"/>
  </w:tblPr>
  <w:tblGrid>
    <w:gridCol w:w="' . $cw[0] . '"/><w:gridCol w:w="' . $cw[1] . '"/>
    <w:gridCol w:w="' . $cw[2] . '"/><w:gridCol w:w="' . $cw[3] . '"/>
    <w:gridCol w:w="' . $cw[4] . '"/><w:gridCol w:w="' . $cw[5] . '"/>
    <w:gridCol w:w="' . $cw[6] . '"/>
  </w:tblGrid>
  ' . $hRow . $dRows . $grandRow . '
</w:tbl>

<w:p><w:pPr><w:spacing w:before="320" w:after="120"/></w:pPr>
  <w:r><w:rPr><w:b/><w:bCs/><w:sz w:val="22"/><w:szCs w:val="22"/><w:color w:val="1A365D"/></w:rPr>
    <w:t>Ringkasan</w:t></w:r>
</w:p>

<w:tbl>
  <w:tblPr>
    <w:tblStyle w:val="TableGrid"/>
    <w:tblW w:w="6000" w:type="dxa"/>
    <w:tblLayout w:type="fixed"/>
  </w:tblPr>
  <w:tblGrid><w:gridCol w:w="3000"/><w:gridCol w:w="3000"/></w:tblGrid>
  ' . $summRows . '
</w:tbl>

<w:p>
  <w:pPr><w:jc w:val="right"/><w:spacing w:before="360" w:after="0"/></w:pPr>
  <w:r><w:rPr><w:color w:val="718096"/><w:sz w:val="17"/><w:szCs w:val="17"/></w:rPr>
    <w:t>Dicetak: ' . $xe($printDate) . '</w:t></w:r>
</w:p>

<w:sectPr>
  <w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/>
  <w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720"
           w:header="0" w:footer="0" w:gutter="0"/>
</w:sectPr>

</w:body>
</w:document>';

    // ── File-file ZIP wajib ──
    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml"  ContentType="application/xml"/>
  <Override PartName="/word/document.xml"
    ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
  <Override PartName="/word/styles.xml"
    ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>
  <Override PartName="/word/settings.xml"
    ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.settings+xml"/>
</Types>';

    $relsRoot = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1"
    Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument"
    Target="word/document.xml"/>
</Relationships>';

    $relsDoc = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1"
    Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles"
    Target="styles.xml"/>
  <Relationship Id="rId2"
    Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/settings"
    Target="settings.xml"/>
</Relationships>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:docDefaults>
    <w:rPrDefault><w:rPr>
      <w:rFonts w:ascii="Arial" w:hAnsi="Arial" w:cs="Arial"/>
      <w:sz w:val="20"/><w:szCs w:val="20"/>
    </w:rPr></w:rPrDefault>
  </w:docDefaults>
  <w:style w:type="table" w:styleId="TableGrid">
    <w:name w:val="Table Grid"/>
    <w:tblPr>
      <w:tblBorders>
        <w:top    w:val="single" w:sz="2" w:space="0" w:color="CCCCCC"/>
        <w:left   w:val="single" w:sz="2" w:space="0" w:color="CCCCCC"/>
        <w:bottom w:val="single" w:sz="2" w:space="0" w:color="CCCCCC"/>
        <w:right  w:val="single" w:sz="2" w:space="0" w:color="CCCCCC"/>
        <w:insideH w:val="single" w:sz="2" w:space="0" w:color="CCCCCC"/>
        <w:insideV w:val="single" w:sz="2" w:space="0" w:color="CCCCCC"/>
      </w:tblBorders>
    </w:tblPr>
  </w:style>
</w:styles>';

    $settingsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:settings xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:defaultTabStop w:val="708"/>
</w:settings>';

    // ── Buat ZIP di memory ──
    $tmpFile = tempnam(sys_get_temp_dir(), 'docx_') . '.zip';
    $zip = new ZipArchive();
    $zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml',          $contentTypes);
    $zip->addFromString('_rels/.rels',                  $relsRoot);
    $zip->addFromString('word/document.xml',            $doc);
    $zip->addFromString('word/_rels/document.xml.rels', $relsDoc);
    $zip->addFromString('word/styles.xml',              $stylesXml);
    $zip->addFromString('word/settings.xml',            $settingsXml);
    $zip->close();

    $binary = file_get_contents($tmpFile);
    unlink($tmpFile);
    return $binary;
}

// ════════════════════════════════════════════════════════════
//  ROUTING
// ════════════════════════════════════════════════════════════
switch ($method) {
    case 'GET':
        $startDate = $_GET['start_date'] ?? null;
        $endDate   = $_GET['end_date']   ?? null;
        $export    = $_GET['export']     ?? null;

        // ── Export Word ──
        if ($export === 'word' && $startDate && $endDate) {
            if (!class_exists('ZipArchive')) {
                header('Content-Type: application/json');
                echo json_encode(['success'=>false,'error'=>'ZipArchive tidak tersedia di server ini']);
                $conn->close(); exit;
            }

            $stmt = $conn->prepare("
                SELECT s.*,
                       COALESCE(SUM(sd.subtotal), s.total_amount, 0) AS total_amount,
                       u.full_name AS cashier_name
                FROM sales s
                LEFT JOIN sale_details sd ON s.id = sd.sale_id
                LEFT JOIN users u ON s.cashier_id = u.id
                WHERE DATE(s.sale_date) BETWEEN ? AND ?
                GROUP BY s.id
                ORDER BY s.sale_date DESC
            ");
            $stmt->bind_param("ss", $startDate, $endDate);
            $stmt->execute();
            $result = $stmt->get_result();

            $sales = [];
            while ($row = $result->fetch_assoc()) { $sales[] = $row; }
            $conn->close();

            $docx     = buildDocx($sales, $startDate, $endDate);
            $filename = 'Laporan_Penjualan_' . $startDate . '_sd_' . $endDate . '.docx';

            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($docx));
            header('Cache-Control: no-cache, no-store');
            echo $docx;
            exit;
        }

        // ── JSON biasa ──
        header("Content-Type: application/json");

        if ($startDate && $endDate) {
            $stmt = $conn->prepare("
                SELECT s.*,
                       SUM(sd.subtotal) AS total_amount,
                       u.full_name AS cashier_name
                FROM sales s
                LEFT JOIN sale_details sd ON s.id = sd.sale_id
                LEFT JOIN users u ON s.cashier_id = u.id
                WHERE DATE(s.sale_date) BETWEEN ? AND ?
                GROUP BY s.id
                ORDER BY s.sale_date DESC
            ");
            $stmt->bind_param("ss", $startDate, $endDate);
            $stmt->execute();
            $result = $stmt->get_result();

            $sales = [];
            while ($row = $result->fetch_assoc()) {
                $detail_stmt = $conn->prepare("
                    SELECT sd.*, p.name, p.barcode
                    FROM sale_details sd
                    JOIN products p ON sd.product_id = p.id
                    WHERE sd.sale_id = ?
                ");
                $detail_stmt->bind_param("i", $row['id']);
                $detail_stmt->execute();
                $details_result = $detail_stmt->get_result();

                $row['details'] = [];
                while ($detail = $details_result->fetch_assoc()) {
                    $row['details'][] = $detail;
                }
                $sales[] = $row;
            }
            echo json_encode($sales);
        } else {
            $result = $conn->query("
                SELECT s.*,
                       SUM(sd.subtotal) AS total_amount,
                       u.full_name AS cashier_name
                FROM sales s
                LEFT JOIN sale_details sd ON s.id = sd.sale_id
                LEFT JOIN users u ON s.cashier_id = u.id
                GROUP BY s.id
                ORDER BY s.sale_date DESC
                LIMIT 50
            ");
            $sales = [];
            while ($row = $result->fetch_assoc()) { $sales[] = $row; }
            echo json_encode($sales);
        }
        break;

    case 'POST':
        header("Content-Type: application/json");
        $data = json_decode(file_get_contents("php://input"), true);

        $invoice_number = 'INV-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $cashier_id     = $_SESSION['user_id'] ?? null;

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("
                INSERT INTO sales (invoice_number, customer_name, payment_method, cashier_id)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param("sssi",
                $invoice_number, $data['customer_name'], $data['payment_method'], $cashier_id);
            $stmt->execute();
            $sale_id = $conn->insert_id;

            $total_amount = 0;
            foreach ($data['items'] as $item) {
                $subtotal      = $item['quantity'] * $item['price'];
                $total_amount += $subtotal;

                $detail_stmt = $conn->prepare("
                    INSERT INTO sale_details (sale_id, product_id, quantity, price, subtotal)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $detail_stmt->bind_param("iiidd",
                    $sale_id, $item['product_id'], $item['quantity'], $item['price'], $subtotal);
                $detail_stmt->execute();

                $stock_stmt = $conn->prepare("SELECT stock FROM products WHERE id = ? FOR UPDATE");
                $stock_stmt->bind_param("i", $item['product_id']);
                $stock_stmt->execute();
                $stock_row    = $stock_stmt->get_result()->fetch_assoc();
                $current_stock = (int)$stock_row['stock'];
                $new_stock    = $current_stock - $item['quantity'];

                if ($new_stock < 0) {
                    throw new Exception("Stok tidak cukup untuk produk ID: " . $item['product_id']);
                }

                $update_stmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
                $update_stmt->bind_param("ii", $new_stock, $item['product_id']);
                $update_stmt->execute();

                $mutation_stmt = $conn->prepare("
                    INSERT INTO stock_mutations
                    (product_id, type, quantity, stock_after, description, user_id, created_at)
                    VALUES (?, 'out', ?, ?, ?, ?, NOW())
                ");
                $description = 'Penjualan #' . $invoice_number;
                $mutation_stmt->bind_param("iiisi",
                    $item['product_id'], $item['quantity'], $new_stock, $description, $cashier_id);
                if (!$mutation_stmt->execute()) {
                    throw new Exception("Failed to record stock mutation: " . $mutation_stmt->error);
                }

                error_log("SALES: Product {$item['product_id']} - Stock: {$current_stock} -> {$new_stock}");
            }

            $update_sale_stmt = $conn->prepare("UPDATE sales SET total_amount = ? WHERE id = ?");
            $update_sale_stmt->bind_param("di", $total_amount, $sale_id);
            $update_sale_stmt->execute();

            $conn->commit();
            echo json_encode([
                'success'        => true,
                'sale_id'        => $sale_id,
                'invoice_number' => $invoice_number,
                'total_amount'   => $total_amount
            ]);
        } catch (Exception $e) {
            $conn->rollback();
            error_log("SALES ERROR: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;
}

$conn->close();
?>