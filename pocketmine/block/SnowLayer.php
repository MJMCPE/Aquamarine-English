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

use pocketmine\item\Item;
use pocketmine\item\Tool;
use pocketmine\level\Level;
use pocketmine\item\Shovel;
use pocketmine\item\TieredTool;
use pocketmine\Player;
use pocketmine\math\{Vector3, AxisAlignedBB};
use pocketmine\item\enchantment\Enchantment;

class SnowLayer extends Flowable{

	protected int $id = self::SNOW_LAYER;

	/**
	 * SnowLayer constructor.
	 *
	 * @param int $meta
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	/**
	 * @return string
	 */
	public function getName() : string{
		return "Snow Layer";
	}

	/**
	 * @return bool
	 */
	public function canBeReplaced(): bool{
		return $this->meta < 7; //8 snow layers
	}

	public function getToolHarvestLevel() : int{
		return TieredTool::TIER_WOODEN;
	}

	protected function recalculateBoundingBox(){
		$bb = AxisAlignedBB::one();
		if($this->meta < 7 and $this->meta >= 3){
			$bb->maxY -= 0.5;
		}else{
			$bb->maxY -= 1.0;
		}
		return $bb;
	}

	/**
	 * @return float
	 */
	public function getHardness(): float{
		return 0.1;
	}

	/**
	 * @return int
	 */
	public function getToolType(): int{
		return Tool::TYPE_SHOVEL;
	}

	private function canBeSupportedBy(Block $b) : bool{
		return $b->isSolid() or ($b->getId() === $this->getId() and $b->getDamage() === 7);
	}

	/**
	 * @param Item        $item
	 * @param Block       $block
	 * @param Block       $target
	 * @param int         $face
	 * @param float       $fx
	 * @param float       $fy
	 * @param float       $fz
	 * @param Player|null $player
	 *
	 * @return bool
	 */
	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		if($block->getId() === $this->getId() and $block->getDamage() < 7){
			$this->setDamage($block->getDamage() + 1);
		}

		if($this->canBeSupportedBy($block->getSide(Vector3::SIDE_DOWN))){
			$this->getLevel()->setBlock($block, $this, true);

			return true;
		}

		return false;
	}

	/**
	 * @param int $type
	 *
	 * @return bool|int
	 */
	public function onUpdate($type){
		if($type === Level::BLOCK_UPDATE_NORMAL){
			if(!$this->canBeSupportedBy($this->getSide(Vector3::SIDE_DOWN))){
				$this->getLevel()->setBlock($this, new Air(), false, false);

				return Level::BLOCK_UPDATE_NORMAL;
			}
		}

		return false;
	}

	/**
	 * @param Item $item
	 *
	 * @return array
	 */
	 public function getDrops(Item $item = null) : array{
 		if($item->isShovel() >= Tool::TIER_WOODEN){
 			if($item->getEnchantmentLevel(Enchantment::TYPE_MINING_SILK_TOUCH) > 0){
 				return [
 					Item::get(Item::SNOW_LAYER, 0, 1),
 				];
 			}else{
 				return [
 					Item::get(Item::SNOWBALL, 0, 1),
 				];
 			}
 		}else{
 			return [];
 		}
 	}
}
