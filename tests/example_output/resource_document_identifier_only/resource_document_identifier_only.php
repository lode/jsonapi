<?php

declare(strict_types=1);

namespace alsvanzelf\jsonapiTests\example_output\resource_document_identifier_only;

use alsvanzelf\jsonapi\ResourceDocument;
use alsvanzelf\jsonapiTests\example_output\ExampleOutputInterface;

class resource_document_identifier_only implements ExampleOutputInterface {
	#[\Override]
	public function createJsonapiDocument(): ResourceDocument {
		return new ResourceDocument('user', 42);
	}
}
