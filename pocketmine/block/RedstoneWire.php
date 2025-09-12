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
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\Player;

class RedstoneWire extends RedstoneSource{

	protected int $id = self::REDSTONE_WIRE;

	private const float WIRE_HEIGHT = 0.0625;
    
	private const int CONNECTION_NONE = 0;
	private const int CONNECTION_SIDE = 1;
	private const int CONNECTION_UP = 2;
	
	/**
	 * Recalculate the bounding box for redstone wire based on its connections
	 */
	public function recalculateBoundingBox(): ?AxisAlignedBB{
		$level = $this->getlevel();
		
		$minX = $this->x;
		$minY = $this->y;
		$minZ = $this->z;
		$maxX = $this->x + 1.0;
		$maxY = $this->y + self::WIRE_HEIGHT;
		$maxZ = $this->z + 1.0;
		
		$connections = $this->getConnections($level, $this);
		
		foreach($connections as $face => $connectionType){
			switch($face){
				case Vector3::SIDE_NORTH:
					if($connectionType !== self::CONNECTION_NONE){
						$minZ = min($minZ, $this->z - 0.1875);
					}
				break;
						
				case Vector3::SIDE_SOUTH:
					if($connectionType !== self::CONNECTION_NONE){
						$maxZ = max($maxZ, $this->z + 1.1875);
					}
				break;
						
				case Vector3::SIDE_WEST:
					if($connectionType !== self::CONNECTION_NONE){
						$minX = min($minX, $this->x - 0.1875);
					}
				break;
						
				case Vector3::SIDE_EAST:
					if($connectionType !== self::CONNECTION_NONE){
						$maxX = max($maxX, $this->x + 1.1875);
					}
				break;
			}
			
			if($connectionType === self::CONNECTION_UP){
					$maxY = max($maxY, $this->y + 1.0);
			}
		}
		
		return new AxisAlignedBB($minX, $minY, $minZ, $maxX, $maxY, $maxZ);
	}
	
	/**
	 * Get connections to adjacent blocks for this redstone wire
	 */
	private function getConnections(Level $level, Vector3 $pos): array{
			$connections = [];
			
			$faces = [
				Vector3::SIDE_NORTH => $pos->getSide(Vector3::SIDE_NORTH),
				Vector3::SIDE_SOUTH => $pos->getSide(Vector3::SIDE_SOUTH),
				Vector3::SIDE_WEST => $pos->getSide(Vector3::SIDE_WEST),
				Vector3::SIDE_EAST => $pos->getSide(Vector3::SIDE_EAST)
			];
			
			foreach($faces as $face => $adjacentPos){
				$connections[$face] = $this->getConnectionType($level, $pos, $adjacentPos);
			}
			
			return $connections;
	}
	
	/**
	 * Determine the connection type for a specific direction
	 */
	private function getConnectionType(Level $level, Vector3 $pos, Vector3 $adjacentPos): int{
		$adjacentBlock = $level->getBlockAt($adjacentPos->x, $adjacentPos->y, $adjacentPos->z);
		if($this->canConnectTo($adjacentBlock)){
			return self::CONNECTION_SIDE;
		}
		
		$adjacentUpPos = $adjacentPos->getSide(Vector3::SIDE_UP);
		$adjacentUpBlock = $level->getBlockAt($adjacentUpPos->x, $adjacentUpPos->y, $adjacentUpPos->z);
		$adjacentUpSupport = $level->getBlockAt($adjacentPos->x, $adjacentPos->y, $adjacentPos->z);
		
		if($this->canConnectTo($adjacentUpBlock) && $adjacentUpSupport->isSolid()){
			return self::CONNECTION_UP;
		}
		
		$adjacentDownPos = $adjacentPos->getSide(Vector3::SIDE_DOWN);
		$adjacentDownBlock = $level->getBlockAt($adjacentDownPos->x, $adjacentDownPos->y, $adjacentDownPos->z);
		$currentSupport = $level->getBlockAt($pos->x, $pos->y - 1, $pos->z);
		
		if($this->canConnectTo($adjacentDownBlock) && $currentSupport->isSolid()){
			return self::CONNECTION_SIDE;
		}
		
		return self::CONNECTION_NONE;
	}
	
	/**
	 * Check if redstone wire can connect to the given block
	 */
	private function canConnectTo(Block $block): bool{
		if($block instanceof RedstoneWire){
			return true;
		}
		
		if($block instanceof RedstoneRepeater || 
			$block instanceof RedstoneComparator || 
			$block instanceof RedstoneTorch ||
			$block instanceof Lever ||
			$block instanceof Button ||
			$block instanceof PressurePlate ||
			$block instanceof Piston) {
			return true;
		}
		
		if($block->isSolid()){
			return true;
		}
		
		return false;
	}
	
	/**
	 * Override the collision box calculation
	 */
	public function recalculateCollisionBoxes(): array{
		$bb = $this->recalculateBoundingBox();
		if ($bb === null) {
			return [];
		}
		
		return [new AxisAlignedBB(
			$bb->minX,
			$bb->minY,
			$bb->minZ,
			$bb->maxX,
			$bb->minY + 0.03125,
			$bb->maxZ
		)];
	}

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getHardness(): float{
		return 0;
	}

	public function getName() : string{
		return "Redstone Wire";
	}

	public function getSignalStrength(): int{
		return $this->meta;
	}

	public function setSignalStrength(int $strength): void{
		$this->meta = $strength;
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
		return $this->meta > 0;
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

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null): void{
		$down = $this->getSide(Vector3::SIDE_DOWN);
		if($down->isSolid() and !$down->isTransparent()){
			parent::place($item, $block, $target, $face, $fx, $fy, $fz, $player);
			$this->getLevel()->setBlock($this, $this, true, true);
		}
	}

	/**
	 * @param Item $item
	 *
	 * @return array
	 */
	public function getDrops(Item $item = null): array{
		return [
			Item::get(Item::REDSTONE, 0, 1)
		];
	}
}
