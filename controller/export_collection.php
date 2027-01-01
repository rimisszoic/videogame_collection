<?php
require_once(dirname(__DIR__) . '/config/auth_guard.php');

function getGamesForExport(int $userId): array
{
    $conn = null;
    try {
        $conn = new Connection();
        $conn->connect();
        $stmt = $conn->prepare('
            SELECT j.id, j.nombre AS juego, g.nombre AS genero, p.nombre AS plataforma, j.fecha_lanzamiento
            FROM juegos j
            INNER JOIN generos g ON j.genero = g.id
            INNER JOIN plataformas p ON j.plataforma = p.id
            INNER JOIN coleccion_juegos cj ON j.id = cj.juego
            INNER JOIN colecciones c ON cj.coleccion = c.id
            WHERE c.usuario = :uid
            ORDER BY j.nombre ASC
        ');
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } finally {
        if ($conn !== null) {
            $conn->close();
        }
    }
}

function escapePdf(string $text): string
{
    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii !== false ? $ascii : $text);
}

$ownerId = (int) ($_SESSION['active_collection_owner'] ?? $_SESSION['user_id'] ?? 0);
if ($ownerId <= 0) {
    http_response_code(400);
    exit('No hay colección activa.');
}

$format = strtolower(trim($_GET['format'] ?? 'csv'));
$games = getGamesForExport($ownerId);
$base = "coleccion_{$ownerId}";

switch ($format) {
    case 'csv':
        header('Content-Type: text/csv; charset=UTF-8');
        header("Content-Disposition: attachment; filename=\"{$base}.csv\"");
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Juego', 'Plataforma', 'Género', 'Lanzamiento'], ';');
        foreach ($games as $g) {
            fputcsv($out, [$g['id'], $g['juego'], $g['plataforma'], $g['genero'], $g['fecha_lanzamiento']], ';');
        }
        fclose($out);
        exit();

    case 'excel':
    case 'xls':
        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header("Content-Disposition: attachment; filename=\"{$base}.xls\"");
        echo "\xEF\xBB\xBF<table border='1'><tr><th>ID</th><th>Juego</th><th>Plataforma</th><th>Género</th><th>Lanzamiento</th></tr>";
        foreach ($games as $g) {
            echo '<tr><td>' . (int) $g['id'] . '</td><td>' . htmlspecialchars($g['juego'], ENT_QUOTES, 'UTF-8') . '</td><td>' . htmlspecialchars($g['plataforma'], ENT_QUOTES, 'UTF-8') . '</td><td>' . htmlspecialchars($g['genero'], ENT_QUOTES, 'UTF-8') . '</td><td>' . htmlspecialchars($g['fecha_lanzamiento'], ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }
        echo '</table>';
        exit();

    case 'pdf':
        $lines = ["Game Archive - Coleccion #{$ownerId}", 'Total juegos: ' . count($games), '--------------------------------------------------'];
        foreach ($games as $i => $g) {
            $lines[] = ($i + 1) . ". {$g['juego']} | {$g['plataforma']} | {$g['genero']} | {$g['fecha_lanzamiento']}";
        }
        $stream = "BT\n/F1 11 Tf\n40 790 Td\n14 TL\n";
        foreach ($lines as $i => $l) {
            $stream .= ($i === 0 ? '' : 'T* ') . '(' . escapePdf($l) . ") Tj\n";
        }
        $stream .= 'ET';
        $objs = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
            "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream\nendobj\n",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objs as $o) {
            $offsets[] = strlen($pdf);
            $pdf .= $o;
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        for ($i = 1; $i <= 5; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
        header('Content-Type: application/pdf');
        header("Content-Disposition: attachment; filename=\"{$base}.pdf\"");
        echo $pdf;
        exit();

    case 'bin':
    case 'binary':
        $bin = pack('a8VV', 'GARCBIN1', $ownerId, count($games));
        foreach ($games as $g) {
            $bin .= pack('V', (int) $g['id']);
            foreach ([$g['juego'], $g['plataforma'], $g['genero'], $g['fecha_lanzamiento']] as $f) {
                $s = (string) $f;
                $bin .= pack('V', strlen($s)) . $s;
            }
        }
        header('Content-Type: application/octet-stream');
        header("Content-Disposition: attachment; filename=\"{$base}.bin\"");
        echo $bin;
        exit();

    default:
        http_response_code(400);
        exit('Formato no soportado.');
}
?>