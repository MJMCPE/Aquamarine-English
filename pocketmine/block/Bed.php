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

use pocketmine\event\TranslationContainer;
use pocketmine\item\Item;
use pocketmine\item\ItemIds;
use pocketmine\level\Explosion;
use pocketmine\level\Level;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\Player;
use pocketmine\tile\Bed as TileBed;
use pocketmine\tile\Tile;
use pocketmine\utils\TextFormat;

class Bed extends Transparent{
	const BITFLAG_OCCUPIED = 0x04;
	const BITFLAG_HEAD = 0x08;

	protected int $id = self::BED_BLOCK;

	public function __construct(int $meta = 0)
	{
		$this->meta = $meta;
	}

	public function getHardness(): float{
		return 0.2;
	}

	public function getBounceMotionMultiplier(): float{
		return 0.66;
	}

	public function getBounceFallDistanceMultiplier(): float{
		return 0.5;
	}

	public function getName() : string{
		return "Bed Block";
	}

	protected function recalculateBoundingBox(): AxisAlignedBB{
		return new AxisAlignedBB(
			$this->x,
			$this->y,
			$this->z,
			$this->x + 1,
			$this->y + 0.5625,
			$this->z + 1
		);
	}

	public function isHeadPart(): bool{
		return ($this->meta & self::BITFLAG_HEAD) !== 0;
	}

	public function isOccupied(): bool{
		return ($this->meta & self::BITFLAG_OCCUPIED) !== 0;
	}

	public function setOccupied(bool $occupied = true): void{
		if($occupied){
			$this->meta |= self::BITFLAG_OCCUPIED;
		}else{
			$this->meta &= ~self::BITFLAG_OCCUPIED;
		}

		$this->getLevel()->setBlock($this, $this, false, false);

		if(($other = $this->getOtherHalf()) !== null and $other->isOccupied() !== $occupied){
			$other->setOccupied($occupied);
		}
	}

	public static function getOtherHalfSide(int $meta, bool $isHead = false): int{
		$rotation = $meta & 0x03;
		$side = -1;

		switch($rotation){
			case 0x00: //South
				$side = Vector3::SIDE_SOUTH;
				break;
			case 0x01: //West
				$side = Vector3::SIDE_WEST;
				break;
			case 0x02: //North
				$side = Vector3::SIDE_NORTH;
				break;
			case 0x03: //East
				$side = Vector3::SIDE_EAST;
				break;
		}

		if($isHead){
			$side = Vector3::getOppositeSide($side);
		}

		return $side;
	}

	public function getOtherHalf(): ?Bed
	{
		$other = $this->getSide(self::getOtherHalfSide($this->meta, $this->isHeadPart()));
		if($other instanceof Bed and $other->getId() === $this->getId() and $other->isHeadPart() !== $this->isHeadPart() and (($other->getDamage() & 0x03) === ($this->getDamage() & 0x03))){
			return $other;
		}

		return null;
	}

	public function explode(float $damage, bool $isBlockBreaking = true): void
	{
		$explosion = new Explosion($this, 5, $this, true);
		if($isBlockBreaking){
			$explosion->explodeA();
		}
		$explosion->explodeB();
	}

	public function onActivate(Item $item, ?Player $player = null): bool{
		$dimension = $this->getLevel()->getDimension();
		if($dimension === Level::DIMENSION_NETHER or $dimension === Level::DIMENSION_END){
			$this->getLevel()->setBlock($this, Block::get(BlockIds::AIR));
			if(($other = $this->getOtherHalf()) !== null){
				$this->getLevel()->setBlock($other, Block::get(BlockIds::AIR));
			}
			$this->explode(6);
			return true;
		}

		if($player !== null){
			$other = $this->getOtherHalf();
			if($other === null){
				$player->sendMessage(TextFormat::GRAY . "This bed is incomplete");

				return true;
			}elseif($player->distanceSquared($this) > 4 and $player->distanceSquared($other) > 4){
				//MCPE doesn't have messages for bed too far away
				return true;
			}

			$time = $this->getLevel()->getTimeOfDay();

			$isNight = ($time >= Level::TIME_NIGHT and $time < Level::TIME_SUNRISE);

			if(!$isNight){
				$player->sendMessage(new TranslationContainer(TextFormat::GRAY . "%tile.bed.noSleep"));

				return true;
			}

			$b = ($this->isHeadPart() ? $this : $other);

			if($b->isOccupied()){
				$player->sendMessage(new TranslationContainer(TextFormat::GRAY . "%tile.bed.occupied"));

				return true;
			}

			$player->sleepOn($b);
		}

		return true;
	}

	/**
	 * @param Item				$item
	 * @param Block			 $block
	 * @param Block			 $target
	 * @param int				 $face
	 * @param float			 $fx
	 * @param float			 $fy
	 * @param float			 $fz
	 * @param Player|null $player
	 *
	 * @return bool
	 */
	/**
	 * Can a bed or door stand on this block? Full blocks always, and slabs of any half
	 * (slabs count as "transparent", which used to make beds and doors vanish on them).
	 */
	public static function canSupportBedOrDoor(Block $block) : bool{
		return !$block->isTransparent() or $block instanceof Slab or $block instanceof WoodSlab;
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null): bool
	{
		$down = $this->getSide(Vector3::SIDE_DOWN);
		if(self::canSupportBedOrDoor($down)){
			$meta = (($player instanceof Player ? $player->getDirection() : 0) - 1) & 0x03;
			$next = $this->getSide(self::getOtherHalfSide($meta));
			if($next->canBeReplaced() and self::canSupportBedOrDoor($next->getSide(Vector3::SIDE_DOWN))){
				$this->getLevel()->setBlock($block, Block::get($this->id, $meta), true, true);
				$this->getLevel()->setBlock($next, Block::get($this->id, $meta | self::BITFLAG_HEAD), true, true);

				$nbt = new CompoundTag("", [
					new StringTag("id", Tile::BED),
					new ByteTag("color", $item->getDamage()),
					new IntTag("x", $block->x),
					new IntTag("y", $block->y),
					new IntTag("z", $block->z)
				]);
				$nbt2 = clone $nbt;
				$nbt2["x"] = $next->x;
				$nbt2["z"] = $next->z;
				Tile::createTile(Tile::BED, $this->getLevel(), $nbt);
				Tile::createTile(Tile::BED, $this->getLevel(), $nbt2);
				return true;
			}
		}

		return false;
	}

	public function onBreak(Item $item = null): bool{
		$this->getLevel()->setBlock($this, Block::get(BlockIds::AIR), true, true);
		$other = $this->getOtherHalf();
		if($other !== null){
      $this->getLevel()->setBlock($other, Block::get(BlockIds::AIR), true, true);
    }

		$tile = $this->getLevel()->getTile($this);
    if($tile instanceof TileBed){
			$tile->close();
    }
    if($other !== null){
			$otherTile = $this->getLevel()->getTile($other);
			if($otherTile instanceof TileBed){
				$otherTile->close();
			}
    }
		return true;
	}

	public function getDrops(?Item $item = null): array
	{
		if($this->isHeadPart()){
			$tile = $this->getLevel()->getTile($this);
			if($tile instanceof TileBed){
				return [
					Item::get(ItemIds::BED, $tile->getColor(), 1)
				];
			}
		}else{
			if(($other = $this->getOtherHalf()) !== null){
				$tile = $this->getLevel()->getTile($other);
				if($tile instanceof TileBed){
					return [
						Item::get(ItemIds::BED, $tile->getColor(), 1)
					];
				}
			}
		}
		
		return [
			Item::get(ItemIds::BED, 14, 1) //Red
		];
	}

	public function getVariantBitmask(): int{
		return 0x08;
	}

	public function getAffectedBlocks(): array{
		if(($other = $this->getOtherHalf()) !== null){
			return [$this, $other];
		}

		return parent::getAffectedBlocks();
	}
}
