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

namespace pocketmine\level;

use pocketmine\block\Block;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;

class NetherPortal extends AxisAlignedBB{

	public static int $portalCount = 0;

	public CompoundTag $namedtag;
	public int $x;
	public int $y;
	public int $z;
	
	private ?Vector3 $linkedPortal;
	private ?Vector3 $whereToBuild = null;
	private int $id;
	public int $rotation;
	private bool $hasLinkedPortal;
	private bool $overWorld;
	private Level $level;

	public function __construct(CompoundTag $nbt, Level $level){
		$this->namedtag = $nbt;
		if(!isset($nbt->id)){
			$nbt->id = new StringTag("id", "Portal");
		}
		$this->overWorld = $nbt["overWorld"];
		$this->hasLinkedPortal = $nbt["hasLinkedPortal"];
		if($this->hasLinkedPortal){
			$this->linkedPortal = new Vector3($nbt["linkedPortalPos"][0], $nbt["linkedPortalPos"][1], $nbt["linkedPortalPos"][2]);
		}
		$this->rotation = $nbt["rotation"];
		$this->x = $nbt["Pos"][0];
		$this->y = $nbt["Pos"][1];
		$this->z = $nbt["Pos"][2];
		$this->level = $level;
		$this->id = Level::blockHash($this->x, $this->y, $this->z);
		$level->addNetherPortal($this);
		parent::__construct($nbt["PosMin"][0], $nbt["PosMin"][1], $nbt["PosMin"][2], $nbt["PosMax"][0], $nbt["PosMax"][1], $nbt["PosMax"][2]);
	}

	public static function create(Position $pos): NetherPortal{
		$bb = self::findPortalBB($pos);
		$level = $pos->getLevel();
		$pos = $pos->floor();
		if($bb === null){
			$posMin = $pos;
			$rotation = mt_rand(0, 1);
			if($rotation === 0){
				$posMax = $pos->add(0, 2, 1);
			}else{
				$posMax = $pos->add(1, 2, 0);
			}
		}else{
			$posMax = new Vector3($bb->maxX, $bb->maxY, $bb->maxZ);
			$posMin = new Vector3($bb->minX, $bb->minY, $bb->minZ);
			if($posMin->x - $posMax->x === 0){
				$rotation = 1;
			}else{
				$rotation = 0;
			}
		}
		return new NetherPortal(new CompoundTag("", [
			"Pos" => new ListTag("Pos", [
					new IntTag("", $pos->x),
					new IntTag("", $pos->y),
					new IntTag("", $pos->z)
			]),
			"PosMin" => new ListTag("PosMin", [
					new IntTag("", $posMin->x),
					new IntTag("", $posMin->y),
					new IntTag("", $posMin->z)
			]),
			"PosMax" => new ListTag("PosMax", [
					new IntTag("", $posMax->x),
					new IntTag("", $posMax->y),
					new IntTag("", $posMax->z)
			]),
			"rotation" => new IntTag("rotation", $rotation),
			"overWorld" => new ByteTag("overWorld", $level->getId() === $level->getServer()->getDefaultLevel()->getId()),
			"hasLinkedPortal" => new ByteTag("hasLinkedPortal", false),
		]), $level);
	}

	public function distance(NetherPortal|Vector3 $pos): float{
		return sqrt((($this->x - $pos->x) ** 2) + (($this->y - $pos->y) ** 2) + (($this->z - $pos->z) ** 2));
	}

	public function getId(): int{
		return $this->id;
	}

	public function getLevel(): Level{
		return $this->level;
	}

	public function hasLinkedPortal(): bool{
		return $this->hasLinkedPortal;
	}

	public function getLinkedPortal(): ?NetherPortal{
		if(!$this->hasLinkedPortal()){
			return null;
		}
		if($this->overWorld){
			$level = $this->level->getServer()->netherLevel;
		}else{
			$level = $this->level->getServer()->getDefaultLevel();
		}
		$portal = $level->getPortalById(Level::blockHash($this->linkedPortal->x, $this->linkedPortal->y, $this->linkedPortal->z));
		if($portal === null){
			return null;
		}
		if(!$portal->isValid()){
			$level->removeNetherPortal($portal);
			return null;
		}
		return $portal;
	}

	public function setWhereToBuild(Vector3 $pos): void{
		$this->whereToBuild = $pos;
	}

	public function hasWhereToBuild(): bool{
		return $this->whereToBuild !== null;
	}

	public function getWhereToBuild(): ?Vector3{
		return $this->whereToBuild;
	}

	public function isOverworld(): bool{
		return $this->overWorld;
	}

	public function buildPortalInOppositeLevel(): NetherPortal{
		if($this->overWorld){
			$level = $this->level->getServer()->netherLevel;
		}else{
			$level = $this->level->getServer()->getDefaultLevel();
		}

		if($this->whereToBuild !== null){
			$x = $this->whereToBuild->x;
			$z = $this->whereToBuild->z;
		}else{
			if($this->overWorld){
				$x = floor($this->x / 8);
				$z = floor($this->z / 8);
			}else{
				$x = $this->x * 8;
				$z = $this->z * 8;
			}
		}

		for($y = 0; $y < 256; $y++){
			if($level->getBlockIdAt($x, $y, $z) === Block::AIR){
				break;
			}
		}

		$minPos = new Vector3($x, $y, $z);
		if($this->rotation === 0){
			$minPos = $minPos->add(0, 1, 0);
			$maxPos = $minPos->add(1, 2, 0);
		}else{
			$minPos = $minPos->add(0, 1, 0);
			$maxPos = $minPos->add(0, 2, 1);
		}

		for($component = -2; $component < 2; $component++){
			for($yy = 0; $yy < 5; $yy++){
				if($this->rotation === 0){
					$pos = new Vector3($x - $component, $y + $yy, $z);
				}else{
					$pos = new Vector3($x, $y + $yy, $z - $component);
				}
				if($yy === 0 or $yy === 4){
					$level->setBlock($pos, Block::get(Block::OBSIDIAN));
				}elseif($component === -2 or $component === 1){
					$level->setBlock($pos, Block::get(Block::OBSIDIAN));
				}else{
					$level->setBlock($pos, Block::get(Block::PORTAL));
				}
			}
		}

		$this->hasLinkedPortal = true;
		$this->linkedPortal = new Vector3($x, $y, $z);

		return new NetherPortal(new CompoundTag("", [
			"Pos" => new ListTag("Pos", [
					new IntTag("", $x),
					new IntTag("", $y),
					new IntTag("", $z)
			]),
			"linkedPortalPos" => new ListTag("linkedPortalPos", [
					new IntTag("", $this->x),
					new IntTag("", $this->y),
					new IntTag("", $this->z)
			]),
			"PosMin" => new ListTag("PosMin", [
					new IntTag("", $minPos->x),
					new IntTag("", $minPos->y),
					new IntTag("", $minPos->z)
			]),
			"PosMax" => new ListTag("PosMax", [
					new IntTag("", $maxPos->x),
					new IntTag("", $maxPos->y),
					new IntTag("", $maxPos->z)
			]),
			"rotation" => new IntTag("rotation", $this->rotation),
			"overWorld" => new ByteTag("overWorld", !$this->overWorld),
			"hasLinkedPortal" => new ByteTag("hasLinkedPortal", true),
		]), $level);
	}

	public function isValid(): bool{
		for($z = $this->minZ; $z <= $this->maxZ; ++$z){
			for($x = $this->minX; $x <= $this->maxX; ++$x){
				for($y = $this->minY; $y <= $this->maxY; ++$y){
					if($this->getLevel()->getBlockIdAt($x, $y, $z) !== Block::PORTAL){
						return false;
					}
				}
			}
		}
		return true;
	}

	public function getCenter(): Position{
		return new Position(($this->minX + $this->maxX) / 2, $this->minY - 1, ($this->minZ + $this->maxZ) / 2, $this->level);
	}

	public static function getSide(Position $pos, int $side): Block{
		return $pos->getLevel()->getBlock($pos->getSide($side, 1));
	}

	public static function findPortalBB(Position $pos): ?AxisAlignedBB{
		$v = $pos->floor();
		$pos = new Position($v->x, $v->y, $v->z, $pos->level);
		$minX = $v->x - 1;
		$minY = $v->y - 1;
		$minZ = $v->z - 1;
		$maxX = $v->x + 1;
		$maxY = $v->y + 1;
		$maxZ = $v->z + 1;

		$block = null;
		for($z = $minZ; $z <= $maxZ; ++$z){
			for($x = $minX; $x <= $maxX; ++$x){
				for($y = $minY; $y <= $maxY; ++$y){
					if($pos->getLevel()->getBlockIdAt($x, $y, $z) === Block::PORTAL){
						$block = new Vector3($x, $y, $z);
						break;
					}
				}
			}
		}
		if($block == null){
			return null;
		}
		$temporalVector = new Vector3(0, 0, 0);

		$minX = $block->x;
		$minY = $block->y;
		$minZ = $block->z;
		$maxX = $block->x;
		$maxY = $block->y;
		$maxZ = $block->z;

		for($y = $block->y; $pos->getLevel()->getBlock($temporalVector->setComponents($block->x, $y, $block->z))->getId() == Block::PORTAL; $y++){
			for($x = $block->x; $pos->getLevel()->getBlock($temporalVector->setComponents($x, $y, $block->z))->getId() == Block::PORTAL; $x++){
				self::findMinMax($x, $y, $block->z, $minX, $minY, $minZ, $maxX, $maxY, $maxZ);
			}
			for($x = $block->x; $pos->getLevel()->getBlock($temporalVector->setComponents($x, $y, $block->z))->getId() == Block::PORTAL; $x--){
				self::findMinMax($x, $y, $block->z, $minX, $minY, $minZ, $maxX, $maxY, $maxZ);
			}
			for($z = $block->z; $pos->getLevel()->getBlock($temporalVector->setComponents($block->x, $y, $z))->getId() == Block::PORTAL; $z++){
				self::findMinMax($block->x, $y, $z, $minX, $minY, $minZ, $maxX, $maxY, $maxZ);
			}
			for($z = $block->z; $pos->getLevel()->getBlock($temporalVector->setComponents($block->x, $y, $z))->getId() == Block::PORTAL; $z--){
				self::findMinMax($block->x, $y, $z, $minX, $minY, $minZ, $maxX, $maxY, $maxZ);
			}
		}
		for($y = $block->y; $pos->getLevel()->getBlock($temporalVector->setComponents($block->x, $y, $block->z))->getId() == Block::PORTAL; $y--){
			for($x = $block->x; $pos->getLevel()->getBlock($temporalVector->setComponents($x, $y, $block->z))->getId() == Block::PORTAL; $x++){
				self::findMinMax($x, $y, $block->z, $minX, $minY, $minZ, $maxX, $maxY, $maxZ);
			}
			for($x = $block->x; $pos->getLevel()->getBlock($temporalVector->setComponents($x, $y, $block->z))->getId() == Block::PORTAL; $x--){
				self::findMinMax($x, $y, $block->z, $minX, $minY, $minZ, $maxX, $maxY, $maxZ);
			}
			for($z = $block->z; $pos->getLevel()->getBlock($temporalVector->setComponents($block->x, $y, $z))->getId() == Block::PORTAL; $z++){
				self::findMinMax($block->x, $y, $z, $minX, $minY, $minZ, $maxX, $maxY, $maxZ);
			}
			for($z = $block->z; $pos->getLevel()->getBlock($temporalVector->setComponents($block->x, $y, $z))->getId() == Block::PORTAL; $z--){
				self::findMinMax($block->x, $y, $z, $minX, $minY, $minZ, $maxX, $maxY, $maxZ);
			}
		}

		return new AxisAlignedBB($minX, $minY, $minZ, $maxX, $maxY, $maxZ);
	}

	public static function findMinMax(int $x, int $y, int $z, int &$minX, int &$minY, int &$minZ, int &$maxX, int &$maxY, int &$maxZ): void{
		if($x < $minX){
			$minX = $x;
		}
		if($y < $minY){
			$minY = $y;
		}
		if($z < $minZ){
			$minZ = $z;
		}

		if($x > $maxX){
			$maxX = $x;
		}
		if($y > $maxY){
			$maxY = $y;
		}
		if($z > $maxZ){
			$maxZ = $z;
		}
	}

	public function saveNBT(): void{
		$this->namedtag->hasLinkedPortal = new ByteTag("hasLinkedPortal", $this->hasLinkedPortal);
		if($this->hasLinkedPortal){
			$this->namedtag->linkedPortalPos = new ListTag("linkedPortalPos", [
				new IntTag("", $this->linkedPortal->x),
				new IntTag("", $this->linkedPortal->y),
				new IntTag("", $this->linkedPortal->z)
			]);
		}
		$this->namedtag->rotation = new IntTag("rotation", $this->rotation);
		$this->namedtag->Pos = new ListTag("Pos", [
				new IntTag("", $this->x),
				new IntTag("", $this->y),
				new IntTag("", $this->z)
		]);
		$this->namedtag->PosMin = new ListTag("PosMin", [
				new IntTag("", $this->minX),
				new IntTag("", $this->minY),
				new IntTag("", $this->minZ)
		]);
		$this->namedtag->PosMax = new ListTag("PosMax", [
			new IntTag("", $this->maxX),
			new IntTag("", $this->maxY),
			new IntTag("", $this->maxZ)
		]);
	}
}
