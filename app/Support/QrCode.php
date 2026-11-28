<?php

namespace App\Support;

use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\HtmlString;

/**
 * QR codes en SVG (remplace simplesoftwareio/simple-qrcode, incompatible avec Laravel 13).
 * Même usage : QrCode::size(300)->generate($texte) ou ->generate($texte, $chemin) pour écrire un fichier.
 */
class QrCode
{
    private int $size = 200;

    public static function size(int $size): self
    {
        $qr = new self();
        $qr->size = $size;
        return $qr;
    }

    public function generate(string $text, ?string $path = null): HtmlString|bool
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle($this->size), new SvgImageBackEnd())))->writeString($text);
        if ($path !== null) {
            return file_put_contents($path, $svg) !== false;
        }
        return new HtmlString($svg);
    }
}
