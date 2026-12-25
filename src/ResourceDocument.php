<?php

declare(strict_types=1);

namespace alsvanzelf\jsonapi;

use alsvanzelf\jsonapi\CollectionDocument;
use alsvanzelf\jsonapi\DataDocument;
use alsvanzelf\jsonapi\enums\DocumentLevelEnum;
use alsvanzelf\jsonapi\exceptions\Exception;
use alsvanzelf\jsonapi\exceptions\InputException;
use alsvanzelf\jsonapi\helpers\Converter;
use alsvanzelf\jsonapi\interfaces\HasAttributesInterface;
use alsvanzelf\jsonapi\interfaces\RecursiveResourceContainerInterface;
use alsvanzelf\jsonapi\interfaces\ResourceInterface;
use alsvanzelf\jsonapi\objects\AttributesObject;
use alsvanzelf\jsonapi\objects\RelationshipObject;
use alsvanzelf\jsonapi\objects\RelationshipsObject;
use alsvanzelf\jsonapi\objects\ResourceIdentifierObject;
use alsvanzelf\jsonapi\objects\ResourceObject;

/**
 * this document represents an entity or other resource of the api
 * it can contain other Resources as relationships
 * a CollectionDocument should be used if the primary Resource is (or can be) a set
 */
class ResourceDocument extends DataDocument implements HasAttributesInterface, ResourceInterface {
	protected ResourceIdentifierObject|ResourceObject $resource;
	/** @var PHPStanTypeAlias_DefaultOptions_ResourceDocument */
	protected static array $resourceDocumentDefaults = [
		/**
		 * add resources inside relationships to /included when adding resources to the collection
		 */
		'includeContainedResources' => true,
	];
	
	/**
	 * @note $type and $id are optional to pass during construction
	 *       however they are required for a valid ResourceDocument
	 *       so use ->setPrimaryResource() if not passing them during construction
	 */
	public function __construct(?string $type=null, string|int|null $id=null) {
		parent::__construct();
		
		$this->setPrimaryResource(new ResourceObject($type, $id));
	}
	
	/**
	 * human api
	 */
	
	/**
	 * @param array<string, mixed> $attributes
	 * @param PHPStanTypeAlias_Options_ResourceDocumentAndValidator $options {@see ResourceDocument::$resourceDocumentDefaults} {@see ResourceObject::$resourceObjectDefaults}
	 */
	public static function fromArray(
		array $attributes,
		?string $type=null,
		string|int|null $id=null,
		array $options=[],
	): static {
		$optionsResourceObject = $options;
		unset($optionsResourceObject['includeContainedResources']);
		$resourceObject = ResourceObject::fromArray($attributes, $type, $id, $optionsResourceObject);
		
		$optionsPrimaryResource = $options;
		unset($optionsPrimaryResource['enforceTypeFieldNamespace']);

		$resourceDocument = new static();
		$resourceDocument->setPrimaryResource($resourceObject, $optionsPrimaryResource);
		
		return $resourceDocument;
	}
	
	/**
	 * @param PHPStanTypeAlias_Options_ResourceDocumentAndValidator $options {@see ResourceDocument::$resourceDocumentDefaults}
	 */
	public static function fromObject(
		object $attributes,
		?string $type=null,
		string|int|null $id=null,
		array $options=[],
	): static {
		$array = Converter::objectToArray($attributes);
		
		return static::fromArray($array, $type, $id, $options);
	}
	
	/**
	 * add key-value pairs to the resource's attributes
	 * 
	 * @param mixed                             $value   objects will be converted using `get_object_vars()`
	 * @param PHPStanTypeAlias_Options_Validator $options {@see ResourceDocument::$resourceDocumentDefaults}
	 */
	public function add(string $key, mixed $value, array $options=[]): void {
		if ($this->resource instanceof ResourceObject === false) {
			throw new Exception('the resource is an identifier-only object');
		}
		
		$this->resource->add($key, $value, $options);
	}
	
	/**
	 * add a relation to the resource
	 * 
	 * adds included resources if found inside the relation, unless $options['includeContainedResources'] is set to false
	 * 
	 * @param CollectionDocument|ResourceInterface|ResourceInterface[]|null $relation 
	 * @param array<string, ?string>                                        $links
	 * @param array<string, mixed>                                          $meta
	 * @param PHPStanTypeAlias_Options_ResourceDocument                     $options {@see ResourceDocument::$resourceDocumentDefaults}
	 */
	public function addRelationship(
		string $key,
		array|CollectionDocument|ResourceInterface|null $relation,
		array $links=[],
		array $meta=[],
		array $options=[],
	): void {
		if ($this->resource instanceof ResourceObject === false) {
			throw new Exception('the resource is an identifier-only object');
		}
		
		$options = [...self::$resourceDocumentDefaults, ...$options];
		
		$relationshipObject = $this->resource->addRelationship($key, $relation, $links, $meta);
		
		if ($options['includeContainedResources']) {
			$this->addIncludedResourceObject(...$relationshipObject->getNestedContainedResourceObjects());
		}
	}
	
	/**
	 * if $meta is given, a LinkObject is added, otherwise a link string is added
	 * 
	 * @param array<string, mixed> $meta
	 */
	#[\Override]
	public function addLink(string $key, ?string $href, array $meta=[], DocumentLevelEnum $level=DocumentLevelEnum::Root): void {
		if ($this->resource instanceof ResourceObject === false) {
			throw new Exception('the resource is an identifier-only object');
		}
		
		match ($level) {
			DocumentLevelEnum::Resource => $this->resource->addLink($key, $href, $meta),
			DocumentLevelEnum::Jsonapi,
			DocumentLevelEnum::Root     => parent::addLink($key, $href, $meta, $level),
		};
	}
	
	/**
	 * set the self link on the resource
	 * 
	 * @param array<string, mixed> $meta
	 */
	#[\Override]
	public function setSelfLink(string $href, array $meta=[], DocumentLevelEnum $level=DocumentLevelEnum::Resource): void {
		if ($this->resource instanceof ResourceObject === false) {
			throw new Exception('the resource is an identifier-only object');
		}
		
		match ($level) {
			DocumentLevelEnum::Resource => $this->resource->setSelfLink($href, $meta),
			DocumentLevelEnum::Jsonapi,
			DocumentLevelEnum::Root     => parent::setSelfLink($href, $meta, $level),
		};
	}
	
	#[\Override]
	public function addMeta(string $key, mixed $value, DocumentLevelEnum $level=DocumentLevelEnum::Root): void {
		match ($level) {
			DocumentLevelEnum::Resource => $this->resource->addMeta($key, $value),
			DocumentLevelEnum::Jsonapi,
			DocumentLevelEnum::Root     => parent::addMeta($key, $value, $level),
		};
	}
	
	/**
	 * wrapping ResourceObject spec api
	 */
	
	public function setType(string $type): void {
		$this->resource->setType($type);
	}
	
	/**
	 * int $id will be casted to a string
	 */
	public function setId(string|int $id): void {
		$this->resource->setId($id);
	}
	
	/**
	 * int $localId will be casted to a string
	 */
	public function setLocalId(string|int $localId): void {
		$this->resource->setLocalId($localId);
	}
	
	/**
	 * @param PHPStanTypeAlias_Options_Validator $options {@see ResourceObject::$resourceObjectDefaults}
	 */
	public function setAttributesObject(AttributesObject $attributesObject, array $options=[]): void {
		if ($this->resource instanceof ResourceObject === false) {
			throw new Exception('the resource is an identifier-only object');
		}
		
		$this->resource->setAttributesObject($attributesObject, $options);
	}
	
	/**
	 * add a RelationshipObject to the resource
	 * 
	 * adds included resources if found inside the RelationshipObject, unless $options['includeContainedResources'] is set to false
	 * 
	 * @param PHPStanTypeAlias_Options_ResourceDocument $options {@see ResourceDocument::$resourceDocumentDefaults}
	 */
	public function addRelationshipObject(string $key, RelationshipObject $relationshipObject, array $options=[]): void {
		if ($this->resource instanceof ResourceObject === false) {
			throw new Exception('the resource is an identifier-only object');
		}
		
		$options = [...self::$resourceDocumentDefaults, ...$options];
		
		$this->resource->addRelationshipObject($key, $relationshipObject);
		
		if ($options['includeContainedResources']) {
			$this->addIncludedResourceObject(...$relationshipObject->getNestedContainedResourceObjects());
		}
	}
	
	/**
	 * set the RelationshipsObject to the resource
	 * 
	 * adds included resources if found inside the RelationshipObjects inside the RelationshipsObject, unless $options['includeContainedResources'] is set to false
	 * 
	 * @param PHPStanTypeAlias_Options_ResourceDocument $options {@see ResourceDocument::$resourceDocumentDefaults}
	 */
	public function setRelationshipsObject(RelationshipsObject $relationshipsObject, array $options=[]): void {
		if ($this->resource instanceof ResourceObject === false) {
			throw new Exception('the resource is an identifier-only object');
		}
		
		$options = [...self::$resourceDocumentDefaults, ...$options];
		
		$this->resource->setRelationshipsObject($relationshipsObject);
		
		if ($options['includeContainedResources']) {
			$this->addIncludedResourceObject(...$relationshipsObject->getNestedContainedResourceObjects());
		}
	}
	
	/**
	 * spec api
	 */
	
	/**
	 * overwrites the primary resource
	 * 
	 * adds included resources if found inside the resource's relationships, unless $options['includeContainedResources'] is set to false
	 * 
	 * @param PHPStanTypeAlias_Options_ResourceDocument $options {@see ResourceDocument::$resourceDocumentDefaults}
	 * 
	 * @throws InputException if the $resource is a ResourceDocument itself
	 */
	public function setPrimaryResource(ResourceInterface $resource, array $options=[]): void {
		if ($resource instanceof ResourceDocument) {
			throw new InputException('does not make sense to set a document inside a document, use ResourceObject or ResourceIdentifierObject instead');
		}
		
		/** @var ResourceIdentifierObject|ResourceObject $resource */
		
		$options = [...self::$resourceDocumentDefaults, ...$options];
		
		$this->resource = $resource;
		
		if ($options['includeContainedResources'] && $this->resource instanceof RecursiveResourceContainerInterface) {
			$this->addIncludedResourceObject(...$this->resource->getNestedContainedResourceObjects());
		}
	}
	
	/**
	 * internal api
	 */
	
	/**
	 * DocumentInterface
	 */
	
	#[\Override]
	public function toArray(): array {
		$array = parent::toArray();
		
		$array['data'] = null;
		if ($this->resource->isEmpty() === false) {
			$array['data'] = $this->resource->toArray();
		}
		
		return $array;
	}
	
	/**
	 * HasAttributesInterface
	 */
	
	#[\Override]
	public function addAttribute(string $key, mixed $value, array $options=[]): void {
		$this->add($key, $value, $options);
	}
	
	/**
	 * ResourceInterface
	 */
	
	#[\Override]
	public function getResource(bool $identifierOnly=false): ResourceIdentifierObject|ResourceObject {
		return $this->resource->getResource($identifierOnly);
	}
}
