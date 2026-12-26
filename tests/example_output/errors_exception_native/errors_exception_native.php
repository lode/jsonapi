<?php

declare(strict_types=1);

namespace alsvanzelf\jsonapiTests\example_output\errors_exception_native;

use alsvanzelf\jsonapi\ErrorsDocument;
use alsvanzelf\jsonapiTests\example_output\ExampleOutputInterface;

class errors_exception_native implements ExampleOutputInterface {
	#[\Override]
	public function createJsonapiDocument(): ErrorsDocument {
		$exception = new \Exception('unknown user', 404);
		$options = [
			'includeExceptionTrace'    => false,
			'includeExceptionPrevious' => true,
			'stripExceptionBasePath'   => __DIR__,
		];
		$document = ErrorsDocument::fromException($exception, $options);
		
		return $document;
	}
}
