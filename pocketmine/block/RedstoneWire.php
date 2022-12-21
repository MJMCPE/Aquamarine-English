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
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\Player;

class RedstoneWire extends RedstoneSource {

	const ON = 1;
	const OFF = 2;
	const PLACE = 3;
	const DESTROY = 4;

	protected $id = self::REDSTONE_WIRE;

	/**
	 * RedstoneWire constructor.
	 *
	 * @param int $meta
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	public function isSolid(): bool{
		return false;
	}

	public function getName() : string{
		return "Redstone Wire";
	}

	public function getSignalStrength(): int{
		return $this->meta;
	}

	public function redstoneTick(): void{
		if(($signal = $this->getHighestSignalAround(true)) > 0){
			if(!$this->existsOriginalSource()){
				$this->setSignalStrength(0);
			}else{
				if($this->getSignalStrength() !== $signal - 1){
					$this->setSignalStrength($signal - 1);
				}
			}
		}else{
			if($this->getSignalStrength() !== 0){
				$this->setSignalStrength(0);
			}
		}
	}

	public function setSignalStrength(int $strength): void{
		$this->meta = $strength;
		$this->task->pushThreadToMain($this);
	}

	public function emitsSignal(): bool{
		return $this->isActivated();
	}

	/**
	 * @param Block|null $from
	 *
	 * @return bool
	 */
	public function isActivated(Block $from = null): bool{
		return ($this->meta > 0);
	}

	/**
	 * @param int $type
	 *
	 * @return bool|int
	 */
	public function onUpdate($type){
		if($type === Level::BLOCK_UPDATE_NORMAL){
			$down = $this->getSide(Vector3::SIDE_DOWN);
			if(!$down->isSolid()){
				$this->getLevel()->useBreakOn($this);
				return Level::BLOCK_UPDATE_NORMAL;
			}
		}
		return true;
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
	 * @return bool|void
	 */
	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$down = $this->getSide(Vector3::SIDE_DOWN);
		if($down->isSolid()){
			parent::place($item, $block, $target, $face, $fx, $fy, $fz, $player);
		}
	}

	/**
	 * @param Item $item
	 *
	 * @return array
	 */
	public function getDrops(Item $item = null): array{
		return [
			[Item::REDSTONE, 0, 1]
		];
	}
}
