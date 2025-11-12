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

namespace pocketmine\entity;

use pocketmine\event\inventory\HopperItemTakeEvent;
use pocketmine\item\ItemIds;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;
use pocketmine\tile\Hopper;
use pocketmine\tile\ShulkerBox;
use pocketmine\tile\Furnace;
use pocketmine\tile\Dropper;
use pocketmine\tile\Dispenser;
use pocketmine\tile\Chest;
use pocketmine\tile\BrewingStand;
use pocketmine\inventory\HopperInventory;
use pocketmine\inventory\ShulkerBoxInventory;
use pocketmine\entity\Item as DroppedItem;
use pocketmine\item\Item;
use pocketmine\entity\MinecartChest;
use pocketmine\inventory\entity\MinecartHopperInventory;
use pocketmine\nbt\tag\{ListTag, CompoundTag, IntTag, StringTag};
use pocketmine\network\mcpe\protocol\types\InventoryNetworkIds;
use pocketmine\inventory\InventoryHolder;
use pocketmine\math\Vector3;
use pocketmine\item\Item as ItemItem;
use pocketmine\level\Level;
use pocketmine\nbt\NBT;

class MinecartHopper extends Minecart implements InventoryHolder{

	public const int NETWORK_ID = self::HOPPER_MINECART;

	public ?MinecartHopperInventory $inventory = null;
	protected bool $isLocked = false;
	protected bool $isPowered = false;

	public function __construct(Level $level, CompoundTag $nbt){
    $this->inventory = new MinecartHopperInventory($this);
		parent::__construct($level, $nbt);

		if(!isset($nbt->TransferCooldown) or !($nbt->TransferCooldown instanceof IntTag)){
			$nbt->TransferCooldown = new IntTag("TransferCooldown", 0);
		}

		if(!isset($this->namedtag->Items) or !($this->namedtag->Items instanceof ListTag)){
			$this->namedtag->Items = new ListTag("Items", []);
			$this->namedtag->Items->setTagType(NBT::TAG_Compound);
		}

		for($i = 0; $i < $this->getSize(); ++$i){
			$this->inventory->setItem($i, $this->getItem($i), false);
		}
		if($this->hasName()){
			$this->setNameTag($this->getName());
		}
		$this->setDataProperty(self::DATA_CONTAINER_TYPE, self::DATA_TYPE_BYTE, InventoryNetworkIds::MINECART_HOPPER);
		$this->setDataProperty(self::DATA_CONTAINER_BASE_SIZE, self::DATA_TYPE_INT, $this->getSize());
		$this->scheduleUpdate();
	}

	public function getInventory(): MinecartHopperInventory{
		return $this->inventory;
	}

	public function close(): void{
		if(!$this->closed){
			$this->inventory->removeAllViewers(true);
			$this->inventory = null;
			parent::close();
		}
	}

	public function saveNBT(): void{
		parent::saveNBT();
		$this->namedtag->Items = new ListTag("Items", []);
		$this->namedtag->Items->setTagType(NBT::TAG_Compound);
		for($index = 0; $index < $this->getSize(); ++$index){
			$this->setItem($index, $this->getInventory()->getItem($index));
		}
	}

  /**
	 * @return string
	 */
	public function getName(): string{
		return isset($this->namedtag->CustomName) ? $this->namedtag->CustomName->getValue() : "Minecart Hopper";
	}

	/**
	 * @return bool
	 */
	public function hasName(): bool{
		return isset($this->namedtag->CustomName);
	}

	public function setName(string $str): void{
		if($str === ""){
			unset($this->namedtag->CustomName);
			return;
		}

		$this->namedtag->CustomName = new StringTag("CustomName", $str);
	}

  /**
	 * @return int
	 */
	public function getSize(): int{
		return 5;
	}

	/**
	 * @return int
	 */
	public function getType(): int{
		return self::TYPE_HOPPER;
	}

	public function activate(){
		$this->isPowered = true;
	}

	public function deactivate(){
		$this->isPowered = false;
	}

  /**
	 * @return bool
	 */
	public function canUpdate(){
		return $this->namedtag->TransferCooldown->getValue() === 0 and !$this->isPowered;
	}

	public function resetCooldownTicks(){
		//Minecart hoppers have 4 tick cooldown instead of 8
		$this->namedtag->TransferCooldown->setValue(4);
	}

	/**
	 * @return bool
	 */
  public function onUpdate(int $currentTick): bool
	{
    if($this->closed){
      return false;
    }
		
    $area = clone $this->getBoundingBox();
    $area->maxY += 1.5;

    foreach($this->getLevel()->getEntities() as $entity){
			if(($entity instanceof MinecartChest or $entity instanceof MinecartHopper) and $entity->isAlive() and (!$entity->isClosed())){
				if(!$entity->boundingBox->intersectsWith($area)){
					continue;
				}
				$inventory = $entity->getInventory();
				$item = clone $inventory->getItem($inventory->firstOccupied());
				if($item->isNull()) continue;
				$item->setCount(1);
				if($this->inventory->canAddItem($item)){
					$inventory->removeItem($item);
					$entity->saveNBT();
					$this->inventory->addItem($item);
					$this->saveNBT();
				}
			}

			if((!$entity instanceof DroppedItem) or !$entity->isAlive() or $entity->isClosed()){
				continue;
			}
			$area->expand(0.3, 0, 0.3);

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
					HopperItemTakeEvent::EVENT_TAKE_ITEM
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

    if($this->isPowered){
      return true;
    }

    $source = $this->getLevel()->getTile($this->getSide(Vector3::SIDE_UP));
    if($source instanceof InventoryHolder){
			$sourceInventory = $source->getInventory();
			foreach($sourceInventory->getContents() as $slot => $item){
				if($item->isNull()) continue;

				$itemClone = clone $item;
				$itemClone->setCount(1);
				if($this->inventory->canAddItem($itemClone)){
					$sourceInventory->removeItem($itemClone);
					$this->inventory->addItem($itemClone);
					$this->resetCooldownTicks();
					break;
				}
			}
    }

    if($this->namedtag->TransferCooldown->getValue() > 0){
      $this->namedtag->TransferCooldown->setValue($this->namedtag->TransferCooldown->getValue() - 1);
      return true;
    }

    $target = $this->getLevel()->getTile($this->getSide(Vector3::SIDE_DOWN));
    if($target instanceof Hopper){
			$targetInventory = $target->getInventory();
			foreach($this->inventory->getContents() as $slot => $item){
				if($item->isNull()) continue;

				$itemClone = clone $item;
				$itemClone->setCount(1);
				if($targetInventory->canAddItem($itemClone)){
					$this->inventory->removeItem($itemClone);
					$targetInventory->addItem($itemClone);
					$this->resetCooldownTicks();
					break;
				}
			}
    }

    return parent::onUpdate($currentTick);
  }

	public function getItem($index): ItemItem{
		$i = $this->getSlotIndex($index);
		if($i < 0){
			return ItemItem::get(ItemIds::AIR, 0, 0);
		}else{
			return ItemItem::nbtDeserialize($this->namedtag->Items[$i]);
		}
	}

	public function onInteract(Player $player, ItemItem $item): void{
		if(!$player->isSpectator() or $player->isOp()){
		  $player->addWindow($this->getInventory());
		}
		parent::onInteract($player, $item);
	}

	protected function getSlotIndex($index){
		foreach($this->namedtag->Items as $i => $slot){
			if((int) $slot["Slot"] === (int) $index){
				return (int) $i;
			}
		}

		return -1;
	}

	public function setItem($index, ItemItem $item){
		$i = $this->getSlotIndex($index);

		if($item->isNull()){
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

	public function getDrops(): array{
		$dorps = [];
		if($this->inventory !== null){
			$dorps = $this->inventory->getContents();
			$this->inventory->clearAll();
		}
		$dorps[] = ItemItem::get(ItemIds::MINECART, 0, 1);
		$dorps[] = ItemItem::get(ItemIds::HOPPER, 0, 1);
		return $dorps;
	}

  /**
	 * @return bool
	 */
	public function hasLock(){
		return isset($this->namedtag->Lock);
	}

	/**
	 * @param string $itemName
	 */
	public function setLock(string $itemName = ""){
		if($itemName === ""){
			unset($this->namedtag->Lock);
			return;
		}
		$this->namedtag->Lock = new StringTag("Lock", $itemName);
	}

  /**
	 * @param string $key
	 *
	 * @return bool
	 */
	public function checkLock(string $key){
		return $this->namedtag->Lock->getValue() === $key;
	}

	/**
	 * @param Player $player
	 */
	public function spawnTo(Player $player): void{
		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = self::NETWORK_ID;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = 0;
		$pk->speedY = 0;
		$pk->speedZ = 0;
		$pk->yaw = 0;
		$pk->pitch = 0;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);

		Entity::spawnTo($player);
	}
}
