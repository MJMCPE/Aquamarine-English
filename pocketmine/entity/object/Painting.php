<?php

/**
 *
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * @author - MaruselPlay
 * @link https://github.com/MaruselPlay/Aquamarine-Private
 * VK - https://vk.com/maruselplay
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\entity\object;

use pocketmine\block\Block;
use pocketmine\entity\Hanging;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\level\particle\DestroyBlockParticle;
use pocketmine\network\mcpe\protocol\AddPaintingPacket;
use pocketmine\Player;
use pocketmine\nbt\tag\IntTag;

class Painting extends Hanging {
	public const int NETWORK_ID = self::PAINTING;

	private int $motive;

	public function initEntity(): void{
		$this->setMaxHealth(1);
		parent::initEntity();

		if(!isset($this->namedtag->Motive)){
			$this->close();
			return;
		}
		$this->motive = (int) $this->namedtag["Motive"];
	}

	public function getName() : string{
		return "Painting";
	}

	public function saveNBT(): void{
		parent::saveNBT();
		$this->namedtag->Motive = new IntTag("Motive", $this->motive);
	}

	public function attack(EntityDamageEvent $source): bool{
		parent::attack($source);
		if($source->isCancelled()) return false;
		$this->level->addParticle(new DestroyBlockParticle($this->add(0.5), Block::get(Block::LADDER)));
		$this->close();
		return true;
	}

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

	public function updateMovement(){
		//Nothing to update, paintings cannot move.
	}

	public function getDrops(): array{
		return [ItemItem::get(ItemItem::PAINTING, 0, 1)];
	}
}
