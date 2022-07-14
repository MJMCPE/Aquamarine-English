<?php

namespace pocketmine\entity\monster;

use pocketmine\entity\Entity;

interface Monster{

	public function attackEntity(Entity $player);

}
