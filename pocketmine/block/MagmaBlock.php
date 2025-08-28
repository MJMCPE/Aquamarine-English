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
 * @link https://vk.com/maruselplay
 * @link https://github.com/MaruselPlay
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
