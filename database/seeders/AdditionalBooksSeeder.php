<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class AdditionalBooksSeeder extends Seeder
{
    private const BOOKS = [
        [
            'isbn' => '9798100000013',
            'title' => 'The Time Machine',
            'author' => 'H. G. Wells',
            'genre' => 'Science Fiction',
            'publisher' => 'William Heinemann',
            'published_year' => 1895,
            'market_price' => 550,
            'copies' => 3,
            'description' => "An inventor's journey through time raises questions about progress, class, and humanity's future.",
            'cover_lines' => ['The Time', 'Machine'],
            'colors' => ['#13294b', '#267d91', '#f4c95d'],
        ],
        [
            'isbn' => '9798100000020',
            'title' => 'Dracula',
            'author' => 'Bram Stoker',
            'genre' => 'Horror',
            'publisher' => 'Archibald Constable and Company',
            'published_year' => 1897,
            'market_price' => 600,
            'copies' => 3,
            'description' => "Count Dracula's arrival in England begins a chilling struggle between ancient evil and a determined group of allies.",
            'cover_lines' => ['Dracula'],
            'colors' => ['#351b32', '#8e3344', '#e7b77b'],
        ],
        [
            'isbn' => '9798100000037',
            'title' => 'Frankenstein',
            'author' => 'Mary Shelley',
            'genre' => 'Classic Fiction',
            'publisher' => 'Lackington, Hughes, Harding, Mavor & Jones',
            'published_year' => 1818,
            'market_price' => 520,
            'copies' => 2,
            'description' => "Victor Frankenstein's experiment brings a new life into the world, with consequences he cannot control.",
            'cover_lines' => ['Frankenstein'],
            'colors' => ['#173d3a', '#527b67', '#e7d99b'],
        ],
        [
            'isbn' => '9798100000044',
            'title' => 'The Adventures of Sherlock Holmes',
            'author' => 'Arthur Conan Doyle',
            'genre' => 'Mystery',
            'publisher' => 'George Newnes',
            'published_year' => 1892,
            'market_price' => 650,
            'copies' => 4,
            'description' => 'Sherlock Holmes and Dr. Watson investigate a collection of mysteries through careful observation and deduction.',
            'cover_lines' => ['The Adventures', 'of Sherlock Holmes'],
            'colors' => ['#203550', '#51748a', '#e8b96c'],
        ],
        [
            'isbn' => '9798100000051',
            'title' => 'Little Women',
            'author' => 'Louisa May Alcott',
            'genre' => 'Classic Fiction',
            'publisher' => 'Roberts Brothers',
            'published_year' => 1868,
            'market_price' => 480,
            'copies' => 2,
            'description' => 'The March sisters grow up through family changes, personal challenges, and the ambitions they each pursue.',
            'cover_lines' => ['Little', 'Women'],
            'colors' => ['#733d55', '#c17872', '#f1d8a8'],
        ],
        [
            'isbn' => '9798100000068',
            'title' => 'The Secret Garden',
            'author' => 'Frances Hodgson Burnett',
            'genre' => "Children's Literature",
            'publisher' => 'Frederick A. Stokes',
            'published_year' => 1911,
            'market_price' => 430,
            'copies' => 3,
            'description' => 'An orphan discovers a hidden garden and helps bring fresh life to an old country estate.',
            'cover_lines' => ['The Secret', 'Garden'],
            'colors' => ['#244d3b', '#638a53', '#f3d37a'],
        ],
        [
            'isbn' => '9798100000075',
            'title' => 'The Wonderful Wizard of Oz',
            'author' => 'L. Frank Baum',
            'genre' => 'Fantasy',
            'publisher' => 'George M. Hill Company',
            'published_year' => 1900,
            'market_price' => 500,
            'copies' => 3,
            'description' => 'Dorothy and her companions follow a magical road in search of home, courage, heart, and wisdom.',
            'cover_lines' => ['The Wonderful', 'Wizard of Oz'],
            'colors' => ['#41618b', '#7d8fbd', '#f0d15f'],
        ],
        [
            'isbn' => '9798100000082',
            'title' => 'Around the World in Eighty Days',
            'author' => 'Jules Verne',
            'genre' => 'Adventure',
            'publisher' => 'Pierre-Jules Hetzel',
            'published_year' => 1873,
            'market_price' => 520,
            'copies' => 2,
            'description' => 'Phileas Fogg races around the globe after a wager turns travel into a test of time and determination.',
            'cover_lines' => ['Around the', 'World in Eighty', 'Days'],
            'colors' => ['#814c2e', '#c47c42', '#f0d18a'],
        ],
        [
            'isbn' => '9798100000099',
            'title' => 'Moby-Dick',
            'author' => 'Herman Melville',
            'genre' => 'Adventure',
            'publisher' => 'Harper & Brothers',
            'published_year' => 1851,
            'market_price' => 580,
            'copies' => 2,
            'description' => 'A voyage in pursuit of a great white whale becomes a sweeping story of obsession and the sea.',
            'cover_lines' => ['Moby-Dick'],
            'colors' => ['#183c50', '#397d8a', '#d5d8c0'],
        ],
        [
            'isbn' => '9798100000105',
            'title' => 'Treasure Island',
            'author' => 'Robert Louis Stevenson',
            'genre' => 'Adventure',
            'publisher' => 'Cassell & Co.',
            'published_year' => 1883,
            'market_price' => 470,
            'copies' => 3,
            'description' => 'Jim Hawkins joins a voyage filled with a hidden map, shifting loyalties, and the promise of treasure.',
            'cover_lines' => ['Treasure', 'Island'],
            'colors' => ['#254d49', '#4f8a78', '#efc86c'],
        ],
    ];

    public function run(): void
    {
        $disk = Storage::disk('public');

        foreach (self::BOOKS as $details) {
            $coverPath = 'book-covers/sample-'.$details['isbn'].'.svg';
            $book = Book::firstOrCreate(
                ['isbn' => $details['isbn']],
                [
                    'title' => $details['title'],
                    'author' => $details['author'],
                    'genre' => $details['genre'],
                    'publisher' => $details['publisher'],
                    'published_year' => $details['published_year'],
                    'description' => $details['description'],
                    'cover_image_path' => $coverPath,
                    'market_price' => $details['market_price'],
                ]
            );

            if (! $book->cover_image_path) {
                $book->update(['cover_image_path' => $coverPath]);
            }

            if ($book->cover_image_path === $coverPath && ! $disk->exists($coverPath)) {
                if (! $disk->put($coverPath, $this->renderCover($details))) {
                    throw new RuntimeException("Unable to save the sample cover for \"{$details['title']}\".");
                }
            }

            for ($number = 1; $number <= $details['copies']; $number++) {
                BookCopy::firstOrCreate(
                    [
                        'book_id' => $book->id,
                        'copy_code' => BookCopy::formatCopyCode($book->isbn, $number),
                    ],
                    ['status' => 'available']
                );
            }
        }
    }

    private function renderCover(array $book): string
    {
        [$startColor, $endColor, $accentColor] = $book['colors'];
        $genre = $this->escape(strtoupper($book['genre']));
        $author = $this->escape($book['author']);
        $titleLines = '';

        foreach ($book['cover_lines'] as $index => $line) {
            $baseline = 490 + ($index * 62);
            $titleLines .= '<text x="58" y="'.$baseline.'" fill="#fff" font-size="46" font-weight="700">'.$this->escape($line)."</text>\n";
        }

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
  {$titleLines}
  <text x="58" y="744" fill="#fff" font-size="25" letter-spacing="2">{$author}</text>
  <text x="58" y="814" fill="#fff" font-size="14" letter-spacing="3" opacity=".8">CLASSIC LIBRARY EDITION</text>
</svg>
SVG;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
