<?php

declare(strict_types=1);

namespace alsvanzelf\jsonapiTests\helpers;

use alsvanzelf\jsonapi\enums\ContentTypeEnum;
use alsvanzelf\jsonapi\enums\SortOrderEnum;
use alsvanzelf\jsonapi\helpers\RequestParser;
use alsvanzelf\jsonapiTests\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

final class RequestParserTest extends TestCase {
	public function testFromSuperglobals_HappyPath(): void {
		$_GET = [
			'include' => 'ship,ship.wing',
			'fields' => [
				'user' => 'name,location',
			],
			'sort' => 'name,-location',
			'page' => [
				'number' => '2',
				'size'   => '10',
			],
			'filter' => '42',
		];
		
		$_SERVER['REQUEST_SCHEME'] = 'https';
		$_SERVER['HTTP_HOST']      = 'example.org';
		$_SERVER['REQUEST_URI']    = '/user/42?'.http_build_query($_GET);
		$_SERVER['CONTENT_TYPE']   = ContentTypeEnum::Official->value;
		
		$_POST = [
			'data' => [
				'type'       => 'user',
				'id'         => '42',
				'attributes' => [
					'name' => 'Foo',
				],
				'relationships' => [
					'ship' => [
						'data' => [
							'type' => 'ship',
							'id'   => '42',
						],
					],
				],
			],
			'meta' => [
				'lock' => true,
			],
		];
		
		$requestParser = RequestParser::fromSuperglobals();
		
		parent::assertSame('https://example.org/user/42?'.http_build_query($_GET), $requestParser->getSelfLink());
		
		parent::assertTrue($requestParser->hasIncludePaths());
		parent::assertTrue($requestParser->hasSparseFieldset('user'));
		parent::assertTrue($requestParser->hasSortFields());
		parent::assertTrue($requestParser->hasPagination());
		parent::assertTrue($requestParser->hasFilter());
		
		parent::assertSame(['ship' => ['wing' => []]], $requestParser->getIncludePaths());
		parent::assertSame(['name', 'location'], $requestParser->getSparseFieldset('user'));
		parent::assertSame([['field' => 'name', 'order' => SortOrderEnum::Ascending], ['field' => 'location', 'order' => SortOrderEnum::Descending]], $requestParser->getSortFields());
		parent::assertSame(['number' => '2', 'size' => '10'], $requestParser->getPagination());
		parent::assertSame('42', $requestParser->getFilter());
		
		parent::assertTrue($requestParser->hasAttribute('name'));
		parent::assertTrue($requestParser->hasRelationship('ship'));
		parent::assertTrue($requestParser->hasMeta('lock'));
		
		parent::assertSame('Foo', $requestParser->getAttribute('name'));
		parent::assertSame(['data' => ['type' => 'ship', 'id' => '42']], $requestParser->getRelationship('ship'));
		parent::assertTrue($requestParser->getMeta('lock'));
		
		parent::assertSame($_POST, $requestParser->getDocument());
	}
	
	public function testFromSuperglobals_WithPhpInputStream(): void {
		$_SERVER['REQUEST_SCHEME'] = 'https';
		$_SERVER['HTTP_HOST']      = 'example.org';
		$_SERVER['REQUEST_URI']    = '/';
		$_SERVER['CONTENT_TYPE']   = ContentTypeEnum::Official->value;
		
		// empty $_POST so we get a bit more test coverage for input stream processing
		$_GET  = [];
		$_POST = [];
		
		$requestParser = RequestParser::fromSuperglobals();
		
		parent::assertSame($_POST, $requestParser->getDocument());
	}
	
	public function testFromSuperglobals_WithoutServerContext(): void {
		unset($_SERVER['REQUEST_SCHEME']);
		unset($_SERVER['HTTP_HOST']);
		unset($_SERVER['REQUEST_URI']);
		unset($_SERVER['CONTENT_TYPE']);
		
		$_GET  = [];
		$_POST = [
			'meta' => [
				'foo' => 'bar',
			],
		];
		
		$requestParser = RequestParser::fromSuperglobals();
		
		parent::assertSame($_POST, $requestParser->getDocument());
	}
	
	public function testFromPsrRequest_WithRequestInterface(): void {
		$queryParameters = [
			'include' => 'ship,ship.wing',
			'fields' => [
				'user' => 'name,location',
			],
			'sort' => 'name,-location',
			'page' => [
				'number' => '2',
				'size'   => '10',
			],
			'filter' => '42',
		];
		$selfLink = 'https://example.org/user/42?'.http_build_query($queryParameters);
		$document = [
			'data' => [
				'type'       => 'user',
				'id'         => '42',
				'attributes' => [
					'name' => 'Foo',
				],
				'relationships' => [
					'ship' => [
						'data' => [
							'type' => 'ship',
							'id'   => '42',
						],
					],
				],
			],
			'meta' => [
				'lock' => true,
			],
		];
		
		$request = parent::createConfiguredStub(RequestInterface::class, [
			'getBody'        => parent::createConfiguredStub(StreamInterface::class, ['getContents' => json_encode($document, flags: JSON_THROW_ON_ERROR)]),
			'getUri'         => parent::createConfiguredStub(UriInterface::class, [
				'__toString' => $selfLink,
				'getQuery'   => http_build_query($queryParameters),
			]),
		]);
		
		$requestParser = RequestParser::fromPsrRequest($request);
		
		parent::assertSame($selfLink, $requestParser->getSelfLink());
		
		parent::assertTrue($requestParser->hasIncludePaths());
		parent::assertTrue($requestParser->hasSparseFieldset('user'));
		parent::assertTrue($requestParser->hasSortFields());
		parent::assertTrue($requestParser->hasPagination());
		parent::assertTrue($requestParser->hasFilter());
		
		parent::assertSame(['ship' => ['wing' => []]], $requestParser->getIncludePaths());
		parent::assertSame(['name', 'location'], $requestParser->getSparseFieldset('user'));
		parent::assertSame([['field' => 'name', 'order' => SortOrderEnum::Ascending], ['field' => 'location', 'order' => SortOrderEnum::Descending]], $requestParser->getSortFields());
		parent::assertSame(['number' => '2', 'size' => '10'], $requestParser->getPagination());
		parent::assertSame('42', $requestParser->getFilter());
		
		parent::assertTrue($requestParser->hasAttribute('name'));
		parent::assertTrue($requestParser->hasRelationship('ship'));
		parent::assertTrue($requestParser->hasMeta('lock'));
		
		parent::assertSame('Foo', $requestParser->getAttribute('name'));
		parent::assertSame(['data' => ['type' => 'ship', 'id' => '42']], $requestParser->getRelationship('ship'));
		parent::assertTrue($requestParser->getMeta('lock'));
		
		parent::assertSame($document, $requestParser->getDocument());
	}
	
	public function testFromPsrRequest_WithEmptyDocument(): void {
		$request = parent::createConfiguredStub(RequestInterface::class, [
			'getBody' => parent::createConfiguredStub(StreamInterface::class, ['getContents' => '']),
			'getUri'  => parent::createConfiguredStub(UriInterface::class, ['getQuery'   => '']),
		]);
		
		$requestParser = RequestParser::fromPsrRequest($request);
		
		parent::assertSame([], $requestParser->getDocument());
	}
	
	public function testFromPsrRequest_WithServerRequestInterface(): void {
		$queryParameters = [
			'sort' => 'name,-location',
		];
		$selfLink = 'https://example.org/user/42?'.http_build_query($queryParameters);
		
		$request = parent::createConfiguredStub(ServerRequestInterface::class, [
			'getBody'        => parent::createConfiguredStub(StreamInterface::class, ['getContents' => '']),
			'getQueryParams' => $queryParameters,
			'getUri'         => parent::createConfiguredStub(UriInterface::class, ['__toString' => $selfLink]),
		]);
		$requestParser = RequestParser::fromPsrRequest($request);
		
		parent::assertSame($selfLink, $requestParser->getSelfLink());
		parent::assertTrue($requestParser->hasSortFields());
		parent::assertSame([['field' => 'name', 'order' => SortOrderEnum::Ascending], ['field' => 'location', 'order' => SortOrderEnum::Descending]], $requestParser->getSortFields());
	}
	
	public function testFromPsrRequest_WithTooBigJson(): void {
		$document = ['meta' => 'foo'];
		$currentKey =& $document['meta'];
		for ($i=0; $i<513; $i++) {
			$currentKey = ['foo' => 'bar'];
			$currentKey =& $currentKey['foo'];
		}
		
		$json = json_encode($document, depth: 514, flags: JSON_THROW_ON_ERROR);
		
		$request = parent::createConfiguredStub(RequestInterface::class, [
			'getBody' => parent::createConfiguredStub(StreamInterface::class, ['getContents' => $json]),
			'getUri'  => parent::createConfiguredStub(UriInterface::class, ['getQuery' => '']),
		]);
		
		$this->expectException(\JsonException::class);
		if (PHP_VERSION_ID < 80600) {
			$this->expectExceptionMessageIs_('Maximum stack depth exceeded');
		}
		else {
			$this->expectExceptionMessageIs_('Maximum stack depth exceeded near location 1:3579');
		}
		$this->expectExceptionCode(JSON_ERROR_DEPTH);
		
		RequestParser::fromPsrRequest($request);
	}
	
	public function testGetSelfLink(): void {
		$requestParser = new RequestParser('https://example.org/');
		parent::assertSame('https://example.org/', $requestParser->getSelfLink());
		
		$queryParameters = ['foo' => 'bar'];
		$selfLink        = 'https://example.org/user/42?'.http_build_query($queryParameters);
		
		$requestParser = new RequestParser($selfLink, $queryParameters);
		parent::assertSame($selfLink, $requestParser->getSelfLink());
	}
	
	public function testHasIncludePaths(): void {
		$requestParser = new RequestParser();
		parent::assertFalse($requestParser->hasIncludePaths());
		
		$queryParameters = ['include' => 'foo,bar,baz.baf'];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertTrue($requestParser->hasIncludePaths());
	}
	
	public function testGetIncludePaths_Reformatted(): void {
		$paths = [
			'foo',
			'bar',
			'baz.baf',
			'baz.bat',
			'user.ship.wing',
			'user.ship.nose.window',
			'user.friends',
		];
		$expected = [
			'foo' => [],
			'bar' => [],
			'baz' => [
				'baf' => [],
				'bat' => [],
			],
			'user' => [
				'ship' => [
					'wing' => [],
					'nose' => [
						'window' => [],
					],
				],
				'friends' => [],
			],
		];
		
		$queryParameters = ['include' => implode(',', $paths)];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertSame($expected, $requestParser->getIncludePaths());
	}
	
	public function testGetIncludePaths_Raw(): void {
		$queryParameters = ['include' => 'foo,bar,baz.baf'];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		$options = ['useNestedIncludePaths' => false];
		parent::assertSame(['foo', 'bar', 'baz.baf'], $requestParser->getIncludePaths($options));
	}
	
	public function testGetIncludePaths_Empty(): void {
		$queryParameters = ['include' => ''];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		
		parent::assertTrue($requestParser->hasIncludePaths());
		parent::assertSame([], $requestParser->getIncludePaths());
	}
	
	public function testHasSparseFieldset(): void {
		$requestParser = new RequestParser();
		parent::assertFalse($requestParser->hasSparseFieldset('foo'));
		
		$queryParameters = ['fields' => ['foo' => 'bar']];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertTrue($requestParser->hasSparseFieldset('foo'));
	}
	
	public function testGetSparseFieldset(): void {
		$queryParameters = ['fields' => ['foo' => 'bar,baz']];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertSame(['bar', 'baz'], $requestParser->getSparseFieldset('foo'));
		
		$queryParameters = ['fields' => ['foo' => '']];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertSame([], $requestParser->getSparseFieldset('foo'));
	}
	
	public function testGetSparseFieldset_UnknownSparseFieldset(): void {
		$queryParameters = ['fields' => ['foo' => 'bar']];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		
		$this->expectException(\Exception::class);
		$this->expectExceptionMessageIs_('sparse fieldset not set, use hasSparseFieldset() first');
		
		$requestParser->getSparseFieldset('baz');
	}
	
	public function testHasSortFields(): void {
		$requestParser = new RequestParser();
		parent::assertFalse($requestParser->hasSortFields());
		
		$queryParameters = ['sort' => 'foo'];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertTrue($requestParser->hasSortFields());
	}
	
	public function testGetSortFields_Reformatted(): void {
		$queryParameters = ['sort' => 'foo'];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertSame([['field' => 'foo', 'order' => SortOrderEnum::Ascending]], $requestParser->getSortFields());
		
		$queryParameters = ['sort' => '-bar'];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertSame([['field' => 'bar', 'order' => SortOrderEnum::Descending]], $requestParser->getSortFields());
		
		$queryParameters = ['sort' => 'foo,-bar'];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertSame([['field' => 'foo', 'order' => SortOrderEnum::Ascending], ['field' => 'bar', 'order' => SortOrderEnum::Descending]], $requestParser->getSortFields());
	}
	
	public function testGetSortFields_Raw(): void {
		$queryParameters = ['sort' => 'foo,-bar'];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		$options = ['useAnnotatedSortFields' => false];
		parent::assertSame(['foo', '-bar'], $requestParser->getSortFields($options));
	}
	
	public function testGetSortFields_Empty(): void {
		$queryParameters = ['sort' => ''];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		
		parent::assertTrue($requestParser->hasSortFields());
		parent::assertSame([], $requestParser->getSortFields());
	}
	
	public function testHasPagination(): void {
		$requestParser = new RequestParser();
		parent::assertFalse($requestParser->hasPagination());
		
		$queryParameters = ['page' => ['number' => '2', 'size' => '10']];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertTrue($requestParser->hasPagination());
	}
	
	public function testGetPagination(): void {
		$queryParameters = ['page' => ['number' => '2', 'size' => '10']];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertSame(['number' => '2', 'size' => '10'], $requestParser->getPagination());
	}
	
	public function testHasFilter(): void {
		$requestParser = new RequestParser();
		parent::assertFalse($requestParser->hasFilter());
		
		$queryParameters = ['filter' => 'foo'];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertTrue($requestParser->hasFilter());
	}
	
	public function testGetFilter(): void {
		$queryParameters = ['filter' => 'foo'];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertSame('foo', $requestParser->getFilter());
		
		$queryParameters = ['filter' => ['foo' => 'bar']];
		$requestParser = new RequestParser(queryParameters: $queryParameters);
		parent::assertSame(['foo' => 'bar'], $requestParser->getFilter());
	}
	
	public function testHasLocalId(): void {
		$document = [
			'data' => [
				'id' => 'foo',
			],
		];
		$requestParser = new RequestParser(document: $document);
		
		parent::assertArrayHasKey('data', $requestParser->getDocument());
		parent::assertArrayHasKey('id', $requestParser->getDocument()['data']);
		parent::assertFalse($requestParser->hasLocalId());
		
		$document = [
			'data' => [
				'lid' => 'foo',
			],
		];
		$requestParser = new RequestParser(document: $document);
		
		parent::assertArrayHasKey('data', $requestParser->getDocument());
		parent::assertArrayNotHasKey('id', $requestParser->getDocument()['data']);
		parent::assertTrue($requestParser->hasLocalId());
		parent::assertSame('foo', $requestParser->getLocalId());
	}
	
	public function testHasLocalId_UnknownLocalId(): void {
		$document = [
			'data' => [
				'id' => 'foo',
			],
		];
		$requestParser = new RequestParser(document: $document);
		
		$this->expectException(\Exception::class);
		$this->expectExceptionMessageIs_('local id not set, use hasLocalId() first');
		
		$requestParser->getLocalId();
	}
	
	public function testHasAttribute(): void {
		$requestParser = new RequestParser();
		parent::assertFalse($requestParser->hasAttribute('foo'));
		parent::assertFalse($requestParser->hasAttribute('bar'));
		
		$document = [
			'data' => [
				'attributes' => [
					'foo' => 'bar',
				],
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		parent::assertTrue($requestParser->hasAttribute('foo'));
		parent::assertFalse($requestParser->hasAttribute('bar'));
	}
	
	public function testHasAttribute_NullValue(): void {
		$requestParser = new RequestParser();
		parent::assertFalse($requestParser->hasAttribute('foo'));
		
		$document = [
			'data' => [
				'attributes' => [
					'foo' => null,
				],
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		parent::assertTrue($requestParser->hasAttribute('foo'));
	}
	
	public function testGetAttribute(): void {
		$document = [
			'data' => [
				'attributes' => [
					'foo' => 'bar',
				],
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		parent::assertSame('bar', $requestParser->getAttribute('foo'));
	}
	
	public function testGetAttribute_NullValue(): void {
		$document = [
			'data' => [
				'attributes' => [
					'foo' => null,
				],
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		parent::assertNull($requestParser->getAttribute('foo'));
	}
	
	public function testGetAttribute_UnknownAttribute(): void {
		$document = [
			'data' => [
				'attributes' => [
					'foo' => null,
				],
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		
		$this->expectException(\Exception::class);
		$this->expectExceptionMessageIs_('attribute not set, use hasAttribute() first');
		
		$requestParser->getAttribute('baz');
	}
	
	public function testHasRelationship(): void {
		$requestParser = new RequestParser();
		parent::assertFalse($requestParser->hasRelationship('foo'));
		parent::assertFalse($requestParser->hasRelationship('bar'));
		
		$document = [
			'data' => [
				'relationships' => [
					'foo' => [
						'data' => [
							'type' => 'bar',
							'id'   => '42',
						],
					],
				],
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		parent::assertTrue($requestParser->hasRelationship('foo'));
		parent::assertFalse($requestParser->hasRelationship('bar'));
	}
	
	public function testHasRelationship_NullValue(): void {
		$requestParser = new RequestParser();
		parent::assertFalse($requestParser->hasRelationship('foo'));
		
		$document = [
			'data' => [
				'relationships' => [
					'foo' => null,
				],
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		parent::assertTrue($requestParser->hasRelationship('foo'));
	}
	
	public function testGetRelationship(): void {
		$document = [
			'data' => [
				'relationships' => [
					'foo' => [
						'data' => [
							'type' => 'bar',
							'id'   => '42',
						],
					],
				],
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		parent::assertSame(['data' => ['type' => 'bar', 'id' => '42']], $requestParser->getRelationship('foo'));
	}
	
	public function testGetRelationship_NullValue(): void {
		$document = [
			'data' => [
				'relationships' => [
					'foo' => null,
				],
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		parent::assertNull($requestParser->getRelationship('foo'));
	}
	
	public function testGetRelationship_UnknownRelationship(): void {
		$document = [
			'data' => [
				'relationships' => [
					'foo' => null,
				],
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		
		$this->expectException(\Exception::class);
		$this->expectExceptionMessageIs_('relationship not set, use hasRelationship() first');
		
		$requestParser->getRelationship('baz');
	}
	
	public function testHasMeta(): void {
		$requestParser = new RequestParser();
		parent::assertFalse($requestParser->hasMeta('foo'));
		parent::assertFalse($requestParser->hasMeta('bar'));
		
		$document = [
			'meta' => [
				'foo' => 'bar',
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		parent::assertTrue($requestParser->hasMeta('foo'));
		parent::assertFalse($requestParser->hasMeta('bar'));
	}
	
	public function testHasMeta_NullValue(): void {
		$requestParser = new RequestParser();
		parent::assertFalse($requestParser->hasMeta('foo'));
		
		$document = [
			'meta' => [
				'foo' => null,
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		parent::assertTrue($requestParser->hasMeta('foo'));
	}
	
	public function testGetMeta(): void {
		$document = [
			'meta' => [
				'foo' => 'bar',
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		parent::assertSame('bar', $requestParser->getMeta('foo'));
	}
	
	public function testGetMeta_NullValue(): void {
		$document = [
			'meta' => [
				'foo' => null,
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		parent::assertNull($requestParser->getMeta('foo'));
	}
	
	public function testGetMeta_UnknownMeta(): void {
		$document = [
			'meta' => [
				'foo' => null,
			],
		];
		
		$requestParser = new RequestParser(document: $document);
		
		$this->expectException(\Exception::class);
		$this->expectExceptionMessageIs_('meta not set, use hasMeta() first');
		
		$requestParser->getMeta('bar');
	}
	
	public function testGetDocument(): void {
		$document = [
			'data' => [
				'attributes' => [
					'foo' => 'bar',
				],
				'relationships' => [
					'foo' => [
						'data' => [
							'type' => 'bar',
							'id'   => '42',
						],
					],
				],
			],
			'meta' => [
				'foo' => 'bar',
			],
			'foo' => 'bar',
		];
		
		$requestParser = new RequestParser(document: $document);
		parent::assertSame($document, $requestParser->getDocument());
	}
}
