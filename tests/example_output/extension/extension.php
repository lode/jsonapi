<?php

declare(strict_types=1);

namespace alsvanzelf\jsonapiTests\example_output\extension;

use alsvanzelf\jsonapi\ResourceDocument;
use alsvanzelf\jsonapiTests\example_output\ExampleOutputInterface;
use alsvanzelf\jsonapiTests\example_output\ExampleVersionExtension;

class extension implements ExampleOutputInterface {
	#[\Override]
	public function createJsonapiDocument(): ResourceDocument {
		$extension = new ExampleVersionExtension();
		
		$document = new ResourceDocument('user', 42);
		$document->applyExtension($extension);
		
		$extension->setVersion($document, '2019');
		
		return $document;
	}
}
