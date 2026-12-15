<?php
// Recorta o fundo branco das fotos de produto (a partir das bordas) e salva PNG transparente.
// Uso: php recortar.php <foto-entrada> <png-saida>
// Só remove o branco "ligado" à borda da foto, então partes brancas dentro do produto ficam.

[$_, $in, $out] = $argv + [null, null, null];
if (! $in || ! $out) {
    fwrite(STDERR, "uso: php recortar.php entrada saida.png\n");
    exit(1);
}

$src = imagecreatefromstring(file_get_contents($in));
$w = imagesx($src);
$h = imagesy($src);
$img = imagecreatetruecolor($w, $h);
imagealphablending($img, false);
imagesavealpha($img, true);
imagecopy($img, $src, 0, 0, 0, 0, $w, $h);

$FUNDO = 238;  // daqui pra cima (nos 3 canais) é fundo
$BORDA = 222;  // entre BORDA e FUNDO: meio transparente (suaviza o contorno)

$rgb = function (int $x, int $y) use ($img): array {
    $c = imagecolorat($img, $x, $y);

    return [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
};
$claro = function (array $p): int {
    // menor canal, punindo cor saturada (não apaga rosa clarinho do produto)
    $sat = max($p) - min($p);

    return min($p) - ($sat > 18 ? 255 : 0);
};

$alpha = array_fill(0, $w * $h, 0); // 0 = mantém; 1..127 = transparência GD
$visto = array_fill(0, $w * $h, false);
$fila = new SplQueue();
for ($x = 0; $x < $w; $x++) {
    $fila->enqueue([$x, 0]);
    $fila->enqueue([$x, $h - 1]);
}
for ($y = 0; $y < $h; $y++) {
    $fila->enqueue([0, $y]);
    $fila->enqueue([$w - 1, $y]);
}
while (! $fila->isEmpty()) {
    [$x, $y] = $fila->dequeue();
    $i = $y * $w + $x;
    if ($visto[$i]) {
        continue;
    }
    $visto[$i] = true;
    $v = $claro($rgb($x, $y));
    if ($v < $BORDA) {
        continue;
    }
    $alpha[$i] = $v >= $FUNDO ? 127 : (int) round(127 * ($v - $BORDA) / ($FUNDO - $BORDA));
    if ($v >= $FUNDO) {
        foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dy]) {
            $nx = $x + $dx;
            $ny = $y + $dy;
            if ($nx >= 0 && $ny >= 0 && $nx < $w && $ny < $h && ! $visto[$ny * $w + $nx]) {
                $fila->enqueue([$nx, $ny]);
            }
        }
    }
}

for ($y = 0; $y < $h; $y++) {
    for ($x = 0; $x < $w; $x++) {
        $a = $alpha[$y * $w + $x];
        if ($a) {
            [$r, $g, $b] = $rgb($x, $y);
            imagesetpixel($img, $x, $y, imagecolorallocatealpha($img, $r, $g, $b, $a));
        }
    }
}

// corta a sobra transparente em volta
$minX = $w; $minY = $h; $maxX = 0; $maxY = 0;
for ($y = 0; $y < $h; $y++) {
    for ($x = 0; $x < $w; $x++) {
        if ($alpha[$y * $w + $x] < 100) {
            $minX = min($minX, $x); $maxX = max($maxX, $x);
            $minY = min($minY, $y); $maxY = max($maxY, $y);
        }
    }
}
$cw = $maxX - $minX + 1;
$ch = $maxY - $minY + 1;
$final = imagecreatetruecolor($cw, $ch);
imagealphablending($final, false);
imagesavealpha($final, true);
imagecopy($final, $img, 0, 0, $minX, $minY, $cw, $ch);
imagepng($final, $out);
echo "ok $out {$cw}x{$ch}\n";
