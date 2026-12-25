<?php

declare(strict_types=1);

namespace alsvanzelf\jsonapiTests\example_output\status_only;

use alsvanzelf\jsonapi\MetaDocument;
use alsvanzelf\jsonapiTests\example_output\ExampleOutputInterface;

class status_only implements ExampleOutputInterface {
	#[\Override]
	public function createJsonapiDocument(): MetaDocument {
		$document = new MetaDocument();
		$document->setHttpStatusCode(201);
		
		return $document;
	}
}
