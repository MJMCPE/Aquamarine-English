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

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\block\Fire;
use pocketmine\block\Portal;
use pocketmine\block\Solid;
use pocketmine\level\Level;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\Player;

class FlintSteel extends Tool {
	/** @var Vector3 */
	private $temporalVector = null;

	/**
	 * FlintSteel constructor.
	 *
	 * @param int $meta
	 * @param int $count
	 */
	public function __construct($meta = 0, $count = 1){
		parent::__construct(self::FLINT_STEEL, $meta, $count, "Flint and Steel");
		if($this->temporalVector === null){
			$this->temporalVector = new Vector3(0, 0, 0);
		}
	}

	/**
	 * @param Level	$level
	 * @param Player $player
	 * @param Block	$block
	 * @param Block	$target
	 * @param		 $face
	 * @param		 $fx
	 * @param		 $fy
	 * @param		 $fz
	 *
	 * @return bool
	 */
	public function onActivate(Level $level, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		// 1) Obsidian clicked: try to light a nether portal in the frame next to the clicked face.
		if($target->getId() === Block::OBSIDIAN and $player->getServer()->netherEnabled and $level->getDimension() !== Level::DIMENSION_END and $block->getId() === self::AIR){
			$frame = $this->findPortalFrame($level, (int) $block->x, (int) $block->y, (int) $block->z);
			if($frame !== null){
				$dx = $frame["axis"] === 0 ? 1 : 0;
				$dz = $frame["axis"] === 0 ? 0 : 1;
				$meta = $frame["axis"] === 0 ? 1 : 2; // 1 = frame runs along X, 2 = frame runs along Z
				for($i = 0; $i < $frame["w"]; $i++){
					for($j = 0; $j < $frame["h"]; $j++){
						$level->setBlock(
							$this->temporalVector->setComponents($frame["x"] + $i * $dx, $frame["y"] + $j, $frame["z"] + $i * $dz),
							new Portal($meta)
						);
					}
				}
				$level->broadcastLevelSoundEvent($player, LevelSoundEventPacket::SOUND_IGNITE);
				if($player->isSurvival()){
					$this->useOn($block, 2);
					$player->getInventory()->setItemInHand($this);
				}
				return true;
			}
			// no valid frame: fall through and place normal fire on the obsidian
		}

		// 2) Normal fire placement.
		if($block->getId() === self::AIR and ($target instanceof Solid)){
			$level->setBlock($block, new Fire(), true);
			$player->getLevel()->broadcastLevelSoundEvent($player, LevelSoundEventPacket::SOUND_IGNITE);

			/** @var Fire $block */
			$block = $level->getBlock($block);
			if($block->getSide(Vector3::SIDE_DOWN)->isTopFacingSurfaceSolid() or $block->canNeighborBurn()){
				$level->scheduleUpdate($block, $block->getTickRate() + mt_rand(0, 10));
			}

			if($player->isSurvival()){
				$this->useOn($block, 2);
				$player->getInventory()->setItemInHand($this);
			}

			return true;
		}

		return false;
	}

	// BEGIN FRAME
	/**
	 * Finds a complete obsidian frame around the air block at ($px,$py,$pz), like vanilla:
	 * corners are optional, interior 2-21 wide and 3-21 tall, bottom/top/sides must be obsidian.
	 *
	 * @return array|null ["axis" => 0 (X) | 1 (Z), "x","y","z" => lowest interior block, "w","h"]
	 */
	private function findPortalFrame(Level $level, int $px, int $py, int $pz) : ?array{
		for($axis = 0; $axis <= 1; $axis++){
			$dx = $axis === 0 ? 1 : 0;
			$dz = $axis === 0 ? 0 : 1;

			// go down to the floor
			$by = $py;
			while($by > 1 and $this->isPortalPassable($level->getBlockIdAt($px, $by - 1, $pz))){
				$by--;
			}
			if($level->getBlockIdAt($px, $by - 1, $pz) !== Block::OBSIDIAN){
				continue;
			}

			// walk to both side walls along the floor
			$lx = $px;
			$lz = $pz;
			$n = 0;
			while($n < 22 and $this->isPortalPassable($level->getBlockIdAt($lx - $dx, $by, $lz - $dz)) and $level->getBlockIdAt($lx - $dx, $by - 1, $lz - $dz) === Block::OBSIDIAN){
				$lx -= $dx;
				$lz -= $dz;
				$n++;
			}
			if($level->getBlockIdAt($lx - $dx, $by, $lz - $dz) !== Block::OBSIDIAN){
				continue;
			}

			$rx = $px;
			$rz = $pz;
			$n = 0;
			while($n < 22 and $this->isPortalPassable($level->getBlockIdAt($rx + $dx, $by, $rz + $dz)) and $level->getBlockIdAt($rx + $dx, $by - 1, $rz + $dz) === Block::OBSIDIAN){
				$rx += $dx;
				$rz += $dz;
				$n++;
			}
			if($level->getBlockIdAt($rx + $dx, $by, $rz + $dz) !== Block::OBSIDIAN){
				continue;
			}

			$w = abs($rx - $lx) + abs($rz - $lz) + 1;
			if($w < 2 or $w > 21){
				continue;
			}

			// height: every row must be free inside with obsidian walls, until a full obsidian top row
			$h = 0;
			$ok = false;
			while($h <= 21){
				$y = $by + $h;
				$obs = 0;
				$free = 0;
				for($i = 0; $i < $w; $i++){
					$id = $level->getBlockIdAt($lx + $i * $dx, $y, $lz + $i * $dz);
					if($id === Block::OBSIDIAN){
						$obs++;
					}elseif($this->isPortalPassable($id)){
						$free++;
					}
				}
				if($obs === $w){
					$ok = $h >= 3;
					break;
				}
				if($free !== $w){
					break;
				}
				// a free row needs obsidian side walls
				if($level->getBlockIdAt($lx - $dx, $y, $lz - $dz) !== Block::OBSIDIAN or $level->getBlockIdAt($rx + $dx, $y, $rz + $dz) !== Block::OBSIDIAN){
					break;
				}
				$h++;
			}

			if($ok){
				return ["axis" => $axis, "x" => $lx, "y" => $by, "z" => $lz, "w" => $w, "h" => $h];
			}
		}
		return null;
	}

	private function isPortalPassable(int $id) : bool{
		return $id === Block::AIR or $id === Block::FIRE;
	}
	// END FRAME
}
