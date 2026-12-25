<?php

declare(strict_types=1);

namespace alsvanzelf\jsonapiTests\example_output;

use alsvanzelf\jsonapi\interfaces\ExtensionInterface;

class ExampleEverywhereExtension implements ExtensionInterface {
	#[\Override]
	public function getOfficialLink(): string {
		return 'https://example.org/everywhere-extension';
	}
	
	#[\Override]
	public function getNamespace(): string {
		return 'everywhere';
	}
}
