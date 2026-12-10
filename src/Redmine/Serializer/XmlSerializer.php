<?php

declare(strict_types=1);

namespace Redmine\Serializer;

use Exception;
use JsonException;
use Redmine\Exception\SerializerException;
use SimpleXMLElement;
use Stringable;

/**
 * XmlSerializer.
 */
final class XmlSerializer implements Stringable
{
    /**
     * @throws SerializerException if $data is not valid XML
     */
    public static function createFromString(string $data): self
    {
        $serializer = new self();
        $serializer->deserialize($data);

        return $serializer;
    }

    /**
     * @param array<string,mixed> $data
     *
     * @throws SerializerException if $data could not be serialized to XML
     */
    public static function createFromArray(array $data): self
    {
        $serializer = new self();
        $serializer->denormalize($data);

        return $serializer;
    }

    private string $encoded;

    /** @var mixed */
    private $normalized;

    private SimpleXMLElement $deserialized;

    private function __construct()
    {
        // use factory method instead
    }

    /**
     * @return mixed
     */
    public function getNormalized()
    {
        return $this->normalized;
    }

    public function getEncoded(): string
    {
        return $this->encoded;
    }

    public function __toString(): string
    {
        return $this->encoded;
    }

    private function deserialize(string $encoded): void
    {
        $this->encoded = $encoded;

        $prevSetting = libxml_use_internal_errors(true);

        try {
            $this->deserialized = new SimpleXMLElement($encoded);
        } catch (Exception $e) {
            $errors = [];
            $code = $e->getCode();

            foreach (libxml_get_errors() as $error) {
                $errors[] = $error->message;
                $code = max($code, $error->level);
            }

            libxml_clear_errors();

            throw new SerializerException(
                'Catched errors: "' . implode('", "', $errors) . '" while decoding XML: ' . $encoded,
                $code,
                $e,
            );
        } finally {
            libxml_use_internal_errors($prevSetting);
        }

        $this->normalize($this->deserialized);
    }

    private function normalize(SimpleXMLElement $deserialized): void
    {
        try {
            $serialized = json_encode($deserialized, \JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new SerializerException('Catched error "' . $e->getMessage() . '" while encoding SimpleXMLElement', $e->getCode(), $e);
        }

        $this->normalized = JsonSerializer::createFromString($serialized)->getNormalized();
    }

    /**
     * @param array<mixed> $normalized
     *
     * @throws SerializerException
     */
    private function denormalize(array $normalized): void
    {
        $this->normalized = $normalized;

        $rootElementName = array_key_first($this->normalized);

        $prevSetting = libxml_use_internal_errors(true);

        try {
            $this->deserialized = $this->createXmlElement((string) $rootElementName, $this->normalized[$rootElementName]);
        } catch (SerializerException $e) {
            throw $e;
        } catch (Exception $e) {
            $errors = [];

            foreach (libxml_get_errors() as $error) {
                $errors[] = $error->message;
            }

            libxml_clear_errors();

            throw new SerializerException(
                'Could not create XML from array: "' . implode('", "', $errors) . '"',
                $e->getCode(),
                $e,
            );
        } finally {
            libxml_use_internal_errors($prevSetting);
        }

        $this->encoded = $this->deserialized->asXml() ?: throw new SerializerException('Could not encode the XML.');
    }

    /**
     * @throws SerializerException if $params contains data that cannot be represented in XML
     * @throws Exception if $rootElementName or $params do not result in valid XML
     */
    private function createXmlElement(string $rootElementName, mixed $params): SimpleXMLElement
    {
        $xml = new SimpleXMLElement('<?xml version="1.0"?><' . $rootElementName . '/>');

        if (! is_array($params)) {
            $this->setText($xml, $rootElementName, $this->toElementValue($rootElementName, $params));

            return $xml;
        }

        foreach ($params as $k => $v) {
            $this->addChildToXmlElement($xml, $k, $v);
        }

        return $xml;
    }

    /**
     * @param mixed $value
     */
    private function addChildToXmlElement(SimpleXMLElement $xml, int|string $key, $value): void
    {
        $specialParams = [
            'enabled_module_names' => 'enabled_module_names',
            'issue_custom_field_ids' => 'issue_custom_field',
            'role_ids' => 'role_id',
            'tracker_ids' => 'tracker',
            'user_ids' => 'user_id',
            'watcher_user_ids' => 'watcher_user_id',
        ];

        if ('custom_fields' === $key && is_array($value)) {
            $this->attachCustomFieldXML($xml, $this->toListOfArrays('custom_fields', $value), 'custom_fields', 'custom_field');
        } elseif ('uploads' === $key && is_array($value)) {
            $uploadsItem = $xml->addChild('uploads', '');
            $uploadsItem->addAttribute('type', 'array');
            foreach ($this->toListOfArrays('uploads', $value) as $upload) {
                $upload_item = $uploadsItem->addChild('upload', '');
                foreach ($upload as $upload_k => $upload_v) {
                    $name = $this->toElementName($upload_k);
                    $this->addTextChild($upload_item, $name, $this->toElementValue($name, $upload_v));
                }
            }
        } elseif (isset($specialParams[$key]) && is_array($value)) {
            $array = $xml->addChild($key, '');
            $array->addAttribute('type', 'array');
            foreach ($value as $id) {
                $this->addTextChild($array, $specialParams[$key], $this->toStringValue($specialParams[$key], $id));
            }
        } elseif (is_array($value)) {
            $name = $this->toElementName($key);
            $array = $xml->addChild($name, '');
            $array->addAttribute('type', 'array');
            foreach ($value as $id) {
                $this->addTextChild($array, $name, $this->toElementValue($name, $id));
            }
        } else {
            $xml->$key = is_string($value) ? $this->toXmlText(sprintf('the value of the element "%s"', $key), $value) : $value;
        }
    }

    /**
     * Adds a child element whose text is escaped, unlike the value of `SimpleXMLElement::addChild()`.
     *
     * @throws SerializerException if $value is no valid UTF-8 or contains a character that XML does not allow
     */
    private function addTextChild(SimpleXMLElement $parent, string $name, ?string $value): void
    {
        $this->setText($parent->addChild($name), $name, $value);
    }

    /**
     * @throws SerializerException if $value is no valid UTF-8 or contains a character that XML does not allow
     */
    private function setText(SimpleXMLElement $element, string $name, ?string $value): void
    {
        if (null !== $value) {
            $element[0] = $this->toXmlText(sprintf('the value of the element "%s"', $name), $value);
        }
    }

    /**
     * @param string $subject the value in the message, e.g. `the value of the element "subject"`
     *
     * @throws SerializerException if $value is no valid UTF-8 or contains a character that XML does not allow
     */
    private function toXmlText(string $subject, string $value): string
    {
        // the characters of XML 1.0, see https://www.w3.org/TR/xml/#charsets
        if (1 !== preg_match('/\A[\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]*\z/u', $value)) {
            throw new SerializerException(sprintf(
                'Could not create XML from array: %s must be valid UTF-8 without characters that XML does not allow.',
                $subject,
            ));
        }

        return $value;
    }

    /**
     * @throws SerializerException if $name is an integer
     */
    private function toElementName(int|string $name): string
    {
        if (is_int($name)) {
            throw new SerializerException(sprintf('Could not create XML from array: "%d" is not a valid element name.', $name));
        }

        return $name;
    }

    /**
     * @throws SerializerException if $value is not a string, a number or null
     */
    private function toElementValue(string $name, mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (null === $value || is_string($value)) {
            return $value;
        }

        throw new SerializerException(sprintf(
            'Could not create XML from array: the value of the element "%s" must be a string, a number or null, %s given.',
            $name,
            get_debug_type($value),
        ));
    }

    /**
     * @param array<mixed> $values
     *
     * @throws SerializerException if an entry is no array
     *
     * @return array<array<mixed>>
     */
    private function toListOfArrays(string $name, array $values): array
    {
        $arrays = [];

        foreach ($values as $key => $value) {
            if (! is_array($value)) {
                throw new SerializerException(sprintf(
                    'Could not create XML from array: an entry of "%s" must be an array, %s given.',
                    $name,
                    get_debug_type($value),
                ));
            }

            $arrays[$key] = $value;
        }

        return $arrays;
    }

    /**
     * @throws SerializerException if $value cannot be converted to a string
     */
    private function toStringValue(string $name, mixed $value): string
    {
        if (is_scalar($value) || null === $value || $value instanceof Stringable) {
            return (string) $value;
        }

        throw new SerializerException(sprintf(
            'Could not create XML from array: the value of the element "%s" must be convertible to a string, %s given.',
            $name,
            get_debug_type($value),
        ));
    }

    /**
     * @throws SerializerException if $value is not a string, a number or a stringable object
     */
    private function toCustomFieldAttribute(string $name, mixed $value): string
    {
        if (is_string($value) || is_int($value) || is_float($value) || $value instanceof Stringable) {
            return $this->toXmlText(sprintf('the attribute "%s" of a custom field', $name), (string) $value);
        }

        throw new SerializerException(sprintf(
            'Could not create XML from array: the attribute "%s" of a custom field must be a string, a number or a stringable object, %s given.',
            $name,
            get_debug_type($value),
        ));
    }

    /**
     * Attaches Custom Fields to XML element.
     *
     * @param SimpleXMLElement    $xml    XML Element the custom fields are attached to
     * @param array<array<mixed>> $fields array of fields to attach, each field needs name, id and value set
     *
     * @throws SerializerException if an attribute of a field is not a string, a number or a stringable object,
     *                             or if a single value is not a scalar, null or a stringable object
     *
     * @see http://www.redmine.org/projects/redmine/wiki/Rest_api#Working-with-custom-fields
     */
    private function attachCustomFieldXML(SimpleXMLElement $xml, array $fields, string $fieldsName, string $fieldName): void
    {
        $_fields = $xml->addChild($fieldsName);
        $_fields->addAttribute('type', 'array');
        foreach ($fields as $field) {
            $_field = $_fields->addChild($fieldName);

            if (isset($field['name'])) {
                $_field->addAttribute('name', $this->toCustomFieldAttribute('name', $field['name']));
            }
            if (isset($field['field_format'])) {
                $_field->addAttribute('field_format', $this->toCustomFieldAttribute('field_format', $field['field_format']));
            }
            if (isset($field['id'])) {
                $_field->addAttribute('id', $this->toCustomFieldAttribute('id', $field['id']));
            }
            if (array_key_exists('value', $field) && is_array($field['value'])) {
                $_field->addAttribute('multiple', 'true');
                $_values = $_field->addChild('value');
                if (array_key_exists('token', $field['value'])) {
                    foreach ($field['value'] as $key => $val) {
                        $name = $this->toElementName($key);
                        $this->addTextChild($_values, $name, $this->toStringValue($name, $val));
                    }
                } else {
                    $_values->addAttribute('type', 'array');
                    foreach ($field['value'] as $val) {
                        $this->addTextChild($_values, 'value', $this->toStringValue('value', $val));
                    }
                }
            } else {
                // a missing value is sent as an empty value, like null
                $_field->value = $this->toXmlText('the value of the element "value"', $this->toStringValue('value', $field['value'] ?? null));
            }
        }
    }
}
