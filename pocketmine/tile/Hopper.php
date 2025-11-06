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

namespace pocketmine\tile;

use pocketmine\block\Block;
use pocketmine\block\BlockIds;
use pocketmine\block\Hopper as HopperBlock;
use pocketmine\entity\Item as DroppedItem;
use pocketmine\event\inventory\HopperItemTakeEvent;
use pocketmine\inventory\HopperInventory;
use pocketmine\inventory\InventoryHolder;
use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;

class Hopper extends Spawnable implements InventoryHolder, Container, Nameable {

	protected ?HopperInventory $inventory;

	protected bool $isLocked = false;
	protected bool $isPowered = false;

	public function __construct(Level $level, CompoundTag $nbt)
	{
		if(!isset($nbt->TransferCooldown) or !($nbt->TransferCooldown instanceof IntTag)){
			$nbt->TransferCooldown = new IntTag("TransferCooldown", 0);
		}

		parent::__construct($level, $nbt);

		$this->inventory = new HopperInventory($this);

		if(!isset($this->namedtag->Items) or !($this->namedtag->Items instanceof ListTag)){
			$this->namedtag->Items = new ListTag("Items", []);
			$this->namedtag->Items->setTagType(NBT::TAG_Compound);
		}

		for($i = 0; $i < $this->getSize(); ++$i){
			$this->inventory->setItem($i, $this->getItem($i), false);
		}

		$this->scheduleUpdate();
	}

	public function close(): void
	{
		if($this->closed === false){
			$this->inventory->removeAllViewers(true);
			$this->inventory = null;

			parent::close();
		}
	}

	public function activate(): void
	{
		$this->isPowered = true;
	}

	public function deactivate(): void
	{
		$this->isPowered = false;
	}

	public function canUpdate(): bool
	{
		return $this->namedtag->TransferCooldown->getValue() === 0 and !$this->isPowered;
	}

	public function resetCooldownTicks(): void
	{
		$this->namedtag->TransferCooldown->setValue(8);
	}

	public function onUpdate(int $currentTick): bool
	{
		if(!($this->getBlock() instanceof HopperBlock)){
			return false;
		}
		//Pickup dropped items
		//This can happen at any time regardless of cooldown
		$area = clone $this->getBlock()->getBoundingBox(); //Area above hopper to draw items from
		$area->maxY = ceil($area->maxY) + 1; //Account for full block above, not just 1 + 5/8
		foreach($this->getLevel()->getChunkEntities($this->getBlock()->x >> 4, $this->getBlock()->z >> 4) as $entity){
			if(!($entity instanceof DroppedItem) or !$entity->isAlive()){
				continue;
			}
			if(!$entity->boundingBox->intersectsWith($area)){
				continue;
			}

			$item = $entity->getItem();
			if(!$item instanceof Item){
				continue;
			}
			$this->getLevel()->getServer()->getPluginManager()->callEvent(
				$ev = new HopperItemTakeEvent(
					$entity,
					$this->inventory,
					HopperItemTakeEvent::EVENT_TAKE_ITEM,
			));
			if(!$ev->isCancelled()){
				if($item->getCount() < 1){
					$entity->close();
					continue;
				}

				if($this->inventory->canAddItem($item)){
					$this->inventory->addItem($item);
					$entity->close();
				}
			}
		}

		if(!$this->canUpdate()){ //Hoppers only update CONTENTS every 8th tick
			$this->namedtag->TransferCooldown->setValue($this->namedtag->TransferCooldown->getValue() - 1);
			return true;
		}

		//Suck items from above tile inventories
		//Высасывайте предметы из инвентаря вышележащих плиток
		$source = $this->getLevel()->getTile($this->getBlock()->getSide(Vector3::SIDE_UP));
		if($source instanceof Tile and $source instanceof InventoryHolder){
			if($source instanceof Hopper or $source instanceof ShulkerBox or $source instanceof Furnace or $source instanceof Dropper or $source instanceof Dispenser or $source instanceof Chest or $source instanceof BrewingStand){
				$inventory = $source->getInventory();
				$item = clone $inventory->getItem($inventory->firstOccupied());
				$item->setCount(1);
				if($this->inventory->canAddItem($item) and $item->getId() !== BlockIds::AIR){
					$this->getLevel()->getServer()->getPluginManager()->callEvent(
					$ev = new HopperItemTakeEvent(
						$item,
						$this->inventory,
						HopperItemTakeEvent::EVENT_TAKE_ITEM_FROM_INVENTORY,
						$inventory
					));
					if(!$ev->isCancelled()){
						$this->inventory->addItem($item);
						$inventory->removeItem($item);
						$source->getInventory()->getHolder()->saveNBT();
						$this->resetCooldownTicks();
						if($source instanceof Hopper){
							$source->resetCooldownTicks();
						}
					}
				}
			}
		}

		//Feed item into target inventory
		//Do not do this if there's a hopper underneath this hopper, to follow vanilla behaviour
		//Подать предмет в инвентарь цели
		//Не делайте этого, если под этим бункером есть бункер, чтобы следовать ванильному поведению
		if(!($this->getLevel()->getTile($this->getBlock()->getSide(Vector3::SIDE_DOWN)) instanceof Hopper)){
			$target = $this->getLevel()->getTile($this->getBlock()->getSide($this->getBlock()->getDamage()));
			if($target instanceof Tile and $target instanceof InventoryHolder){
				if($target instanceof Hopper or $target instanceof Furnace or $target instanceof Dropper or $target instanceof Dispenser or $target instanceof Chest or $target instanceof BrewingStand){
					$inventory = $target->getInventory();

					$item = clone $this->inventory->getItem($this->inventory->firstOccupied());
					if($item->getId() !== BlockIds::SHULKER_BOX){
						$item->setCount(1);
						if($target->getInventory()->canAddItem($item)){
							$target->getInventory()->addItem($item);
							$this->inventory->removeItem($item);
							$target->getInventory()->getHolder()->saveNBT();
							$this->resetCooldownTicks();
							if($target instanceof Hopper){
								$target->resetCooldownTicks();
							}
						}
					}
				}
			}
		}

		return true;
	}

	public function getInventory(): ?HopperInventory
	{
		return $this->inventory;
	}

	public function getSize(): int
	{
		return 5;
	}

	/**
	 * This method should not be used by plugins, use the Inventory
	 *
	 * @param int $index
	 * 
	 */
	public function getItem($index): Item
	{
		$i = $this->getSlotIndex($index);
		if($i < 0){
			return Item::get(Item::AIR, 0, 0);
		}else{
			return Item::nbtDeserialize($this->namedtag->Items[$i]);
		}
	}

	/**
	 * This method should not be used by plugins, use the Inventory
	 *
	 * @param int	$index
	 * @param Item $item
	 *
	 */
	public function setItem($index, Item $item): bool
	{
		$i = $this->getSlotIndex($index);

		if($item->getId() === Item::AIR or $item->getCount() <= 0){
			if($i >= 0){
				unset($this->namedtag->Items[$i]);
			}
		}elseif($i < 0){
			for($i = 0; $i <= $this->getSize(); ++$i){
				if(!isset($this->namedtag->Items[$i])){
					break;
				}
			}
			$this->namedtag->Items[$i] = $item->nbtSerialize($index);
		}else{
			$this->namedtag->Items[$i] = $item->nbtSerialize($index);
		}

		return true;
	}

	/**
	 * @param $index
	 */
	protected function getSlotIndex($index): int
	{
		foreach($this->namedtag->Items as $i => $slot){
			if((int) $slot["Slot"] === (int) $index){
				return (int) $i;
			}
		}

		return -1;
	}

	public function saveNBT(): void
	{
		$this->namedtag->Items = new ListTag("Items", []);
		$this->namedtag->Items->setTagType(NBT::TAG_Compound);
		for($index = 0; $index < $this->getSize(); ++$index){
			$this->setItem($index, $this->inventory->getItem($index));
		}
	}

	public function getName(): string
	{
		return isset($this->namedtag->CustomName) ? $this->namedtag->CustomName->getValue() : "Hopper";
	}

	public function hasName(): bool
	{
		return isset($this->namedtag->CustomName);
	}

	/**
	 * @param $str
	 */
	public function setName($str): void
	{
		if($str === ""){
			unset($this->namedtag->CustomName);
			return;
		}
		$this->namedtag->CustomName = new StringTag("CustomName", $str);
	}

	public function hasLock(): bool
	{
		return isset($this->namedtag->Lock);
	}

	public function setLock(string $itemName = ""): void
	{
		if($itemName === ""){
			unset($this->namedtag->Lock);
			return;
		}
		$this->namedtag->Lock = new StringTag("Lock", $itemName);
	}

	public function checkLock(string $key): bool
	{
		return $this->namedtag->Lock->getValue() === $key;
	}

	public function getSpawnCompound(): CompoundTag
	{
		$c = new CompoundTag("", [
			new StringTag("id", Tile::HOPPER),
			new IntTag("x", (int) $this->x),
			new IntTag("y", (int) $this->y),
			new IntTag("z", (int) $this->z)
		]);

		if($this->hasName()){
			$c->CustomName = $this->namedtag->CustomName;
		}
		if($this->hasLock()){
			$c->Lock = $this->namedtag->Lock;
		}

		return $c;
	}
}
