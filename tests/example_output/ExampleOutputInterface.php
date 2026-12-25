<?php

declare(strict_types=1);

namespace alsvanzelf\jsonapiTests\example_output;

use alsvanzelf\jsonapi\interfaces\DocumentInterface;

interface ExampleOutputInterface {
	public function createJsonapiDocument(): DocumentInterface;
}
