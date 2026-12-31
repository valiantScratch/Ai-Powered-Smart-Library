<?php

namespace Database\Seeders;

use App\Models\Book;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class MissingBookCoversSeeder extends Seeder
{
    private const PALETTES = [
        ['#17324d', '#325f73', '#efc56f'],
        ['#351b32', '#8e3344', '#e7b77b'],
        ['#173d3a', '#527b67', '#e7d99b'],
        ['#203550', '#51748a', '#e8b96c'],
        ['#733d55', '#c17872', '#f1d8a8'],
        ['#244d3b', '#638a53', '#f3d37a'],
        ['#41618b', '#7d8fbd', '#f0d15f'],
        ['#814c2e', '#c47c42', '#f0d18a'],
        ['#183c50', '#397d8a', '#d5d8c0'],
        ['#254d49', '#4f8a78', '#efc86c'],
    ];

    public function run(): void
    {
        $disk = Storage::disk('public');

        foreach (Book::query()->orderBy('id')->get() as $book) {
            if ($book->cover_image_path && $disk->exists($book->cover_image_path)) {
                continue;
            }

            $coverPath = 'book-covers/catalog-'.$book->id.'.svg';

            if (! $disk->put($coverPath, $this->renderCover($book))) {
                throw new RuntimeException("Unable to save the generated cover for \"{$book->title}\".");
            }

            $book->update(['cover_image_path' => $coverPath]);
        }
    }

    private function renderCover(Book $book): string
    {
        [$startColor, $endColor, $accentColor] = self::PALETTES[($book->id - 1) % count(self::PALETTES)];
        $titleLines = $this->wrap($book->title, 18);
        $authorLines = $this->wrap($book->author, 32);
        $titleMarkup = '';
        $authorMarkup = '';
        $titleStart = 485 - ((count($titleLines) - 1) * 55);

        foreach ($titleLines as $index => $line) {
            $baseline = $titleStart + ($index * 55);
            $titleMarkup .= '<text x="58" y="'.$baseline.'" fill="#fff" font-size="42" font-weight="700">'.$this->escape($line)."</text>\n";
        }

        foreach ($authorLines as $index => $line) {
            $baseline = 735 + ($index * 31);
            $authorMarkup .= '<text x="58" y="'.$baseline.'" fill="#fff" font-size="21">'.$this->escape($line)."</text>\n";
        }

        $genre = $this->escape(strtoupper($book->genre ?: 'GENERAL'));

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="900" viewBox="0 0 600 900">
  <defs>
    <linearGradient id="background" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="{$startColor}"/>
      <stop offset="1" stop-color="{$endColor}"/>
    </linearGradient>
  </defs>
  <rect width="600" height="900" fill="url(#background)"/>
  <path d="M0 640 Q150 560 300 640 T600 620 V900 H0Z" fill="{$accentColor}" opacity=".22"/>
  <circle cx="430" cy="290" r="132" fill="{$accentColor}" opacity=".76"/>
  <circle cx="430" cy="290" r="91" fill="none" stroke="#fff" stroke-width="3" opacity=".7"/>
  <path d="M85 336 C165 242 240 400 320 306 S460 245 520 330" fill="none" stroke="#fff" stroke-width="5" opacity=".75"/>
  <rect x="34" y="34" width="532" height="832" fill="none" stroke="#fff" stroke-width="2" opacity=".42"/>
  <text x="58" y="98" fill="#fff" font-size="18" letter-spacing="4">{$genre}</text>
  <path d="M58 124 H205" stroke="{$accentColor}" stroke-width="5"/>
  {$titleMarkup}
  {$authorMarkup}
  <text x="58" y="814" fill="#fff" font-size="14" letter-spacing="3" opacity=".8">LIBRARY EDITION</text>
</svg>
SVG;
    }

    private function wrap(string $text, int $maxLength): array
    {
        $lines = [];
        $line = '';

        foreach (preg_split('/\s+/', trim($text)) as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;

            if (strlen($candidate) > $maxLength && $line !== '') {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
