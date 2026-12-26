<?php

declare(strict_types=1);

namespace alsvanzelf\jsonapiTests\example_output\relationship_to_one_document;

use alsvanzelf\jsonapi\ResourceDocument;
use alsvanzelf\jsonapi\enums\DocumentLevelEnum;
use alsvanzelf\jsonapiTests\example_output\ExampleOutputInterface;

class relationship_to_one_document implements ExampleOutputInterface {
	#[\Override]
	public function createJsonapiDocument(): ResourceDocument {
		$document = new ResourceDocument('author', 12);
		
		$document->setSelfLink('/articles/1/relationship/author', level: DocumentLevelEnum::Root);
		$document->addLink('related', '/articles/1/author');
		
		return $document;
	}
}
