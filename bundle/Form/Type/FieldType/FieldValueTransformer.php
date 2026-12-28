<?php

declare(strict_types=1);

namespace Netgen\Bundle\MetadataBundle\Form\Type\FieldType;

use DOMDocument;
use DOMElement;
use Ibexa\Contracts\Core\FieldType\FieldType;
use Ibexa\Contracts\Core\FieldType\Value;
use Netgen\Bundle\MetadataBundle\Core\FieldType\Metadata\Value as MetadataValue;
use Symfony\Component\Form\DataTransformerInterface;
use function explode;
use function implode;
use function in_array;

final class FieldValueTransformer implements DataTransformerInterface
{
    /**
     * @var \Ibexa\Contracts\Core\FieldType\FieldType
     */
    private $fieldType;

    /**
     * The stored document, which can have elements the form does not show.
     *
     * @var \DOMDocument|null
     */
    private $originalXml;

    public function __construct(FieldType $fieldType)
    {
        $this->fieldType = $fieldType;
    }

    /**
     * @param \Netgen\Bundle\MetadataBundle\Core\FieldType\Metadata\Value $value
     *
     * @return array
     */
    public function transform($value): ?array
    {
        $this->originalXml = $value instanceof MetadataValue ? $value->xml : null;

        if (!$value instanceof Value) {
            return null;
        }

        return [
            'title' => $value->title,
            'description' => $value->description,
            'keywords' => implode(',', $value->keywords),
            'priority' => $value->priority,
            'change' => $value->change,
            'sitemap_use' => !empty($value->sitemap_use),
        ];
    }

    public function reverseTransform($value): Value
    {
        if ($value === null) {
            return $this->fieldType->getEmptyValue();
        }

        $value['keywords'] = explode(',', $value['keywords'] ?? '');
        $value['sitemap_use'] = $value['sitemap_use'] ? '1' : '0';

        return $this->addUnknownElements($this->fieldType->acceptValue($value));
    }

    /**
     * Adds the elements of the stored document which this field type does not know, like "canonical_url"
     * and "og_image" of Exponential. They would be lost otherwise.
     */
    private function addUnknownElements(Value $value): Value
    {
        if ($this->originalXml === null || $this->originalXml->documentElement === null) {
            return $value;
        }

        $xml = new DOMDocument();
        $xml->loadXML($value->xml->saveXML());

        $knownNames = [];
        foreach ($xml->documentElement->childNodes as $element) {
            $knownNames[] = $element->nodeName;
        }

        foreach ($this->originalXml->documentElement->childNodes as $element) {
            if ($element instanceof DOMElement && !in_array($element->nodeName, $knownNames, true)) {
                $xml->documentElement->appendChild($xml->importNode($element, true));
            }
        }

        return new MetadataValue($xml);
    }
}
