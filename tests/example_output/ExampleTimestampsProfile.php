<?php

declare(strict_types=1);

namespace alsvanzelf\jsonapiTests\example_output;

use alsvanzelf\jsonapi\interfaces\HasAttributesInterface;
use alsvanzelf\jsonapi\interfaces\ProfileInterface;
use alsvanzelf\jsonapi\interfaces\ResourceInterface;

class ExampleTimestampsProfile implements ProfileInterface {
	#[\Override]
	public function getOfficialLink(): string {
		return 'https://jsonapi.org/recommendations/#authoring-profiles';
	}
	
	public function setTimestamps(
		ResourceInterface & HasAttributesInterface $resource,
		?\DateTimeInterface $created=null,
		?\DateTimeInterface $updated=null,
	): void {
		$timestamps = [];
		if ($created instanceof \DateTimeInterface) {
			$timestamps['created'] = $created->format(\DateTime::ISO8601);
		}
		if ($updated instanceof \DateTimeInterface) {
			$timestamps['updated'] = $updated->format(\DateTime::ISO8601);
		}
		
		$resource->addAttribute('timestamps', $timestamps);
	}
}
