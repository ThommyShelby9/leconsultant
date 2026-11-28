<?php

namespace App\Services\Collecte;

use Symfony\Component\Process\Process;

/**
 * Lecture du texte d'un PDF ou d'une image, sans IA et sans frais :
 *  - PDF avec couche texte : pdftotext (poppler) ;
 *  - PDF scanné, photo, page de journal : reconnaissance de caractères Tesseract, en français.
 * Serveur : apt install poppler-utils tesseract-ocr tesseract-ocr-fra
 */
class Ocr
{
    /** En dessous de ce nombre de caractères, la couche texte d'un PDF est jugée absente (scan). */
    private const SEUIL_TEXTE = 100;

    /** @return array{texte: string, ocr: bool} */
    public function pdf(string $fichier, int $pagesMax = 4): array
    {
        $texte = $this->run(['pdftotext', '-layout', '-l', '15', $fichier, '-'], 60);
        if (mb_strlen(trim($texte)) >= self::SEUIL_TEXTE) {
            return ['texte' => $texte, 'ocr' => false];
        }
        // Scan : chaque page est rendue en image (300 dpi) puis lue par Tesseract.
        $dir = sys_get_temp_dir() . '/ocr-' . bin2hex(random_bytes(6));
        @mkdir($dir, 0700, true);
        try {
            $this->run(['pdftoppm', '-r', '300', '-gray', '-f', '1', '-l', (string) $pagesMax, '-png', $fichier, $dir . '/p'], 120);
            $pages = glob($dir . '/p*.png') ?: [];
            sort($pages, SORT_NATURAL);
            $lu = array_map(fn ($p) => $this->tesseract($p), $pages);
            return ['texte' => trim(implode("\n\f", $lu)), 'ocr' => true];
        } finally {
            array_map('unlink', glob($dir . '/*') ?: []);
            @rmdir($dir);
        }
    }

    /** Photo ou scan d'une page (JPG, PNG, TIFF, WEBP). */
    public function image(string $fichier): string
    {
        return $this->tesseract($fichier);
    }

    public static function disponible(): bool
    {
        return (new Process(['tesseract', '--version']))->setTimeout(10)->run() === 0;
    }

    private function tesseract(string $image): string
    {
        // psm 3 : découpage automatique de la page (colonnes de journal comprises).
        return trim($this->run(['tesseract', $image, '-', '-l', 'fra', '--psm', '3'], 180));
    }

    private function run(array $cmd, int $timeout): string
    {
        $p = new Process($cmd);
        $p->setTimeout($timeout);
        $p->run();
        return $p->isSuccessful() ? $p->getOutput() : '';
    }
}
