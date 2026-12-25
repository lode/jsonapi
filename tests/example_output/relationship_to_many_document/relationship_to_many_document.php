<?php

declare(strict_types=1);

namespace alsvanzelf\jsonapiTests\example_output\relationship_to_many_document;

use alsvanzelf\jsonapi\CollectionDocument;
use alsvanzelf\jsonapiTests\example_output\ExampleOutputInterface;

class relationship_to_many_document implements ExampleOutputInterface {
	#[\Override]
	public function createJsonapiDocument(): CollectionDocument {
		$document = new CollectionDocument();
		$document->add('tags', 2);
		$document->add('tags', 3);
		
		$document->setSelfLink('/articles/1/relationship/tags');
		$document->addLink('related', '/articles/1/tags');
		
		return $document;
	}
}
