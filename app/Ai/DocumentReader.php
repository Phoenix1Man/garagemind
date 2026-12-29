<?php

namespace App\Ai;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Smalot\PdfParser\Parser;

/**
 * Prepares a work order attachment (diagnostic report, photo) for the model.
 * Ollama only accepts text and images: a PDF must be converted first.
 */
class DocumentReader
{
    /** Largest side of an image sent to the model, in pixels (about 1,000 tokens). */
    public const IMAGE_MAX = 1200;

    /** Maximum length of a document's text, in characters (about 1,200 tokens). */
    public const TEXT_MAX = 6000;

    /**
     * Its text when the file contains some, otherwise an image (photo or scanned PDF).
     *
     * @return array{format: string, text: ?string, images: list<string>}
     */
    public function read(string $path): array
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        // 1. An image: the model (vision) reads it directly
        if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
            return ['format' => 'image', 'text' => null, 'images' => [$this->resize($path)]];
        }

        // 2. A "digital" PDF: extract its text
        $text = trim((new Parser)->parseFile($path)->getText());

        if (mb_strlen($text) >= 50) {
            return ['format' => 'pdf-texte', 'text' => Str::limit($text, self::TEXT_MAX), 'images' => []];
        }

        // 3. A PDF without text (scanned): convert its first page to an image
        return ['format' => 'pdf-scanne', 'text' => null, 'images' => [$this->pdfToImage($path)]];
    }

    /**
     * Converts the first page of a PDF to a PNG image with pdftoppm (Poppler).
     */
    private function pdfToImage(string $path): string
    {
        $output = storage_path('app/private/tmp/'.Str::uuid()); // pdftoppm appends ".png"
        File::ensureDirectoryExists(dirname($output));

        $result = Process::run([
            config('services.poppler.pdftoppm'), '-png', '-singlefile',
            '-scale-to', (string) self::IMAGE_MAX, $path, $output,
        ]);

        if ($result->failed()) {
            throw new RuntimeException(
                'Conversion du PDF scanné impossible : vérifiez que Poppler (pdftoppm) est installé. '
                .trim($result->errorOutput())
            );
        }

        $png = File::get($output.'.png');
        File::delete($output.'.png');

        return base64_encode($png);
    }

    /**
     * Shrinks an image that is too large: the model counts about one token per 32 × 32 pixel block.
     */
    private function resize(string $path): string
    {
        $image = imagecreatefromstring(File::get($path));
        $ratio = self::IMAGE_MAX / max(imagesx($image), imagesy($image));

        if ($ratio < 1) {
            $image = imagescale($image, (int) round(imagesx($image) * $ratio));
        }

        ob_start();
        imagejpeg($image, null, 85);

        return base64_encode(ob_get_clean());
    }
}
