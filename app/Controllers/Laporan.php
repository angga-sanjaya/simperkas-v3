<?php

namespace App\Controllers;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Laporan — halaman laporan transaksi + ekspor resmi (PDF / Excel / Word).
 *
 * Validasi (architecture §5.1):
 *  - tanggal awal/akhir kosong -> pesan error
 *  - tanggal terbalik -> auto-swap
 *  - filter status default 'all'
 *  - file kosong tetap terunduh (header download), bukan HTML MIME palsu
 */
class Laporan extends BaseController
{
    protected $helpers = ['url', 'form', 'feature'];

    private const STATUS = ['Dipinjam', 'Sebagian', 'Dikembalikan', 'Menunggu Pembatalan', 'Dibatalkan'];

    public function index()
    {
        $dari    = trim((string) $this->request->getGet('dari'));
        $sampai  = trim((string) $this->request->getGet('sampai'));
        $status  = trim((string) $this->request->getGet('status'));
        $submit  = $this->request->getGet('submit') !== null || $dari !== '' || $sampai !== '';

        $errors = [];

        if ($submit && ($dari === '' || $sampai === '')) {
            $errors[] = 'Tanggal awal dan akhir wajib diisi.';
        }

        // Auto-swap bila terbalik.
        if ($dari !== '' && $sampai !== '' && $this->validDate($dari) && $this->validDate($sampai) && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        if ($status !== '' && ! in_array($status, self::STATUS, true) && $status !== 'all') {
            $status = 'all';
        }
        if ($status === '') {
            $status = 'all';
        }

        $rows = $errors === [] ? $this->queryRows($dari, $sampai, $status) : [];

        return $this->render('laporan/index', [
            'title'   => 'Laporan Transaksi',
            'rows'    => $rows,
            'dari'    => $dari,
            'sampai'  => $sampai,
            'status'  => $status,
            'errors'  => $errors,
            'submitted' => $submit,
            'success' => session()->getFlashdata('success'),
            'error'   => session()->getFlashdata('error'),
        ]);
    }

    // ---------------------------------------------------------------------
    // Ekspor (auth, filter sama dengan index)
    // ---------------------------------------------------------------------

    public function exportPdf()
    {
        [$rows, $dari, $sampai, $status, $error] = $this->resolveFilter();

        if ($error !== null) {
            return $this->redirectError($error);
        }

        $html = $this->buildPdfHtml($rows, $dari, $sampai, $status);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $output = $dompdf->output();

        return $this->download($output, 'laporan-simperkas-' . date('Ymd-His') . '.pdf', 'application/pdf');
    }

    public function exportExcel()
    {
        [$rows, $dari, $sampai, $status, $error] = $this->resolveFilter();

        if ($error !== null) {
            return $this->redirectError($error);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan');

        $sheet->setCellValue('A1', 'SIMPERKAS V3 — Laporan Transaksi');
        $sheet->setCellValue('A2', $this->periodeLabel($dari, $sampai));
        $sheet->setCellValue('A3', 'Status: ' . $this->statusLabel($status));

        $headers = ['No', 'Kode', 'Santri', 'Kamar', 'Barang', 'Jumlah Pinjam', 'Jumlah Kembali', 'Status', 'Tgl Pinjam', 'Tgl Deadline', 'Tgl Kembali', 'Kondisi'];
        $col = 'A';
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($col . '5', $h);
            $col++;
        }

        $r = 6;
        foreach ($rows as $i => $row) {
            $sheet->setCellValue('A' . $r, $i + 1);
            $sheet->setCellValue('B' . $r, $row['kode']);
            $sheet->setCellValue('C' . $r, $row['nama_santri']);
            $sheet->setCellValue('D' . $r, $row['nomor_kamar']);
            $sheet->setCellValue('E' . $r, $row['nama_barang']);
            $sheet->setCellValue('F' . $r, (int) $row['jumlah_pinjam']);
            $sheet->setCellValue('G' . $r, (int) $row['jumlah_kembali']);
            $sheet->setCellValue('H' . $r, $row['status']);
            $sheet->setCellValue('I' . $r, $row['tanggal_pinjam']);
            $sheet->setCellValue('J' . $r, $row['tanggal_deadline'] ?? '');
            $sheet->setCellValue('K' . $r, $row['tanggal_kembali'] ?? '');
            $sheet->setCellValue('L' . $r, $row['kondisi_kembali'] ?? '');
            $r++;
        }

        // Lebar kolom dasar.
        foreach (range('A', 'L') as $c) {
            $sheet->getColumnDimension($c)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        ob_start();
        $writer->save('php://output');
        $output = (string) ob_get_clean();

        return $this->download($output, 'laporan-simperkas-' . date('Ymd-His') . '.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function exportWord()
    {
        [$rows, $dari, $sampai, $status, $error] = $this->resolveFilter();

        if ($error !== null) {
            return $this->redirectError($error);
        }

        $phpWord = new PhpWord();
        $section = $phpWord->addSection();

        $section->addTitle('SIMPERKAS V3 — Laporan Transaksi', 1);
        $section->addText($this->periodeLabel($dari, $sampai));
        $section->addText('Status: ' . $this->statusLabel($status));
        $section->addTextBreak(1);

        $table = $section->addTable(['borderSize' => 6, 'borderColor' => '999999', 'cellMargin' => 60]);
        $headers = ['No', 'Kode', 'Santri', 'Kamar', 'Barang', 'Pinjam', 'Kembali', 'Status', 'Tgl Pinjam', 'Deadline'];
        $table->addRow();
        foreach ($headers as $h) {
            $table->addCell(900)->addText($h, ['bold' => true], ['spaceAfter' => 0]);
        }

        foreach ($rows as $i => $row) {
            $table->addRow();
            $cells = [
                $i + 1,
                $row['kode'],
                $row['nama_santri'],
                $row['nomor_kamar'],
                $row['nama_barang'],
                (int) $row['jumlah_pinjam'],
                (int) $row['jumlah_kembali'],
                $row['status'],
                $row['tanggal_pinjam'],
                $row['tanggal_deadline'] ?? '',
            ];
            foreach ($cells as $c) {
                $table->addCell(900)->addText((string) $c, null, ['spaceAfter' => 0]);
            }
        }

        $writer = WordIOFactory::createWriter($phpWord, 'Word2007');

        ob_start();
        $writer->save('php://output');
        $output = (string) ob_get_clean();

        return $this->download($output, 'laporan-simperkas-' . date('Ymd-His') . '.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    }

    // ---------------------------------------------------------------------
    // Helper
    // ---------------------------------------------------------------------

    /**
     * @return list<array>
     */
    private function queryRows(string $dari, string $sampai, string $status): array
    {
        $db = db_connect();

        $builder = $db->table('transaksi AS t')
            ->select('t.*, s.nama_santri, s.nomor_kamar, b.nama_barang, b.kode AS kode_barang')
            ->join('santri AS s', 's.id = t.id_santri', 'inner')
            ->join('barang AS b', 'b.id = t.id_barang', 'inner')
            ->where('t.deleted_at', null);

        if ($dari !== '') {
            $builder->where('t.tanggal_pinjam >=', $dari);
        }
        if ($sampai !== '') {
            $builder->where('t.tanggal_pinjam <=', $sampai);
        }
        if ($status !== '' && $status !== 'all') {
            $builder->where('t.status', $status);
        }

        return $builder->orderBy('t.tanggal_pinjam', 'ASC')->orderBy('t.id', 'ASC')->get()->getResultArray();
    }

    /**
     * Resolve filter GET untuk ekspor. Return [rows, dari, sampai, status, error].
     *
     * @return array{0:list<array>,1:string,2:string,3:string,4:?string}
     */
    private function resolveFilter(): array
    {
        $dari   = trim((string) $this->request->getGet('dari'));
        $sampai = trim((string) $this->request->getGet('sampai'));
        $status = trim((string) $this->request->getGet('status'));

        if ($dari === '' || $sampai === '') {
            return [[], $dari, $sampai, $status, 'Tanggal awal dan akhir wajib diisi untuk ekspor.'];
        }

        if (! $this->validDate($dari) || ! $this->validDate($sampai)) {
            return [[], $dari, $sampai, $status, 'Format tanggal tidak valid.'];
        }

        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        if ($status === '' || ! in_array($status, self::STATUS, true)) {
            $status = 'all';
        }

        return [$this->queryRows($dari, $sampai, $status), $dari, $sampai, $status, null];
    }

    private function periodeLabel(string $dari, string $sampai): string
    {
        return 'Periode: ' . date('d/m/Y', strtotime($dari)) . ' — ' . date('d/m/Y', strtotime($sampai));
    }

    private function statusLabel(string $status): string
    {
        return $status === 'all' ? 'Semua Status' : $status;
    }

    private function buildPdfHtml(array $rows, string $dari, string $sampai, string $status): string
    {
        $statusText = $this->statusLabel($status);

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
            . 'body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#111;}'
            . 'h1{font-size:18px;margin:0 0 4px;}'
            . '.meta{margin:0 0 12px;color:#444;}'
            . 'table{width:100%;border-collapse:collapse;font-size:10px;}'
            . 'th,td{border:1px solid #ccc;padding:5px 6px;text-align:left;}'
            . 'th{background:#f1f5f9;}'
            . '</style></head><body>';
        $html .= '<h1>SIMPERKAS V3 — Laporan Transaksi</h1>';
        $html .= '<p class="meta">' . esc($this->periodeLabel($dari, $sampai)) . ' · Status: ' . esc($statusText) . '</p>';
        $html .= '<table><thead><tr>'
            . '<th>No</th><th>Kode</th><th>Santri</th><th>Kamar</th><th>Barang</th>'
            . '<th>Pinjam</th><th>Kembali</th><th>Status</th><th>Tgl Pinjam</th><th>Deadline</th><th>Kondisi</th>'
            . '</tr></thead><tbody>';

        if ($rows === []) {
            $html .= '<tr><td colspan="11" style="text-align:center;">Tidak ada data pada periode ini.</td></tr>';
        } else {
            foreach ($rows as $i => $row) {
                $html .= '<tr>'
                    . '<td>' . ($i + 1) . '</td>'
                    . '<td>' . esc($row['kode']) . '</td>'
                    . '<td>' . esc($row['nama_santri']) . '</td>'
                    . '<td>' . esc($row['nomor_kamar']) . '</td>'
                    . '<td>' . esc($row['nama_barang']) . '</td>'
                    . '<td>' . (int) $row['jumlah_pinjam'] . '</td>'
                    . '<td>' . (int) $row['jumlah_kembali'] . '</td>'
                    . '<td>' . esc($row['status']) . '</td>'
                    . '<td>' . esc($row['tanggal_pinjam']) . '</td>'
                    . '<td>' . esc($row['tanggal_deadline'] ?? '-') . '</td>'
                    . '<td>' . esc($row['kondisi_kembali'] ?? '-') . '</td>'
                    . '</tr>';
            }
        }

        $html .= '</tbody></table></body></html>';

        return $html;
    }

    private function download(string $output, string $filename, string $mime)
    {
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Content-Length', (string) strlen($output))
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setBody($output);
    }

    private function redirectError(string $message)
    {
        session()->setFlashdata('error', $message);

        return redirect()->to('/laporan');
    }

    private function validDate(string $date): bool
    {
        $d = date_parse($date);

        return $d['error_count'] === 0 && $d['warning_count'] === 0 && checkdate($d['month'], $d['day'], $d['year']);
    }
}