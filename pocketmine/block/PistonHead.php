<?php

namespace pocketmine\block;

use pocketmine\item\Item;

class PistonHead extends Transparent {

	protected int $id = self::PISTON_HEAD;

	public function __construct($meta = 0) {
		parent::__construct($this->id, $meta);
	}

	public function canBeFlowedInto(): bool{
		return false;
	}

	public function isSolid(){
		return true;
	}

	public function getDrops(Item $item = null) : array{
		return [];
	}
}
