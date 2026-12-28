<?php

declare(strict_types=1);

namespace Netgen\Bundle\MetadataBundle\Tests\Form\Type\FieldType;

use Netgen\Bundle\MetadataBundle\Core\FieldType\Metadata\Type;
use Netgen\Bundle\MetadataBundle\Core\FieldType\Metadata\Value;
use Netgen\Bundle\MetadataBundle\Form\Type\FieldType\FieldValueTransformer;
use PHPUnit\Framework\TestCase;

final class FieldValueTransformerTest extends TestCase
{
    private const STORED = '<MetaData><title>A &amp; B</title><keywords>one,two</keywords><description/>'
        . '<canonical_url>https://example.com/?a=1&amp;b=2</canonical_url><priority>0.5</priority><change>weekly</change>'
        . '<sitemap_use>0</sitemap_use><og_image>image.png</og_image><license/></MetaData>';

    /**
     * Repeated elements are kept too.
     */
    private const REPEATED = '<MetaData><title/><tag>one</tag><tag>two</tag></MetaData>';

    /**
     * @var \Netgen\Bundle\MetadataBundle\Form\Type\FieldType\FieldValueTransformer
     */
    private $transformer;

    protected function setUp(): void
    {
        $this->transformer = new FieldValueTransformer(new Type());
    }

    public function testUnchangedFormKeepsAllElements(): void
    {
        $value = $this->transformer->reverseTransform($this->transformer->transform(new Value(self::STORED)));

        self::assertSame($this->readElements(self::STORED), $this->readElements($value->xml->saveXML()));
    }

    public function testRepeatedElementsAreKept(): void
    {
        $value = $this->transformer->reverseTransform($this->transformer->transform(new Value(self::REPEATED)));

        self::assertSame(['one', 'two'], $this->readElements($value->xml->saveXML())['tag']);
    }

    public function testChangedAndEmptiedElementsAreStored(): void
    {
        $data = $this->transformer->transform(new Value(self::STORED));
        $data['title'] = 'New';
        $data['keywords'] = null;

        $elements = $this->readElements($this->transformer->reverseTransform($data)->xml->saveXML());

        self::assertSame(['New'], $elements['title']);
        self::assertSame([''], $elements['keywords']);
        self::assertSame(['image.png'], $elements['og_image']);
    }

    public function testNewValueHasOnlyTheElementsOfTheForm(): void
    {
        $this->transformer->transform(null);
        $value = $this->transformer->reverseTransform(['title' => 'New', 'sitemap_use' => true]);

        self::assertSame(
            ['change', 'description', 'keywords', 'priority', 'sitemap_use', 'title'],
            array_keys($this->readElements($value->xml->saveXML()))
        );
    }

    /**
     * @return array<string, string[]>
     */
    private function readElements(string $xml): array
    {
        $elements = [];
        foreach (simplexml_load_string($xml)->children() as $name => $element) {
            $elements[$name][] = (string) $element;
        }
        ksort($elements);

        return $elements;
    }
}
