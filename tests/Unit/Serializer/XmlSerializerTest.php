<?php

declare(strict_types=1);

namespace Redmine\Tests\Unit\Serializer;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Redmine\Exception\SerializerException;
use Redmine\Serializer\XmlSerializer;

#[CoversClass(XmlSerializer::class)]
final class XmlSerializerTest extends TestCase
{
    /**
     * @param array<mixed> $expected
     */
    #[DataProvider('getEncodedToNormalizedData')]
    public function testCreateFromStringDecodesToExpectedNormalizedData(string $data, array $expected): void
    {
        $serializer = XmlSerializer::createFromString($data);

        $this->assertSame($expected, $serializer->getNormalized());
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getEncodedToNormalizedData(): \Iterator
    {
        yield 'test with single tag' => [
            '<a/>',
            [],
        ];
        yield 'test with closed tag' => [
            '<?xml version="1.0"?><issue/>',
            [],
        ];
        yield 'test with open and close tag' => [
            '<?xml version="1.0"?><issue></issue>',
            [],
        ];
        yield 'test with integer' => [
            '<?xml version="1.0"?><issue>1</issue>',
            ['1'],
        ];
        yield 'test with array' => [
            <<< XML
                <?xml version="1.0" encoding="UTF-8"?>
                <issues type="array" count="1640">
                  <issue>
                    <id>4326</id>
                  </issue>
                  <issue>
                    <id>4325</id>
                  </issue>
                </issues>
                XML,
            [
                '@attributes' => [
                    'type' => 'array',
                    'count' => '1640',
                ],
                'issue' => [
                    [
                        'id' => '4326',
                    ],
                    [
                        'id' => '4325',
                    ],
                ],
            ],
        ];
    }

    /**
     * @param array<int>    $expectedCodes
     * @param array<string> $expectedMessages
     */
    #[DataProvider('getInvalidEncodedData')]
    public function testCreateFromStringWithInvalidStringThrowsException(string $data, array $expectedCodes, array $expectedMessages): void
    {
        try {
            XmlSerializer::createFromString($data);
        } catch (SerializerException $th) {
            $this->assertContains($th->getCode(), $expectedCodes);
            $this->assertContains($th->getMessage(), $expectedMessages);
        }
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidEncodedData(): \Iterator
    {
        yield 'empty string' => [
            '',
            // libxml2 < 2.13 reports no error, newer versions report "Document is empty"
            [\LIBXML_ERR_NONE, \LIBXML_ERR_FATAL],
            [
                'Catched errors: "" while decoding XML: ',
                'Catched errors: "Document is empty' . "\n" . '" while decoding XML: ',
            ],
        ];
        yield 'wrong start tag' => [
            '<?xml version="1.0" encoding="UTF-8"?>',
            [\LIBXML_ERR_FATAL],
            [
                'Catched errors: "Start tag expected, \'<\' not found' . "\n" . '" while decoding XML: <?xml version="1.0" encoding="UTF-8"?>',
            ],
        ];
        yield 'invalid element name as start tag' => [
            '<?xml version="1.0" encoding="UTF-8"?><>',
            [\LIBXML_ERR_FATAL],
            [
                'Catched errors: "StartTag: invalid element name' . "\n" . '", "Extra content at the end of the document' . "\n" . '" while decoding XML: <?xml version="1.0" encoding="UTF-8"?><>',
                'Catched errors: "StartTag: invalid element name' . "\n" . '" while decoding XML: <?xml version="1.0" encoding="UTF-8"?><>',
            ],
        ];
        yield 'Premature end of data' => [
            '<?xml version="1.0" encoding="UTF-8"?><a>',
            [\LIBXML_ERR_FATAL],
            [
                'Catched errors: "Premature end of data in tag a line 1' . "\n" . '" while decoding XML: <?xml version="1.0" encoding="UTF-8"?><a>',
                'Catched errors: "EndTag: \'</\' not found' . "\n" . '" while decoding XML: <?xml version="1.0" encoding="UTF-8"?><a>',
            ],
        ];
        yield 'invalid element name as start tag 2' => [
            '<?xml version="1.0" encoding="UTF-8"?></>',
            [\LIBXML_ERR_FATAL],
            [
                'Catched errors: "StartTag: invalid element name' . "\n" . '", "Extra content at the end of the document' . "\n" . '" while decoding XML: <?xml version="1.0" encoding="UTF-8"?></>',
                'Catched errors: "StartTag: invalid element name' . "\n" . '" while decoding XML: <?xml version="1.0" encoding="UTF-8"?></>',
            ],
        ];
    }

    public function testCreateFromStringWithTooDeeplyNestedXmlThrowsException(): void
    {
        // json_encode() fails if the structure is deeper than 512 levels, libxml only parses a limited nesting depth.
        // Two elements with the same name become a list in an object, so every XML level adds two JSON levels.
        // The two comments in the innermost element add three more. 255 levels below the root exceed the limit
        // of json_encode() and are still parsed by libxml 2.15, which allows one level less than older versions.
        $xml = '<item><!--a--><!--b--></item><item/>';

        for ($level = 1; $level < 255; $level++) {
            $xml = '<item>' . $xml . '</item><item/>';
        }

        $this->expectException(SerializerException::class);
        $this->expectExceptionMessage('Catched error "Maximum stack depth exceeded" while encoding SimpleXMLElement');

        XmlSerializer::createFromString('<root>' . $xml . '</root>');
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('getNormalizedToEncodedData')]
    public function testCreateFromArrayEncodesToExpectedString(array $data, string $expected): void
    {
        $serializer = XmlSerializer::createFromArray($data);

        $this->assertXmlStringEqualsXmlString($expected, $serializer->__toString());
        $this->assertXmlStringEqualsXmlString($expected, $serializer->getEncoded());
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getNormalizedToEncodedData(): \Iterator
    {
        yield 'test with simple string' => [
            [
                'key' => 'value',
            ],
            <<< XML
                <?xml version="1.0"?>
                <key>value</key>
                XML,
        ];
        yield 'test with simple array' => [
            [
                'issue' => [
                    'project_id' => 1,
                    'subject' => 'Example',
                    'priority_id' => 4,
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                    <project_id>1</project_id>
                    <subject>Example</subject>
                    <priority_id>4</priority_id>
                </issue>
                XML,
        ];
        yield 'test with custom array' => [
            [
                'issue' => [
                    'taglist' => [
                        'approved',
                        'finished',
                    ],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                <taglist type="array">
                    <taglist>approved</taglist>
                    <taglist>finished</taglist>
                </taglist>
                </issue>
                XML,
        ];
        yield 'test with ignored elements' => [
            [
                'issue' => [
                    'project_id' => 1,
                    'subject' => 'Example',
                    'priority_id' => 4,
                ],
                'ignored' => [
                    'only the first element of the array will be used',
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                    <project_id>1</project_id>
                    <subject>Example</subject>
                    <priority_id>4</priority_id>
                </issue>
                XML,
        ];
        yield 'test with custom fields with attachment token' => [
            [
                'issue' => [
                    'subject' => 'Example',
                    'custom_fields' => [
                        [
                            'id' => 123,
                            'value' => [
                                'token' => '1.sample-token',
                                'filename' => 'test.txt',
                            ],
                        ],
                    ],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                    <subject>Example</subject>
                    <custom_fields type="array">
                        <custom_field id="123" multiple="true">
                            <value>
                                <token>1.sample-token</token>
                                <filename>test.txt</filename>
                            </value>
                        </custom_field>
                    </custom_fields>
                </issue>
                XML,
        ];
        yield 'test with custom fields with single value' => [
            [
                'project' => [
                    'name' => 'some name',
                    'identifier' => 'the_identifier',
                    'custom_fields' => [
                        [
                            'id' => 123,
                            'name' => 'cf_name',
                            'field_format' => 'string',
                            'value' => 1,
                        ],
                    ],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <project>
                    <name>some name</name>
                    <identifier>the_identifier</identifier>
                    <custom_fields type="array">
                        <custom_field name="cf_name" field_format="string" id="123">
                            <value>1</value>
                        </custom_field>
                    </custom_fields>
                </project>
                XML,
        ];
        yield 'test with custom fields with array value' => [
            [
                'project' => [
                    'name' => 'some name',
                    'identifier' => 'the_identifier',
                    'custom_fields' => [
                        [
                            'id' => 123,
                            'name' => 'cf_name',
                            'field_format' => 'string',
                            'value' => [1, 2, 3],
                        ],
                    ],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <project>
                    <name>some name</name>
                    <identifier>the_identifier</identifier>
                    <custom_fields type="array">
                        <custom_field name="cf_name" field_format="string" id="123" multiple="true">
                            <value type="array">
                                <value>1</value>
                                <value>2</value>
                                <value>3</value>
                            </value>
                        </custom_field>
                    </custom_fields>
                </project>
                XML,
        ];
        yield 'test with uploads' => [
            [
                'issue' => [
                    'uploads' => [
                        [
                            'token' => 'asdfasdfasdfasdf',
                            'filename' => 'MyFile.pdf',
                            'description' => 'MyFile is better then YourFile...',
                            'content_type' => 'application/pdf',
                        ],
                    ],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                    <uploads type="array">
                        <upload>
                            <token>asdfasdfasdfasdf</token>
                            <filename>MyFile.pdf</filename>
                            <description>MyFile is better then YourFile...</description>
                            <content_type>application/pdf</content_type>
                        </upload>
                    </uploads>
                </issue>
                XML,
        ];
        yield 'test with role_ids' => [
            [
                'membership' => [
                    'role_ids' => [1, 2],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <membership>
                    <role_ids type="array">
                        <role_id>1</role_id>
                        <role_id>2</role_id>
                    </role_ids>
                </membership>
                XML,
        ];
        yield 'test with numbers and null in a list' => [
            [
                'issue' => [
                    'values' => [1, 0, -2.5, '3', null],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                    <values type="array">
                        <values>1</values>
                        <values>0</values>
                        <values>-2.5</values>
                        <values>3</values>
                        <values/>
                    </values>
                </issue>
                XML,
        ];
        yield 'test with numbers as attributes of a custom field' => [
            [
                'issue' => [
                    'custom_fields' => [
                        [
                            'id' => '123',
                            'name' => 5,
                            'field_format' => 1.5,
                            'value' => 'text',
                        ],
                    ],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                    <custom_fields type="array">
                        <custom_field name="5" field_format="1.5" id="123">
                            <value>text</value>
                        </custom_field>
                    </custom_fields>
                </issue>
                XML,
        ];
        yield 'test with stringable objects as attributes of a custom field' => [
            [
                'issue' => [
                    'custom_fields' => [
                        [
                            'id' => new \SimpleXMLElement('<id>123</id>'),
                            'name' => new \SimpleXMLElement('<name>cf_name</name>'),
                            'value' => 'text',
                        ],
                    ],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                    <custom_fields type="array">
                        <custom_field name="cf_name" id="123">
                            <value>text</value>
                        </custom_field>
                    </custom_fields>
                </issue>
                XML,
        ];
        yield 'test with numbers and stringable objects in a list of ids' => [
            [
                'issue' => [
                    'watcher_user_ids' => [5, '6', new \SimpleXMLElement('<id>7</id>')],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                    <watcher_user_ids type="array">
                        <watcher_user_id>5</watcher_user_id>
                        <watcher_user_id>6</watcher_user_id>
                        <watcher_user_id>7</watcher_user_id>
                    </watcher_user_ids>
                </issue>
                XML,
        ];
        yield 'test with a number as root value' => [
            ['issue' => 5],
            <<< XML
                <?xml version="1.0"?>
                <issue>5</issue>
                XML,
        ];
        yield 'test with numbers and null in uploads' => [
            [
                'issue' => [
                    'uploads' => [
                        ['token' => 1, 'filename' => 2.5, 'description' => null],
                    ],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                    <uploads type="array">
                        <upload>
                            <token>1</token>
                            <filename>2.5</filename>
                            <description/>
                        </upload>
                    </uploads>
                </issue>
                XML,
        ];
        yield 'test with an ampersand in a list' => [
            [
                'issue' => [
                    'tags' => ['a & b', 'AT&T', 'x &amp; y', '&#65;', 'kept'],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                    <tags type="array">
                        <tags>a &amp; b</tags>
                        <tags>AT&amp;T</tags>
                        <tags>x &amp;amp; y</tags>
                        <tags>&amp;#65;</tags>
                        <tags>kept</tags>
                    </tags>
                </issue>
                XML,
        ];
        yield 'test with an ampersand in a list of ids' => [
            [
                'project' => [
                    'enabled_module_names' => ['a & b'],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <project>
                    <enabled_module_names type="array">
                        <enabled_module_names>a &amp; b</enabled_module_names>
                    </enabled_module_names>
                </project>
                XML,
        ];
        yield 'test with an ampersand in uploads' => [
            [
                'issue' => [
                    'uploads' => [
                        ['token' => '1.a&b', 'filename' => 'a & b.txt'],
                    ],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                    <uploads type="array">
                        <upload>
                            <token>1.a&amp;b</token>
                            <filename>a &amp; b.txt</filename>
                        </upload>
                    </uploads>
                </issue>
                XML,
        ];
        yield 'test with an ampersand in custom fields' => [
            [
                'issue' => [
                    'custom_fields' => [
                        ['id' => 1, 'name' => 'a & b', 'value' => ['a & b', '&#65;']],
                        ['id' => 2, 'value' => ['token' => '1.a&b']],
                        ['id' => 3, 'value' => 'a & b'],
                    ],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                    <custom_fields type="array">
                        <custom_field name="a &amp; b" id="1" multiple="true">
                            <value type="array">
                                <value>a &amp; b</value>
                                <value>&amp;#65;</value>
                            </value>
                        </custom_field>
                        <custom_field id="2" multiple="true">
                            <value>
                                <token>1.a&amp;b</token>
                            </value>
                        </custom_field>
                        <custom_field id="3">
                            <value>a &amp; b</value>
                        </custom_field>
                    </custom_fields>
                </issue>
                XML,
        ];
        yield 'test with scalar, null, stringable and missing single values in custom fields' => [
            [
                'issue' => [
                    'custom_fields' => [
                        ['id' => 1, 'value' => true],
                        ['id' => 2, 'value' => false],
                        ['id' => 3, 'value' => 1.5],
                        ['id' => 4, 'value' => null],
                        ['id' => 5, 'value' => new class implements \Stringable {
                            public function __toString(): string
                            {
                                return 'a & b';
                            }
                        }],
                        ['id' => 6, 'value' => new \SimpleXMLElement('<text>xml text</text>')],
                        ['id' => 7],
                    ],
                ],
            ],
            <<< XML
                <?xml version="1.0"?>
                <issue>
                    <custom_fields type="array">
                        <custom_field id="1">
                            <value>1</value>
                        </custom_field>
                        <custom_field id="2">
                            <value></value>
                        </custom_field>
                        <custom_field id="3">
                            <value>1.5</value>
                        </custom_field>
                        <custom_field id="4">
                            <value></value>
                        </custom_field>
                        <custom_field id="5">
                            <value>a &amp; b</value>
                        </custom_field>
                        <custom_field id="6">
                            <value>xml text</value>
                        </custom_field>
                        <custom_field id="7">
                            <value></value>
                        </custom_field>
                    </custom_fields>
                </issue>
                XML,
        ];
        yield 'test with an ampersand and markup as root value' => [
            ['issue' => 'a & b <c/> &#65;'],
            <<< XML
                <?xml version="1.0"?>
                <issue>a &amp; b &lt;c/&gt; &amp;#65;</issue>
                XML,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('getNotRepresentableData')]
    public function testCreateFromArrayWithNotRepresentableDataThrowsException(array $data, string $expectedMessage): void
    {
        $this->expectException(SerializerException::class);
        $this->expectExceptionMessage($expectedMessage);

        XmlSerializer::createFromArray($data);
    }

    /**
     * @return \Iterator<string, array{array<mixed>, string}>
     */
    public static function getNotRepresentableData(): \Iterator
    {
        yield 'integer element name with an array' => [
            ['issue' => [['value']]],
            'Could not create XML from array: "0" is not a valid element name.',
        ];
        yield 'integer element name in uploads' => [
            ['issue' => ['uploads' => [['value']]]],
            'Could not create XML from array: "0" is not a valid element name.',
        ];
        yield 'true in a list' => [
            ['issue' => ['values' => [true]]],
            'Could not create XML from array: the value of the element "values" must be a string, a number or null, bool given.',
        ];
        yield 'false in a list' => [
            ['issue' => ['values' => [false]]],
            'Could not create XML from array: the value of the element "values" must be a string, a number or null, bool given.',
        ];
        yield 'nested list' => [
            ['issue' => ['values' => [['value']]]],
            'Could not create XML from array: the value of the element "values" must be a string, a number or null, array given.',
        ];
        yield 'object in a list' => [
            ['issue' => ['values' => [new \stdClass()]]],
            'Could not create XML from array: the value of the element "values" must be a string, a number or null, stdClass given.',
        ];
        yield 'boolean in uploads' => [
            ['issue' => ['uploads' => [['token' => false]]]],
            'Could not create XML from array: the value of the element "token" must be a string, a number or null, bool given.',
        ];
        yield 'array in uploads' => [
            ['issue' => ['uploads' => [['token' => ['value']]]]],
            'Could not create XML from array: the value of the element "token" must be a string, a number or null, array given.',
        ];
        yield 'upload that is no array' => [
            ['issue' => ['uploads' => ['1.sample-token']]],
            'Could not create XML from array: an entry of "uploads" must be an array, string given.',
        ];
        yield 'custom field that is no array' => [
            ['issue' => ['custom_fields' => [5]]],
            'Could not create XML from array: an entry of "custom_fields" must be an array, int given.',
        ];
        yield 'boolean as name of a custom field' => [
            ['issue' => ['custom_fields' => [['id' => 5, 'name' => true, 'value' => 'text']]]],
            'Could not create XML from array: the attribute "name" of a custom field must be a string, a number or a stringable object, bool given.',
        ];
        yield 'array as field format of a custom field' => [
            ['issue' => ['custom_fields' => [['id' => 5, 'field_format' => ['string'], 'value' => 'text']]]],
            'Could not create XML from array: the attribute "field_format" of a custom field must be a string, a number or a stringable object, array given.',
        ];
        yield 'object as id of a custom field' => [
            ['issue' => ['custom_fields' => [['id' => new \stdClass(), 'value' => 'text']]]],
            'Could not create XML from array: the attribute "id" of a custom field must be a string, a number or a stringable object, stdClass given.',
        ];
        yield 'object as single value of a custom field' => [
            ['issue' => ['custom_fields' => [['id' => 5, 'value' => new \stdClass()]]]],
            'Could not create XML from array: the value of the element "value" must be convertible to a string, stdClass given.',
        ];
        yield 'array in a list of ids' => [
            ['issue' => ['watcher_user_ids' => [[5]]]],
            'Could not create XML from array: the value of the element "watcher_user_id" must be convertible to a string, array given.',
        ];
        yield 'object in a list of ids' => [
            ['issue' => ['watcher_user_ids' => [new \stdClass()]]],
            'Could not create XML from array: the value of the element "watcher_user_id" must be convertible to a string, stdClass given.',
        ];
        yield 'boolean as root value' => [
            ['issue' => true],
            'Could not create XML from array: the value of the element "issue" must be a string, a number or null, bool given.',
        ];
        yield 'control character in a single value' => [
            ['issue' => ['subject' => "a\x01b", 'description' => 'kept']],
            'Could not create XML from array: the value of the element "subject" must be valid UTF-8 without characters that XML does not allow.',
        ];
        yield 'invalid UTF-8 in a single value' => [
            ['issue' => ['subject' => "a\xffb"]],
            'Could not create XML from array: the value of the element "subject" must be valid UTF-8 without characters that XML does not allow.',
        ];
        yield 'control character in a list' => [
            ['issue' => ['tags' => ['kept', "a\x01b"]]],
            'Could not create XML from array: the value of the element "tags" must be valid UTF-8 without characters that XML does not allow.',
        ];
        yield 'invalid UTF-8 in a list' => [
            ['issue' => ['tags' => ["a\xffb"]]],
            'Could not create XML from array: the value of the element "tags" must be valid UTF-8 without characters that XML does not allow.',
        ];
        yield 'control character in a list of ids' => [
            ['project' => ['enabled_module_names' => ["a\x01b"]]],
            'Could not create XML from array: the value of the element "enabled_module_names" must be valid UTF-8 without characters that XML does not allow.',
        ];
        yield 'control character in uploads' => [
            ['issue' => ['uploads' => [['filename' => "a\x01b"]]]],
            'Could not create XML from array: the value of the element "filename" must be valid UTF-8 without characters that XML does not allow.',
        ];
        yield 'control character in the value of a custom field' => [
            ['issue' => ['custom_fields' => [['id' => 5, 'value' => "a\x01b"]]]],
            'Could not create XML from array: the value of the element "value" must be valid UTF-8 without characters that XML does not allow.',
        ];
        yield 'control character in the values of a custom field' => [
            ['issue' => ['custom_fields' => [['id' => 5, 'value' => ["a\x01b"]]]]],
            'Could not create XML from array: the value of the element "value" must be valid UTF-8 without characters that XML does not allow.',
        ];
        yield 'control character in the token of a custom field' => [
            ['issue' => ['custom_fields' => [['id' => 5, 'value' => ['token' => "a\x01b"]]]]],
            'Could not create XML from array: the value of the element "token" must be valid UTF-8 without characters that XML does not allow.',
        ];
        yield 'control character in the name of a custom field' => [
            ['issue' => ['custom_fields' => [['id' => 5, 'name' => "a\x01b", 'value' => 'text']]]],
            'Could not create XML from array: the attribute "name" of a custom field must be valid UTF-8 without characters that XML does not allow.',
        ];
        yield 'invalid UTF-8 as root value' => [
            ['issue' => "a\xffb"],
            'Could not create XML from array: the value of the element "issue" must be valid UTF-8 without characters that XML does not allow.',
        ];
    }

    /**
     * @param array<string> $expectedMessages
     * @param array<string, mixed> $data
     */
    #[DataProvider('getInvalidSerializedData')]
    public function testCreateFromArrayWithInvalidDataThrowsException(array $expectedMessages, array $data): void
    {
        try {
            XmlSerializer::createFromArray($data);
        } catch (SerializerException $th) {
            $this->assertContains($th->getMessage(), $expectedMessages);

            return;
        }

        $this->fail('Expected exception ' . SerializerException::class . ' was not thrown.');
    }

    /**
     * @return \Iterator<string, mixed[]>
     */
    public static function getInvalidSerializedData(): \Iterator
    {
        yield 'invalid element name as start tag' => [
            [
                'Could not create XML from array: "StartTag: invalid element name' . "\n" . '", "Extra content at the end of the document' . "\n" . '"',
                // newer libxml2 versions stop after the first error
                'Could not create XML from array: "StartTag: invalid element name' . "\n" . '"',
            ],
            ['0' => ['foobar']],
        ];
    }
}
