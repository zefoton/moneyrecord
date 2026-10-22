<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Barryvdh\DomPDF\Facade\Pdf;

echo "Menghasilkan Laporan PDF Kelayakan Produksi...\n";

$pdf = Pdf::loadView('reports.production-ready-report');
$pdf->setPaper('a4', 'portrait');
$pdf->setOption('isRemoteEnabled', true);
$pdf->setOption('isHtml5ParserEnabled', true);

$outputPath = __DIR__ . '/../LAPORAN_PENGUJIAN_DAN_KELAYAKAN_PRODUKSI_MONEY_RECORD_V3.pdf';
$pdf->save($outputPath);

echo "Berhasil! Laporan PDF tersimpan di: {$outputPath}\n";
echo "Ukuran file: " . number_format(filesize($outputPath) / 1024, 2) . " KB\n";
