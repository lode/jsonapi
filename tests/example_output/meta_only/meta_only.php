<?php

declare(strict_types=1);

namespace alsvanzelf\jsonapiTests\example_output\meta_only;

use alsvanzelf\jsonapi\MetaDocument;
use alsvanzelf\jsonapiTests\example_output\ExampleOutputInterface;

class meta_only implements ExampleOutputInterface {
	#[\Override]
	public function createJsonapiDocument(): MetaDocument {
		$document = new MetaDocument();
		$document->addMeta('foo', 'bar');
		
		return $document;
	}
}
