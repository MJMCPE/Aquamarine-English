<?php
/*
 * This file is translated from the Nukkit Project
 * which is written by MagicDroidX
 * @link https://github.com/Nukkit/Nukkit
*/

namespace pocketmine\entity;

use pocketmine\block\Block;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\level\particle\DestroyBlockParticle;
use pocketmine\network\mcpe\protocol\AddPaintingPacket;
use pocketmine\Player;

class Painting extends Hanging {
	public const int NETWORK_ID = 83;

	private $motive;

	public function initEntity(): void{
		$this->setMaxHealth(1);
		parent::initEntity();

		if(isset($this->namedtag->Motive)){
			$this->motive = $this->namedtag["Motive"];
		}else $this->close();
	}

	/**
	 * @param float						 $damage
	 * @param EntityDamageEvent $source
	 *
	 * @return bool
	 */
	public function attack(EntityDamageEvent $source): bool{
		parent::attack($source);
		if($source->isCancelled()) return false;
		$this->level->addParticle(new DestroyBlockParticle($this->add(0.5), Block::get(Block::LADDER)));
		$this->kill();
		return true;
	}

	/**
	 * @param Player $player
	 */
	public function spawnTo(Player $player): void{
		$pk = new AddPaintingPacket();
		$pk->eid = $this->getId();
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->direction = $this->getDirection();
		$pk->title = $this->motive;
		$player->dataPacket($pk);

		parent::spawnTo($player);
	}

	public function updateMovement(bool $teleport = false){
		//Nothing to update, paintings cannot move.
	}

	/**
	 * @return array
	 */
	public function getDrops(): array{
		return [ItemItem::get(ItemItem::PAINTING, 0, 1)];
	}
}
