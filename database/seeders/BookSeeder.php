<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Database\Seeder;

/**
 * Seeds a demo catalog of real, recognizable titles (rather than
 * Faker-generated gibberish) spanning the genres a university library
 * would actually stock, so search, browsing, and the demand-analytics/
 * recommendation modules all have believable data to work against.
 */
class BookSeeder extends Seeder
{
    /**
     * [isbn, title, author, genre, publisher, year, price(Tk), copies]
     */
    private const CATALOG = [
        ['9780132350884', 'Clean Code', 'Robert C. Martin', 'Computer Science', 'Prentice Hall', 2008, 1450, 3],
        ['9780201616224', 'The Pragmatic Programmer', 'Andrew Hunt & David Thomas', 'Computer Science', 'Addison-Wesley', 1999, 1350, 2],
        ['9780262033848', 'Introduction to Algorithms', 'Thomas H. Cormen', 'Computer Science', 'MIT Press', 2009, 2200, 4],
        ['9780201633610', 'Design Patterns', 'Erich Gamma et al.', 'Computer Science', 'Addison-Wesley', 1994, 1600, 2],
        ['9780262510875', 'Structure and Interpretation of Computer Programs', 'Harold Abelson', 'Computer Science', 'MIT Press', 1996, 1750, 2],
        ['9781285741550', 'Calculus', 'James Stewart', 'Mathematics', 'Cengage', 2015, 1900, 3],
        ['9780980232714', 'Linear Algebra and Its Applications', 'Gilbert Strang', 'Mathematics', 'Wellesley-Cambridge', 2016, 1700, 2],
        ['9780321794772', 'A First Course in Probability', 'Sheldon Ross', 'Mathematics', 'Pearson', 2012, 1550, 2],
        ['9781118230718', 'Fundamentals of Physics', 'David Halliday', 'Physics', 'Wiley', 2013, 2100, 3],
        ['9780553380163', 'A Brief History of Time', 'Stephen Hawking', 'Physics', 'Bantam Books', 1998, 900, 3],
        ['9780465025275', 'The Feynman Lectures on Physics', 'Richard P. Feynman', 'Physics', 'Basic Books', 2011, 2400, 2],
        ['9780451524935', '1984', 'George Orwell', 'Literature', 'Signet Classic', 1950, 450, 4],
        ['9780061120084', 'To Kill a Mockingbird', 'Harper Lee', 'Literature', 'Harper Perennial', 1960, 500, 3],
        ['9781503290563', 'Pride and Prejudice', 'Jane Austen', 'Literature', 'Independently Published', 1813, 400, 3],
        ['9780743273565', 'The Great Gatsby', 'F. Scott Fitzgerald', 'Literature', 'Scribner', 1925, 480, 3],
        ['9780060883287', 'One Hundred Years of Solitude', 'Gabriel Garcia Marquez', 'Literature', 'Harper Perennial', 1967, 550, 2],
        ['9780062316097', 'Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', 'History', 'Harper', 2015, 850, 1],
        ['9780393317558', 'Guns, Germs, and Steel', 'Jared Diamond', 'History', 'W. W. Norton', 1997, 800, 2],
        ['9780062397347', "A People's History of the United States", 'Howard Zinn', 'History', 'Harper Perennial', 1980, 750, 2],
        ['9780307887894', 'The Lean Startup', 'Eric Ries', 'Business', 'Crown Business', 2011, 700, 3],
        ['9780066620992', 'Good to Great', 'Jim Collins', 'Business', 'HarperBusiness', 2001, 650, 2],
        ['9780804139298', 'Zero to One', 'Peter Thiel', 'Business', 'Crown Business', 2014, 600, 3],
        ['9780140449334', 'Meditations', 'Marcus Aurelius', 'Philosophy', 'Penguin Classics', 2006, 400, 2],
        ['9780872201361', 'The Republic', 'Plato', 'Philosophy', 'Hackett', 1992, 450, 1],
        ['9780140441185', 'Thus Spoke Zarathustra', 'Friedrich Nietzsche', 'Philosophy', 'Penguin Classics', 1961, 480, 2],
        ['9780199291151', 'The Selfish Gene', 'Richard Dawkins', 'Biology', 'Oxford University Press', 1976, 700, 2],
        ['9781590180528', 'On the Origin of Species', 'Charles Darwin', 'Biology', 'Signet Classics', 1859, 550, 2],
        ['9781118885840', 'Engineering Mechanics: Statics', 'J. L. Meriam', 'Engineering', 'Wiley', 2015, 1900, 2],
        ['9780190078864', 'Fundamentals of Engineering Economics', 'Chan S. Park', 'Engineering', 'Pearson', 2018, 1450, 2],
        ['9780062301239', 'Freakonomics', 'Steven D. Levitt & Stephen J. Dubner', 'Economics', 'William Morrow', 2005, 600, 3],
        ['9780486408955', 'The Wealth of Nations', 'Adam Smith', 'Economics', 'Dover Publications', 1776, 500, 1],
        ['9781305585126', 'Principles of Economics', 'N. Gregory Mankiw', 'Economics', 'Cengage', 2017, 1850, 3],
    ];

    public function run(): void
    {
        foreach (self::CATALOG as [$isbn, $title, $author, $genre, $publisher, $year, $price, $copyCount]) {
            $book = Book::create([
                'isbn' => $isbn,
                'title' => $title,
                'author' => $author,
                'genre' => $genre,
                'publisher' => $publisher,
                'published_year' => $year,
                'description' => "\"{$title}\" by {$author} - a {$genre} title in the library's collection.",
                'market_price' => $price,
            ]);

            for ($i = 1; $i <= $copyCount; $i++) {
                BookCopy::create([
                    'book_id' => $book->id,
                    'copy_code' => BookCopy::formatCopyCode($book->isbn, $i),
                    'status' => 'available',
                ]);
            }
        }
    }
}
