<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
*/

namespace pocketmine\block;

use pocketmine\entity\Effect;
use pocketmine\entity\Entity;
use pocketmine\event\entity\EntityDamageByBlockEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\Item;
use pocketmine\item\Tool;
use pocketmine\Player;

class MagmaBlock extends Solid implements SolidLight{

	protected int $id = self::MAGMA_BLOCK;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getHardness(): float{
		return 0.5;
	}

	public function getToolType(): int{
		return Tool::TYPE_PICKAXE;
	}

	public function getToolHarvestLevel(): int{
		return Tool::TIER_WOODEN;
	}

	public function getName() : string{
		return "Magma Block";
	}

	public function getLightLevel(): int{
		return 3;
	}

	public function hasEntityCollision(): bool{
		return true;
	}

	public function onEntityCollide(Entity $entity): void{
		if($this->getLevel()->getServer()->getTick() % 10 !== 0){
			return;
		}

		if($entity->isSneaking()){
			return;
		}

		if($entity->hasEffect(Effect::FIRE_RESISTANCE)){
			return;
		}
        
		if($entity instanceof Player){
			if($entity->getInventory()->getBoots()->getEnchantment(Enchantment::TYPE_FROST_WALKER) !== null){
				return;
			}
		}
		
		$source = new EntityDamageByBlockEvent($this, $entity, EntityDamageEvent::CAUSE_FIRE, 1);
		$entity->attack($source);
	}

	public function getDrops(Item $item = null): array{
		if($item->isPickaxe() >= Tool::TIER_WOODEN){
			return [
				Item::get(BlockIds::MAGMA_BLOCK, 0, 1),
			];
		}
		return [];
	}
}
