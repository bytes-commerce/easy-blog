<?php

declare(strict_types=1);

namespace BytesCommerce\EasyBlog\Tests\Unit\Service;

use BytesCommerce\EasyBlog\Entity\Post;
use BytesCommerce\EasyBlog\Service\HtmlHeadingSanitizer;
use PHPUnit\Framework\TestCase;

final class HtmlHeadingSanitizerTest extends TestCase
{
    public function testDowngradesH1TagsToH2(): void
    {
        $input = '<h1>Erste Überschrift</h1><p>Text</p><h1>Zweite Überschrift</h1>';
        $expected = '<h2>Erste Überschrift</h2><p>Text</p><h2>Zweite Überschrift</h2>';

        self::assertSame($expected, HtmlHeadingSanitizer::downgradeH1ToH2($input));
    }

    public function testPreservesAttributesAndHandlesUppercase(): void
    {
        $input = '<H1 class="headline" id="sec-1">Titel</H1>';
        $expected = '<h2 class="headline" id="sec-1">Titel</h2>';

        self::assertSame($expected, HtmlHeadingSanitizer::downgradeH1ToH2($input));
    }

    public function testLeavesOtherHeadingsAndTextUntouched(): void
    {
        $input = '<h2>Untertitel</h2><h3>Abschnitt</h3><p>Hier steht h1 im Fließtext.</p>';

        self::assertSame($input, HtmlHeadingSanitizer::downgradeH1ToH2($input));
    }

    public function testPostEntityDowngradesExistingH1OnReadAndWrite(): void
    {
        $post = new Post();
        $post->setContent('<h1>Altbestand</h1><p>Inhalt</p>');
        self::assertSame('<h2>Altbestand</h2><p>Inhalt</p>', $post->getContent());

        // Simulate legacy DB row loaded directly into private property via Doctrine reflection
        $ref = new \ReflectionProperty(Post::class, 'content');
        $ref->setValue($post, '<h1>Aus Datenbank</h1><p>Altbestand</p>');

        self::assertSame('<h2>Aus Datenbank</h2><p>Altbestand</p>', $post->getContent());
    }
}
