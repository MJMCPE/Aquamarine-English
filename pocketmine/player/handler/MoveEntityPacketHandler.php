<?php

namespace pocketmine\player\handler;

use pocketmine\entity\Vehicle;
use pocketmine\entity\passive\Horse;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\network\mcpe\protocol\MoveEntityPacket;

class MoveEntityPacketHandler extends PacketHandler{

	/**
	 * @param MoveEntityPacket $packet
	 *
	 * @return bool
	 */
	public function handle(DataPacket $packet): bool{
		$target = $this->player->getLevel()->getEntity($packet->eid);
		if(($target instanceof Horse or $target instanceof Vehicle) and $target->getLinkedEntity() instanceof $this->player){
			if($target->setPositionTo($packet->x, $packet->y, $packet->z)){
				$target->setRotation($packet->yaw, $packet->pitch);
				$target->getLinkedEntity()->resetFallDistance();
				$target->updateMovement();
				return true;
			}
		}
		return false;
	}
}
